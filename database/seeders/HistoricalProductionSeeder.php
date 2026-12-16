<?php

namespace Database\Seeders;

use App\Http\Controllers\InventoryController;
use App\Models\User;
use App\Services\StockService;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

class HistoricalProductionSeeder extends Seeder
{
    /**
     * Durasi histori simulasi mundur (hari) untuk pelatihan Machine Learning.
     */
    private const HISTORY_DAYS = 90;

    /**
     * Rasio konversi default 1 Bal kemasan produk roti/pia ke satuan dasar Buah.
     * (1 resep Roti Dasar 1.200 buah = 24 Bal kemasan @ 50 buah; Pia 600 buah = 12 Bal kemasan @ 50 buah).
     */
    private const DEFAULT_PRODUCT_BUAH_PER_BAL = 50;

    /**
     * Definisi master bahan baku asli dapur Mulia Sari beserta kemasan & harga per kemasan sesuai buku owner:
     * - 12 bahan baku inti (`role => 'core'`) dipotong presisi sesuai resep per batch produksi.
     * - 2 bahan topping/isian (`role => 'topping'`) dipotong borongan di akhir hari via koreksi stok.
     *
     * @var array<string, array{name: string, unit: string, pack_unit: string, base_per_bal: string, unit_price: string, reorder_point: string, restock_bal: int, role: 'core'|'topping'}>
     */
    private const RAW_MATERIALS = [
        'BB-TPG' => [
            'name' => 'Tepung terigu',
            'unit' => 'kg',
            'pack_unit' => 'Bal',
            'base_per_bal' => '25.000',
            'unit_price' => '240000.00',
            'reorder_point' => '150.000',
            'restock_bal' => 10,
            'role' => 'core',
        ],
        'BB-GLA' => [
            'name' => 'Gula',
            'unit' => 'kg',
            'pack_unit' => 'Sak',
            'base_per_bal' => '50.000',
            'unit_price' => '895000.00',
            'reorder_point' => '50.000',
            'restock_bal' => 3,
            'role' => 'core',
        ],
        'BB-MNT' => [
            'name' => 'Mentega',
            'unit' => 'kg',
            'pack_unit' => 'Dus',
            'base_per_bal' => '15.000',
            'unit_price' => '315000.00',
            'reorder_point' => '30.000',
            'restock_bal' => 4,
            'role' => 'core',
        ],
        'BB-SP' => [
            'name' => 'SP',
            'unit' => 'gram',
            'pack_unit' => 'Pail',
            'base_per_bal' => '5000.000',
            'unit_price' => '700000.00',
            'reorder_point' => '2500.000',
            'restock_bal' => 2,
            'role' => 'core',
        ],
        'BB-GRM' => [
            'name' => 'Garam',
            'unit' => 'gram',
            'pack_unit' => 'Bal',
            'base_per_bal' => '5000.000',
            'unit_price' => '70000.00',
            'reorder_point' => '3000.000',
            'restock_bal' => 2,
            'role' => 'core',
        ],
        'BB-RGI' => [
            'name' => 'Ragi',
            'unit' => 'gram',
            'pack_unit' => 'Dus',
            'base_per_bal' => '10000.000',
            'unit_price' => '740000.00',
            'reorder_point' => '4000.000',
            'restock_bal' => 2,
            'role' => 'core',
        ],
        'BB-BKR' => [
            'name' => 'Bakerine',
            'unit' => 'gram',
            'pack_unit' => 'Dus',
            'base_per_bal' => '10000.000',
            'unit_price' => '950000.00',
            'reorder_point' => '1200.000',
            'restock_bal' => 2,
            'role' => 'core',
        ],
        'BB-AIR' => [
            'name' => 'Air',
            'unit' => 'liter',
            'pack_unit' => 'Galon',
            'base_per_bal' => '20.000',
            'unit_price' => '0.00',
            'reorder_point' => '100.000',
            'restock_bal' => 12,
            'role' => 'core',
        ],
        'BB-SSU' => [
            'name' => 'Susu bubuk',
            'unit' => 'gram',
            'pack_unit' => 'Sak',
            'base_per_bal' => '25000.000',
            'unit_price' => '450000.00',
            'reorder_point' => '5000.000',
            'restock_bal' => 2,
            'role' => 'core',
        ],
        'BB-KD1' => [
            'name' => 'Kalsium D1',
            'unit' => 'gram',
            'pack_unit' => 'Pak',
            'base_per_bal' => '1000.000',
            'unit_price' => '48000.00',
            'reorder_point' => '200.000',
            'restock_bal' => 2,
            'role' => 'core',
        ],
        'BB-KD2' => [
            'name' => 'Kalsium D2',
            'unit' => 'gram',
            'pack_unit' => 'Pak',
            'base_per_bal' => '2500.000',
            'unit_price' => '120000.00',
            'reorder_point' => '1500.000',
            'restock_bal' => 2,
            'role' => 'core',
        ],
        'BB-KD3' => [
            'name' => 'Kalsium D3',
            'unit' => 'gram',
            'pack_unit' => 'Pak',
            'base_per_bal' => '2500.000',
            'unit_price' => '120000.00',
            'reorder_point' => '1500.000',
            'restock_bal' => 2,
            'role' => 'core',
        ],
        'BB-MSS' => [
            'name' => 'Cokelat Meses',
            'unit' => 'kg',
            'pack_unit' => 'Dus',
            'base_per_bal' => '12.500',
            'unit_price' => '185000.00',
            'reorder_point' => '30.000',
            'restock_bal' => 5,
            'role' => 'topping',
        ],
        'BB-SLI' => [
            'name' => 'Selai & Isian Kacang Hijau',
            'unit' => 'kg',
            'pack_unit' => 'Bal',
            'base_per_bal' => '10.000',
            'unit_price' => '320000.00',
            'reorder_point' => '25.000',
            'restock_bal' => 5,
            'role' => 'topping',
        ],
    ];

