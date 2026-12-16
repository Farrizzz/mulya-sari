<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class EmptyInventoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_petugas_can_record_the_first_item_and_its_physical_opening_balance(): void
    {
        $this->seed();
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('items', 0);
        $this->assertDatabaseCount('recipes', 0);
        $this->assertDatabaseCount('stock_transactions', 0);

        $this->artisan('akun:buat', ['email' => 'petugas@example.test', 'nama' => 'Petugas'])->assertSuccessful();
        $this->actingAs(User::where('email', 'petugas@example.test')->firstOrFail());
        $this->get('/')->assertOk()->assertSee('Tambah barang pertama');
        $this->get('/transaksi/production')->assertOk()->assertSee('Tambahkan resep dulu');
        $this->get('/transaksi/receipt')->assertOk()->assertSee('Buka Barang dan Satuan');
        $this->post('/barang', [
            'code' => 'GULA', 'name' => 'Gula pasir', 'type' => 'RAW_MATERIAL',
            'unit_id' => DB::table('units')->where('symbol', 'kg')->value('id'), 'is_active' => 1,
        ])->assertSessionHasNoErrors()->assertRedirect('/barang');

        $preview = $this->post('/periksa', [
            'type' => 'opening', 'item_id' => DB::table('items')->where('code', 'GULA')->value('id'),
            'quantity' => '12,5', 'reason' => 'Hitungan fisik', 'occurred_at' => now()->toDateString(),
            'idempotency_key' => (string) Str::uuid(),
        ])->assertOk()->assertViewIs('confirm');
        $this->post('/konfirmasi', ['confirmation' => $preview->viewData('token')])->assertSessionHasNoErrors()->assertRedirect();
        $this->seed();
        $this->get('/')->assertOk()->assertSee('Gula pasir')->assertSee('12,5')->assertDontSee('12,500');
        $this->get('/riwayat')->assertOk()->assertSee('Hitungan fisik');
        $this->assertDatabaseCount('units', 3);
        $this->assertDatabaseCount('stock_movements', 1);
    }

    public function test_account_creation_rejects_non_owner_roles_and_second_account(): void
    {
        foreach (['inventory', 'operator', 'production', 'superadmin'] as $invalidRole) {
            $this->artisan('akun:buat', [
                'email' => $invalidRole.'@example.test',
                'nama' => 'Bukan Pemilik',
                'peran' => $invalidRole,
            ])->assertFailed();
        }
        $this->assertDatabaseCount('users', 0);

        $this->artisan('akun:buat', [
            'email' => 'pemilik@example.test',
            'nama' => 'Pemilik Utama',
        ])->assertSuccessful();
        $this->assertDatabaseCount('users', 1);

        $this->artisan('akun:buat', [
            'email' => 'pemilik@example.test',
            'nama' => 'Duplikat Email',
        ])->assertFailed();

        $this->artisan('akun:buat', [
            'email' => 'kedua@example.test',
            'nama' => 'Akun Kedua',
        ])->assertFailed();

        $this->assertDatabaseCount('users', 1);
    }
}
