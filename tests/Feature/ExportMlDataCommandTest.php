<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\StockService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\HistoricalProductionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\TestCase;

class ExportMlDataCommandTest extends TestCase
{
    use RefreshDatabase;

    private string $csvPath;

    private string $multiCsvPath;

    protected function setUp(): void
    {
        parent::setUp();
        $this->csvPath = storage_path('app/testing_pemakaian_tepung.csv');
        $this->multiCsvPath = storage_path('app/testing_pemakaian_bahan_utama.csv');
        File::delete([$this->csvPath, $this->multiCsvPath]);
    }

    protected function tearDown(): void
    {
        File::delete([$this->csvPath, $this->multiCsvPath]);
        parent::tearDown();
    }

    public function test_export_ml_data_fails_gracefully_when_flour_item_missing(): void
    {
        $this->artisan('export:ml-data', ['--output' => $this->csvPath])
            ->assertFailed();

        $this->assertFileDoesNotExist($this->csvPath);
    }

    public function test_export_ml_data_generates_two_column_daily_flour_usage_csv(): void
    {
        $this->seed(HistoricalProductionSeeder::class);

        $this->artisan('export:ml-data', ['--output' => $this->csvPath])
            ->assertSuccessful();

        $this->assertFileExists($this->csvPath);

        $rows = array_map('str_getcsv', file($this->csvPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES));

        // Baris pertama wajib header 2 kolom: tanggal, total_terpakai + 90 baris harian.
        $this->assertCount(91, $rows);
        $this->assertSame(['tanggal', 'total_terpakai'], $rows[0]);

        $flourId = DB::table('items')->where('code', 'BB-TPG')->value('id');
        $firstDataRow = $rows[1];
        $lastDataRow = $rows[90];

        $this->assertCount(2, $firstDataRow);
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}$/', $firstDataRow[0]);
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}$/', $lastDataRow[0]);
        $this->assertTrue($firstDataRow[0] < $lastDataRow[0], 'Tanggal harus terurut naik secara kronologis.');

        // Pastikan total_terpakai bernilai positif dan akurat sesuai jumlah pemakaian Buku 2 pada tanggal tersebut.
        $expectedFirstDayKg = (float) DB::table('stock_movements as sm')
            ->join('stock_transactions as st', 'st.id', '=', 'sm.transaction_id')
            ->where('sm.item_id', $flourId)
            ->where('sm.type', 'PRODUCTION_CONSUMPTION')
            ->where('sm.status', 'POSTED')
            ->where('st.occurred_at', $firstDataRow[0])
            ->selectRaw('SUM(-sm.quantity_delta) as total_kg')
            ->value('total_kg');

        $this->assertGreaterThan(0.0, (float) $firstDataRow[1]);
        $this->assertEqualsWithDelta($expectedFirstDayKg, (float) $firstDataRow[1], 0.001);
    }

    public function test_export_ml_data_generates_six_key_materials_csv_with_topping_negative_adjustments(): void
    {
        $this->seed(HistoricalProductionSeeder::class);

        $this->artisan('export:ml-data', [
            '--output' => $this->csvPath,
            '--multi-output' => $this->multiCsvPath,
        ])->assertSuccessful();

        $this->assertFileExists($this->multiCsvPath);

        $rows = array_map('str_getcsv', file($this->multiCsvPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES));

        $this->assertSame(['kode_barang', 'nama_barang', 'satuan', 'tanggal', 'total_terpakai'], $rows[0]);
        $this->assertCount(1 + (6 * 90), $rows);

        $dataRows = array_slice($rows, 1);
        $byCode = [];
        foreach ($dataRows as $row) {
            $byCode[$row[0]][] = $row;
        }

        $expectedCodes = ['BB-TPG', 'BB-GLA', 'BB-MNT', 'BB-RGI', 'BB-MSS', 'BB-SLI'];
        $this->assertSame($expectedCodes, array_keys($byCode));

        foreach ($expectedCodes as $code) {
            $this->assertCount(90, $byCode[$code]);
        }

        $this->assertSame('gram', $byCode['BB-RGI'][0][2]);
        $this->assertSame('kg', $byCode['BB-MSS'][0][2]);

        $mesesId = DB::table('items')->where('code', 'BB-MSS')->value('id');
        $firstMesesRow = $byCode['BB-MSS'][0];
        $expectedMesesKg = (float) DB::table('stock_movements as sm')
            ->join('stock_transactions as st', 'st.id', '=', 'sm.transaction_id')
            ->where('sm.item_id', $mesesId)
            ->where('sm.type', 'ADJUSTMENT')
            ->where('sm.quantity_delta', '<', 0)
            ->where('sm.status', 'POSTED')
            ->where('st.occurred_at', $firstMesesRow[3])
            ->selectRaw('SUM(-sm.quantity_delta) as total_kg')
            ->value('total_kg');

        $this->assertGreaterThan(0.0, (float) $firstMesesRow[4]);
        $this->assertEqualsWithDelta($expectedMesesKg, (float) $firstMesesRow[4], 0.001);
    }

    public function test_export_ml_data_fills_zero_for_days_without_usage_and_ignores_positive_adjustments(): void
    {
        $this->seed(DatabaseSeeder::class);
        $owner = User::factory()->create([
            'role' => 'owner',
            'is_active' => true,
            'can_adjust' => true,
        ]);

        $kgUnitId = DB::table('units')->where('symbol', 'kg')->value('id');
        $buahUnitId = DB::table('units')->where('symbol', 'buah')->value('id');

        $flourId = DB::table('items')->insertGetId([
            'code' => 'BB-TPG',
            'name' => 'Tepung terigu',
            'type' => 'RAW_MATERIAL',
            'unit_id' => $kgUnitId,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $mesesId = DB::table('items')->insertGetId([
            'code' => 'BB-MSS',
            'name' => 'Cokelat Meses',
            'type' => 'RAW_MATERIAL',
            'unit_id' => $kgUnitId,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $breadId = DB::table('items')->insertGetId([
            'code' => 'ROTI-001',
            'name' => 'Roti Dasar',
            'type' => 'BREAD',
            'unit_id' => $buahUnitId,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $recipeId = DB::table('recipes')->insertGetId([
            'product_id' => $breadId,
            'version' => 1,
            'yield_qty' => 100,
            'created_by' => $owner->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('recipe_lines')->insert([
            'recipe_id' => $recipeId,
            'item_id' => $flourId,
            'quantity' => '10.000',
            'unit' => 'kg',
        ]);

        $stock = app(StockService::class);
        $h5 = now()->subDays(5)->toDateString();
        $h3 = now()->subDays(3)->toDateString();
        $h2 = now()->subDays(2)->toDateString();
        $h1 = now()->subDay()->toDateString();

        foreach ([$flourId, $mesesId] as $itemId) {
            $stock->post($owner, [
                'type' => 'opening',
                'idempotency_key' => (string) Str::uuid(),
                'occurred_at' => $h5,
                'item_id' => $itemId,
                'quantity' => '100',
                'reason' => 'Stok awal uji',
            ]);
        }

        $stock->post($owner, [
            'type' => 'production',
            'idempotency_key' => (string) Str::uuid(),
            'occurred_at' => $h3,
            'recipe_id' => $recipeId,
            'batch_reference' => 'UJI-H3',
            'output' => '100',
            'materials' => [$flourId => '10'],
            'reason' => 'Produksi H-3',
        ]);

        // H-2: tidak ada produksi tepung, tetapi ada pemakaian meses -4 kg dan koreksi tambah +2 kg
        $stock->post($owner, [
            'type' => 'adjustment',
            'idempotency_key' => (string) Str::uuid(),
            'occurred_at' => $h2,
            'item_id' => $mesesId,
            'quantity' => '-4',
            'reason' => 'Pemakaian meses borongan',
        ]);
        $stock->post($owner, [
            'type' => 'adjustment',
            'idempotency_key' => (string) Str::uuid(),
            'occurred_at' => $h2,
            'item_id' => $mesesId,
            'quantity' => '2',
            'reason' => 'Temuan stok fisik tambahan',
        ]);

        $stock->post($owner, [
            'type' => 'production',
            'idempotency_key' => (string) Str::uuid(),
            'occurred_at' => $h1,
            'recipe_id' => $recipeId,
            'batch_reference' => 'UJI-H1',
            'output' => '150',
            'materials' => [$flourId => '15'],
            'reason' => 'Produksi H-1',
        ]);

        $this->artisan('export:ml-data', [
            '--output' => $this->csvPath,
            '--multi-output' => $this->multiCsvPath,
        ])->assertSuccessful();

        $rows = array_map('str_getcsv', file($this->multiCsvPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES));
        $indexed = [];
        foreach (array_slice($rows, 1) as $row) {
            $indexed[$row[0]][$row[3]] = $row[4];
        }

        $this->assertSame(['10', '0', '15'], [$indexed['BB-TPG'][$h3], $indexed['BB-TPG'][$h2], $indexed['BB-TPG'][$h1]]);
        $this->assertSame(['0', '4', '0'], [$indexed['BB-MSS'][$h3], $indexed['BB-MSS'][$h2], $indexed['BB-MSS'][$h1]]);
    }
}