    /**
     * Definisi produk jadi beserta takaran bahan baku inti asli Mulia Sari:
     * - Roti Dasar: 1 bal adonan = 1.200 buah (24 Bal kemasan @ 50 buah).
     * - Pia Kacang Hijau (placeholder): 1/2 bal adonan = 600 buah (12 Bal kemasan @ 50 buah).
     *
     * @var array<string, array{name: string, buah_per_bal: int, batch_yield_buah: int, weekday_bal_range: array{int, int}, core_recipe: array<string, array{qty: string, unit: string}>}>
     */
    private const PRODUCTS = [
        'ROTI-001' => [
            'name' => 'Roti Dasar',
            'buah_per_bal' => self::DEFAULT_PRODUCT_BUAH_PER_BAL,
            'batch_yield_buah' => 1200,
            'weekday_bal_range' => [22, 30],
            'core_recipe' => [
                'BB-TPG' => ['qty' => '25', 'unit' => 'kg'],
                'BB-GLA' => ['qty' => '5.5', 'unit' => 'kg'],
                'BB-MNT' => ['qty' => '2.5', 'unit' => 'kg'],
                'BB-SP' => ['qty' => '250', 'unit' => 'gram'],
                'BB-GRM' => ['qty' => '350', 'unit' => 'gram'],
                'BB-RGI' => ['qty' => '500', 'unit' => 'gram'],
                'BB-BKR' => ['qty' => '120', 'unit' => 'gram'],
                'BB-AIR' => ['qty' => '12', 'unit' => 'liter'],
                'BB-SSU' => ['qty' => '500', 'unit' => 'gram'],
                'BB-KD1' => ['qty' => '10', 'unit' => 'gram'],
                'BB-KD2' => ['qty' => '150', 'unit' => 'gram'],
                'BB-KD3' => ['qty' => '120', 'unit' => 'gram'],
            ],
        ],
        'PIA-001' => [
            'name' => 'Pia Kacang Hijau',
            'buah_per_bal' => self::DEFAULT_PRODUCT_BUAH_PER_BAL,
            'batch_yield_buah' => 600,
            'weekday_bal_range' => [10, 16],
            'core_recipe' => [
                // Placeholder takaran bahan inti Pia (silakan sesuaikan angkanya sesuai dapur).
                'BB-TPG' => ['qty' => '12.5', 'unit' => 'kg'],
                'BB-GLA' => ['qty' => '2.5', 'unit' => 'kg'],
                'BB-MNT' => ['qty' => '3.0', 'unit' => 'kg'],
                'BB-AIR' => ['qty' => '5.0', 'unit' => 'liter'],
            ],
        ],
    ];

    /**
     * Daftar rute/area pengiriman Buku 2 untuk simulasi pengeluaran produk harian.
     *
     * @var list<string>
     */
    private const DISPATCH_AREAS = [
        'Pasar Besar & Pengepul Utama',
        'Rute Pengepul Area Timur',
        'Pasar Pagi & Toko Kelontong',
        'Mitra Pengepul Area Barat',
    ];

