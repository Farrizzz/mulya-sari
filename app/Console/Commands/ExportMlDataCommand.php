<?php

namespace App\Console\Commands;

use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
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
    protected $signature = 'export:ml-data
        {--output= : Lokasi simpan CSV tunggal tepung kustom (default: storage/app/pemakaian_tepung.csv)}
        {--multi-output= : Lokasi simpan CSV 6 bahan utama kustom (default: storage/app/pemakaian_bahan_utama.csv)}';

    /**
     * Deskripsi command Artisan.
     *
     * @var string
     */
    protected $description = 'Ekspor dataset harian pemakaian 6 bahan baku utama Mulia Sari ke CSV untuk pelatihan XGBoost';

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
        $hasCustomSingleOutput = is_string($customOutput) && trim($customOutput) !== '';
        $outputPath = $hasCustomSingleOutput
            ? trim($customOutput)
            : storage_path('app/pemakaian_tepung.csv');

        File::ensureDirectoryExists(dirname($outputPath));

        $handle = fopen($outputPath, 'wb');
        if ($handle === false) {
            throw new RuntimeException("Gagal membuka file tujuan untuk penulisan: {$outputPath}");
        }

        try {
            fputcsv($handle, ['tanggal', 'total_terpakai']);

            foreach ($dailyRows as $row) {
                $dateFormatted = CarbonImmutable::parse((string) $row->tanggal)->format('Y-m-d');
                $rawAmount = (string) $row->total_terpakai;

                $amountInKg = $flour->symbol === 'gram'
                    ? bcdiv($rawAmount, '1000', 3)
                    : bcadd($rawAmount, '0', 3);

                fputcsv($handle, [$dateFormatted, $this->formatCleanDecimal($amountInKg)]);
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

        $customMultiOutput = $this->option('multi-output');
        $hasCustomMultiOutput = is_string($customMultiOutput) && trim($customMultiOutput) !== '';

        if ($hasCustomMultiOutput || ! $hasCustomSingleOutput) {
            $multiOutputPath = $hasCustomMultiOutput
                ? trim($customMultiOutput)
                : storage_path('app/pemakaian_bahan_utama.csv');

            $exportedCount = $this->exportKeyMaterialsCsv($multiOutputPath);
            $this->info(sprintf(
                'Berhasil mengekspor %d baris multi-bahan utama ke: %s',
                $exportedCount,
                $multiOutputPath,
            ));
        }

        return self::SUCCESS;
    }

    /**
     * Ekspor deret waktu harian kontinyu untuk 6 bahan utama ke satu CSV terpadu.
     */
    private function exportKeyMaterialsCsv(string $multiOutputPath): int
    {
        /** @var list<array{code: string, name: string, category?: string, include_negative_adjustments?: bool}> $configured */
        $configured = config('services.ml.materials', []);

        $resolvedItems = [];
        $dailyByCode = [];
        $minDate = null;
        $maxDate = null;

        foreach ($configured as $spec) {
            $code = (string) $spec['code'];
            $name = (string) $spec['name'];
            $includeNegativeAdjustments = (bool) ($spec['include_negative_adjustments'] ?? false);

            $item = DB::table('items')
                ->join('units', 'units.id', '=', 'items.unit_id')
                ->where('items.type', 'RAW_MATERIAL')
                ->where(function ($query) use ($code, $name): void {
                    $query->where('items.code', $code)
                        ->orWhereRaw('LOWER(items.name) = ?', [mb_strtolower($name)]);
                })
                ->orderByRaw('CASE WHEN items.code = ? THEN 0 ELSE 1 END', [$code])
                ->first(['items.id', 'items.code', 'items.name', 'units.symbol']);

            if (! $item) {
                continue;
            }

            $rows = DB::table('stock_movements as sm')
                ->join('stock_transactions as st', 'st.id', '=', 'sm.transaction_id')
                ->where('sm.item_id', $item->id)
                ->where('sm.status', 'POSTED')
                ->where('st.status', 'POSTED')
                ->where(function ($query) use ($includeNegativeAdjustments): void {
                    $query->where('sm.type', 'PRODUCTION_CONSUMPTION');
                    if ($includeNegativeAdjustments) {
                        $query->orWhere(function ($adjQuery): void {
                            $adjQuery->where('sm.type', 'ADJUSTMENT')
                                ->where('sm.quantity_delta', '<', 0);
                        });
                    }
                })
                ->groupBy('st.occurred_at')
                ->orderBy('st.occurred_at', 'asc')
                ->selectRaw('st.occurred_at as tanggal, SUM(-sm.quantity_delta) as total_terpakai')
                ->get();

            $map = [];
            foreach ($rows as $row) {
                $dateKey = CarbonImmutable::parse((string) $row->tanggal)->format('Y-m-d');
                $map[$dateKey] = bcadd((string) $row->total_terpakai, '0', 3);

                if ($minDate === null || $dateKey < $minDate) {
                    $minDate = $dateKey;
                }
                if ($maxDate === null || $dateKey > $maxDate) {
                    $maxDate = $dateKey;
                }
            }

            $resolvedItems[$code] = $item;
            $dailyByCode[$code] = $map;
        }

        File::ensureDirectoryExists(dirname($multiOutputPath));
        $handle = fopen($multiOutputPath, 'wb');
        if ($handle === false) {
            throw new RuntimeException("Gagal membuka file tujuan untuk penulisan: {$multiOutputPath}");
        }

        $rowCount = 0;

        try {
            fputcsv($handle, ['kode_barang', 'nama_barang', 'satuan', 'tanggal', 'total_terpakai']);

            if ($minDate !== null && $maxDate !== null) {
                $dates = [];
                foreach (CarbonPeriod::create($minDate, '1 day', $maxDate) as $day) {
                    $dates[] = $day->format('Y-m-d');
                }

                foreach ($resolvedItems as $code => $item) {
                    foreach ($dates as $dateStr) {
                        $rawAmount = $dailyByCode[$code][$dateStr] ?? '0.000';
                        fputcsv($handle, [
                            $item->code,
                            $item->name,
                            $item->symbol,
                            $dateStr,
                            $this->formatCleanDecimal($rawAmount),
                        ]);
                        $rowCount++;
                    }
                }
            }
        } finally {
            fclose($handle);
        }

        return $rowCount;
    }

    private function formatCleanDecimal(string $value): string
    {
        $clean = rtrim(rtrim(number_format((float) $value, 3, '.', ''), '0'), '.');
        if ($clean === '' || $clean === '-0') {
            return '0';
        }

        return $clean;
    }
}
