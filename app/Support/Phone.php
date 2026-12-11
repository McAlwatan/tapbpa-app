<?php

namespace App\Support;

class Phone
{
    /** Turns 0712345678, 712345678 or +255 712 345 678 into +255712345678. */
    public static function normalize(string $input): string
    {
        $digits = preg_replace('/\D+/', '', $input) ?? '';

        if (str_starts_with($digits, '255') && strlen($digits) === 12) {
            return '+' . $digits;
        }
        if (str_starts_with($digits, '0') && strlen($digits) === 10) {
            return '+255' . substr($digits, 1);
        }
        if (strlen($digits) === 9) {
            return '+255' . $digits;
        }

        return trim($input);
    }

    public static function isValid(string $normalized): bool
    {
        return (bool) preg_match('/^\+255[67]\d{8}$/', $normalized);
    }
}
