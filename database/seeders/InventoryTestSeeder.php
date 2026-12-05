<?php

namespace Database\Seeders;

use App\Models\User;
use App\Services\StockService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class InventoryTestSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('testing')) {
            throw new \RuntimeException('Fixture persediaan hanya untuk pengujian.');
        }

        DB::transaction(function (): void {
            $this->call(DatabaseSeeder::class);
            foreach ([['persediaan', 'inventory', false], ['produksi', 'production', false], ['pemilik', 'owner', false], ['korektor', 'inventory', true]] as [$name, $role, $adjust]) {
                User::firstOrCreate(['email' => $name.'@demo.test'], ['name' => ucfirst($name).' DEMO', 'password' => Hash::make('DemoMulia2026!'), 'role' => $role, 'can_adjust' => $adjust, 'is_active' => true]);
            }
            foreach ([['DEMO-TPG', 'Tepung DEMO', 'RAW_MATERIAL', 'kg'], ['DEMO-RTI', 'Roti DEMO', 'BREAD', 'buah'], ['DEMO-PIA', 'Pia DEMO', 'BREAD', 'buah']] as [$code, $name, $type, $symbol]) {
                DB::table('items')->insertOrIgnore(['code' => $code, 'name' => $name, 'type' => $type, 'unit_id' => DB::table('units')->where('symbol', $symbol)->value('id'), 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
            }
            $flour = DB::table('items')->where('code', 'DEMO-TPG')->value('id');
            $bread = DB::table('items')->where('code', 'DEMO-RTI')->value('id');
            $actor = User::where('email', 'persediaan@demo.test')->firstOrFail();
            if (! DB::table('recipes')->where('product_id', $bread)->exists()) {
                $id = DB::table('recipes')->insertGetId(['product_id' => $bread, 'version' => 1, 'yield_qty' => 100, 'created_by' => User::where('role', 'production')->value('id'), 'created_at' => now(), 'updated_at' => now()]);
                DB::table('recipe_lines')->insert(['recipe_id' => $id, 'item_id' => $flour, 'quantity' => '5.000']);
            }
            foreach ([[$flour, '20', '00000000-0000-4000-8000-000000000001'], [$bread, '10', '00000000-0000-4000-8000-000000000002']] as [$item, $qty, $key]) {
                if (! DB::table('stock_movements')->where('item_id', $item)->exists()) {
                    app(StockService::class)->post($actor, ['type' => 'opening', 'item_id' => $item, 'quantity' => $qty, 'reason' => 'Saldo awal sintetis DEMO', 'occurred_at' => now()->toDateString(), 'idempotency_key' => $key]);
                }
            }
        });
    }
}
