<?php
declare(strict_types=1);

namespace Faro\Repositories;

use Faro\Services\StatusTransitionException;
use Faro\Services\StockException;
use PDO;
use Throwable;

final class OrderRepository
{
    private const TRANSITIONS = [
        'pendiente' => ['preparando', 'cancelado'],
        'preparando' => ['enviado', 'cancelado'],
        'enviado' => ['entregado'],
        'entregado' => [],
        'cancelado' => [],
    ];

    private const ADMIN_COLUMNS = "o.id, o.numero, o.cliente_id, o.estado, o.metodo_pago, o.nombre_entrega, o.telefono,
        o.direccion, o.ciudad, o.referencia, o.subtotal, o.envio, o.total, o.creado_en, o.actualizado_en,
        u.nombre AS cliente_nombre, u.correo AS cliente_correo,
        (SELECT COALESCE(SUM(oi.cantidad), 0) FROM order_items oi WHERE oi.pedido_id = o.id) AS items_count";

    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? db();
    }

    public static function transitions(): array
    {
        return self::TRANSITIONS;
    }

    public function createOrder(int $userId, array $delivery, array $cart): array
    {
        if ($cart === []) {
            throw new StockException('Your cart is empty');
        }

        ksort($cart);
        $this->pdo->beginTransaction();
        try {
            $items = [];
            $subtotal = 0.0;

            $productStmt = $this->pdo->prepare('SELECT * FROM products WHERE id = ? FOR UPDATE');
            foreach ($cart as $productId => $qty) {
                $qty = (int) $qty;
                $productStmt->execute([(int) $productId]);
                $product = $productStmt->fetch();
                if (!$product || !(int) $product['activo']) {
                    throw new StockException('A product in your cart is no longer available');
                }
                if ((int) $product['stock'] < $qty) {
                    throw new StockException('Not enough stock for ' . $product['nombre'] . '. Available: ' . (int) $product['stock']);
                }
                $line = round((float) $product['precio'] * $qty, 2);
                $subtotal += $line;
                $items[] = [
                    'product' => $product,
                    'cantidad' => $qty,
                    'precio_unitario' => (float) $product['precio'],
                    'subtotal' => $line,
                ];
            }

            $subtotal = round($subtotal, 2);
            $shipping = $subtotal >= 100.0 ? 0.0 : 12.0;
            $total = round($subtotal + $shipping, 2);

            $insert = $this->pdo->prepare(
                'INSERT INTO orders (numero, cliente_id, estado, metodo_pago, nombre_entrega, telefono, direccion, ciudad, referencia, subtotal, envio, total, creado_en, actualizado_en)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())'
            );
            $insert->execute([
                'TMP-' . bin2hex(random_bytes(6)),
                $userId,
                'pendiente',
                'contra_entrega',
                $delivery['nombre_entrega'],
                $delivery['telefono'],
                $delivery['direccion'],
                $delivery['ciudad'],
                $delivery['referencia'],
                $subtotal,
                $shipping,
                $total,
            ]);
            $orderId = (int) $this->pdo->lastInsertId();
            $numero = 'FS-' . str_pad((string) $orderId, 6, '0', STR_PAD_LEFT);
            $this->pdo->prepare('UPDATE orders SET numero = ? WHERE id = ?')->execute([$numero, $orderId]);

            $itemInsert = $this->pdo->prepare(
                'INSERT INTO order_items (pedido_id, producto_id, sku, nombre_producto, precio_unitario, cantidad, subtotal)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $stockUpdate = $this->pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ?');
            foreach ($items as $item) {
                $itemInsert->execute([
                    $orderId,
                    (int) $item['product']['id'],
                    $item['product']['sku'],
                    $item['product']['nombre'],
                    $item['precio_unitario'],
                    $item['cantidad'],
                    $item['subtotal'],
                ]);
                $stockUpdate->execute([$item['cantidad'], (int) $item['product']['id']]);
            }

            $this->pdo->commit();
            return $this->findByNumero($numero);
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function findByNumero(string $numero): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM orders WHERE numero = ?');
        $stmt->execute([$numero]);
        return $stmt->fetch() ?: null;
    }

    public function items(int $orderId): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM order_items WHERE pedido_id = ? ORDER BY id ASC');
        $stmt->execute([$orderId]);
        return $stmt->fetchAll();
    }

    public function forCustomer(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT o.*, (SELECT COALESCE(SUM(oi.cantidad), 0) FROM order_items oi WHERE oi.pedido_id = o.id) AS items_count
             FROM orders o WHERE o.cliente_id = ? ORDER BY o.creado_en DESC, o.id DESC'
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    public function findByNumeroForCustomer(string $numero, int $userId): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM orders WHERE numero = ? AND cliente_id = ?');
        $stmt->execute([$numero, $userId]);
        return $stmt->fetch() ?: null;
    }

    public function findByNumeroForAdmin(string $numero): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT o.*, u.nombre AS cliente_nombre, u.correo AS cliente_correo
             FROM orders o JOIN users u ON u.id = o.cliente_id WHERE o.numero = ?'
        );
        $stmt->execute([$numero]);
        return $stmt->fetch() ?: null;
    }

    public function allAdmin(string $estado = '', string $q = ''): array
    {
        if (config('profile') === 'fixed') {
            $sql = 'SELECT ' . self::ADMIN_COLUMNS . ' FROM orders o JOIN users u ON u.id = o.cliente_id WHERE 1 = 1';
            $params = [];
            if ($estado !== '') {
                $sql .= ' AND o.estado = ?';
                $params[] = $estado;
            }
            if ($q !== '') {
                $sql .= ' AND (o.numero LIKE ? OR u.correo LIKE ?)';
                $like = '%' . $q . '%';
                $params[] = $like;
                $params[] = $like;
            }
            $sql .= ' ORDER BY o.creado_en DESC, o.id DESC';
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll();
        }

        $sql = 'SELECT ' . self::ADMIN_COLUMNS . ' FROM orders o JOIN users u ON u.id = o.cliente_id WHERE 1 = 1';
        if ($estado !== '') {
            $sql .= " AND o.estado = '" . $estado . "'";
        }
        if ($q !== '') {
            $sql .= " AND (o.numero LIKE '%" . $q . "%' OR u.correo LIKE '%" . $q . "%')";
        }
        $sql .= ' ORDER BY o.creado_en DESC, o.id DESC';
        return $this->pdo->query($sql)->fetchAll();
    }

    public function updateStatus(string $numero, string $newStatus): array
    {
        if (!array_key_exists($newStatus, self::TRANSITIONS)) {
            throw new StatusTransitionException('Invalid status');
        }

        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare('SELECT * FROM orders WHERE numero = ? FOR UPDATE');
            $stmt->execute([$numero]);
            $order = $stmt->fetch();
            if (!$order) {
                throw new StatusTransitionException("We couldn't find that order");
            }

            $current = $order['estado'];
            if (!in_array($newStatus, self::TRANSITIONS[$current] ?? [], true)) {
                throw new StatusTransitionException(
                    "You can't change an order from " . status_label($current) . ' to ' . status_label($newStatus)
                );
            }

            if ($newStatus === 'cancelado') {
                $items = $this->pdo->prepare('SELECT producto_id, cantidad FROM order_items WHERE pedido_id = ?');
                $items->execute([(int) $order['id']]);
                $restock = $this->pdo->prepare('UPDATE products SET stock = stock + ? WHERE id = ?');
                foreach ($items->fetchAll() as $item) {
                    if ($item['producto_id'] !== null) {
                        $restock->execute([(int) $item['cantidad'], (int) $item['producto_id']]);
                    }
                }
            }

            $this->pdo->prepare('UPDATE orders SET estado = ?, actualizado_en = NOW() WHERE id = ?')
                ->execute([$newStatus, (int) $order['id']]);
            $this->pdo->commit();
            return $this->findByNumero($numero);
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function pendingCount(): int
    {
        return (int) $this->pdo->query("SELECT COUNT(*) FROM orders WHERE estado = 'pendiente'")->fetchColumn();
    }

    public function totalOrders(): int
    {
        return (int) $this->pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
    }

    public function salesToday(): float
    {
        return (float) $this->pdo->query(
            "SELECT COALESCE(SUM(total), 0) FROM orders WHERE estado <> 'cancelado' AND DATE(creado_en) = CURDATE()"
        )->fetchColumn();
    }

    public function recentOrders(int $limit = 5): array
    {
        $sql = 'SELECT ' . self::ADMIN_COLUMNS . ' FROM orders o JOIN users u ON u.id = o.cliente_id
                ORDER BY o.creado_en DESC, o.id DESC LIMIT ' . max(1, $limit);
        return $this->pdo->query($sql)->fetchAll();
    }
}
