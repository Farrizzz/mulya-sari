<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ItemSeeder extends Seeder
{
    public function run(): void
    {
        $buahId = DB::table('units')->where('symbol', 'buah')->value('id');
        if (! $buahId) {
            return;
        }

        $now = now();
        $products = [
            ['code' => 'ROTI-001', 'name' => 'Roti Manis'],
            ['code' => 'PIA-001', 'name' => 'Pia Kacang Hijau'],
            ['code' => 'PIA-002', 'name' => 'Pia Cokelat'],
        ];

        foreach ($products as $product) {
            DB::table('items')->insertOrIgnore([
                'code' => $product['code'],
                'name' => $product['name'],
                'type' => 'BREAD',
                'unit_id' => $buahId,
                'unit_price' => 0,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }
}
