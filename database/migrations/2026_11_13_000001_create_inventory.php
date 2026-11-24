<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('role')->default('owner');
            $t->boolean('is_active')->default(true);
            $t->boolean('can_adjust')->default(false);
        });
        Schema::create('units', function (Blueprint $t) {
            $t->id();
            $t->string('symbol', 12)->unique();
            $t->unsignedSmallInteger('scale');
        });
        Schema::create('items', function (Blueprint $t) {
            $t->id();
            $t->string('code', 40)->unique();
            $t->string('name', 120);
            $t->string('type');
            $t->foreignId('unit_id')->constrained();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });
        Schema::create('recipes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained('items');
            $t->unsignedInteger('version');
            $t->unsignedInteger('yield_qty');
            $t->foreignId('created_by')->constrained('users');
            $t->timestamps();
            $t->unique(['product_id', 'version']);
        });
        Schema::create('recipe_lines', function (Blueprint $t) {
            $t->id();
            $t->foreignId('recipe_id')->constrained();
            $t->foreignId('item_id')->constrained('items');
            $t->decimal('quantity', 16, 3);
            $t->unique(['recipe_id', 'item_id']);
        });
        Schema::create('stock_transactions', function (Blueprint $t) {
            $t->id();
            $t->string('reference')->unique();
            $t->uuid('idempotency_key');
            $t->string('request_hash', 64);
            $t->string('type');
            $t->string('status')->default('POSTED');
            $t->date('occurred_at');
            $t->text('reason');
            $t->foreignId('original_id')->nullable()->constrained('stock_transactions');
            $t->foreignId('created_by')->constrained('users');
            $t->timestamps();
            $t->unique(['created_by', 'idempotency_key']);
        });
        Schema::create('production_batches', function (Blueprint $t) {
            $t->id();
            $t->foreignId('transaction_id')->unique()->constrained('stock_transactions');
            $t->string('batch_reference', 80)->unique();
            $t->foreignId('recipe_id')->constrained();
            $t->foreignId('product_id')->constrained('items');
            $t->unsignedInteger('actual_output');
            $t->timestamps();
        });
        Schema::create('stock_movements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('transaction_id')->constrained('stock_transactions');
            $t->foreignId('item_id')->constrained('items');
            $t->string('type');
            $t->string('status')->default('POSTED');
            $t->decimal('quantity_delta', 16, 3);
            $t->decimal('balance_after', 16, 3);
            $t->timestamps();
            $t->unique(['transaction_id', 'item_id']);
            $t->index(['item_id', 'status']);
        });
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE items ADD CHECK (type IN ('RAW_MATERIAL','BREAD'))");
            DB::statement('ALTER TABLE units ADD CHECK (scale BETWEEN 0 AND 3)');
            DB::statement('ALTER TABLE recipes ADD CHECK (yield_qty > 0)');
            DB::statement('ALTER TABLE recipe_lines ADD CHECK (quantity > 0)');
            DB::statement("ALTER TABLE stock_movements ADD CHECK (balance_after >= 0), ADD CHECK (status = 'POSTED')");
            DB::statement("ALTER TABLE stock_transactions ADD CHECK (status = 'POSTED')");
            DB::statement("CREATE UNIQUE INDEX one_opening_per_item ON stock_movements(item_id) WHERE type = 'OPENING'");
            DB::unprepared("CREATE OR REPLACE FUNCTION reject_stock_mutation() RETURNS trigger AS $$ BEGIN RAISE EXCEPTION 'Posted stock records are immutable'; END; $$ LANGUAGE plpgsql");
            foreach (['stock_movements', 'stock_transactions', 'production_batches', 'recipes', 'recipe_lines'] as $table) {
                DB::statement("CREATE TRIGGER immutable_{$table} BEFORE UPDATE OR DELETE ON {$table} FOR EACH ROW EXECUTE FUNCTION reject_stock_mutation()");
            }
        }
    }

    public function down(): void
    {
        foreach (['stock_movements', 'production_batches', 'stock_transactions', 'recipe_lines', 'recipes', 'items', 'units'] as $table) {
            Schema::dropIfExists($table);
        }
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('DROP FUNCTION IF EXISTS reject_stock_mutation()');
        }
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['role', 'is_active', 'can_adjust']));
    }
};
