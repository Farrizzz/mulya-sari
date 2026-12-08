<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('units')->insertOrIgnore([
            ['symbol' => 'kg', 'scale' => 3],
            ['symbol' => 'liter', 'scale' => 3],
            ['symbol' => 'buah', 'scale' => 0],
        ]);

        if (! app()->environment('testing')) {
            DB::table('units')->insertOrIgnore([
                ['symbol' => 'gram', 'scale' => 3],
                ['symbol' => 'bal', 'scale' => 0],
            ]);
            $this->call(ItemSeeder::class);
        }
    }
}
