<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\StockService;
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

    public function test_saves_flexible_packaging_and_indonesian_thousand_rupiah_price(): void
    {
        $this->actingAs($this->owner);
        $kgUnitId = (int) DB::table('units')->where('symbol', 'kg')->value('id');

        $this->post('/barang', [
            'code' => 'TPG-BAL',
            'name' => 'Tepung Terigu Cakra',
            'type' => 'RAW_MATERIAL',
            'unit_id' => $kgUnitId,
            'pack_unit' => 'Bal',
            'conversion_ratio' => '25',
            'unit_price' => '240.000',
        ])->assertSessionHasNoErrors()->assertRedirect('/barang');

        $item = DB::table('items')->where('code', 'TPG-BAL')->first();
        $this->assertNotNull($item);
        $this->assertSame('Bal', $item->pack_unit);
        $this->assertEqualsWithDelta(25.0, (float) $item->conversion_ratio, 0.0001);
        $this->assertEqualsWithDelta(240000.0, (float) $item->unit_price, 0.01);

        $this->get('/barang')
            ->assertOk()
            ->assertSee('1 Bal = 25 kg')
            ->assertSee('Rp 240.000');
    }

    public function test_requires_pack_unit_when_conversion_ratio_is_not_one(): void
    {
        $this->actingAs($this->owner);
        $kgUnitId = (int) DB::table('units')->where('symbol', 'kg')->value('id');

        $this->post('/barang', [
            'code' => 'MNT-DUS',
            'name' => 'Mentega Putih',
            'type' => 'RAW_MATERIAL',
            'unit_id' => $kgUnitId,
            'pack_unit' => '',
            'conversion_ratio' => '15',
            'unit_price' => '315000',
        ])->assertSessionHasErrors('pack_unit');
    }

    public function test_allows_updating_packaging_and_price_even_when_item_has_stock_history_and_preserves_when_omitted(): void
    {
        $this->actingAs($this->owner);
        $kgUnitId = (int) DB::table('units')->where('symbol', 'kg')->value('id');

        $itemId = DB::table('items')->insertGetId([
            'code' => 'MSS-01',
            'name' => 'Cokelat Meses',
            'type' => 'RAW_MATERIAL',
            'unit_id' => $kgUnitId,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $preview = $this->post('/periksa', [
            'type' => 'opening',
            'item_id' => $itemId,
            'quantity' => '25',
            'reason' => 'Stok awal meses',
            'occurred_at' => now()->toDateString(),
            'idempotency_key' => (string) Str::uuid(),
        ])->assertOk();
        $this->post('/konfirmasi', ['confirmation' => $preview->viewData('token')])
            ->assertSessionHasNoErrors();

        $this->post('/barang', [
            'id' => $itemId,
            'code' => 'MSS-01',
            'name' => 'Cokelat Meses',
            'type' => 'RAW_MATERIAL',
            'unit_id' => $kgUnitId,
            'pack_unit' => 'Dus',
            'conversion_ratio' => '12,5',
            'unit_price' => '185.000',
        ])->assertSessionHasNoErrors()->assertRedirect('/barang');

        $updated = DB::table('items')->find($itemId);
        $this->assertSame('Dus', $updated->pack_unit);
        $this->assertEqualsWithDelta(12.5, (float) $updated->conversion_ratio, 0.0001);
        $this->assertEqualsWithDelta(185000.0, (float) $updated->unit_price, 0.01);

        // Request lama yang tidak mengirim key kemasan/harga sama sekali tidak boleh mereset nilai yang sudah ada.
        $this->post('/barang', [
            'id' => $itemId,
            'code' => 'MSS-01',
            'name' => 'Cokelat Meses Spesial',
            'type' => 'RAW_MATERIAL',
            'unit_id' => $kgUnitId,
        ])->assertSessionHasNoErrors()->assertRedirect('/barang');

        $preserved = DB::table('items')->find($itemId);
        $this->assertSame('Cokelat Meses Spesial', $preserved->name);
        $this->assertSame('Dus', $preserved->pack_unit);
        $this->assertEqualsWithDelta(12.5, (float) $preserved->conversion_ratio, 0.0001);
        $this->assertEqualsWithDelta(185000.0, (float) $preserved->unit_price, 0.01);

        // Pengosongan eksplisit dari form UI mereset ke satuan dasar & harga 0.
        $this->post('/barang', [
            'id' => $itemId,
            'code' => 'MSS-01',
            'name' => 'Cokelat Meses Spesial',
            'type' => 'RAW_MATERIAL',
            'unit_id' => $kgUnitId,
            'pack_unit' => '',
            'conversion_ratio' => '',
            'unit_price' => '',
        ])->assertSessionHasNoErrors()->assertRedirect('/barang');

        $cleared = DB::table('items')->find($itemId);
        $this->assertNull($cleared->pack_unit);
        $this->assertEqualsWithDelta(1.0, (float) $cleared->conversion_ratio, 0.0001);
        $this->assertEqualsWithDelta(0.0, (float) $cleared->unit_price, 0.01);
    }

    public function test_stock_page_calculates_pack_quantities_unit_prices_and_grand_total_like_owner_notebook(): void
    {
        $this->actingAs($this->owner);
        DB::table('units')->insertOrIgnore([['symbol' => 'gram', 'scale' => 3]]);

        $kgUnitId = (int) DB::table('units')->where('symbol', 'kg')->value('id');
        $gramUnitId = (int) DB::table('units')->where('symbol', 'gram')->value('id');
        $literUnitId = (int) DB::table('units')->where('symbol', 'liter')->value('id');

        $this->post('/barang', [
            'code' => 'BB-TPG',
            'name' => 'Tepung Terigu',
            'type' => 'RAW_MATERIAL',
            'unit_id' => $kgUnitId,
            'pack_unit' => 'Bal',
            'conversion_ratio' => '25',
            'unit_price' => '240.000',
        ])->assertSessionHasNoErrors();

        $this->post('/barang', [
            'code' => 'BB-RGI',
            'name' => 'Ragi Instan',
            'type' => 'RAW_MATERIAL',
            'unit_id' => $gramUnitId,
            'pack_unit' => 'Dus',
            'conversion_ratio' => '10000',
            'unit_price' => '740.000',
        ])->assertSessionHasNoErrors();

        $this->post('/barang', [
            'code' => 'BB-AIR',
            'name' => 'Air Bersih',
            'type' => 'RAW_MATERIAL',
            'unit_id' => $literUnitId,
        ])->assertSessionHasNoErrors();

        $stock = app(StockService::class);
        foreach ([['BB-TPG', '550'], ['BB-RGI', '11500'], ['BB-AIR', '40']] as [$code, $qty]) {
            $stock->post($this->owner, [
                'type' => 'opening',
                'idempotency_key' => (string) Str::uuid(),
                'occurred_at' => now()->toDateString(),
                'item_id' => DB::table('items')->where('code', $code)->value('id'),
                'quantity' => $qty,
                'reason' => 'Stok awal buku owner',
            ]);
        }

        $this->get('/')
            ->assertOk()
            ->assertSee('Banyaknya stok')
            ->assertSee('Harga satuan')
            ->assertSee('Total nilai')
            ->assertSee('22')
            ->assertSee('Bal')
            ->assertSee('setara 550 kg')
            ->assertSee('Rp 240.000')
            ->assertSee('Rp 5.280.000')
            ->assertSee('1,15')
            ->assertSee('Dus')
            ->assertSee('setara 11.500 gram')
            ->assertSee('Rp 740.000')
            ->assertSee('Rp 851.000')
            ->assertSee('Total nilai persediaan')
            ->assertSee('Rp 6.131.000')
            ->assertDontSee('550,000');
    }
}
