<?php

namespace App\Services;

/**
 * Helper mandiri untuk mengklasifikasikan kondisi stok bahan baku
 * (habis, menipis, atau aman) berdasarkan saldo dan batas minimum.
 *
 * Kelas ini tidak bergantung pada database maupun layanan lain,
 * sehingga aman dipakai di controller, view, atau command kapan pun dibutuhkan.
 */
final class StockAlert
{
    public const EMPTY = 'habis';

    public const LOW = 'menipis';

    public const SAFE = 'aman';

    private const LABELS = [
        self::EMPTY => 'Stok habis',
        self::LOW => 'Stok menipis',
        self::SAFE => 'Stok aman',
    ];

    /**
     * Tentukan status stok. Saldo <= 0 dianggap habis, saldo <= minimum dianggap menipis.
     * Nilai yang tidak valid diperlakukan sebagai 0 agar tidak pernah melempar exception.
     */
    public static function status(string|int|float|null $balance, string|int|float|null $minimum = 0): string
    {
        $balance = self::normalize($balance);
        $minimum = self::normalize($minimum);

        if (bccomp($balance, '0', 3) <= 0) {
            return self::EMPTY;
        }

        if (bccomp($balance, $minimum, 3) <= 0) {
            return self::LOW;
        }

        return self::SAFE;
    }

    /**
     * Label siap tampil dalam bahasa Indonesia untuk suatu status.
     */
    public static function label(string $status): string
    {
        return self::LABELS[$status] ?? 'Status tidak dikenal';
    }

    /**
     * Apakah stok perlu segera diisi ulang (habis atau menipis).
     */
    public static function needsRestock(string|int|float|null $balance, string|int|float|null $minimum = 0): bool
    {
        return self::status($balance, $minimum) !== self::SAFE;
    }

    private static function normalize(string|int|float|null $value): string
    {
        $value = str_replace(',', '.', trim((string) ($value ?? '0')));

        return preg_match('/^-?\d+(?:\.\d+)?$/', $value) ? bcadd($value, '0', 3) : '0.000';
    }
}
