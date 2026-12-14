<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class MasterItemCrudTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->owner = User::factory()->create([
            'role' => 'owner',
            'is_active' => true,
            'can_adjust' => true,
        ]);
    }

    public function test_creates_and_updates_unused_item_including_unit_and_type_without_is_active_input(): void
    {
        $this->actingAs($this->owner);

        $this->post('/barang', [
            'code' => 'BAH-001',
            'name' => 'Tepun terigu',
            'type' => 'RAW_MATERIAL',
            'unit_id' => 'bal',
        ])->assertSessionHasNoErrors()->assertRedirect('/barang');

        $item = DB::table('items')->where('code', 'BAH-001')->first();
        $this->assertNotNull($item);
        $this->assertSame('Tepun terigu', $item->name);
        $this->assertTrue((bool) $item->is_active);
        $this->assertSame(
            (int) DB::table('units')->where('symbol', 'bal')->value('id'),
            (int) $item->unit_id
        );

        $kgUnitId = (int) DB::table('units')->where('symbol', 'kg')->value('id');

        $this->post('/barang', [
            'id' => $item->id,
            'code' => 'BAH-001',
            'name' => 'Tepung terigu',
            'type' => 'RAW_MATERIAL',
            'unit_id' => $kgUnitId,
        ])->assertSessionHasNoErrors()->assertRedirect('/barang');

        $this->assertDatabaseHas('items', [
            'id' => $item->id,
            'code' => 'BAH-001',
            'name' => 'Tepung terigu',
            'unit_id' => $kgUnitId,
            'is_active' => 1,
        ]);
    }

    public function test_locks_unit_and_type_changes_once_item_has_stock_history(): void
    {
        $this->actingAs($this->owner);

        $kgUnitId = (int) DB::table('units')->where('symbol', 'kg')->value('id');
        $literUnitId = (int) DB::table('units')->where('symbol', 'liter')->value('id');

        $itemId = DB::table('items')->insertGetId([
            'code' => 'GULA-01',
            'name' => 'Gula Pasir',
            'type' => 'RAW_MATERIAL',
            'unit_id' => $kgUnitId,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $preview = $this->post('/periksa', [
            'type' => 'opening',
            'item_id' => $itemId,
            'quantity' => '10',
            'reason' => 'Stok awal fisik',
            'occurred_at' => now()->toDateString(),
            'idempotency_key' => (string) Str::uuid(),
        ])->assertOk();
        $this->post('/konfirmasi', ['confirmation' => $preview->viewData('token')])
            ->assertSessionHasNoErrors();

        $this->post('/barang', [
            'id' => $itemId,
            'code' => 'GULA-01',
            'name' => 'Gula Pasir Putih',
            'type' => 'RAW_MATERIAL',
            'unit_id' => $literUnitId,
        ])->assertSessionHasErrors('unit_id');

        $this->post('/barang', [
            'id' => $itemId,
            'code' => 'GULA-01',
            'name' => 'Gula Pasir Putih',
            'type' => 'RAW_MATERIAL',
            'unit_id' => $kgUnitId,
        ])->assertSessionHasNoErrors()->assertRedirect('/barang');

        $this->assertDatabaseHas('items', [
            'id' => $itemId,
            'name' => 'Gula Pasir Putih',
            'unit_id' => $kgUnitId,
            'is_active' => 1,
        ]);
    }

    public function test_deletes_unused_item_permanently_and_allows_reusing_its_code(): void
    {
        $this->actingAs($this->owner);

        $kgUnitId = (int) DB::table('units')->where('symbol', 'kg')->value('id');
        $itemId = DB::table('items')->insertGetId([
            'code' => 'TMP-001',
            'name' => 'Barang Salah Input',
            'type' => 'RAW_MATERIAL',
            'unit_id' => $kgUnitId,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->delete("/barang/{$itemId}")
            ->assertSessionHasNoErrors()
            ->assertRedirect('/barang');

        $this->assertDatabaseMissing('items', ['id' => $itemId]);

        $this->post('/barang', [
            'code' => 'TMP-001',
            'name' => 'Barang Benar',
            'type' => 'RAW_MATERIAL',
            'unit_id' => $kgUnitId,
        ])->assertSessionHasNoErrors()->assertRedirect('/barang');

        $this->assertDatabaseHas('items', [
            'code' => 'TMP-001',
            'name' => 'Barang Benar',
        ]);
    }

    public function test_rejects_deleting_item_already_used_in_recipes_or_stock_movements(): void
    {
        $this->actingAs($this->owner);

        $kgUnitId = (int) DB::table('units')->where('symbol', 'kg')->value('id');
        $buahUnitId = (int) DB::table('units')->where('symbol', 'buah')->value('id');

        $flourId = DB::table('items')->insertGetId([
            'code' => 'TPG-01',
            'name' => 'Tepung Terigu',
            'type' => 'RAW_MATERIAL',
            'unit_id' => $kgUnitId,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $breadId = DB::table('items')->insertGetId([
            'code' => 'ROTI-99',
            'name' => 'Roti Tawar',
            'type' => 'BREAD',
            'unit_id' => $buahUnitId,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->post('/resep', [
            'product_id' => $breadId,
            'yield_qty' => 40,
            'materials' => [
                $flourId => ['quantity' => '5', 'unit' => 'kg'],
            ],
        ])->assertSessionHasNoErrors();

        $this->delete("/barang/{$flourId}")->assertSessionHasErrors('item');
        $this->delete("/barang/{$breadId}")->assertSessionHasErrors('item');

        $this->assertDatabaseHas('items', ['id' => $flourId]);
        $this->assertDatabaseHas('items', ['id' => $breadId]);
    }

    public function test_masters_and_stock_pages_omit_status_column_and_show_crud_actions(): void
    {
        $this->actingAs($this->owner);

        $kgUnitId = (int) DB::table('units')->where('symbol', 'kg')->value('id');
        $itemId = DB::table('items')->insertGetId([
            'code' => 'RGI-01',
            'name' => 'Ragi Instan',
            'type' => 'RAW_MATERIAL',
            'unit_id' => $kgUnitId,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->get('/barang')
            ->assertOk()
            ->assertDontSee('name="is_active"', false)
            ->assertDontSee('>Status<', false)
            ->assertSee(route('masters', ['edit' => $itemId]), false)
            ->assertSee(route('masters.destroy', $itemId), false);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('>Status<', false)
            ->assertSee('Ragi Instan');
    }
}
