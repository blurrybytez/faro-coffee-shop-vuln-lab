<?php
declare(strict_types=1);

namespace Faro\Repositories;

use PDO;

final class ProductRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? db();
    }

    public function allAdmin(): array
    {
        return $this->pdo->query(
            'SELECT p.*, c.nombre AS categoria_nombre
             FROM products p
             JOIN categories c ON c.id = p.categoria_id
             ORDER BY p.activo DESC, p.id ASC'
        )->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT p.*, c.nombre AS categoria_nombre, c.slug AS categoria_slug
             FROM products p JOIN categories c ON c.id = p.categoria_id
             WHERE p.id = ?'
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function findBySlug(string $slug): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT p.*, c.nombre AS categoria_nombre, c.slug AS categoria_slug
             FROM products p JOIN categories c ON c.id = p.categoria_id
             WHERE p.slug = ?'
        );
        $stmt->execute([$slug]);
        return $stmt->fetch() ?: null;
    }

    public function findActiveBySlug(string $slug): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT p.*, c.nombre AS categoria_nombre, c.slug AS categoria_slug
             FROM products p JOIN categories c ON c.id = p.categoria_id
             WHERE p.slug = ? AND p.activo = 1'
        );
        $stmt->execute([$slug]);
        return $stmt->fetch() ?: null;
    }

    public function skuExists(string $sku, ?int $ignoreId = null): bool
    {
        if ($ignoreId !== null) {
            $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM products WHERE sku = ? AND id <> ?');
            $stmt->execute([$sku, $ignoreId]);
        } else {
            $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM products WHERE sku = ?');
            $stmt->execute([$sku]);
        }
        return (int) $stmt->fetchColumn() > 0;
    }

    public function catalog(string $q, string $categorySlug, string $sort, int $page = 1, int $perPage = 24): array
    {
        $where = ['p.activo = 1'];
        $params = [];

        if ($q !== '') {
            $where[] = '(p.nombre LIKE :q1 OR p.descripcion_corta LIKE :q2 OR p.descripcion_larga LIKE :q3)';
            $like = '%' . $q . '%';
            $params['q1'] = $like;
            $params['q2'] = $like;
            $params['q3'] = $like;
        }
        if ($categorySlug !== '') {
            $where[] = 'c.slug = :cat';
            $params['cat'] = $categorySlug;
        }

        $orderBy = match ($sort) {
            'price_asc' => 'p.precio ASC, p.nombre ASC',
            'price_desc' => 'p.precio DESC, p.nombre ASC',
            'newest' => 'p.creado_en DESC, p.id DESC',
            default => 'p.destacado DESC, p.id ASC',
        };

        $whereSql = implode(' AND ', $where);

        $count = $this->pdo->prepare(
            'SELECT COUNT(*) FROM products p JOIN categories c ON c.id = p.categoria_id WHERE ' . $whereSql
        );
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $page = max(1, $page);
        $offset = ($page - 1) * $perPage;
        $sql = 'SELECT p.*, c.nombre AS categoria_nombre, c.slug AS categoria_slug
                FROM products p JOIN categories c ON c.id = p.categoria_id
                WHERE ' . $whereSql . '
                ORDER BY ' . $orderBy . '
                LIMIT ' . $perPage . ' OFFSET ' . $offset;
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return ['items' => $stmt->fetchAll(), 'total' => $total, 'page' => $page, 'perPage' => $perPage];
    }

    public function featured(int $limit = 6): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT p.*, c.nombre AS categoria_nombre, c.slug AS categoria_slug
             FROM products p JOIN categories c ON c.id = p.categoria_id
             WHERE p.activo = 1 AND p.destacado = 1
             ORDER BY p.id ASC LIMIT ' . max(1, $limit)
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function related(int $categoryId, int $excludeId, int $limit = 4): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT p.*, c.nombre AS categoria_nombre, c.slug AS categoria_slug
             FROM products p JOIN categories c ON c.id = p.categoria_id
             WHERE p.activo = 1 AND p.categoria_id = ? AND p.id <> ?
             ORDER BY p.destacado DESC, p.id ASC LIMIT ' . max(1, $limit)
        );
        $stmt->execute([$categoryId, $excludeId]);
        return $stmt->fetchAll();
    }

    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO products (sku, nombre, slug, categoria_id, precio, stock, descripcion_corta, descripcion_larga, imagen, activo, destacado, creado_en)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())'
        );
        $stmt->execute([
            $data['sku'],
            $data['nombre'],
            $data['slug'],
            $data['categoria_id'],
            $data['precio'],
            $data['stock'],
            $data['descripcion_corta'],
            $data['descripcion_larga'],
            $data['imagen'],
            !empty($data['activo']) ? 1 : 0,
            !empty($data['destacado']) ? 1 : 0,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE products
             SET nombre = ?, categoria_id = ?, precio = ?, stock = ?, descripcion_corta = ?, descripcion_larga = ?, imagen = ?, destacado = ?
             WHERE id = ?'
        );
        $stmt->execute([
            $data['nombre'],
            $data['categoria_id'],
            $data['precio'],
            $data['stock'],
            $data['descripcion_corta'],
            $data['descripcion_larga'],
            $data['imagen'],
            !empty($data['destacado']) ? 1 : 0,
            $id,
        ]);
    }

    public function setActive(int $id, bool $active): void
    {
        $stmt = $this->pdo->prepare('UPDATE products SET activo = ? WHERE id = ?');
        $stmt->execute([$active ? 1 : 0, $id]);
    }

    public function activeCount(): int
    {
        return (int) $this->pdo->query('SELECT COUNT(*) FROM products WHERE activo = 1')->fetchColumn();
    }

    public function lowStock(int $threshold = 4): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT p.*, c.nombre AS categoria_nombre FROM products p JOIN categories c ON c.id = p.categoria_id
             WHERE p.activo = 1 AND p.stock <= ? ORDER BY p.stock ASC, p.nombre ASC LIMIT 6'
        );
        $stmt->execute([$threshold]);
        return $stmt->fetchAll();
    }

    public function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = slugify($name);
        $slug = $base;
        $i = 2;
        while (true) {
            if ($ignoreId !== null) {
                $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM products WHERE slug = ? AND id <> ?');
                $stmt->execute([$slug, $ignoreId]);
            } else {
                $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM products WHERE slug = ?');
                $stmt->execute([$slug]);
            }
            if ((int) $stmt->fetchColumn() === 0) {
                return $slug;
            }
            $slug = $base . '-' . $i;
            $i++;
        }
    }
}