    public function run(): void
    {
        mt_srand(20261206);

        $this->call(DatabaseSeeder::class);
        $this->ensureRequiredUnitsExist();

        $stock = app(StockService::class);
        $actor = $this->resolveActor();
        $hasPackUnitColumn = Schema::hasColumn('items', 'pack_unit');
        $hasItemRatioColumn = Schema::hasColumn('items', 'conversion_ratio');
        $hasRecipeLineUnitColumn = Schema::hasColumn('recipe_lines', 'unit');

        $materialItems = $this->ensureRawMaterials($hasPackUnitColumn, $hasItemRatioColumn);
        $productBundles = $this->ensureProductsAndCoreRecipes(
            $actor,
            $materialItems,
            $hasPackUnitColumn,
            $hasItemRatioColumn,
            $hasRecipeLineUnitColumn,
        );

        $openingDate = CarbonImmutable::today()->subDays(self::HISTORY_DAYS + 1)->toDateString();
        $this->seedInitialStockInBal($stock, $actor, $materialItems, $productBundles, $openingDate);

        for ($daysAgo = self::HISTORY_DAYS; $daysAgo >= 1; $daysAgo--) {
            $currentDate = CarbonImmutable::today()->subDays($daysAgo);
            $dateStr = $currentDate->toDateString();
            $isWeekendPeak = in_array($currentDate->dayOfWeek, [CarbonInterface::FRIDAY, CarbonInterface::SATURDAY], true);

            // Restock pagi dalam satuan besar (Bal/Sak/Galon) jika stok mendekati batas aman.
            $this->restockMaterialsInBalIfNeeded($stock, $actor, $materialItems, $dateStr);

            $totalDailyBal = 0;
            $rotiDailyBal = 0;
            $piaDailyBal = 0;

            foreach ($productBundles as $code => $bundle) {
                $batchRef = sprintf('HIST-%s-%s', $currentDate->format('Ymd'), $code);
                if (DB::table('production_batches')->where('batch_reference', $batchRef)->exists()) {
                    continue;
                }

                $plannedBal = $this->calculateDailyBal($bundle['config']['weekday_bal_range'], $isWeekendPeak);
                $outputBuah = $this->convertBalToBuah($bundle['item'], $plannedBal, $bundle['config']['buah_per_bal']);

                // Hitung pemakaian bahan baku inti secara presisi menggunakan BCMath sesuai satuan dasar masing-masing.
                $preciseMaterials = $this->calculatePreciseCoreMaterials(
                    $bundle['normalized_recipe'],
                    $bundle['config']['batch_yield_buah'],
                    $outputBuah,
                );

                // Pastikan bahan baku inti mencukupi sebelum batch produksi dijalankan.
                $this->ensureSufficientForBatch($stock, $actor, $materialItems, $preciseMaterials, $dateStr);

                // 1) Simpan transaksi Produksi Harian (Buku 2): output Buah hasil konversi Bal + potong bahan inti presisi.
                $stock->post($actor, [
                    'type' => 'production',
                    'idempotency_key' => $this->deterministicUuid("prod:{$batchRef}"),
                    'occurred_at' => $dateStr,
                    'recipe_id' => $bundle['recipe_id'],
                    'batch_reference' => $batchRef,
                    'output' => (string) $outputBuah,
                    'materials' => $preciseMaterials,
                    'reason' => sprintf(
                        'Produksi Harian %s: %d Bal (%d buah)%s',
                        $bundle['config']['name'],
                        $plannedBal,
                        $outputBuah,
                        $isWeekendPeak ? ' · lonjakan akhir pekan' : '',
                    ),
                ]);

                // 2) Lanjutkan Pengiriman (Dispatch Buku 2) sebesar 90%–100% dari Bal produksi hari itu.
                $dispatchBal = max(1, (int) floor($plannedBal * (mt_rand(90, 100) / 100)));
                $dispatchBuah = $this->convertBalToBuah($bundle['item'], $dispatchBal, $bundle['config']['buah_per_bal']);
                $area = self::DISPATCH_AREAS[($daysAgo + crc32($code)) % count(self::DISPATCH_AREAS)];

                $stock->post($actor, [
                    'type' => 'dispatch',
                    'idempotency_key' => $this->deterministicUuid("disp:{$batchRef}"),
                    'occurred_at' => $dateStr,
                    'item_id' => $bundle['item']->id,
                    'quantity' => (string) $dispatchBuah,
                    'reason' => sprintf('Pengiriman area: %s (%d Bal / %d buah)', $area, $dispatchBal, $dispatchBuah),
                ]);

                $totalDailyBal += $plannedBal;
                if ($code === 'ROTI-001') {
                    $rotiDailyBal += $plannedBal;
                } else {
                    $piaDailyBal += $plannedBal;
                }
            }

            // 3) Akhir hari: potong bahan topping/isian secara borongan (Koreksi Stok) berkorelasi longgar dengan volume harian.
            if ($totalDailyBal > 0) {
                $this->recordEndOfDayToppingUsage(
                    $stock,
                    $actor,
                    $materialItems,
                    $dateStr,
                    $rotiDailyBal,
                    $piaDailyBal,
                    $totalDailyBal,
                );
            }
        }
    }

