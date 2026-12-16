<?php

namespace App\Services;

use Illuminate\Validation\ValidationException;

final class StockValuation
{
    /**
     * Validasi dan normalisasi input harga Rupiah (mendukung angka polos maupun titik ribuan Indonesia).
     */
    public static function parseRupiah(mixed $value, string $field = 'unit_price'): string
    {
        if ($value === null) {
            return '0.00';
        }

        if (! is_scalar($value) || is_bool($value)) {
            throw ValidationException::withMessages([$field => 'Harga satuan harus berupa angka yang valid.']);
        }

        $trimmed = trim((string) $value);
        if ($trimmed === '') {
            return '0.00';
        }

        $cleaned = trim((string) preg_replace('/^[Rr][Pp]\s*/', '', $trimmed));

        if (preg_match('/^\d{1,14}$/', $cleaned)) {
            return bcadd($cleaned, '0', 2);
        }

        // Format titik pemisah ribuan Indonesia (contoh: 240.000 atau 1.200.000 atau 240.000,50).
        if (preg_match('/^[1-9]\d{0,2}(?:\.\d{3})+(?:,\d{1,2})?$/', $cleaned)) {
            $normalized = str_replace(['.', ','], ['', '.'], $cleaned);

            return bcadd($normalized, '0', 2);
        }

        // Format desimal 1-2 angka di belakang koma atau titik (contoh: 240000.00 atau 240000,50).
        if (preg_match('/^\d{1,14}[.,]\d{1,2}$/', $cleaned)) {
            $normalized = str_replace(',', '.', $cleaned);

            return bcadd($normalized, '0', 2);
        }

        throw ValidationException::withMessages([
            $field => 'Masukkan harga satuan berupa angka nol atau positif yang valid (contoh: 240000 atau 240.000).',
        ]);
    }

    /**
     * Format angka desimal ke tampilan Indonesia (titik ribuan, koma desimal) tanpa ekor nol berlebih.
     */
    public static function formatCleanQuantity(string $value, int $maxDecimals): string
    {
        $scale = max(0, $maxDecimals);
        $rounded = self::roundHalfUp($value, $scale);

        $isNegative = str_starts_with($rounded, '-');
        $unsigned = $isNegative ? substr($rounded, 1) : $rounded;
        $parts = explode('.', $unsigned, 2);

        $intPart = ltrim($parts[0], '0');
        if ($intPart === '') {
            $intPart = '0';
        }
        $formattedInt = self::groupThousands($intPart);

        $fracPart = isset($parts[1]) ? rtrim($parts[1], '0') : '';
        if ($fracPart === '' && $formattedInt === '0') {
            $isNegative = false;
        }

        $sign = $isNegative ? '-' : '';

        return $fracPart !== ''
            ? $sign.$formattedInt.','.$fracPart
            : $sign.$formattedInt;
    }

    /**
     * Format nilai Rupiah bulat ke tampilan Indonesia (contoh: Rp 5.280.000).
     */
    public static function formatRupiah(string|int $rupiah): string
    {
        $rounded = self::roundHalfUp((string) $rupiah, 0);
        $isNegative = str_starts_with($rounded, '-') && $rounded !== '-0';
        $unsigned = ltrim($rounded, '-0');
        if ($unsigned === '') {
            $unsigned = '0';
        }

        return ($isNegative ? '-Rp ' : 'Rp ').self::groupThousands($unsigned);
    }

    /**
     * Hitung representasi tampilan kemasan dan nilai Rupiah suatu baris barang menggunakan BCMath.
     *
     * @return array{
     *     display_qty: string,
     *     display_unit: string,
     *     has_custom_pack: bool,
     *     base_equivalent_label: string|null,
     *     has_price: bool,
     *     unit_price_formatted: string|null,
     *     total_rupiah: string,
     *     total_formatted: string|null
     * }
     */
    public static function presentItem(object $item): array
    {
        $balance = bcadd((string) ($item->balance ?? '0'), '0', 3);
        $rawRatio = (string) ($item->conversion_ratio ?? '1');
        $ratio = is_numeric($rawRatio) && bccomp($rawRatio, '0', 3) > 0
            ? bcadd($rawRatio, '0', 3)
            : '1.000';

        $packUnit = trim((string) ($item->pack_unit ?? ''));
        $baseSymbol = (string) ($item->symbol ?? '');
        $baseScale = (int) ($item->scale ?? 3);

        $ratioDiffers = bccomp($ratio, '1.000', 3) !== 0;
        $hasCustomPack = $ratioDiffers
            || ($packUnit !== '' && mb_strtolower($packUnit) !== mb_strtolower($baseSymbol));

        $displayUnit = $packUnit !== ''
            ? $packUnit
            : ($ratioDiffers ? 'Kemasan' : $baseSymbol);

        $displayQty = $ratioDiffers
            ? self::formatCleanQuantity(bcdiv($balance, $ratio, 6), 2)
            : self::formatCleanQuantity($balance, $baseScale);

        $baseEquivalentLabel = $hasCustomPack
            ? 'setara '.self::formatCleanQuantity($balance, $baseScale).' '.$baseSymbol
            : null;

        $rawPrice = (string) ($item->unit_price ?? '0');
        $unitPrice = is_numeric($rawPrice) ? bcadd($rawPrice, '0', 2) : '0.00';
        $hasPrice = bccomp($unitPrice, '0.00', 2) > 0;

        if ($hasPrice) {
            $exactPacks = bcdiv($balance, $ratio, 12);
            $rawTotal = bcmul($exactPacks, $unitPrice, 4);
            $totalRupiah = self::roundHalfUp($rawTotal, 0);
            $unitPriceFormatted = self::formatRupiah($unitPrice);
            $totalFormatted = self::formatRupiah($totalRupiah);
        } else {
            $totalRupiah = '0';
            $unitPriceFormatted = null;
            $totalFormatted = null;
        }

        return [
            'display_qty' => $displayQty,
            'display_unit' => $displayUnit,
            'has_custom_pack' => $hasCustomPack,
            'base_equivalent_label' => $baseEquivalentLabel,
            'has_price' => $hasPrice,
            'unit_price_formatted' => $unitPriceFormatted,
            'total_rupiah' => $totalRupiah,
            'total_formatted' => $totalFormatted,
        ];
    }

    private static function roundHalfUp(string $value, int $scale): string
    {
        $workScale = $scale + 4;
        $normalized = bcadd($value, '0', $workScale);
        $offset = $scale === 0 ? '0.5' : '0.'.str_repeat('0', $scale).'5';

        if (bccomp($normalized, '0', $workScale) < 0) {
            return bcsub($normalized, $offset, $scale);
        }

        return bcadd($normalized, $offset, $scale);
    }

    private static function groupThousands(string $digits): string
    {
        $reversed = strrev($digits);
        $chunks = str_split($reversed, 3);

        return strrev(implode('.', $chunks));
    }
}
