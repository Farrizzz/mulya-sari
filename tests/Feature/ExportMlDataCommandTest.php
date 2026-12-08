<?php

namespace Tests\Feature;

use Database\Seeders\HistoricalProductionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ExportMlDataCommandTest extends TestCase
{
    use RefreshDatabase;

    private string $csvPath;

    protected function setUp(): void
    {
        parent::setUp();
        $this->csvPath = storage_path('app/testing_pemakaian_tepung.csv');
        File::delete($this->csvPath);
    }

    protected function tearDown(): void
    {
        File::delete($this->csvPath);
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
}
