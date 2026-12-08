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
            $id = DB::table('stock_transactions')->insertGetId(['reference' => 'MS-'.strtoupper(Str::random(12)), 'idempotency_key' => $data['idempotency_key'], 'request_hash' => $hash, 'type' => $data['type'], 'status' => 'POSTED', 'occurred_at' => $data['occurred_at'], 'reason' => $data['reason'], 'original_id' => $data['original_id'] ?? null, 'created_by' => $user->id, 'created_at' => $now, 'updated_at' => $now]);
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
            $consumption = $totalOutput > 0 ? $used[$line->item_id] : $line->quantity;
            $numerator = bcmul(bcmul($quantity, (string) $consumption, 3), $factor, 3);
            $ticks = bcdiv($numerator, $basis, 0);
            if (bccomp(bcmul($ticks, $basis, 3), $numerator, 3) < 0) {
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
     * Prediksi kebutuhan harian Tepung terigu menggunakan endpoint FastAPI XGBoost.
     *
     * @return array{
     *     status: 'ok'|'missing_item'|'offline',
     *     prediksi_kg: float|null,
     *     pesan: string|null,
     *     hari_dalam_minggu: int,
     *     hari_label: string,
     *     is_weekend: bool,
     *     lag_1_hari: float,
     *     lag_7_hari: float,
     *     stok_tersedia_kg: float|null,
     *     kekurangan_kg: float|null,
     *     endpoint: string,
     *     error: string|null
     * }
     */
    public function predictFlourWithAi(): array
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
        $endpoint = (string) config('services.ml.predict_url', 'http://127.0.0.1:8000/predict/tepung');

        $flour = DB::table('items')
            ->join('units', 'units.id', '=', 'items.unit_id')
            ->where('items.type', 'RAW_MATERIAL')
            ->where(function ($query): void {
                $query->whereRaw('LOWER(items.name) = ?', ['tepung terigu'])
                    ->orWhere('items.code', 'BB-TPG')
                    ->orWhereRaw('LOWER(items.name) LIKE ?', ['tepung terigu%']);
            })
            ->orderByRaw("CASE WHEN LOWER(items.name) = 'tepung terigu' THEN 0 WHEN items.code = 'BB-TPG' THEN 1 ELSE 2 END")
            ->first(['items.id', 'items.code', 'items.name', 'units.symbol']);

        if (! $flour) {
            return [
                'status' => 'missing_item',
                'prediksi_kg' => null,
                'pesan' => null,
                'hari_dalam_minggu' => $hariDalamMinggu,
                'hari_label' => $dayNames[$hariDalamMinggu] ?? '-',
                'is_weekend' => in_array($hariDalamMinggu, [4, 5], true),
                'lag_1_hari' => 0.0,
                'lag_7_hari' => 0.0,
                'stok_tersedia_kg' => null,
                'kekurangan_kg' => null,
                'endpoint' => $endpoint,
                'error' => 'Item bahan baku "Tepung terigu" belum terdaftar di Barang dan Satuan.',
            ];
        }

        $lag1Hari = $this->sumFlourConsumptionInKg((int) $flour->id, (string) $flour->symbol, now()->subDay()->toDateString());
        $lag7Hari = $this->sumFlourConsumptionInKg((int) $flour->id, (string) $flour->symbol, now()->subDays(7)->toDateString());

        $rawBalance = $this->balance((int) $flour->id);
        $stokTersediaKg = $flour->symbol === 'gram'
            ? (float) bcdiv($rawBalance, '1000', 3)
            : (float) $rawBalance;

        try {
            $response = Http::connectTimeout(2)
                ->timeout(4)
                ->acceptJson()
                ->post($endpoint, [
                    'hari_dalam_minggu' => $hariDalamMinggu,
                    'lag_1_hari' => (float) $lag1Hari,
                    'lag_7_hari' => (float) $lag7Hari,
                ]);

            if (! $response->successful() || ! is_numeric($response->json('prediksi_kg'))) {
                return [
                    'status' => 'offline',
                    'prediksi_kg' => null,
                    'pesan' => null,
                    'hari_dalam_minggu' => $hariDalamMinggu,
                    'hari_label' => $dayNames[$hariDalamMinggu] ?? '-',
                    'is_weekend' => in_array($hariDalamMinggu, [4, 5], true),
                    'lag_1_hari' => $lag1Hari,
                    'lag_7_hari' => $lag7Hari,
                    'stok_tersedia_kg' => $stokTersediaKg,
                    'kekurangan_kg' => null,
                    'endpoint' => $endpoint,
                    'error' => 'Server ML merespons dengan status HTTP '.$response->status().'. Pastikan layanan FastAPI aktif.',
                ];
            }

            $prediksiKg = round((float) $response->json('prediksi_kg'), 2);
            $kekuranganKg = max(0.0, round($prediksiKg - $stokTersediaKg, 2));

            return [
                'status' => 'ok',
                'prediksi_kg' => $prediksiKg,
                'pesan' => is_string($response->json('pesan')) ? $response->json('pesan') : null,
                'hari_dalam_minggu' => $hariDalamMinggu,
                'hari_label' => $dayNames[$hariDalamMinggu] ?? '-',
                'is_weekend' => in_array($hariDalamMinggu, [4, 5], true),
                'lag_1_hari' => $lag1Hari,
                'lag_7_hari' => $lag7Hari,
                'stok_tersedia_kg' => $stokTersediaKg,
                'kekurangan_kg' => $kekuranganKg,
                'endpoint' => $endpoint,
                'error' => null,
            ];
        } catch (Throwable) {
            return [
                'status' => 'offline',
                'prediksi_kg' => null,
                'pesan' => null,
                'hari_dalam_minggu' => $hariDalamMinggu,
                'hari_label' => $dayNames[$hariDalamMinggu] ?? '-',
                'is_weekend' => in_array($hariDalamMinggu, [4, 5], true),
                'lag_1_hari' => $lag1Hari,
                'lag_7_hari' => $lag7Hari,
                'stok_tersedia_kg' => $stokTersediaKg,
                'kekurangan_kg' => null,
                'endpoint' => $endpoint,
                'error' => 'Tidak dapat terhubung ke server FastAPI di '.$endpoint.'. Pastikan server Python menyala.',
            ];
        }
    }

    /**
     * Hitung total pengeluaran Tepung terigu (Buku 2) tepat pada tanggal tertentu dalam satuan kg.
     */
    private function sumFlourConsumptionInKg(int $itemId, string $unitSymbol, string $date): float
    {
        $rawTotal = DB::table('stock_movements as sm')
            ->join('stock_transactions as st', 'st.id', '=', 'sm.transaction_id')
            ->where('sm.item_id', $itemId)
            ->where('sm.type', 'PRODUCTION_CONSUMPTION')
            ->where('sm.status', 'POSTED')
            ->where('st.status', 'POSTED')
            ->where('st.occurred_at', $date)
            ->selectRaw('COALESCE(SUM(-sm.quantity_delta), 0) as total_used')
            ->value('total_used');

        if ($rawTotal === null) {
            return 0.0;
        }

        if ($unitSymbol === 'gram') {
            return (float) bcdiv((string) $rawTotal, '1000', 3);
        }

        return (float) $rawTotal;
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