    /**
     * Pastikan seluruh satuan dasar yang dibutuhkan (`kg`, `gram`, `liter`, `buah`, `bal`) tersedia di tabel `units`.
     */
    private function ensureRequiredUnitsExist(): void
    {
        DB::table('units')->insertOrIgnore([
            ['symbol' => 'kg', 'scale' => 3],
            ['symbol' => 'gram', 'scale' => 3],
            ['symbol' => 'liter', 'scale' => 3],
            ['symbol' => 'buah', 'scale' => 0],
            ['symbol' => 'bal', 'scale' => 0],
        ]);
    }

    private function resolveActor(): User
    {
        $owner = User::query()->where('role', 'owner')->where('is_active', true)->first();
        if ($owner) {
            if (! $owner->can_adjust) {
                $owner->can_adjust = true;
                $owner->save();
            }

            return $owner;
        }

        $user = new User([
            'name' => (string) env('DEMO_OWNER_NAME', 'Pemilik Mulia Sari'),
            'email' => (string) env('DEMO_OWNER_EMAIL', 'pemilik@muliasari.test'),
            'password' => Hash::make((string) env('DEMO_OWNER_PASSWORD', 'MuliaSari2026!')),
        ]);
        $user->role = 'owner';
        $user->is_active = true;
        $user->can_adjust = true;
        $user->save();

        return $user;
    }

