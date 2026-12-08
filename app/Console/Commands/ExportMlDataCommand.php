<?php

namespace App\Console\Commands;

use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;

class ExportMlDataCommand extends Command
{
    /**
     * Nama dan argumen command Artisan.
     *
     * @var string
     */
    protected $signature = 'export:ml-data {--output= : Lokasi simpan CSV kustom (default: storage/app/pemakaian_tepung.csv)}';

    /**
     * Deskripsi command Artisan.
     *
     * @var string
     */
    protected $description = 'Ekspor dataset harian pemakaian Tepung terigu (Buku 2) ke pemakaian_tepung.csv untuk pelatihan XGBoost';

    /**
     * Jalankan ekstraksi dan ekspor CSV dataset Machine Learning.
     */
    public function handle(): int
    {
        $flour = DB::table('items')
            ->join('units', 'units.id', '=', 'items.unit_id')
            ->where('items.type', 'RAW_MATERIAL')
            ->where(function ($query): void {
                $query->whereRaw('LOWER(items.name) = ?', ['tepung terigu'])
                    ->orWhere('items.code', 'BB-TPG')
                    ->orWhereRaw('LOWER(items.name) LIKE ?', ['tepung terigu%']);
            })
            ->orderByRaw("CASE WHEN LOWER(items.name) = 'tepung terigu' THEN 0 WHEN items.code = 'BB-TPG' THEN 1 ELSE 2 END")
            ->first(['items.id', 'items.code', 'items.name', 'units.symbol']);

        if (! $flour) {
            $this->error('Item bahan baku "Tepung terigu" tidak ditemukan di database. Jalankan seeder terlebih dahulu.');

            return self::FAILURE;
        }

        // Tarik pemakaian bahan baku Buku 2 (PRODUCTION_CONSUMPTION bernilai negatif di stock_movements, dinegasikan menjadi positif).
        $dailyRows = DB::table('stock_movements as sm')
            ->join('stock_transactions as st', 'st.id', '=', 'sm.transaction_id')
            ->where('sm.item_id', $flour->id)
            ->where('sm.type', 'PRODUCTION_CONSUMPTION')
            ->where('sm.status', 'POSTED')
            ->where('st.status', 'POSTED')
            ->groupBy('st.occurred_at')
            ->orderBy('st.occurred_at', 'asc')
            ->selectRaw('st.occurred_at as tanggal, SUM(-sm.quantity_delta) as total_terpakai')
            ->get();

        if ($dailyRows->isEmpty()) {
            $this->warn("Belum ada riwayat pemakaian Buku 2 untuk '{$flour->name}' ({$flour->code}).");
        }

        $customOutput = $this->option('output');
        $outputPath = is_string($customOutput) && trim($customOutput) !== ''
            ? trim($customOutput)
            : storage_path('app/pemakaian_tepung.csv');

        File::ensureDirectoryExists(dirname($outputPath));

        $handle = fopen($outputPath, 'wb');
        if ($handle === false) {
            throw new RuntimeException("Gagal membuka file tujuan untuk penulisan: {$outputPath}");
        }

        try {
            // Header wajib 2 kolom: tanggal, total_terpakai
            fputcsv($handle, ['tanggal', 'total_terpakai']);

            foreach ($dailyRows as $row) {
                $dateFormatted = CarbonImmutable::parse((string) $row->tanggal)->format('Y-m-d');
                $rawAmount = (string) $row->total_terpakai;

                $amountInKg = $flour->symbol === 'gram'
                    ? bcdiv($rawAmount, '1000', 3)
                    : bcadd($rawAmount, '0', 3);

                $cleanFloatKg = rtrim(rtrim(number_format((float) $amountInKg, 3, '.', ''), '0'), '.');
                if ($cleanFloatKg === '' || $cleanFloatKg === '-0') {
                    $cleanFloatKg = '0';
                }

                fputcsv($handle, [$dateFormatted, $cleanFloatKg]);
            }
        } finally {
            fclose($handle);
        }

        $this->info(sprintf(
            'Berhasil mengekspor %d baris harian "%s" ke: %s',
            $dailyRows->count(),
            $flour->name,
            $outputPath,
        ));

        return self::SUCCESS;
    }
}
