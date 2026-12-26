<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class StockService
{
    public const LABELS = ['opening' => 'Stok awal', 'receipt' => 'Bahan datang', 'production' => 'Roti/Pia selesai dibuat', 'dispatch' => 'Roti/Pia keluar', 'adjustment' => 'Koreksi stok'];

    public function balance(int $id): string
    {
        return bcadd((string) DB::table('stock_movements')->where('item_id', $id)->where('status', 'POSTED')->sum('quantity_delta'), '0', 3);
    }

    public function items()
    {
        return DB::table('items')->join('units', 'units.id', '=', 'items.unit_id')->select('items.*', 'units.symbol', 'units.scale')
            ->selectSub(DB::table('stock_movements')->selectRaw('COALESCE(SUM(quantity_delta),0)')->whereColumn('item_id', 'items.id')->where('status', 'POSTED'), 'balance')->orderBy('items.code')->get();
    }

    public function input(array $input): array
    {
        $v = Validator::make($input, [
            'type' => 'required|in:opening,receipt,production,dispatch,adjustment', 'idempotency_key' => 'required|uuid',
            'occurred_at' => 'required|date_format:Y-m-d|before_or_equal:today', 'reason' => 'required|string|max:500',
            'item_id' => 'nullable|integer', 'quantity' => 'nullable', 'recipe_id' => 'nullable|integer', 'batch_reference' => 'nullable|string|max:80',
            'output' => 'nullable', 'materials' => 'nullable|array|max:100', 'materials.*' => 'nullable', 'original_id' => 'nullable|integer',
        ])->validate();
        if (isset($v['materials'])) {
            ksort($v['materials']);
        } ksort($v);

        return $v;
    }

    public function preview(User $user, array $input): array
    {
        $data = $this->input($input);
        Access::authorize($user, $data['type']);

        return $this->prepare($data, false);
    }

    public function post(User $user, array $input): object
    {
        $data = $this->input($input);
        Access::authorize($user, $data['type']);
        $hash = hash('sha256', json_encode($data));

        return DB::transaction(function () use ($user, $data, $hash) {
            if (DB::getDriverName() === 'pgsql') {
                DB::select('SELECT pg_advisory_xact_lock(hashtextextended(?, 0))', [$user->id.':'.$data['idempotency_key']]);
            } elseif (! app()->environment('testing')) {
                throw new \RuntimeException('Posting stok memerlukan PostgreSQL. SQLite hanya untuk tes fungsional.');
            }
            $existing = DB::table('stock_transactions')->where('created_by', $user->id)->where('idempotency_key', $data['idempotency_key'])->first();
            if ($existing) {
                if (! hash_equals($existing->request_hash, $hash)) {
                    $this->fail('idempotency_key', 'Kunci telah digunakan untuk isian berbeda. Buka formulir baru.');
                }

                return $existing;
            }
            if ($data['type'] === 'production' && DB::getDriverName() === 'pgsql') {
                DB::select('SELECT pg_advisory_xact_lock(hashtextextended(?, 0))', ['batch:'.($data['batch_reference'] ?? '')]);
            }
            $preview = $this->prepare($data, true);
            $now = now();
            $id = DB::table('stock_transactions')->insertGetId(['reference' => 'ADQ-'.strtoupper(Str::random(12)), 'idempotency_key' => $data['idempotency_key'], 'request_hash' => $hash, 'type' => $data['type'], 'status' => 'POSTED', 'occurred_at' => $data['occurred_at'], 'reason' => $data['reason'], 'original_id' => $data['original_id'] ?? null, 'created_by' => $user->id, 'created_at' => $now, 'updated_at' => $now]);
            if ($data['type'] === 'production') {
                DB::table('production_batches')->insert(['transaction_id' => $id, 'batch_reference' => $data['batch_reference'], 'recipe_id' => $data['recipe_id'], 'product_id' => $preview['recipe']->product_id, 'actual_output' => (int) $data['output'], 'created_at' => $now, 'updated_at' => $now]);
            }
            foreach ($preview['lines'] as $line) {
                DB::table('stock_movements')->insert(['transaction_id' => $id, 'item_id' => $line['item']->id, 'type' => $line['movement_type'], 'status' => 'POSTED', 'quantity_delta' => $line['delta'], 'balance_after' => $line['after'], 'created_at' => $now, 'updated_at' => $now]);
            }

            return DB::table('stock_transactions')->find($id);
        }, 3);
    }

    private function prepare(array $data, bool $lock): array
    {
        $type = $data['type'];
        $recipe = null;
        $deltas = [];
        $fields = [];
        if ($type === 'production') {
            $recipe = DB::table('recipes')->find($data['recipe_id'] ?? 0);
            if (! $recipe) {
                $this->fail('recipe_id', 'Pilih resep yang tersedia.');
            }
            if (empty($data['batch_reference'])) {
                $this->fail('batch_reference', 'Referensi batch wajib diisi.');
            }
            $deltas[$recipe->product_id] = $data['output'] ?? '';
            $fields[$recipe->product_id] = 'output';
            $lines = DB::table('recipe_lines')->where('recipe_id', $recipe->id)->get();
            $expected = $lines->pluck('item_id')->map(fn ($i) => (string) $i)->sort()->values()->all();
            $actual = collect(array_keys($data['materials'] ?? []))->map(fn ($i) => (string) $i)->sort()->values()->all();
            if ($expected !== $actual) {
                $this->fail('materials', 'Daftar pemakaian harus sesuai bahan pada versi resep terpilih.');
            }
            foreach ($lines as $line) {
                $deltas[$line->item_id] = $data['materials'][$line->item_id];
                $fields[$line->item_id] = 'materials.'.$line->item_id;
            }
        } else {
            $id = (int) ($data['item_id'] ?? 0);
            $deltas[$id] = $data['quantity'] ?? '';
            $fields[$id] = 'quantity';
        }
        // Every writer locks item identity rows in the same order; sum is read only after these locks.
        $query = DB::table('items')->whereIn('id', array_keys($deltas))->orderBy('id');
        $items = ($lock ? $query->lockForUpdate() : $query)->get();
        if ($items->count() !== count($deltas)) {
            $this->fail('item_id', 'Barang tidak ditemukan.');
        }
        if ($type === 'production' && DB::table('production_batches')->where('batch_reference', $data['batch_reference'])->exists()) {
            $this->fail('batch_reference', 'Referensi batch sudah digunakan.');
        }
        $result = [];
        foreach ($items as $item) {
            $unit = DB::table('units')->find($item->unit_id);
            $item->symbol = $unit->symbol;
            if (! $item->is_active && $type !== 'adjustment') {
                $this->fail('item_id', 'Barang nonaktif tidak dapat dipakai untuk transaksi baru.');
            }
            $isOutput = $type === 'production' && $item->id === $recipe->product_id;
            $expectedType = match ($type) {
                'receipt' => 'RAW_MATERIAL','dispatch' => 'BREAD','production' => $isOutput ? 'BREAD' : 'RAW_MATERIAL',default => null
            };
            if ($expectedType && $item->type !== $expectedType) {
                $this->fail('item_id', 'Jenis barang tidak sesuai transaksi.');
            }
            $delta = Quantity::parse($deltas[$item->id], $item->type === 'BREAD' ? 0 : $unit->scale, $fields[$item->id], $type === 'adjustment', $type === 'opening');
            if ($type === 'dispatch' || ($type === 'production' && ! $isOutput)) {
                $delta = bcsub('0', $delta, 3);
            }
            if ($type === 'opening' && DB::table('stock_movements')->where('item_id', $item->id)->exists()) {
                $this->fail('item_id', 'Saldo awal hanya sekali, sebelum transaksi lain barang ini.');
            }
            if (! empty($data['original_id']) && ($type !== 'adjustment' || ! DB::table('stock_movements')->where('transaction_id', $data['original_id'])->where('item_id', $item->id)->exists())) {
                $this->fail('original_id', 'Transaksi asal harus memuat barang yang dikoreksi.');
            }
            $before = $this->balance($item->id);
            $after = bcadd($before, $delta, 3);
            if (bccomp($after, '0', 3) < 0) {
                $this->fail($fields[$item->id], "Stok {$item->name} tidak cukup. Tersedia {$before} {$unit->symbol}.");
            }
            $result[] = ['item' => $item, 'before' => $before, 'delta' => $delta, 'after' => $after, 'movement_type' => $type === 'production' ? ($isOutput ? 'PRODUCTION_OUTPUT' : 'PRODUCTION_CONSUMPTION') : strtoupper($type)];
        }

        return ['lines' => $result, 'recipe' => $recipe];
    }

    public function plan(User $user, int $recipeId, mixed $quantity): array
    {
        Access::authorize($user, 'plan');

        return $this->projectMaterials($recipeId, Quantity::parse($quantity, 0, 'planned_qty'));
    }

    /**
     * @return array{recipe: object, product: object, quantity: string, lines: array, batch_count: int}
     */
    public function forecast(User $user, int $recipeId, mixed $target = null): array
    {
        Access::authorize($user, 'read');
        $quantity = $target === null ? null : Quantity::parse($target, 0, 'target');
        $batches = DB::table('production_batches as b')
            ->join('stock_transactions as t', 't.id', '=', 'b.transaction_id')
            ->where('b.recipe_id', $recipeId)->where('t.status', 'POSTED')
            ->orderByDesc('t.occurred_at')->orderByDesc('t.id')->limit(5)
            ->get(['b.transaction_id', 'b.actual_output']);
        $totalOutput = (int) $batches->sum('actual_output');
        $used = [];
        if ($batches->isNotEmpty()) {
            $used = DB::table('stock_movements')
                ->whereIn('transaction_id', $batches->pluck('transaction_id'))
                ->where('status', 'POSTED')->where('type', 'PRODUCTION_CONSUMPTION')
                ->groupBy('item_id')->selectRaw('item_id, -SUM(quantity_delta) AS consumed')
                ->pluck('consumed', 'item_id')->all();
            $quantity ??= (string) intdiv($totalOutput + intdiv($batches->count(), 2), $batches->count());
        }

        return [...$this->projectMaterials($recipeId, $quantity, $totalOutput, $used), 'batch_count' => $batches->count()];
    }

    /**
     * @param  array<int, numeric-string|int|float>  $used
     * @return array{recipe: object, product: object, quantity: string, lines: array}
     */
    private function projectMaterials(int $recipeId, ?string $quantity, int $totalOutput = 0, array $used = []): array
    {
        $recipe = DB::table('recipes')->find($recipeId);
        if (! $recipe) {
            $this->fail('recipe_id', 'Lengkapi resep terlebih dahulu.');
        }
        $product = DB::table('items')->find($recipe->product_id);
        if (! $product->is_active) {
            $this->fail('recipe_id', 'Produk sudah nonaktif.');
        }
        $quantity ??= (string) $recipe->yield_qty;
        $basis = (string) ($totalOutput ?: $recipe->yield_qty);
        $items = $this->items()->keyBy('id');
        $result = [];
        foreach (DB::table('recipe_lines')->where('recipe_id', $recipeId)->get() as $line) {
            $item = $items[$line->item_id];
            if (! $item->is_active) {
                $this->fail('recipe_id', 'Resep memuat bahan nonaktif. Buat versi resep baru.');
            }
            // Integer division/remainder yields an exact ceiling, even for a repeating rational fraction.
            $factor = bcpow('10', (string) $item->scale, 0);
            $normalizedLineQty = $this->normalizeRecipeLineToBaseQuantity($line, $item);
            $consumption = $totalOutput > 0 ? ($used[$line->item_id] ?? '0') : $normalizedLineQty;
            $numerator = bcmul(bcmul($quantity, (string) $consumption, 6), $factor, 6);
            $ticks = bcdiv($numerator, $basis, 0);
            if (bccomp(bcmul($ticks, $basis, 6), $numerator, 6) < 0) {
                $ticks = bcadd($ticks, '1', 0);
            }
            $need = bcdiv($ticks, $factor, $item->scale);
            $short = bcsub($need, (string) $item->balance, 3);
            $result[] = [
                'item' => $item,
                'need' => $need,
                'short' => bccomp($short, '0', 3) > 0 ? $short : '0.000',
                'remaining' => bccomp($short, '0', 3) < 0 ? bcsub('0', $short, 3) : '0.000',
            ];
        }

        return ['recipe' => $recipe, 'product' => $product, 'quantity' => $quantity, 'lines' => $result];
    }

    /**
     * Ambil metadata bahan resep yang sudah dinormalisasi ke satuan dasar stok masing-masing barang.
     *
     * @return array{
     *     recipe: object|null,
     *     materials: array<int, array{
     *         item_id: int,
     *         raw_quantity: string,
     *         raw_unit: string,
     *         base_quantity: string,
     *         base_quantity_exact: string,
     *         base_unit: string,
     *         scale: int
     *     }>
     * }
     */
    public function recipeMaterialsForForm(int $recipeId): array
    {
        if ($recipeId <= 0) {
            return ['recipe' => null, 'materials' => []];
        }

        $recipe = DB::table('recipes')->find($recipeId);
        if (! $recipe) {
            return ['recipe' => null, 'materials' => []];
        }

        $items = $this->items()->keyBy('id');
        $lines = DB::table('recipe_lines')->where('recipe_id', $recipeId)->get();
        $materials = [];

        foreach ($lines as $line) {
            $itemId = (int) $line->item_id;
            $item = $items[$itemId] ?? null;
            if (! $item) {
                continue;
            }

            $exactBase = $this->normalizeRecipeLineToBaseQuantity($line, $item);
            $roundedBase = $this->roundHalfUpBcMath($exactBase, 3);
            $rawUnit = isset($line->unit) && trim((string) $line->unit) !== ''
                ? trim((string) $line->unit)
                : (string) $item->symbol;
            $scale = ($item->type === 'BREAD' || $item->symbol === 'buah')
                ? 0
                : (int) ($item->scale ?? 3);

            $materials[$itemId] = [
                'item_id' => $itemId,
                'raw_quantity' => bcadd((string) $line->quantity, '0', 3),
                'raw_unit' => $rawUnit,
                'base_quantity' => $roundedBase,
                'base_quantity_exact' => $exactBase,
                'base_unit' => (string) $item->symbol,
                'scale' => $scale,
            ];
        }

        return ['recipe' => $recipe, 'materials' => $materials];
    }

    /**
     * Hitung takaran pemakaian bahan baku otomatis berdasarkan jumlah output aktual (buah) terhadap hasil acuan resep.
     *
     * @return array<int, string>
     */
    public function autofillProductionMaterials(int $recipeId, int $actualOutputBuah): array
    {
        if ($recipeId <= 0 || $actualOutputBuah <= 0) {
            return [];
        }

        $meta = $this->recipeMaterialsForForm($recipeId);
        if (! $meta['recipe'] || (int) $meta['recipe']->yield_qty <= 0) {
            return [];
        }

        $yieldBuah = (string) ((int) $meta['recipe']->yield_qty);
        $outputStr = (string) $actualOutputBuah;
        $autofilled = [];

        foreach ($meta['materials'] as $itemId => $mat) {
            $scale = $mat['scale'];
            $numerator = bcmul($mat['base_quantity_exact'], $outputStr, 8);
            $rawQuota = bcdiv($numerator, $yieldBuah, 8);
            $rounded = $this->roundHalfUpBcMath($rawQuota, $scale);

            $minPositive = $scale === 0 ? '1' : '0.'.str_repeat('0', $scale - 1).'1';
            if (bccomp($rounded, $minPositive, $scale) < 0) {
                $rounded = $minPositive;
            }

            $autofilled[$itemId] = $this->formatInputQuantity($rounded, $scale);
        }

        return $autofilled;
    }

    /**
     * Konversi nilai takaran pada baris resep ke satuan dasar stok barang secara presisi (6 desimal BCMath).
     */
    public function normalizeRecipeLineToBaseQuantity(object $line, object $item): string
    {
        $qty = bcadd((string) $line->quantity, '0', 6);
        $toUnit = mb_strtolower(trim((string) ($item->symbol ?? '')));
        $rawFromUnit = isset($line->unit) ? trim((string) $line->unit) : '';
        $fromUnit = $rawFromUnit !== '' ? mb_strtolower($rawFromUnit) : $toUnit;

        if ($fromUnit === '' || $toUnit === '' || $fromUnit === $toUnit) {
            return $qty;
        }

        if (($fromUnit === 'gram' && $toUnit === 'kg') || ($fromUnit === 'ml' && $toUnit === 'liter')) {
            return bcdiv($qty, '1000', 6);
        }

        if (($fromUnit === 'kg' && $toUnit === 'gram') || ($fromUnit === 'liter' && $toUnit === 'ml')) {
            return bcmul($qty, '1000', 6);
        }

        $rawRatio = (string) ($item->conversion_ratio ?? '1');
        $ratio = is_numeric($rawRatio) && bccomp($rawRatio, '0', 3) > 0
            ? bcadd($rawRatio, '0', 6)
            : '1.000000';

        if ($fromUnit === 'bal' && $toUnit !== 'bal') {
            return bcmul($qty, $ratio, 6);
        }

        if ($toUnit === 'bal' && $fromUnit !== 'bal' && bccomp($ratio, '0', 6) > 0) {
            return bcdiv($qty, $ratio, 6);
        }

        return $qty;
    }

    private function roundHalfUpBcMath(string $value, int $scale): string
    {
        $workScale = $scale + 4;
        $normalized = bcadd($value, '0', $workScale);
        $offset = $scale === 0 ? '0.5' : '0.'.str_repeat('0', $scale).'5';

        if (bccomp($normalized, '0', $workScale) < 0) {
            return bcsub($normalized, $offset, $scale);
        }

        return bcadd($normalized, $offset, $scale);
    }

    private function formatInputQuantity(string $rounded, int $scale): string
    {
        if ($scale <= 0 || ! str_contains($rounded, '.')) {
            return $rounded;
        }

        [$intPart, $fracPart] = explode('.', $rounded, 2);
        $trimmedFrac = rtrim($fracPart, '0');

        return $trimmedFrac !== '' ? $intPart.','.$trimmedFrac : $intPart;
    }

    /**
     * Prediksi kebutuhan harian 6 bahan baku utama secara batch menggunakan endpoint FastAPI XGBoost.
     *
     * @return array{
     *     status: 'ok'|'partial'|'missing_items'|'offline',
     *     hari_dalam_minggu: int,
     *     hari_label: string,
     *     is_weekend: bool,
     *     endpoint: string,
     *     error: string|null,
     *     summary: array{total_configured: int, total_predicted: int, shortage_count: int},
     *     materials: list<array{
     *         code: string,
     *         name: string,
     *         category: string,
     *         unit: string,
     *         decimals: int,
     *         item_exists: bool,
     *         status: 'ok'|'missing_item'|'untrained'|'offline',
     *         prediksi: float|null,
     *         stok_tersedia: float|null,
     *         kekurangan: float|null,
     *         is_short: bool,
     *         lag_1_hari: float,
     *         lag_7_hari: float
     *     }>
     * }
     */
    public function predictMaterialsWithAi(): array
    {
        $dayNames = [
            0 => 'Senin',
            1 => 'Selasa',
            2 => 'Rabu',
            3 => 'Kamis',
            4 => 'Jumat',
            5 => 'Sabtu',
            6 => 'Minggu',
        ];

        $hariDalamMinggu = now()->dayOfWeekIso - 1;
        $hariLabel = $dayNames[$hariDalamMinggu] ?? '-';
        $isWeekend = in_array($hariDalamMinggu, [4, 5], true);
        $endpoint = (string) config('services.ml.predict_url', 'http://127.0.0.1:8001/predict/bahan-utama');

        /** @var list<array{code: string, name: string, category?: string, include_negative_adjustments?: bool}> $configured */
        $configured = config('services.ml.materials', []);
        $materials = [];
        $payloadItems = [];

        $yesterday = now()->subDay()->toDateString();
        $weekAgo = now()->subDays(7)->toDateString();

        foreach ($configured as $spec) {
            $code = (string) $spec['code'];
            $name = (string) $spec['name'];
            $category = (string) ($spec['category'] ?? 'Bahan Utama');
            $includeNegativeAdjustments = (bool) ($spec['include_negative_adjustments'] ?? false);

            $item = DB::table('items')
                ->join('units', 'units.id', '=', 'items.unit_id')
                ->where('items.type', 'RAW_MATERIAL')
                ->where('items.is_active', true)
                ->where(function ($query) use ($code, $name): void {
                    $query->where('items.code', $code)
                        ->orWhereRaw('LOWER(items.name) = ?', [mb_strtolower($name)]);
                })
                ->orderByRaw('CASE WHEN items.code = ? THEN 0 ELSE 1 END', [$code])
                ->first(['items.id', 'items.code', 'items.name', 'units.symbol']);

            if (! $item) {
                $materials[$code] = [
                    'code' => $code,
                    'name' => $name,
                    'category' => $category,
                    'unit' => 'kg',
                    'decimals' => 2,
                    'item_exists' => false,
                    'status' => 'missing_item',
                    'prediksi' => null,
                    'stok_tersedia' => null,
                    'kekurangan' => null,
                    'is_short' => false,
                    'lag_1_hari' => 0.0,
                    'lag_7_hari' => 0.0,
                ];

                continue;
            }

            $unit = (string) $item->symbol;
            $decimals = in_array($unit, ['gram', 'buah', 'bal'], true) ? 0 : 2;
            $stokTersedia = round((float) $this->balance((int) $item->id), $decimals);
            $lag1 = $this->sumMaterialConsumption((int) $item->id, $yesterday, $includeNegativeAdjustments);
            $lag7 = $this->sumMaterialConsumption((int) $item->id, $weekAgo, $includeNegativeAdjustments);

            $materials[$code] = [
                'code' => $code,
                'name' => (string) $item->name,
                'category' => $category,
                'unit' => $unit,
                'decimals' => $decimals,
                'item_exists' => true,
                'status' => 'offline',
                'prediksi' => null,
                'stok_tersedia' => $stokTersedia,
                'kekurangan' => null,
                'is_short' => false,
                'lag_1_hari' => round($lag1, $decimals),
                'lag_7_hari' => round($lag7, $decimals),
            ];

            $payloadItems[] = [
                'code' => $code,
                'lag_1_hari' => (float) $lag1,
                'lag_7_hari' => (float) $lag7,
            ];
        }

        if ($payloadItems === []) {
            return [
                'status' => 'missing_items',
                'hari_dalam_minggu' => $hariDalamMinggu,
                'hari_label' => $hariLabel,
                'is_weekend' => $isWeekend,
                'endpoint' => $endpoint,
                'error' => 'Belum ada bahan baku utama yang terdaftar aktif di Barang dan Satuan.',
                'summary' => [
                    'total_configured' => count($configured),
                    'total_predicted' => 0,
                    'shortage_count' => 0,
                ],
                'materials' => array_values($materials),
            ];
        }

        try {
            $response = Http::connectTimeout(2)
                ->timeout(4)
                ->acceptJson()
                ->post($endpoint, [
                    'hari_dalam_minggu' => $hariDalamMinggu,
                    'items' => $payloadItems,
                ]);

            $predictions = $response->json('predictions');
            if (! $response->successful() || ! is_array($predictions)) {
                return [
                    'status' => 'offline',
                    'hari_dalam_minggu' => $hariDalamMinggu,
                    'hari_label' => $hariLabel,
                    'is_weekend' => $isWeekend,
                    'endpoint' => $endpoint,
                    'error' => 'Server ML merespons dengan status HTTP '.$response->status().'. Pastikan layanan FastAPI aktif di '.$endpoint.'.',
                    'summary' => [
                        'total_configured' => count($configured),
                        'total_predicted' => 0,
                        'shortage_count' => 0,
                    ],
                    'materials' => array_values($materials),
                ];
            }

            $totalPredicted = 0;
            $shortageCount = 0;

            foreach ($payloadItems as $sent) {
                $code = $sent['code'];
                $entry = $predictions[$code] ?? null;
                $decimals = $materials[$code]['decimals'];

                if (is_array($entry) && isset($entry['prediksi']) && is_numeric($entry['prediksi'])) {
                    $prediksi = max(0.0, round((float) $entry['prediksi'], $decimals));
                    $stok = (float) ($materials[$code]['stok_tersedia'] ?? 0.0);
                    $kekurangan = max(0.0, round($prediksi - $stok, $decimals));
                    $isShort = $kekurangan > 0;

                    $materials[$code]['status'] = 'ok';
                    $materials[$code]['prediksi'] = $prediksi;
                    $materials[$code]['kekurangan'] = $kekurangan;
                    $materials[$code]['is_short'] = $isShort;

                    $totalPredicted++;
                    if ($isShort) {
                        $shortageCount++;
                    }
                } else {
                    $materials[$code]['status'] = 'untrained';
                }
            }

            $overallStatus = $totalPredicted === count($configured)
                ? 'ok'
                : ($totalPredicted > 0 ? 'partial' : 'offline');

            return [
                'status' => $overallStatus,
                'hari_dalam_minggu' => $hariDalamMinggu,
                'hari_label' => $hariLabel,
                'is_weekend' => $isWeekend,
                'endpoint' => $endpoint,
                'error' => $overallStatus === 'offline'
                    ? 'Belum ada model bahan utama yang siap di server FastAPI. Jalankan train_xgboost.py terlebih dahulu.'
                    : null,
                'summary' => [
                    'total_configured' => count($configured),
                    'total_predicted' => $totalPredicted,
                    'shortage_count' => $shortageCount,
                ],
                'materials' => array_values($materials),
            ];
        } catch (Throwable) {
            return [
                'status' => 'offline',
                'hari_dalam_minggu' => $hariDalamMinggu,
                'hari_label' => $hariLabel,
                'is_weekend' => $isWeekend,
                'endpoint' => $endpoint,
                'error' => 'Tidak dapat terhubung ke server FastAPI di '.$endpoint.'. Pastikan server Python menyala.',
                'summary' => [
                    'total_configured' => count($configured),
                    'total_predicted' => 0,
                    'shortage_count' => 0,
                ],
                'materials' => array_values($materials),
            ];
        }
    }

    /**
     * Hitung total pemakaian suatu bahan baku tepat pada tanggal tertentu dalam satuan asli item.
     */
    private function sumMaterialConsumption(int $itemId, string $date, bool $includeNegativeAdjustments = false): float
    {
        $rawTotal = DB::table('stock_movements as sm')
            ->join('stock_transactions as st', 'st.id', '=', 'sm.transaction_id')
            ->where('sm.item_id', $itemId)
            ->where('sm.status', 'POSTED')
            ->where('st.status', 'POSTED')
            ->where('st.occurred_at', $date)
            ->where(function ($query) use ($includeNegativeAdjustments): void {
                $query->where('sm.type', 'PRODUCTION_CONSUMPTION');
                if ($includeNegativeAdjustments) {
                    $query->orWhere(function ($adjQuery): void {
                        $adjQuery->where('sm.type', 'ADJUSTMENT')
                            ->where('sm.quantity_delta', '<', 0);
                    });
                }
            })
            ->selectRaw('COALESCE(SUM(-sm.quantity_delta), 0) as total_used')
            ->value('total_used');

        if ($rawTotal === null) {
            return 0.0;
        }

        return (float) $rawTotal;
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
