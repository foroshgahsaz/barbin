<?php

namespace App\Support;

final class SalesPdfGenerationContext
{
    private static string $profile = 'customer';

    public static function profile(): string
    {
        return self::$profile;
    }

    public static function isMessenger(): bool
    {
        return self::$profile === 'messenger';
    }

    /**
     * @return \Closure(): void
     */
    public static function using(string $profile, callable $callback): mixed
    {
        $previous = self::$profile;
        self::$profile = $profile;

        try {
            return $callback();
        } finally {
            self::$profile = $previous;
        }
    }
}