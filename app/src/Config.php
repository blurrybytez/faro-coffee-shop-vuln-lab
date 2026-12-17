<?php
declare(strict_types=1);

namespace Faro;

final class Config
{
    private static ?array $values = null;

    public static function get(?string $key = null, mixed $default = null): mixed
    {
        if (self::$values === null) {
            self::$values = require BASE_PATH . '/config/config.php';
        }
        if ($key === null) {
            return self::$values;
        }
        return self::$values[$key] ?? $default;
    }
}
