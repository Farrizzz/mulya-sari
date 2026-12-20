<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\InventoryTestSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DebtPartnerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(InventoryTestSeeder::class);
        $this->actingAs(User::where('email', 'pemilik@demo.test')->firstOrFail());
    }

    private function partner(string $name, array $extra = []): int
    {
        return DB::table('partners')->insertGetId([
            'name' => $name,
            'created_at' => now(),
            'updated_at' => now(),
            ...$extra,
        ]);
    }

    private function debt(int $partnerId, string $type, string $amount, string $status, string $due): int
    {
        return DB::table('debts')->insertGetId([
            'partner_id' => $partnerId,
            'type' => $type,
            'amount' => $amount,
            'status' => $status,
            'due_date' => $due,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_migration_groups_existing_free_text_names_into_partners(): void
    {
        Artisan::call('migrate:rollback', ['--step' => 1]);
        $this->assertTrue(Schema::hasColumn('debts', 'partner_name'));
        $this->assertFalse(Schema::hasTable('partners'));

        foreach ([['Pa Eful', '6990000.00'], [' Pa Eful ', '4890000.00'], ['Bu Sari', '150000.00']] as [$name, $amount]) {
            DB::table('debts')->insert([
                'partner_name' => $name,
                'type' => 'piutang',
                'amount' => $amount,
                'status' => 'belum_lunas',
                'due_date' => '2026-12-14',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        Artisan::call('migrate');

        $this->assertFalse(Schema::hasColumn('debts', 'partner_name'));
        $this->assertSame(['Bu Sari', 'Pa Eful'], DB::table('partners')->orderBy('name')->pluck('name')->all());
        $eful = DB::table('partners')->where('name', 'Pa Eful')->value('id');
        $this->assertSame(2, DB::table('debts')->where('partner_id', $eful)->count());
        $this->assertSame(0, DB::table('debts')->whereNull('partner_id')->count());
    }

    public function test_index_lists_one_row_per_partner_with_totals_and_open_partners_first(): void
    {
        $eful = $this->partner('Pa Eful', ['phone' => '0812 1111 2222']);
        $sari = $this->partner('Bu Sari');
        $toko = $this->partner('Toko Tepung Jaya');
        $this->debt($eful, 'piutang', '6990000.00', 'belum_lunas', now()->subDays(3)->toDateString());
        $this->debt($eful, 'piutang', '4890000.00', 'lunas', '2026-10-29');
        $this->debt($sari, 'piutang', '500000.00', 'lunas', '2026-11-01');
        $this->debt($toko, 'hutang', '1250000.00', 'belum_lunas', now()->addDays(5)->toDateString());

        $response = $this->get('/keuangan')->assertOk();

        $response->assertSeeInOrder(['Pa Eful', 'Toko Tepung Jaya', 'Bu Sari']);
        $response->assertSee('6.990.000,00')->assertSee('1.250.000,00');
        $response->assertDontSee('4.890.000,00');
        $response->assertSee('Lewat jatuh tempo')->assertSee('Lunas semua');
        $response->assertSee('0812 1111 2222');
        $response->assertSee(route('debts.partners.show', $eful));
        $this->assertSame(1, $response->viewData('overdueCount'));
        $this->assertSame('6990000.00', number_format((float) $response->viewData('unpaidReceivable'), 2, '.', ''));
    }

    public function test_partner_page_shows_only_that_partners_history_and_totals(): void
    {
        $eful = $this->partner('Pa Eful', ['notes' => 'Ambil roti tiap Senin']);
        $sari = $this->partner('Bu Sari');
        $this->debt($eful, 'piutang', '6990000.00', 'belum_lunas', '2026-12-24');
        $this->debt($eful, 'piutang', '4890000.00', 'lunas', '2026-10-29');
        $this->debt($sari, 'piutang', '777000.00', 'belum_lunas', '2026-12-30');

        $response = $this->get('/keuangan/rekan/'.$eful)->assertOk();

        $response->assertSee('Pa Eful')->assertSee('Ambil roti tiap Senin');
        $response->assertSee('6.990.000,00')->assertSee('4.890.000,00');
        $response->assertDontSee('777.000,00');
        $response->assertSee(route('debts.create', ['rekan' => $eful]), false);
        $this->assertSame(2, $response->viewData('debts')->count());
        $this->get('/keuangan/rekan/999999')->assertNotFound();
    }

    public function test_entries_are_created_for_a_chosen_partner_and_return_to_its_page(): void
    {
        $eful = $this->partner('Pa Eful');

        $this->get('/keuangan/tambah?rekan='.$eful)->assertOk()->assertViewHas('selectedPartner', $eful);

        $this->post('/keuangan', ['type' => 'piutang', 'amount' => '250000', 'status' => 'belum_lunas', 'due_date' => '2026-12-31'])
            ->assertSessionHasErrors('partner_id');

        $this->post('/keuangan', ['partner_id' => $eful, 'type' => 'piutang', 'amount' => '250000,50', 'status' => 'belum_lunas', 'due_date' => '2026-12-31'])
            ->assertRedirect('/keuangan/rekan/'.$eful);

        $debt = DB::table('debts')->where('partner_id', $eful)->first();
        $this->assertSame('250000.50', number_format((float) $debt->amount, 2, '.', ''));

        $this->put('/keuangan/'.$debt->id, ['partner_id' => $eful, 'type' => 'piutang', 'amount' => '250000.50', 'status' => 'lunas', 'due_date' => '2026-12-31'])
            ->assertRedirect('/keuangan/rekan/'.$eful);
        $this->assertSame('lunas', DB::table('debts')->where('id', $debt->id)->value('status'));

        $this->delete('/keuangan/'.$debt->id)->assertRedirect('/keuangan/rekan/'.$eful);
        $this->assertDatabaseMissing('debts', ['id' => $debt->id]);
    }

    public function test_partner_names_are_unique_and_partners_with_entries_cannot_be_deleted(): void
    {
        $this->post('/keuangan/rekan', ['name' => '  Pa Eful ', 'phone' => '0812-3456-7890', 'notes' => ''])
            ->assertRedirect();
        $eful = DB::table('partners')->where('name', 'Pa Eful')->value('id');
        $this->assertNotNull($eful);
        $this->assertNull(DB::table('partners')->where('id', $eful)->value('notes'));

        $this->post('/keuangan/rekan', ['name' => 'pa eful'])->assertSessionHasErrors('name');
        $this->post('/keuangan/rekan', ['name' => 'Bu Sari', 'phone' => 'bukan-nomor!'])->assertSessionHasErrors('phone');

        $this->put('/keuangan/rekan/'.$eful, ['name' => 'Pak Eful', 'phone' => '', 'notes' => 'Bayar akhir bulan'])
            ->assertRedirect('/keuangan/rekan/'.$eful);
        $this->assertDatabaseHas('partners', ['id' => $eful, 'name' => 'Pak Eful', 'phone' => null, 'notes' => 'Bayar akhir bulan']);

        $this->debt($eful, 'piutang', '1000.00', 'lunas', '2026-12-01');
        $this->delete('/keuangan/rekan/'.$eful)->assertSessionHasErrors('partner');
        $this->assertDatabaseHas('partners', ['id' => $eful]);

        $empty = $this->partner('Rekan Kosong');
        $this->delete('/keuangan/rekan/'.$empty)->assertRedirect('/keuangan');
        $this->assertDatabaseMissing('partners', ['id' => $empty]);
    }

    public function test_partner_pages_are_owner_only(): void
    {
        $eful = $this->partner('Pa Eful');
        $intruder = User::factory()->create(['email' => 'operator@demo.test', 'role' => 'operator', 'is_active' => true]);
        $this->actingAs($intruder);

        $this->get('/keuangan/rekan/'.$eful)->assertForbidden();
        $this->get('/keuangan/rekan/tambah')->assertForbidden();
        $this->post('/keuangan/rekan', ['name' => 'Penyusup'])->assertForbidden();
        $this->delete('/keuangan/rekan/'.$eful)->assertForbidden();
        $this->assertDatabaseCount('partners', 1);
    }
}
