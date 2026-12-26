<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\StockService;
use Database\Seeders\InventoryTestSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class DailyProductionAutofillTest extends TestCase
{
    use RefreshDatabase;

    private StockService $stock;

    private int $flourId;

    private int $waterId;

    private int $breadId;

    private int $recipeId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(InventoryTestSeeder::class);
        $this->stock = app(StockService::class);
        $this->flourId = (int) DB::table('items')->where('code', 'DEMO-TPG')->value('id');
        $this->breadId = (int) DB::table('items')->where('code', 'DEMO-RTI')->value('id');

        $literUnitId = (int) DB::table('units')->where('symbol', 'liter')->value('id');
        $this->waterId = (int) DB::table('items')->insertGetId([
            'code' => 'DEMO-AIR',
            'name' => 'Air Bersih',
            'type' => 'RAW_MATERIAL',
            'unit_id' => $literUnitId,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->stock->post($this->owner(), [
            'type' => 'opening',
            'occurred_at' => now()->toDateString(),
            'reason' => 'Saldo awal air',
            'idempotency_key' => (string) Str::uuid(),
            'item_id' => $this->waterId,
            'quantity' => '15',
        ]);

        // Buat resep v2: hasil acuan 100 buah (5 Bal @ 20 buah), Tepung 500 gram (= 0,5 kg), Air 2.000 ml (= 2 liter).
        $this->actingAs($this->owner())->post('/resep', [
            'product_id' => $this->breadId,
            'yield_qty' => 100,
            'materials' => [
                $this->flourId => ['quantity' => '500', 'unit' => 'gram'],
                $this->waterId => ['quantity' => '2000', 'unit' => 'ml'],
            ],
        ])->assertSessionHasNoErrors();

        $this->recipeId = (int) DB::table('recipes')->max('id');
    }

    private function owner(): User
    {
        return User::where('email', 'pemilik@demo.test')->firstOrFail();
    }

    public function test_daily_production_form_renders_recipe_autofill_metadata_and_reference_labels(): void
    {
        $response = $this->actingAs($this->owner())
            ->get('/transaksi/production?recipe_id='.$this->recipeId);

        $response->assertOk()
            ->assertSee('data-yield-qty="100"', false)
            ->assertSee('data-buah-per-bal="20"', false)
            ->assertSee('data-base-qty="0.500"', false)
            ->assertSee('data-base-qty="2.000"', false)
            ->assertSee('Isi ulang sesuai resep')
            ->assertSee('500 gram');
    }

    public function test_preview_autofills_blank_or_omitted_materials_proportionally_from_output_bal_with_unit_conversion(): void
    {
        $this->actingAs($this->owner());

        // 3 Bal = 60 buah = 0,6x dari hasil acuan 100 buah -> Tepung = 0,300 kg, Air = 1,200 liter.
        $previewResponse = $this->post('/periksa', [
            'type' => 'production',
            'idempotency_key' => (string) Str::uuid(),
            'dispatch_idempotency_key' => (string) Str::uuid(),
            'occurred_at' => now()->toDateString(),
            'recipe_id' => $this->recipeId,
            'batch_reference' => 'BATCH-AUTO-001',
            'output_bal' => 3,
            'materials' => [
                $this->flourId => '',
                $this->waterId => '',
            ],
            'reason' => 'Produksi harian auto-fill',
        ]);

        $previewResponse->assertOk();
        $token = $previewResponse->viewData('token');

        $this->post('/konfirmasi', ['confirmation' => $token])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        // Saldo awal Tepung 20.000 - 0.300 = 19.700; Air 15.000 - 1.200 = 13.800; Roti 10.000 + 60.000 = 70.000.
        $this->assertSame('19.700', $this->stock->balance($this->flourId));
        $this->assertSame('13.800', $this->stock->balance($this->waterId));
        $this->assertSame('70.000', $this->stock->balance($this->breadId));
    }

    public function test_preview_respects_manual_material_override_when_provided_alongside_output_bal(): void
    {
        $this->actingAs($this->owner());

        // 3 Bal = 60 buah, tapi Tepung dikoreksi manual oleh Ibu menjadi 0,45 kg, sedangkan Air dibiarkan otomatis (1,2 liter).
        $previewResponse = $this->post('/periksa', [
            'type' => 'production',
            'idempotency_key' => (string) Str::uuid(),
            'occurred_at' => now()->toDateString(),
            'recipe_id' => $this->recipeId,
            'batch_reference' => 'BATCH-MANUAL-001',
            'output_bal' => 3,
            'materials' => [
                $this->flourId => '0,45',
                $this->waterId => '',
            ],
            'reason' => 'Produksi dengan penyesuaian tepung sedikit',
        ]);

        $previewResponse->assertOk();
        $this->post('/konfirmasi', ['confirmation' => $previewResponse->viewData('token')])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->assertSame('19.550', $this->stock->balance($this->flourId));
        $this->assertSame('13.800', $this->stock->balance($this->waterId));
    }

    public function test_autofill_rounds_repeating_fractions_and_clamps_tiny_quantities_to_minimum_positive_scale(): void
    {
        $this->actingAs($this->owner());

        // Resep v3: yield 1200 buah, Tepung 1 gram (= 0.001 kg). Untuk 1 Bal (20 buah), 20/1200 * 0.001 = 0.000016 kg -> dijaga minimal 0.001 kg.
        $this->post('/resep', [
            'product_id' => $this->breadId,
            'yield_qty' => 1200,
            'materials' => [
                $this->flourId => ['quantity' => '1', 'unit' => 'gram'],
                $this->waterId => ['quantity' => '1', 'unit' => 'liter'],
            ],
        ])->assertSessionHasNoErrors();

        $tinyRecipeId = (int) DB::table('recipes')->max('id');

        $previewResponse = $this->post('/periksa', [
            'type' => 'production',
            'idempotency_key' => (string) Str::uuid(),
            'occurred_at' => now()->toDateString(),
            'recipe_id' => $tinyRecipeId,
            'batch_reference' => 'BATCH-TINY-001',
            'output_bal' => 1,
            'reason' => 'Uji pembulatan pecahan kecil',
        ]);

        $previewResponse->assertOk();
        $this->post('/konfirmasi', ['confirmation' => $previewResponse->viewData('token')])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        // Tepung terpotong minimal 0.001 kg; Air = 20/1200 * 1 = 0.016666... -> 0.017 liter.
        $this->assertSame('19.999', $this->stock->balance($this->flourId));
        $this->assertSame('14.983', $this->stock->balance($this->waterId));
    }

    public function test_plan_normalizes_recipe_line_sub_units_to_item_base_unit(): void
    {
        // Resep v2 memakai 500 gram Tepung (satuan stok kg) & 2000 ml Air (satuan stok liter) untuk 100 buah.
        // Rencana 200 buah (2x) harus membutuhkan 1.000 kg Tepung & 4.000 liter Air (bukan 1000 kg / 4000 liter).
        $plan = $this->stock->plan($this->owner(), $this->recipeId, 200);
        $linesById = collect($plan['lines'])->keyBy(fn (array $line): int => (int) $line['item']->id);

        $this->assertSame('1.000', $linesById[$this->flourId]['need']);
        $this->assertSame('4.000', $linesById[$this->waterId]['need']);
    }
}