    /**
     * @return array<string, array{item: object, config: array{name: string, unit: string, pack_unit: string, base_per_bal: string, unit_price: string, reorder_point: string, restock_bal: int, role: 'core'|'topping'}}>
     */
    private function ensureRawMaterials(bool $hasPackUnitColumn, bool $hasRatioColumn): array
    {
        $now = now();
        $unitMap = DB::table('units')->pluck('id', 'symbol');
        $result = [];

        foreach (self::RAW_MATERIALS as $code => $config) {
            $unitId = (int) ($unitMap[$config['unit']] ?? 0);
            $payload = [
                'code' => $code,
                'name' => $config['name'],
                'type' => 'RAW_MATERIAL',
                'unit_id' => $unitId,
                'unit_price' => $config['unit_price'],
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            if ($hasPackUnitColumn) {
                $payload['pack_unit'] = $config['pack_unit'];
            }
            if ($hasRatioColumn) {
                $payload['conversion_ratio'] = $config['base_per_bal'];
            }

            DB::table('items')->insertOrIgnore($payload);
            $item = DB::table('items')->where('code', $code)->first();

            if ($item) {
                $updates = [];
                if ($item->name !== $config['name']) {
                    $updates['name'] = $config['name'];
                }
                if ($hasPackUnitColumn && ($item->pack_unit === null || trim((string) $item->pack_unit) === '')) {
                    $updates['pack_unit'] = $config['pack_unit'];
                }
                if ($hasRatioColumn && bccomp((string) ($item->conversion_ratio ?? '1'), '1', 3) === 0 && bccomp($config['base_per_bal'], '1', 3) !== 0) {
                    $updates['conversion_ratio'] = $config['base_per_bal'];
                }
                if ((float) ($item->unit_price ?? 0) <= 0.0 && (float) $config['unit_price'] > 0.0) {
                    $updates['unit_price'] = $config['unit_price'];
                }
                if ($updates !== []) {
                    $updates['updated_at'] = $now;
                    DB::table('items')->where('id', $item->id)->update($updates);
                    $item = DB::table('items')->where('id', $item->id)->first();
                }
            }

            $result[$code] = [
                'item' => $item,
                'config' => $config,
            ];
        }

        return $result;
    }

    /**
     * @param  array<string, array{item: object, config: array{name: string, unit: string, pack_unit: string, base_per_bal: string, unit_price: string, reorder_point: string, restock_bal: int, role: 'core'|'topping'}}>  $materials
     * @return array<string, array{item: object, recipe_id: int, normalized_recipe: array<int, string>, config: array{name: string, buah_per_bal: int, batch_yield_buah: int, weekday_bal_range: array{int, int}, core_recipe: array<string, array{qty: string, unit: string}>}}>
     */
    private function ensureProductsAndCoreRecipes(
        User $actor,
        array $materials,
        bool $hasPackUnitColumn,
        bool $hasRatioColumn,
        bool $hasRecipeLineUnitColumn,
    ): array {
        $buahUnitId = (int) DB::table('units')->where('symbol', 'buah')->value('id');
        $now = now();
        $bundles = [];
        $displayProductRatio = (string) InventoryController::BUAH_PER_BAL;

        foreach (self::PRODUCTS as $code => $config) {
            $payload = [
                'code' => $code,
                'name' => $config['name'],
                'type' => 'BREAD',
                'unit_id' => $buahUnitId,
                'unit_price' => 0,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            if ($hasPackUnitColumn) {
                $payload['pack_unit'] = 'Bal';
            }
            if ($hasRatioColumn) {
                $payload['conversion_ratio'] = $displayProductRatio;
            }

            DB::table('items')->insertOrIgnore($payload);
            $product = DB::table('items')->where('code', $code)->first();

            if ($product) {
                $updates = [];
                if ($product->name !== $config['name']) {
                    $updates['name'] = $config['name'];
                }
                if ($hasPackUnitColumn && ($product->pack_unit === null || trim((string) $product->pack_unit) === '')) {
                    $updates['pack_unit'] = 'Bal';
                }
                if ($hasRatioColumn && bccomp((string) ($product->conversion_ratio ?? '1'), '1', 3) === 0) {
                    $updates['conversion_ratio'] = $displayProductRatio;
                }
                if ($updates !== []) {
                    $updates['updated_at'] = $now;
                    DB::table('items')->where('id', $product->id)->update($updates);
                    $product = DB::table('items')->where('id', $product->id)->first();
                }
            }

            // Konversi seluruh baris resep ke satuan dasar item masing-masing secara presisi menggunakan BCMath.
            $normalizedRecipe = [];
            $recipeUnitByItemId = [];
            foreach ($config['core_recipe'] as $matCode => $lineSpec) {
                $materialEntry = $materials[$matCode];
                $itemId = (int) $materialEntry['item']->id;
                $targetBaseUnit = $materialEntry['config']['unit'];
                $basePerBal = $this->resolveRatio($materialEntry['item'], $materialEntry['config']['base_per_bal']);

                $normalizedQty = $this->convertUnitWithBcMath(
                    $lineSpec['qty'],
                    $lineSpec['unit'],
                    $targetBaseUnit,
                    $basePerBal,
                );

                $normalizedRecipe[$itemId] = $normalizedQty;
                $recipeUnitByItemId[$itemId] = $targetBaseUnit;
            }
            ksort($normalizedRecipe);

            $recipeId = $this->findOrCreateCoreRecipe(
                $actor,
                (int) $product->id,
                $config['batch_yield_buah'],
                $normalizedRecipe,
                $recipeUnitByItemId,
                $hasRecipeLineUnitColumn,
            );

            $bundles[$code] = [
                'item' => $product,
                'recipe_id' => $recipeId,
                'normalized_recipe' => $normalizedRecipe,
                'config' => $config,
            ];
        }

        return $bundles;
    }

    /**
     * @param  array<int, string>  $expectedLineMap
     * @param  array<int, string>  $recipeUnitByItemId
     */
    private function findOrCreateCoreRecipe(
        User $actor,
        int $productId,
        int $batchYieldBuah,
        array $expectedLineMap,
        array $recipeUnitByItemId,
        bool $hasRecipeLineUnitColumn,
    ): int {
        $existingRecipes = DB::table('recipes')
            ->where('product_id', $productId)
            ->where('yield_qty', $batchYieldBuah)
            ->orderByDesc('version')
            ->get();

        foreach ($existingRecipes as $recipe) {
            $lines = DB::table('recipe_lines')
                ->where('recipe_id', $recipe->id)
                ->pluck('quantity', 'item_id')
                ->map(fn ($q) => bcadd((string) $q, '0', 3))
                ->all();
            ksort($lines);

            if ($lines === $expectedLineMap) {
                return (int) $recipe->id;
            }
        }

        $nextVersion = 1 + (int) DB::table('recipes')->where('product_id', $productId)->max('version');
        $now = now();

        $recipeId = (int) DB::table('recipes')->insertGetId([
            'product_id' => $productId,
            'version' => $nextVersion,
            'yield_qty' => $batchYieldBuah,
            'created_by' => $actor->id,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        foreach ($expectedLineMap as $itemId => $qtyInBaseUnit) {
            $row = [
                'recipe_id' => $recipeId,
                'item_id' => $itemId,
                'quantity' => $qtyInBaseUnit,
            ];
            if ($hasRecipeLineUnitColumn) {
                $row['unit'] = $recipeUnitByItemId[$itemId];
            }
            DB::table('recipe_lines')->insert($row);
        }

        return $recipeId;
    }

    /**
     * @param  array<string, array{item: object, config: array{name: string, unit: string, base_per_bal: string, reorder_point: string, restock_bal: int, role: 'core'|'topping'}}>  $materials
     * @param  array<string, array{item: object, recipe_id: int, normalized_recipe: array<int, string>, config: array<string, mixed>}>  $products
     */
    private function seedInitialStockInBal(
        StockService $stock,
        User $actor,
        array $materials,
        array $products,
        string $openingDate,
    ): void {
        foreach ($materials as $code => $entry) {
            $item = $entry['item'];
            if (DB::table('stock_movements')->where('item_id', $item->id)->exists()) {
                continue;
            }

            $initialBal = $entry['config']['restock_bal'];
            $baseUnit = $entry['config']['unit'];
            $ratioUsed = $this->resolveRatio($item, $entry['config']['base_per_bal']);
            $baseQty = $this->convertBalToBaseUnit($item, (string) $initialBal, $entry['config']['base_per_bal']);

            $stock->post($actor, [
                'type' => 'opening',
                'idempotency_key' => $this->deterministicUuid("opening:mat:{$code}"),
                'occurred_at' => $openingDate,
                'item_id' => $item->id,
                'quantity' => $baseQty,
                'reason' => sprintf(
                    'Stok awal gudang: %d Bal %s (@ %s %s/Bal)',
                    $initialBal,
                    $entry['config']['name'],
                    $ratioUsed,
                    $baseUnit,
                ),
            ]);
        }

        foreach ($products as $code => $bundle) {
            $item = $bundle['item'];
            if (DB::table('stock_movements')->where('item_id', $item->id)->exists()) {
                continue;
            }

            $initialBal = 4;
            $baseBuah = $this->convertBalToBuah($item, $initialBal, (int) $bundle['config']['buah_per_bal']);

            $stock->post($actor, [
                'type' => 'opening',
                'idempotency_key' => $this->deterministicUuid("opening:prod:{$code}"),
                'occurred_at' => $openingDate,
                'item_id' => $item->id,
                'quantity' => (string) $baseBuah,
                'reason' => sprintf('Stok awal etalase: %d Bal (%d buah)', $initialBal, $baseBuah),
            ]);
        }
    }

    /**
     * Simulasi Bahan Datang (Restock) dalam satuan besar (Bal), dikonversi otomatis ke satuan dasar barang (`kg`/`gram`/`liter`).
     *
     * @param  array<string, array{item: object, config: array{name: string, unit: string, base_per_bal: string, reorder_point: string, restock_bal: int, role: 'core'|'topping'}}>  $materials
     */
    private function restockMaterialsInBalIfNeeded(
        StockService $stock,
        User $actor,
        array $materials,
        string $dateStr,
    ): void {
        foreach ($materials as $code => $entry) {
            $item = $entry['item'];
            $currentBalance = $stock->balance((int) $item->id);

            if (bccomp($currentBalance, $entry['config']['reorder_point'], 3) >= 0) {
                continue;
            }

            $incomingBal = $entry['config']['restock_bal'] + mt_rand(0, 2);
            $baseUnit = $entry['config']['unit'];
            $incomingBaseQty = $this->convertBalToBaseUnit($item, (string) $incomingBal, $entry['config']['base_per_bal']);
            $ratioUsed = $this->resolveRatio($item, $entry['config']['base_per_bal']);

            $stock->post($actor, [
                'type' => 'receipt',
                'idempotency_key' => $this->deterministicUuid("receipt:{$dateStr}:{$code}"),
                'occurred_at' => $dateStr,
                'item_id' => $item->id,
                'quantity' => $incomingBaseQty,
                'reason' => sprintf(
                    'Bahan datang pemasok: %d Bal %s (@ %s %s/Bal = %s %s)',
                    $incomingBal,
                    $entry['config']['name'],
                    $ratioUsed,
                    $baseUnit,
                    $incomingBaseQty,
                    $baseUnit,
                ),
            ]);
        }
    }

    /**
     * Pastikan bahan inti mencukupi jika ada lonjakan produksi berturut-turut.
     *
     * @param  array<string, array{item: object, config: array{name: string, unit: string, base_per_bal: string, reorder_point: string, restock_bal: int, role: 'core'|'topping'}}>  $materials
     * @param  array<int, string>  $requiredByItemId
     */
    private function ensureSufficientForBatch(
        StockService $stock,
        User $actor,
        array $materials,
        array $requiredByItemId,
        string $dateStr,
    ): void {
        foreach ($materials as $code => $entry) {
            $item = $entry['item'];
            $needed = $requiredByItemId[$item->id] ?? null;
            if ($needed === null) {
                continue;
            }

            $available = $stock->balance((int) $item->id);
            if (bccomp($available, $needed, 3) >= 0) {
                continue;
            }

            $ratio = $this->resolveRatio($item, $entry['config']['base_per_bal']);
            $deficit = bcsub($needed, $available, 3);
            $minBalNeeded = (int) ceil((float) bcdiv($deficit, $ratio, 4));
            $extraBal = max($entry['config']['restock_bal'], $minBalNeeded + 1);
            $extraBaseQty = $this->convertBalToBaseUnit($item, (string) $extraBal, $entry['config']['base_per_bal']);

            $stock->post($actor, [
                'type' => 'receipt',
                'idempotency_key' => $this->deterministicUuid("topup:{$dateStr}:{$code}:{$available}"),
                'occurred_at' => $dateStr,
                'item_id' => $item->id,
                'quantity' => $extraBaseQty,
                'reason' => sprintf(
                    'Bahan datang tambahan: %d Bal %s (%s %s)',
                    $extraBal,
                    $entry['config']['name'],
                    $extraBaseQty,
                    $entry['config']['unit'],
                ),
            ]);
        }
    }

    /**
     * Hitung volume produksi harian (Bal): Jumat & Sabtu naik +30% s/d +45% dari baseline hari biasa.
     *
     * @param  array{int, int}  $weekdayBalRange
     */
    private function calculateDailyBal(array $weekdayBalRange, bool $isWeekendPeak): int
    {
        [$minBal, $maxBal] = $weekdayBalRange;
        $baseBal = mt_rand($minBal, $maxBal);

        if (! $isWeekendPeak) {
            return $baseBal;
        }

        $weekendMultiplier = mt_rand(132, 146) / 100;

        return (int) round($baseBal * $weekendMultiplier);
    }

    /**
     * Hitung pemakaian bahan baku inti secara presisi proporsional menggunakan BCMath (pembulatan half-up 3 desimal).
     *
     * @param  array<int, string>  $normalizedRecipeByItemId
     * @return array<int, string>
     */
    private function calculatePreciseCoreMaterials(
        array $normalizedRecipeByItemId,
        int $yieldBuah,
        int $actualOutputBuah,
    ): array {
        $consumed = [];

        foreach ($normalizedRecipeByItemId as $itemId => $recipeQty) {
            $numerator = bcmul($recipeQty, (string) $actualOutputBuah, 6);
            $rawQuota = bcdiv($numerator, (string) $yieldBuah, 6);
            $rounded = bcadd($rawQuota, '0.0005', 3);

            if (bccomp($rounded, '0.001', 3) < 0) {
                $rounded = '0.001';
            }

            $consumed[(int) $itemId] = $rounded;
        }

        return $consumed;
    }

    /**
     * Simulasi pemotongan bahan topping/isian (Cokelat Meses & Selai) secara borongan di akhir hari
     * melalui transaksi Koreksi Stok (`adjustment`), berkorelasi longgar dengan volume produksi hari itu.
     *
     * @param  array<string, array{item: object, config: array{name: string, unit: string, base_per_bal: string, reorder_point: string, restock_bal: int, role: 'core'|'topping'}}>  $materials
     */
    private function recordEndOfDayToppingUsage(
        StockService $stock,
        User $actor,
        array $materials,
        string $dateStr,
        int $rotiDailyBal,
        int $piaDailyBal,
        int $totalDailyBal,
    ): void {
        // Skala pemakaian borongan terhadap batch 1.200 buah Roti (24 Bal) dan 600 buah Pia (12 Bal).
        $toppingDrivers = [
            'BB-MSS' => ['bal' => $rotiDailyBal, 'bal_per_topping_pack' => 24.0],
            'BB-SLI' => ['bal' => $piaDailyBal, 'bal_per_topping_pack' => 14.0],
        ];

        foreach ($toppingDrivers as $code => $driver) {
            if ($driver['bal'] <= 0 || ! isset($materials[$code])) {
                continue;
            }

            $entry = $materials[$code];
            $item = $entry['item'];
            $baseUnit = $entry['config']['unit'];

            // Estimasi longgar ala dapur dengan variasi pemakaian pegawai, dibulatkan ke kelipatan 0.5 Bal.
            $noisyRatio = ($driver['bal'] / $driver['bal_per_topping_pack']) * (mt_rand(85, 120) / 100);
            $halfBalSteps = max(1, (int) round($noisyRatio * 2));
            $bulkBalUsed = number_format($halfBalSteps * 0.5, 1, '.', '');
            $deductedQty = $this->convertBalToBaseUnit($item, $bulkBalUsed, $entry['config']['base_per_bal']);

            if (bccomp($stock->balance((int) $item->id), $deductedQty, 3) < 0) {
                $restockBal = $entry['config']['restock_bal'];
                $restockQty = $this->convertBalToBaseUnit($item, (string) $restockBal, $entry['config']['base_per_bal']);
                $stock->post($actor, [
                    'type' => 'receipt',
                    'idempotency_key' => $this->deterministicUuid("topping-restock:{$dateStr}:{$code}"),
                    'occurred_at' => $dateStr,
                    'item_id' => $item->id,
                    'quantity' => $restockQty,
                    'reason' => sprintf(
                        'Bahan datang borongan: %d Bal %s (%s %s)',
                        $restockBal,
                        $entry['config']['name'],
                        $restockQty,
                        $baseUnit,
                    ),
                ]);
            }

            $humanBalLabel = str_ends_with($bulkBalUsed, '.0')
                ? substr($bulkBalUsed, 0, -2)
                : str_replace('.', ',', $bulkBalUsed);

            $stock->post($actor, [
                'type' => 'adjustment',
                'idempotency_key' => $this->deterministicUuid("topping-adj:{$dateStr}:{$code}"),
                'occurred_at' => $dateStr,
                'item_id' => $item->id,
                'quantity' => '-'.$deductedQty,
                'reason' => sprintf(
                    'Pemakaian borongan akhir hari: habis %s Bal %s (produksi harian %d Bal)',
                    $humanBalLabel,
                    $entry['config']['name'],
                    $totalDailyBal,
                ),
            ]);
        }
    }

    /**
     * Konversi nilai takaran antar satuan (`kg`, `gram`, `liter`, `ml`, `bal`, `buah`) ke satuan dasar barang dengan BCMath.
     */
    private function convertUnitWithBcMath(
        string $amount,
        string $fromUnit,
        string $toBaseUnit,
        string $basePerBal,
    ): string {
        $normalizedAmount = str_replace(',', '.', trim($amount));

        if ($fromUnit === $toBaseUnit) {
            return bcadd($normalizedAmount, '0', 3);
        }

        if ($fromUnit === 'bal') {
            return bcmul($normalizedAmount, $basePerBal, 3);
        }

        if ($fromUnit === 'kg' && $toBaseUnit === 'gram') {
            return bcmul($normalizedAmount, '1000', 3);
        }

        if ($fromUnit === 'gram' && $toBaseUnit === 'kg') {
            return bcadd(bcdiv($normalizedAmount, '1000', 6), '0.0005', 3);
        }

        if ($fromUnit === 'liter' && $toBaseUnit === 'ml') {
            return bcmul($normalizedAmount, '1000', 3);
        }

        if ($fromUnit === 'ml' && $toBaseUnit === 'liter') {
            return bcadd(bcdiv($normalizedAmount, '1000', 6), '0.0005', 3);
        }

        throw new InvalidArgumentException("Konversi satuan dari '{$fromUnit}' ke '{$toBaseUnit}' tidak didukung.");
    }

    private function convertBalToBuah(object $item, int $balQty, int $defaultBuahPerBal): int
    {
        return $balQty * max(1, $defaultBuahPerBal);
    }

    private function convertBalToBaseUnit(object $item, string $balQty, string $defaultBasePerBal): string
    {
        $ratio = $this->resolveRatio($item, $defaultBasePerBal);

        return bcmul($balQty, $ratio, 3);
    }

    private function resolveRatio(object $item, string $defaultRatio): string
    {
        if (isset($item->conversion_ratio) && is_numeric($item->conversion_ratio) && (float) $item->conversion_ratio > 0) {
            return bcadd((string) $item->conversion_ratio, '0', 3);
        }

        return $defaultRatio;
    }

    private function deterministicUuid(string $seed): string
    {
        $hex = md5('mulia-sari-historical-seeder-v2:'.$seed);

        return sprintf(
            '%s-%s-4%s-%s%s-%s',
            substr($hex, 0, 8),
            substr($hex, 8, 4),
            substr($hex, 13, 3),
            dechex(8 | (hexdec($hex[16]) & 0x3)),
            substr($hex, 17, 3),
            substr($hex, 20, 12),
        );
    }
}
