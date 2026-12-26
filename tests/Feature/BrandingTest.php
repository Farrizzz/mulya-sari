<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\StockService;
use Database\Seeders\InventoryTestSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class BrandingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(InventoryTestSeeder::class);
    }

    private function owner(): User
    {
        return User::where('email', 'pemilik@demo.test')->firstOrFail();
    }

    public function test_guest_login_page_displays_adoniq_branding_without_partner_references(): void
    {
        $response = $this->get('/masuk');

        $response->assertOk()
            ->assertSee('Masuk · Adoniq', false)
            ->assertSee('Adoniq')
            ->assertSee('pemilik@adoniq.id', false)
            ->assertSee('favicon.svg', false)
            ->assertDontSee('Mulia Sari', false)
            ->assertDontSee('Mulya Sari', false)
            ->assertDontSee('muliasari', false)
            ->assertDontSee('logo-mulia-sari.webp', false)
            ->assertDontSee('logo.png', false);
    }

    public function test_authenticated_pages_display_adoniq_and_generic_role_even_for_legacy_seeded_owner_name(): void
    {
        $owner = $this->owner();
        $owner->name = 'Pemilik Mulia Sari';
        $owner->save();

        $stockResponse = $this->actingAs($owner)->get('/');
        $stockResponse->assertOk()
            ->assertSee('Stok · Adoniq', false)
            ->assertSee('Adoniq')
            ->assertSee('Pemilik Usaha')
            ->assertSee('favicon.svg', false)
            ->assertDontSee('Mulia Sari', false)
            ->assertDontSee('Mulya Sari', false)
            ->assertDontSee('logo-mulia-sari.webp', false)
            ->assertDontSee('logo.png', false);

        $debtResponse = $this->actingAs($owner)->get('/keuangan');
        $debtResponse->assertOk()
            ->assertSee('akun Pemilik Usaha')
            ->assertDontSee('Mulia Sari', false)
            ->assertDontSee('Mulya Sari', false);
    }

    public function test_new_stock_transactions_use_adq_reference_prefix_and_partner_logo_is_removed(): void
    {
        $this->assertSame('Adoniq', config('app.name'));
        $this->assertFileExists(public_path('favicon.svg'));
        $this->assertFileDoesNotExist(public_path('images/logo-mulia-sari.webp'));

        $flourId = (int) DB::table('items')->where('code', 'DEMO-TPG')->value('id');
        $tx = app(StockService::class)->post($this->owner(), [
            'type' => 'receipt',
            'occurred_at' => now()->toDateString(),
            'reason' => 'Uji referensi Adoniq',
            'idempotency_key' => (string) Str::uuid(),
            'item_id' => $flourId,
            'quantity' => '5',
        ]);

        $this->assertStringStartsWith('ADQ-', $tx->reference);
        $this->assertSame(16, strlen($tx->reference));
    }
}
