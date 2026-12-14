<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\StockService;
use Database\Seeders\InventoryTestSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class InventoryTest extends TestCase
{
    use RefreshDatabase;

    private StockService $stock;

    private int $flour;

    private int $bread;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(InventoryTestSeeder::class);
        $this->stock = app(StockService::class);
        $this->flour = DB::table('items')->where('code', 'DEMO-TPG')->value('id');
        $this->bread = DB::table('items')->where('code', 'DEMO-RTI')->value('id');
    }

    private function owner(): User
    {
        return User::where('email', 'pemilik@demo.test')->firstOrFail();
    }

    private function data(string $type, array $extra = []): array
    {
        return ['type' => $type, 'occurred_at' => now()->toDateString(), 'reason' => 'Skenario DEMO', 'idempotency_key' => (string) Str::uuid(), ...$extra];
    }

    private function production(): array
    {
        return $this->data('production', ['recipe_id' => DB::table('recipes')->value('id'), 'batch_reference' => 'DEMO-BATCH-001', 'materials' => [$this->flour => '9,5'], 'output' => '190']);
    }

    public function test_login_logout_inactive_and_single_owner_only(): void
    {
        $this->get('/')->assertRedirect('/masuk');
        $this->post('/masuk', ['email' => 'pemilik@demo.test', 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->post('/masuk', ['email' => 'pemilik@demo.test', 'password' => 'DemoMulia2026!'])->assertRedirect('/');
        $this->get('/')->assertOk()->assertSee('Tepung DEMO');
        foreach (['opening', 'receipt', 'production', 'dispatch', 'adjustment'] as $type) {
            $this->get('/transaksi/'.$type)->assertOk();
        }
        $this->get('/keuangan')->assertOk();
        $this->post('/keluar')->assertRedirect('/masuk');
        $this->assertGuest();

        $staff = User::factory()->create([
            'email' => 'petugas@demo.test',
            'password' => 'DemoMulia2026!',
            'role' => 'operator',
            'is_active' => true,
            'can_adjust' => true,
        ]);
        $this->post('/masuk', ['email' => $staff->email, 'password' => 'DemoMulia2026!'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $secondOwner = User::factory()->create([
            'email' => 'pemilik2@demo.test',
            'password' => 'DemoMulia2026!',
            'role' => 'owner',
            'is_active' => true,
            'can_adjust' => true,
        ]);
        $this->post('/masuk', ['email' => $secondOwner->email, 'password' => 'DemoMulia2026!'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $user = $this->owner();
        $user->is_active = false;
        $user->save();
        $this->post('/masuk', ['email' => $user->email, 'password' => 'DemoMulia2026!'])->assertSessionHasErrors('email');
    }

    public function test_unique_code_immutable_unit_and_inactive_history(): void
    {
        $this->actingAs($this->owner());
        $flour = DB::table('items')->find($this->flour);
        $data = ['code' => 'DEMO-TPG', 'name' => 'Tepung DEMO', 'type' => 'RAW_MATERIAL', 'unit_id' => $flour->unit_id, 'is_active' => 1];
        $this->post('/barang', $data)->assertSessionHasErrors('code');
        $this->post('/barang', [...$data, 'id' => $flour->id, 'unit_id' => DB::table('units')->where('symbol', 'liter')->value('id')])->assertSessionHasErrors('unit_id');
        $this->post('/barang', [...$data, 'id' => $flour->id, 'is_active' => 0])->assertRedirect('/barang');
        $this->get('/riwayat')->assertOk()->assertSee('Tepung DEMO');
        $this->post('/periksa', $this->data('receipt', ['item_id' => $this->flour, 'quantity' => '1']))->assertSessionHasErrors('item_id');
    }

    public function test_recipe_version_and_invalid_yield(): void
    {
        $this->actingAs($this->owner());
        $data = ['product_id' => $this->bread, 'yield_qty' => 0, 'materials' => [$this->flour => '5']];
        $this->post('/resep', $data)->assertSessionHasErrors('yield_qty');
        $this->post('/resep', [...$data, 'yield_qty' => 100])->assertRedirect();
        $this->assertDatabaseHas('recipes', ['product_id' => $this->bread, 'version' => 2]);
        $this->assertDatabaseCount('recipe_lines', 2);
        $this->get('/resep')->assertOk()->assertSee('Versi 2');
    }

    public function test_opening_not_repeated_and_seed_is_safe_to_repeat(): void
    {
        $this->seed(InventoryTestSeeder::class);
        $this->assertDatabaseCount('stock_movements', 2);
        $this->assertDatabaseCount('users', 1);
        $this->actingAs($this->owner())->post('/periksa', $this->data('opening', ['item_id' => $this->flour, 'quantity' => '2']))->assertSessionHasErrors('item_id');
        $this->assertDatabaseCount('stock_movements', 2);
    }

    public function test_all_authorized_pages_render(): void
    {
        $this->get('/masuk')->assertOk();
        $first = DB::table('stock_transactions')->min('id');
        $this->actingAs($this->owner());
        foreach (['/', '/barang', '/resep', '/transaksi/opening', '/transaksi/receipt', '/transaksi/dispatch', '/transaksi/production', '/transaksi/adjustment', '/rencana', '/prediksi', '/riwayat', '/catatan/'.$first, '/keuangan', '/keuangan/tambah'] as $page) {
            $this->get($page)->assertOk();
        }
    }

    public function test_csrf_is_enforced(): void
    {
        $this->app['env'] = 'local';
        $this->post('/masuk', ['email' => 'pemilik@demo.test', 'password' => 'DemoMulia2026!'])->assertStatus(419);
    }

    public function test_manual_scenario_and_ledger_reconciliation(): void
    {
        $owner = $this->owner();
        $plan = $this->stock->plan($owner, DB::table('recipes')->value('id'), 200);
        $this->assertSame('10.000', $plan['lines'][0]['need']);
        $this->assertSame('0.000', $plan['lines'][0]['short']);
        $this->assertSame('20.000', $this->stock->balance($this->flour));
        $this->assertDatabaseCount('stock_movements', 2);
        $this->stock->post($owner, $this->data('receipt', ['item_id' => $this->flour, 'quantity' => '5']));
        $this->assertSame('25.000', $this->stock->balance($this->flour));
        $this->stock->post($owner, $this->production());
        $this->assertSame('15.500', $this->stock->balance($this->flour));
        $this->assertSame('200.000', $this->stock->balance($this->bread));
        $tx = $this->stock->post($owner, $this->data('dispatch', ['item_id' => $this->bread, 'quantity' => '180']));
        $this->assertSame('20.000', $this->stock->balance($this->bread));
        try {
            $this->stock->post($owner, $this->data('dispatch', ['item_id' => $this->bread, 'quantity' => '21']));
            $this->fail('Overdraw accepted');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('quantity', $e->errors());
        }
        $this->assertSame('20.000', $this->stock->balance($this->bread));
        $adjust = $this->stock->post($owner, $this->data('adjustment', ['item_id' => $this->bread, 'quantity' => '-2', 'reason' => 'Pemeriksaan fisik DEMO', 'original_id' => $tx->id]));
        $this->assertSame('18.000', $this->stock->balance($this->bread));
        $this->assertSame($tx->id, $adjust->original_id);
        $this->actingAs($owner)->get('/riwayat')->assertOk()->assertSee('Pemeriksaan fisik DEMO');
        foreach ($this->stock->items() as $item) {
            $this->assertSame($this->stock->balance($item->id), bcadd((string) DB::table('stock_movements')->where('item_id', $item->id)->where('status', 'POSTED')->sum('quantity_delta'), '0', 3));
        }
        $this->assertDatabaseCount('stock_movements', 7);
    }

    public function test_forecast_uses_recipe_for_a_new_version_until_it_has_its_own_batches(): void
    {
        $owner = $this->owner();
        $recipeId = DB::table('recipes')->value('id');
        $this->stock->post($owner, $this->production());
        $this->actingAs($owner)->post('/resep', [
            'product_id' => $this->bread, 'yield_qty' => 80, 'materials' => [$this->flour => '3'],
        ])->assertSessionHasNoErrors();
        $newRecipe = DB::table('recipes')->where('id', '<>', $recipeId)->value('id');

        $response = $this->actingAs($owner)->get('/prediksi?recipe_id='.$newRecipe)
            ->assertOk()->assertSee('Estimasi awal memakai takaran resep');
        $forecast = $response->viewData('result');
        $this->assertSame(0, $forecast['batch_count']);
        $this->assertSame('80', $forecast['quantity']);
        $this->assertSame('3.000', $forecast['lines'][0]['need']);
        $this->assertSame('7.500', $forecast['lines'][0]['remaining']);
        $this->assertSame('0.000', $forecast['lines'][0]['short']);
    }

    public function test_forecast_weights_actual_consumption_and_uses_five_most_recent_batch_dates(): void
    {
        $owner = $this->owner();
        foreach ([[20, 6], [10, 1], [10, 1], [10, 1], [10, 1], [1000, 2]] as $index => [$output, $used]) {
            $this->stock->post($owner, [
                ...$this->production(), 'output' => $output, 'materials' => [$this->flour => $used],
                'batch_reference' => 'P-'.$index,
                'occurred_at' => $index === 5 ? today()->subDay()->toDateString() : today()->toDateString(),
            ]);
        }
        $url = '/prediksi?recipe_id='.DB::table('recipes')->value('id');
        $forecast = $this->actingAs($owner)->get($url)->assertOk()->viewData('result');
        $this->assertSame(5, $forecast['batch_count']);
        $this->assertSame('12', $forecast['quantity']);
        $this->assertSame('2.000', $forecast['lines'][0]['need']);

        $scenario = $this->get($url.'&target=61')->assertOk()->assertSee('1 bahan perlu ditambah')->viewData('result');
        $this->assertSame('10.167', $scenario['lines'][0]['need']);
        $this->assertSame('2.167', $scenario['lines'][0]['short']);
        $this->assertSame('0.000', $scenario['lines'][0]['remaining']);
        $this->assertSame('8.000', $this->stock->balance($this->flour));
    }

    public function test_forecast_requires_an_active_reader_and_valid_target_and_recipe(): void
    {
        $this->get('/prediksi')->assertRedirect('/masuk');
        $reader = $this->owner();
        $this->actingAs($reader)->get('/prediksi?recipe_id=1&target=-2')->assertSessionHasErrors('target');
        $this->get('/prediksi?recipe_id=99999')->assertSessionHasErrors('recipe_id');
        $reader->is_active = false;
        $reader->save();
        $this->get('/prediksi')->assertForbidden();
    }

    public function test_idempotency_and_changed_payload(): void
    {
        $owner = $this->owner();
        $data = $this->data('receipt', ['item_id' => $this->flour, 'quantity' => '5']);
        $a = $this->stock->post($owner, $data);
        $b = $this->stock->post($owner, $data);
        $this->assertSame($a->reference, $b->reference);
        $this->assertSame('25.000', $this->stock->balance($this->flour));
        $this->assertDatabaseCount('stock_transactions', 3);
        $this->expectException(ValidationException::class);
        $this->stock->post($owner, [...$data, 'quantity' => '6']);
    }

    public function test_production_retry_and_duplicate_batch(): void
    {
        $owner = $this->owner();
        $data = $this->production();
        $first = $this->stock->post($owner, $data);
        $second = $this->stock->post($owner, $data);
        $this->assertSame($first->reference, $second->reference);
        $this->assertDatabaseCount('production_batches', 1);
        $this->assertSame('10.500', $this->stock->balance($this->flour));
        $this->expectException(ValidationException::class);
        $this->stock->post($owner, [...$data, 'idempotency_key' => (string) Str::uuid()]);
    }

    public function test_production_failure_after_consumption_rolls_back_all(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            DB::unprepared("CREATE TRIGGER fail_output BEFORE INSERT ON stock_movements WHEN NEW.type = 'PRODUCTION_OUTPUT' BEGIN SELECT RAISE(ABORT,'Injected output failure'); END");
        } else {
            DB::unprepared("CREATE OR REPLACE FUNCTION fail_output_fn() RETURNS trigger AS $$ BEGIN IF NEW.type = 'PRODUCTION_OUTPUT' THEN RAISE EXCEPTION 'Injected output failure'; END IF; RETURN NEW; END; $$ LANGUAGE plpgsql");
            DB::unprepared('CREATE TRIGGER fail_output BEFORE INSERT ON stock_movements FOR EACH ROW EXECUTE FUNCTION fail_output_fn()');
        }
        try {
            $this->stock->post($this->owner(), $this->production());
            $this->fail('No failure');
        } catch (QueryException $e) {
            $this->assertStringContainsString('Injected output failure', $e->getMessage());
        }
        $this->assertDatabaseCount('production_batches', 0);
        $this->assertDatabaseCount('stock_transactions', 2);
        $this->assertDatabaseCount('stock_movements', 2);
        $this->assertSame('20.000', $this->stock->balance($this->flour));
        $this->assertSame('10.000', $this->stock->balance($this->bread));
    }

    public function test_session_confirmation_is_server_owned_and_repeatable(): void
    {
        $this->actingAs($this->owner());
        $response = $this->post('/periksa', $this->data('receipt', ['item_id' => $this->flour, 'quantity' => '5']))->assertOk()->assertSee('Periksa perubahan saldo');
        $token = $response->viewData('token');
        $this->assertSame('20.000', $this->stock->balance($this->flour));
        $a = $this->post('/konfirmasi', ['confirmation' => $token, 'quantity' => '999'])->assertRedirect();
        $b = $this->post('/konfirmasi', ['confirmation' => $token])->assertRedirect();
        $this->assertSame($a->headers->get('Location'), $b->headers->get('Location'));
        $this->assertSame('25.000', $this->stock->balance($this->flour));
        $this->post('/konfirmasi', ['confirmation' => (string) Str::uuid()])->assertStatus(419);
    }

    public function test_stock_rechecked_after_preview(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner);
        $response = $this->post('/periksa', $this->data('dispatch', ['item_id' => $this->bread, 'quantity' => '8']))->assertOk();
        $this->stock->post($owner, $this->data('dispatch', ['item_id' => $this->bread, 'quantity' => '5']));
        $this->post('/konfirmasi', ['confirmation' => $response->viewData('token')])->assertRedirect('/transaksi/dispatch')->assertSessionHasErrors('quantity');
        $this->assertSame('5.000', $this->stock->balance($this->bread));
    }

    public function test_one_login_records_incoming_materials_finished_bread_adjustments_and_debts(): void
    {
        $user = $this->owner();
        $this->post('/masuk', ['email' => $user->email, 'password' => 'DemoMulia2026!'])->assertRedirect('/');
        $this->get('/')->assertOk()->assertSee('Bahan datang')->assertSee('Roti/Pia selesai dibuat')->assertSee('Roti/Pia keluar');
        $this->post('/resep', ['product_id' => $this->bread, 'yield_qty' => 50, 'materials' => [$this->flour => '2']])->assertSessionHasNoErrors()->assertRedirect();
        foreach ([$this->data('receipt', ['item_id' => $this->flour, 'quantity' => '5']), $this->production()] as $entry) {
            $preview = $this->post('/periksa', $entry)->assertOk();
            $this->post('/konfirmasi', ['confirmation' => $preview->viewData('token')])->assertRedirect();
        }
        $this->assertSame('15.500', $this->stock->balance($this->flour));
        $this->assertSame('200.000', $this->stock->balance($this->bread));
        $this->get('/prediksi')->assertOk();
        $this->get('/transaksi/adjustment')->assertOk();
        $this->get('/keuangan')->assertOk();
    }

    public function test_non_owner_or_secondary_accounts_cannot_access_any_feature(): void
    {
        foreach (['operator', 'inventory', 'production', 'owner'] as $index => $role) {
            $intruder = User::factory()->create([
                'email' => "intruder-{$index}@demo.test",
                'role' => $role,
                'is_active' => true,
                'can_adjust' => true,
            ]);
            $this->actingAs($intruder)->get('/')->assertForbidden();
            $this->actingAs($intruder)->get('/barang')->assertForbidden();
            $this->actingAs($intruder)->get('/keuangan')->assertForbidden();
            $this->actingAs($intruder)->post('/barang', [])->assertForbidden();
            $this->actingAs($intruder)->post('/resep', [])->assertForbidden();
            $this->actingAs($intruder)->post('/periksa', $this->production())->assertForbidden();
            $this->actingAs($intruder)->post('/periksa', $this->data('adjustment', ['item_id' => $this->bread, 'quantity' => '1']))->assertForbidden();
        }
        $this->assertDatabaseCount('stock_movements', 2);
    }

    public function test_invalid_precision_types_and_correction_origin(): void
    {
        $owner = $this->owner();
        $origin = DB::table('stock_movements')->where('item_id', $this->flour)->value('transaction_id');
        $cases = [['dispatch', $this->bread, '1.5', []], ['receipt', $this->flour, '0.0001', []], ['receipt', $this->bread, '1', []], ['dispatch', $this->flour, '1', []], ['adjustment', $this->bread, '-11', []], ['adjustment', $this->bread, '-1', ['original_id' => $origin]]];
        foreach ($cases as [$type,$id,$q,$extra]) {
            try {
                $this->stock->post($owner, $this->data($type, ['item_id' => $id, 'quantity' => $q, ...$extra]));
                $this->fail('Invalid accepted');
            } catch (ValidationException) {
                $this->assertDatabaseCount('stock_movements', 2);
            }
        }
    }

    public function test_exact_ceiling_shortage_and_historical_recipe(): void
    {
        $owner = $this->owner();
        $id = DB::table('recipes')->value('id');
        $plan = $this->stock->plan($owner, $id, 500);
        $this->assertSame('5.000', $plan['lines'][0]['short']);
        $this->actingAs($owner)->post('/resep', ['product_id' => $this->bread, 'yield_qty' => 3, 'materials' => [$this->flour => '1']])->assertRedirect();
        $plan = $this->stock->plan($owner, DB::table('recipes')->max('id'), 1);
        $this->assertSame('0.334', $plan['lines'][0]['need']);
        $this->post('/resep', ['product_id' => $this->bread, 'yield_qty' => 999999999, 'materials' => [$this->flour => '0.001']])->assertRedirect();
        $plan = $this->stock->plan($owner, DB::table('recipes')->max('id'), 1);
        $this->assertSame('0.001', $plan['lines'][0]['need']);
        $this->stock->post($owner, $this->production());
        $this->assertDatabaseHas('production_batches', ['recipe_id' => $id]);
    }

    public function test_recipe_accepts_paired_material_quantity_and_dynamic_unit(): void
    {
        $waterId = DB::table('items')->insertGetId([
            'code' => 'DEMO-AIR',
            'name' => 'Air Es',
            'type' => 'RAW_MATERIAL',
            'unit_id' => DB::table('units')->where('symbol', 'liter')->value('id'),
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($this->owner());
        $this->get('/resep')
            ->assertOk()
            ->assertSee('name="materials['.$this->flour.'][quantity]"', false)
            ->assertSee('name="materials['.$this->flour.'][unit]"', false)
            ->assertDontSee('(kg)');

        $this->post('/resep', [
            'product_id' => $this->bread,
            'yield_qty' => 20,
            'materials' => [
                $this->flour => ['quantity' => '500', 'unit' => 'gram'],
                $waterId => ['quantity' => '', 'unit' => 'ml'],
            ],
        ])->assertSessionHasNoErrors()->assertRedirect();

        $latestRecipeId = DB::table('recipes')->max('id');
        $this->assertDatabaseHas('recipe_lines', [
            'recipe_id' => $latestRecipeId,
            'item_id' => $this->flour,
            'quantity' => 500,
            'unit' => 'gram',
        ]);
        $this->assertDatabaseMissing('recipe_lines', [
            'recipe_id' => $latestRecipeId,
            'item_id' => $waterId,
        ]);

        $this->post('/resep', [
            'product_id' => $this->bread,
            'yield_qty' => 20,
            'materials' => [
                $this->flour => ['quantity' => '250', 'unit' => 'ton'],
            ],
        ])->assertSessionHasErrors('materials.'.$this->flour.'.unit');

        $this->get('/resep')->assertOk()->assertSee('500')->assertSee('gram');
    }

    public function test_postgresql_ledger_is_immutable(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('PostgreSQL trigger only');
        }
        $this->expectException(QueryException::class);
        DB::table('stock_movements')->update(['quantity_delta' => 0]);
    }
}
