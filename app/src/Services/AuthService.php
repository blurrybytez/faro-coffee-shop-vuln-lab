<?php
declare(strict_types=1);

namespace Faro\Services;

use Faro\Repositories\UserRepository;

final class AuthService
{
    public function __construct(private ?UserRepository $users = null)
    {
        $this->users ??= new UserRepository();
    }

    public function hashPassword(string $password): string
    {
        if (config('profile') === 'fixed') {
            return password_hash($password, PASSWORD_DEFAULT);
        }
        return md5($password);
    }

    public function verifyPassword(string $password, string $hash): bool
    {
        if (config('profile') === 'fixed') {
            return password_verify($password, $hash);
        }
        return md5($password) == $hash;
    }

    public function attempt(string $email, string $password): ?array
    {
        $user = $this->users->findByEmail(strtolower(trim($email)));
        if ($user === null) {
            return null;
        }
        return $this->verifyPassword($password, (string) $user['contrasena_hash']) ? $user : null;
    }
}
