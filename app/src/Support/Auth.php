<?php
declare(strict_types=1);

namespace Faro\Support;

use Faro\Repositories\UserRepository;

final class Auth
{
    private static ?array $user = null;
    private static bool $loaded = false;

    public static function user(): ?array
    {
        if (!self::$loaded) {
            self::$loaded = true;
            $id = (int) ($_SESSION['user_id'] ?? 0);
            self::$user = $id > 0 ? (new UserRepository())->findById($id) : null;
            if ($id > 0 && self::$user === null) {
                unset($_SESSION['user_id']);
            }
        }
        return self::$user;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function id(): ?int
    {
        $user = self::user();
        return $user ? (int) $user['id'] : null;
    }

    public static function is(string $role): bool
    {
        $user = self::user();
        return $user !== null && $user['rol'] === $role;
    }

    public static function login(array $user): void
    {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        self::$user = $user;
        self::$loaded = true;
    }

    public static function logout(): void
    {
        unset($_SESSION['user_id'], $_SESSION['cart']);
        session_regenerate_id(true);
        self::$user = null;
        self::$loaded = true;
    }

    public static function forget(): void
    {
        self::$user = null;
        self::$loaded = false;
    }
}
