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

    public function test_forecast_page_sends_historical_lags_to_fastapi_and_displays_ai_prediction(): void
    {
        $this->travelTo(now()->startOfWeek()->addDays(4)->setTime(9, 0)); // Jumat -> dayOfWeekIso = 5 -> 5 - 1 = 4

        $this->seed(DatabaseSeeder::class);
        $user = User::factory()->create([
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
            'recipe_id' => $recipeId,
            'item_id' => $flourId,
            'quantity' => '25.000',
            'unit' => 'kg',
        ]);

        $stock = app(StockService::class);

        // Stok awal 200 kg pada H-10
        $stock->post($user, [
            'type' => 'opening',
            'idempotency_key' => (string) Str::uuid(),
            'occurred_at' => now()->subDays(10)->toDateString(),
            'item_id' => $flourId,
            'quantity' => '200',
            'reason' => 'Stok awal tepung',
        ]);

        // Pemakaian H-7 = 37.5 kg
        $stock->post($user, [
            'type' => 'production',
            'idempotency_key' => (string) Str::uuid(),
            'occurred_at' => now()->subDays(7)->toDateString(),
            'recipe_id' => $recipeId,
            'batch_reference' => 'BATCH-H-7',
            'output' => '1800',
            'materials' => [$flourId => '37.5'],
            'reason' => 'Produksi 7 hari lalu',
        ]);

        // Pemakaian H-1 = 25 kg
        $stock->post($user, [
            'type' => 'production',
            'idempotency_key' => (string) Str::uuid(),
            'occurred_at' => now()->subDay()->toDateString(),
            'recipe_id' => $recipeId,
            'batch_reference' => 'BATCH-H-1',
            'output' => '1200',
            'materials' => [$flourId => '25'],
            'reason' => 'Produksi kemarin',
        ]);

        Http::fake([
            'http://127.0.0.1:8000/predict/tepung' => Http::response([
                'status' => 'success',
                'prediksi_kg' => 42.75,
                'pesan' => 'Prediksi kebutuhan tepung: 42.75 kg',
            ], 200),
        ]);

        $response = $this->actingAs($user)->get('/prediksi');

        $response->assertOk()
            ->assertSee('Berdasarkan analisis AI, kebutuhan Tepung Terigu hari ini diprediksi sekitar:')
            ->assertSee('42,75')
            ->assertSee('kg');

        Http::assertSent(function (ClientRequest $request): bool {
            return $request->url() === 'http://127.0.0.1:8000/predict/tepung'
                && $request['hari_dalam_minggu'] === 4
                && (float) $request['lag_1_hari'] === 25.0
                && (float) $request['lag_7_hari'] === 37.5;
        });
    }

    public function test_forecast_page_defaults_missing_lags_to_zero_and_handles_offline_api_gracefully(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::factory()->create(['role' => 'owner', 'is_active' => true]);

        $kgUnitId = DB::table('units')->where('symbol', 'kg')->value('id');
        DB::table('items')->insert([
            'code' => 'BB-TPG',
            'name' => 'Tepung terigu',
            'type' => 'RAW_MATERIAL',
            'unit_id' => $kgUnitId,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Http::fake([
            'http://127.0.0.1:8000/predict/tepung' => Http::response(['error' => 'Unavailable'], 503),
        ]);

        $this->actingAs($user)
            ->get('/prediksi')
            ->assertOk()
            ->assertSee('Prediksi Stok');

        Http::assertSent(function (ClientRequest $request): bool {
            return (float) $request['lag_1_hari'] === 0.0
                && (float) $request['lag_7_hari'] === 0.0;
        });
    }
}
