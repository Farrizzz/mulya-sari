<?php

namespace Tests\Feature;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Database\Seeders\HistoricalProductionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class HistoricalProductionSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_historical_production_seeder_generates_real_roti_dasar_recipe_units_and_weekend_trend(): void
    {
        $this->seed(HistoricalProductionSeeder::class);

        // 1. Pastikan seluruh 12 bahan inti + 2 bahan topping terdaftar dengan satuan dasar yang tepat.
        $expectedMaterials = [
            'BB-TPG' => ['name' => 'Tepung terigu', 'unit' => 'kg'],
            'BB-GLA' => ['name' => 'Gula', 'unit' => 'kg'],
            'BB-MNT' => ['name' => 'Mentega', 'unit' => 'kg'],
            'BB-SP' => ['name' => 'SP', 'unit' => 'gram'],
            'BB-GRM' => ['name' => 'Garam', 'unit' => 'gram'],
            'BB-RGI' => ['name' => 'Ragi', 'unit' => 'gram'],
            'BB-BKR' => ['name' => 'Bakerine', 'unit' => 'gram'],
            'BB-AIR' => ['name' => 'Air', 'unit' => 'liter'],
            'BB-SSU' => ['name' => 'Susu bubuk', 'unit' => 'gram'],
            'BB-KD1' => ['name' => 'Kalsium D1', 'unit' => 'gram'],
            'BB-KD2' => ['name' => 'Kalsium D2', 'unit' => 'gram'],
            'BB-KD3' => ['name' => 'Kalsium D3', 'unit' => 'gram'],
            'BB-MSS' => ['name' => 'Cokelat Meses', 'unit' => 'kg'],
            'BB-SLI' => ['name' => 'Selai & Isian Kacang Hijau', 'unit' => 'kg'],
        ];

        foreach ($expectedMaterials as $code => $meta) {
            $row = DB::table('items')
                ->join('units', 'units.id', '=', 'items.unit_id')
                ->where('items.code', $code)
                ->first(['items.id', 'items.name', 'units.symbol']);

            $this->assertNotNull($row, "Bahan {$code} belum terdaftar.");
            $this->assertSame($meta['name'], $row->name);
            $this->assertSame($meta['unit'], $row->symbol);
        }

        // 2. Pastikan resep Roti Dasar memiliki yield 1.200 buah & 12 bahan presisi, serta Pia Kacang Hijau 600 buah.
        $rotiProduct = DB::table('items')->where('code', 'ROTI-001')->first();
        $this->assertNotNull($rotiProduct);
        $this->assertSame('Roti Dasar', $rotiProduct->name);

        $rotiRecipe = DB::table('recipes')
            ->where('product_id', $rotiProduct->id)
            ->where('yield_qty', 1200)
            ->first();
        $this->assertNotNull($rotiRecipe);
        $this->assertSame(12, DB::table('recipe_lines')->where('recipe_id', $rotiRecipe->id)->count());

        $piaProduct = DB::table('items')->where('code', 'PIA-001')->first();
        $piaRecipe = DB::table('recipes')
            ->where('product_id', $piaProduct->id)
            ->where('yield_qty', 600)
            ->first();
        $this->assertNotNull($piaRecipe);
        $this->assertSame(4, DB::table('recipe_lines')->where('recipe_id', $piaRecipe->id)->count());

        // 3. 90 hari x 2 produk (ROTI-001 & PIA-001) = 180 batch produksi.
        $this->assertDatabaseCount('production_batches', 180);

        // Bahan inti (kg, gram, liter) dipotong via PRODUCTION_CONSUMPTION; topping hanya via ADJUSTMENT akhir hari.
        $flourId = DB::table('items')->where('code', 'BB-TPG')->value('id');
        $yeastId = DB::table('items')->where('code', 'BB-RGI')->value('id');
        $calciumD1Id = DB::table('items')->where('code', 'BB-KD1')->value('id');
        $waterId = DB::table('items')->where('code', 'BB-AIR')->value('id');
        $mesesId = DB::table('items')->where('code', 'BB-MSS')->value('id');

        foreach ([$flourId, $yeastId, $calciumD1Id, $waterId] as $coreId) {
            $this->assertTrue(
                DB::table('stock_movements')->where('item_id', $coreId)->where('type', 'PRODUCTION_CONSUMPTION')->exists(),
            );
        }
        $this->assertFalse(
            DB::table('stock_movements')->where('item_id', $mesesId)->where('type', 'PRODUCTION_CONSUMPTION')->exists(),
        );
        $this->assertTrue(
            DB::table('stock_movements')->where('item_id', $mesesId)->where('type', 'ADJUSTMENT')->exists(),
        );

        // 4. Verifikasi tren ML: rata-rata output Jumat & Sabtu naik signifikan (>= 30%) dibanding hari biasa.
        $dailyTotals = DB::table('production_batches as b')
            ->join('stock_transactions as t', 't.id', '=', 'b.transaction_id')
            ->groupBy('t.occurred_at')
            ->selectRaw('t.occurred_at, SUM(b.actual_output) as total_buah')
            ->get();

        $this->assertCount(90, $dailyTotals);

        $weekendOutputs = [];
        $weekdayOutputs = [];
        foreach ($dailyTotals as $row) {
            $dayOfWeek = CarbonImmutable::parse($row->occurred_at)->dayOfWeek;
            if (in_array($dayOfWeek, [CarbonInterface::FRIDAY, CarbonInterface::SATURDAY], true)) {
                $weekendOutputs[] = (int) $row->total_buah;
            } else {
                $weekdayOutputs[] = (int) $row->total_buah;
            }
        }

        $weekendAvg = array_sum($weekendOutputs) / count($weekendOutputs);
        $weekdayAvg = array_sum($weekdayOutputs) / count($weekdayOutputs);
        $liftRatio = ($weekendAvg - $weekdayAvg) / $weekdayAvg;

        $this->assertGreaterThanOrEqual(0.30, $liftRatio);
        $this->assertLessThanOrEqual(0.50, $liftRatio);

        // 5. Pastikan kemasan & harga asli buku owner tersimpan rapi tanpa mengganggu 180 batch simulasi ML.
        $tpg = DB::table('items')->where('code', 'BB-TPG')->first();
        $gla = DB::table('items')->where('code', 'BB-GLA')->first();
        $rgi = DB::table('items')->where('code', 'BB-RGI')->first();
        $roti = DB::table('items')->where('code', 'ROTI-001')->first();

        $this->assertSame('Bal', $tpg->pack_unit);
        $this->assertEqualsWithDelta(25.0, (float) $tpg->conversion_ratio, 0.001);
        $this->assertEqualsWithDelta(240000.0, (float) $tpg->unit_price, 0.01);

        $this->assertSame('Sak', $gla->pack_unit);
        $this->assertEqualsWithDelta(50.0, (float) $gla->conversion_ratio, 0.001);
        $this->assertEqualsWithDelta(895000.0, (float) $gla->unit_price, 0.01);

        $this->assertSame('Dus', $rgi->pack_unit);
        $this->assertEqualsWithDelta(10000.0, (float) $rgi->conversion_ratio, 0.001);
        $this->assertEqualsWithDelta(740000.0, (float) $rgi->unit_price, 0.01);

        $this->assertSame('Bal', $roti->pack_unit);
        $this->assertEqualsWithDelta(20.0, (float) $roti->conversion_ratio, 0.001);

        // 6. Aman dijalankan berulang (idempotent) dan seluruh saldo akhir >= 0.
        $this->seed(HistoricalProductionSeeder::class);
        $this->assertDatabaseCount('production_batches', 180);
        $this->assertSame(0, DB::table('stock_movements')->where('balance_after', '<', 0)->count());
    }
}
