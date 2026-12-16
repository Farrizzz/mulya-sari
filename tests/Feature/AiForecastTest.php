<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\StockService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class AiForecastTest extends TestCase
{
    use RefreshDatabase;

    public function test_forecast_page_sends_single_batch_request_for_key_materials_and_renders_grid(): void
    {
        $this->travelTo(now()->startOfWeek()->addDays(4)->setTime(9, 0)); // Jumat -> indeks 4

        $this->seed(DatabaseSeeder::class);
        DB::table('units')->insertOrIgnore([
            ['symbol' => 'gram', 'scale' => 3],
        ]);

        $user = User::factory()->create([
            'role' => 'owner',
            'is_active' => true,
            'can_adjust' => true,
        ]);

        $kgUnitId = DB::table('units')->where('symbol', 'kg')->value('id');
        $gramUnitId = DB::table('units')->where('symbol', 'gram')->value('id');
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

        $yeastId = DB::table('items')->insertGetId([
            'code' => 'BB-RGI',
            'name' => 'Ragi',
            'type' => 'RAW_MATERIAL',
            'unit_id' => $gramUnitId,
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
            'yield_qty' => 1200,
            'created_by' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('recipe_lines')->insert([
            [
                'recipe_id' => $recipeId,
                'item_id' => $flourId,
                'quantity' => '25.000',
                'unit' => 'kg',
            ],
            [
                'recipe_id' => $recipeId,
                'item_id' => $yeastId,
                'quantity' => '500.000',
                'unit' => 'gram',
            ],
        ]);

        $stock = app(StockService::class);
        $h10 = now()->subDays(10)->toDateString();
        $h7 = now()->subDays(7)->toDateString();
        $h1 = now()->subDay()->toDateString();

        foreach ([[$flourId, '100'], [$yeastId, '2000'], [$mesesId, '20']] as [$itemId, $qty]) {
            $stock->post($user, [
                'type' => 'opening',
                'idempotency_key' => (string) Str::uuid(),
                'occurred_at' => $h10,
                'item_id' => $itemId,
                'quantity' => $qty,
                'reason' => 'Stok awal uji',
            ]);
        }

        // H-7: Tepung 37.5 kg, Ragi 750 gram
        $stock->post($user, [
            'type' => 'production',
            'idempotency_key' => (string) Str::uuid(),
            'occurred_at' => $h7,
            'recipe_id' => $recipeId,
            'batch_reference' => 'BATCH-H-7',
            'output' => '1800',
            'materials' => [$flourId => '37.5', $yeastId => '750'],
            'reason' => 'Produksi 7 hari lalu',
        ]);

        // H-1: Tepung 25 kg (sisa 37.5 kg), Ragi 500 gram (sisa 750 gram)
        $stock->post($user, [
            'type' => 'production',
            'idempotency_key' => (string) Str::uuid(),
            'occurred_at' => $h1,
            'recipe_id' => $recipeId,
            'batch_reference' => 'BATCH-H-1',
            'output' => '1200',
            'materials' => [$flourId => '25', $yeastId => '500'],
            'reason' => 'Produksi kemarin',
        ]);

        // H-1 Meses: pemakaian topping -6.5 kg + koreksi tambah +2 kg (sisa 15.5 kg, pemakaian murni = 6.5 kg)
        $stock->post($user, [
            'type' => 'adjustment',
            'idempotency_key' => (string) Str::uuid(),
            'occurred_at' => $h1,
            'item_id' => $mesesId,
            'quantity' => '-6.5',
            'reason' => 'Pemakaian meses harian',
        ]);
        $stock->post($user, [
            'type' => 'adjustment',
            'idempotency_key' => (string) Str::uuid(),
            'occurred_at' => $h1,
            'item_id' => $mesesId,
            'quantity' => '2',
            'reason' => 'Koreksi tambah stok fisik',
        ]);

        Http::fake([
            'http://127.0.0.1:8001/predict/bahan-utama' => Http::response([
                'status' => 'success',
                'hari_dalam_minggu' => 4,
                'is_weekend' => 1,
                'predictions' => [
                    'BB-TPG' => ['prediksi' => 54.25],
                    'BB-RGI' => ['prediksi' => 625.0],
                    'BB-MSS' => ['prediksi' => 8.5],
                ],
            ], 200),
        ]);

        $response = $this->actingAs($user)->get('/prediksi');

        $response->assertOk()
            ->assertSee('Hari Jumat')
            ->assertSee('Pola Ramai Akhir Pekan')
            ->assertSee('54,25')
            ->assertSee('16,75')
            ->assertSee('625')
            ->assertSee('gram')
            ->assertSee('8,50')
            ->assertSee('Cokelat Meses')
            ->assertSee('Belum terdaftar');

        Http::assertSentCount(1);
        Http::assertSent(function (ClientRequest $request): bool {
            if ($request->url() !== 'http://127.0.0.1:8001/predict/bahan-utama') {
                return false;
            }
            if ($request['hari_dalam_minggu'] !== 4) {
                return false;
            }

            $items = collect($request['items'])->keyBy('code');

            return $items->count() === 3
                && (float) $items['BB-TPG']['lag_1_hari'] === 25.0
                && (float) $items['BB-TPG']['lag_7_hari'] === 37.5
                && (float) $items['BB-RGI']['lag_1_hari'] === 500.0
                && (float) $items['BB-RGI']['lag_7_hari'] === 750.0
                && (float) $items['BB-MSS']['lag_1_hari'] === 6.5
                && (float) $items['BB-MSS']['lag_7_hari'] === 0.0;
        });
    }

    public function test_forecast_page_handles_offline_fastapi_and_still_shows_factual_stock_and_lags(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::factory()->create(['role' => 'owner', 'is_active' => true, 'can_adjust' => true]);

        $kgUnitId = DB::table('units')->where('symbol', 'kg')->value('id');
        $flourId = DB::table('items')->insertGetId([
            'code' => 'BB-TPG',
            'name' => 'Tepung terigu',
            'type' => 'RAW_MATERIAL',
            'unit_id' => $kgUnitId,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        app(StockService::class)->post($user, [
            'type' => 'opening',
            'idempotency_key' => (string) Str::uuid(),
            'occurred_at' => now()->subDays(2)->toDateString(),
            'item_id' => $flourId,
            'quantity' => '80',
            'reason' => 'Stok awal tepung',
        ]);

        Http::fake([
            'http://127.0.0.1:8001/predict/bahan-utama' => Http::response(['error' => 'Unavailable'], 503),
        ]);

        $this->actingAs($user)
            ->get('/prediksi')
            ->assertOk()
            ->assertSee('Prediksi AI belum dapat ditampilkan saat ini')
            ->assertSee('80,00');

        Http::assertSentCount(1);
    }

    public function test_forecast_page_handles_partial_null_model_predictions_gracefully(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::factory()->create(['role' => 'owner', 'is_active' => true]);

        $kgUnitId = DB::table('units')->where('symbol', 'kg')->value('id');
        foreach ([['BB-TPG', 'Tepung terigu'], ['BB-MSS', 'Cokelat Meses']] as [$code, $name]) {
            DB::table('items')->insert([
                'code' => $code,
                'name' => $name,
                'type' => 'RAW_MATERIAL',
                'unit_id' => $kgUnitId,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        Http::fake([
            'http://127.0.0.1:8001/predict/bahan-utama' => Http::response([
                'status' => 'success',
                'hari_dalam_minggu' => 1,
                'is_weekend' => 0,
                'predictions' => [
                    'BB-TPG' => ['prediksi' => 48.0],
                    'BB-MSS' => null,
                ],
            ], 200),
        ]);

        $this->actingAs($user)
            ->get('/prediksi')
            ->assertOk()
            ->assertSee('48,00')
            ->assertSee('Model belum dilatih');
    }
}
