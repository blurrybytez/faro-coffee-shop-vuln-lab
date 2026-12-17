<?php
declare(strict_types=1);

namespace Faro\Repositories;

use PDO;

final class UserRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? db();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM users WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM users WHERE correo = ?');
        $stmt->execute([$email]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function emailExists(string $email, ?int $ignoreId = null): bool
    {
        if ($ignoreId !== null) {
            $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM users WHERE correo = ? AND id <> ?');
            $stmt->execute([$email, $ignoreId]);
        } else {
            $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM users WHERE correo = ?');
            $stmt->execute([$email]);
        }
        return (int) $stmt->fetchColumn() > 0;
    }

    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO users (nombre, correo, contrasena_hash, rol, creado_en) VALUES (?, ?, ?, ?, NOW())'
        );
        $stmt->execute([
            $data['nombre'],
            $data['correo'],
            $data['contrasena_hash'],
            $data['rol'],
        ]);
        return (int) $this->pdo->lastInsertId();
    }
}
