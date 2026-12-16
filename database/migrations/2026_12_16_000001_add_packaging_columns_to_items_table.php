<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('items', function (Blueprint $table): void {
            $table->string('pack_unit', 30)->nullable();
            $table->decimal('conversion_ratio', 16, 3)->default(1);
        });

        DB::table('items')->whereNull('unit_price')->update(['unit_price' => 0]);

        if (DB::getDriverName() === 'pgsql') {
            DB::unprepared(<<<'SQL'
DO $$
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM pg_constraint
        WHERE conname = 'items_conversion_ratio_positive'
        AND conrelid = 'items'::regclass
    ) THEN
        ALTER TABLE items
        ADD CONSTRAINT items_conversion_ratio_positive CHECK (conversion_ratio > 0);
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM pg_constraint
        WHERE conname = 'items_unit_price_non_negative'
        AND conrelid = 'items'::regclass
    ) THEN
        ALTER TABLE items
        ADD CONSTRAINT items_unit_price_non_negative CHECK (unit_price >= 0);
    END IF;
END $$;
SQL);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE items DROP CONSTRAINT IF EXISTS items_conversion_ratio_positive');
            DB::statement('ALTER TABLE items DROP CONSTRAINT IF EXISTS items_unit_price_non_negative');
        }

        Schema::table('items', function (Blueprint $table): void {
            $table->dropColumn(['pack_unit', 'conversion_ratio']);
        });
    }
};
