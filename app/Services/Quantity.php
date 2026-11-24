<?php

namespace App\Services;

use Illuminate\Validation\ValidationException;

final class Quantity
{
    public static function parse(mixed $value, int $scale, string $field, bool $signed = false, bool $zero = false): string
    {
        if (! is_scalar($value) || is_bool($value)) {
            throw ValidationException::withMessages([$field => 'Jumlah harus berupa angka.']);
        }
        $value = str_replace(',', '.', trim((string) $value));
        $pattern = $scale === 0 ? '/^-?\d{1,9}$/' : '/^-?\d{1,9}(?:\.\d{1,'.$scale.'})?$/';
        if (! preg_match($pattern, $value) || (! $signed && bccomp($value, '0', 3) < 0) || (! $zero && bccomp($value, '0', 3) === 0)) {
            throw ValidationException::withMessages([$field => 'Masukkan jumlah '.($signed ? 'perubahan' : ($zero ? 'nol atau positif' : 'positif'))." dengan maksimal {$scale} desimal dan 9 digit sebelum desimal."]);
        }

        return bcadd($value, '0', 3);
    }
}
