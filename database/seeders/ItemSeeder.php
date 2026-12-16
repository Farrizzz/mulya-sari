<?php

namespace Database\Seeders;

use App\Http\Controllers\InventoryController;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ItemSeeder extends Seeder
{
    public function run(): void
    {
        $buahId = DB::table('units')->where('symbol', 'buah')->value('id');
        if (! $buahId) {
            return;
        }

        $hasPackUnit = Schema::hasColumn('items', 'pack_unit');
        $hasRatio = Schema::hasColumn('items', 'conversion_ratio');

        $now = now();
        $products = [
            ['code' => 'ROTI-001', 'name' => 'Roti Manis'],
            ['code' => 'PIA-001', 'name' => 'Pia Kacang Hijau'],
            ['code' => 'PIA-002', 'name' => 'Pia Cokelat'],
        ];

        foreach ($products as $product) {
            $payload = [
                'code' => $product['code'],
                'name' => $product['name'],
                'type' => 'BREAD',
                'unit_id' => $buahId,
                'unit_price' => 0,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            if ($hasPackUnit) {
                $payload['pack_unit'] = 'Bal';
            }
            if ($hasRatio) {
                $payload['conversion_ratio'] = InventoryController::BUAH_PER_BAL;
            }

            DB::table('items')->insertOrIgnore($payload);
        }
    }
}
