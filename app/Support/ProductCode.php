<?php

namespace App\Support;

final class ProductCode
{
    public static function normalize(mixed $raw): ?string
    {
        if ($raw === null) {
            return null;
        }

        if (is_float($raw) || is_int($raw)) {
            if (is_float($raw) && floor($raw) !== $raw) {
                return null;
            }

            $raw = (string) (int) $raw;
        }

        $code = trim((string) $raw);

        if ($code === '') {
            return null;
        }

        return $code;
    }

    /**
     * برای تطبیق کد Excel (بدون صفر اول) با کاتالوگ.
     *
     * @return list<string>
     */
    public static function lookupVariants(?string $code): array
    {
        $code = self::normalize($code);
        if ($code === null) {
            return [];
        }

        $variants = [$code];
        $trimmed = ltrim($code, '0');
        if ($trimmed !== '' && $trimmed !== $code) {
            $variants[] = $trimmed;
        }

        if ($trimmed !== '') {
            foreach ([8, 10, 12, 13, 14] as $length) {
                if (strlen($trimmed) <= $length) {
                    $variants[] = str_pad($trimmed, $length, '0', STR_PAD_LEFT);
                }
            }
        }

        return array_values(array_unique($variants));
    }
}