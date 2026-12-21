<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pindahkan nama pengepul/rekan dari teks bebas di debts ke tabel partners,
     * lalu sambungkan setiap catatan ke rekannya lewat partner_id.
     */
    public function up(): void
    {
        Schema::create('partners', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('phone', 30)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::table('debts', function (Blueprint $table) {
            $table->foreignId('partner_id')->nullable()->after('id')->constrained('partners')->restrictOnDelete();
        });

        $now = now();
        $names = DB::table('debts')->pluck('partner_name')
            ->map(fn ($name) => trim((string) $name))
            ->filter(fn ($name) => $name !== '')
            ->unique()
            ->values();

        foreach ($names as $name) {
            $partnerId = DB::table('partners')->insertGetId([
                'name' => $name,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('debts')
                ->whereRaw('TRIM(partner_name) = ?', [$name])
                ->update(['partner_id' => $partnerId]);
        }

        // Catatan lama tanpa nama (seharusnya tidak ada) tetap disimpan di bawah satu rekan.
        if (DB::table('debts')->whereNull('partner_id')->exists()) {
            $fallbackId = DB::table('partners')->insertGetId([
                'name' => 'Tanpa nama',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            DB::table('debts')->whereNull('partner_id')->update(['partner_id' => $fallbackId]);
        }

        Schema::table('debts', function (Blueprint $table) {
            $table->foreignId('partner_id')->nullable(false)->change();
            $table->index(['partner_id', 'status', 'due_date']);
        });

        Schema::table('debts', function (Blueprint $table) {
            $table->dropColumn('partner_name');
        });
    }

    public function down(): void
    {
        Schema::table('debts', function (Blueprint $table) {
            $table->string('partner_name')->default('')->after('id');
        });

        foreach (DB::table('partners')->get(['id', 'name']) as $partner) {
            DB::table('debts')->where('partner_id', $partner->id)->update(['partner_name' => $partner->name]);
        }

        Schema::table('debts', function (Blueprint $table) {
            $table->dropIndex(['partner_id', 'status', 'due_date']);
            $table->dropConstrainedForeignId('partner_id');
        });

        Schema::dropIfExists('partners');
    }
};
