<?php
declare(strict_types=1);

namespace Faro\Support;

use Faro\Repositories\ProductRepository;

final class Cart
{
    public static function raw(): array
    {
        $cart = $_SESSION['cart'] ?? [];
        return is_array($cart) ? $cart : [];
    }

    public static function count(): int
    {
        return array_sum(array_map('intval', self::raw()));
    }

    public static function clear(): void
    {
        $_SESSION['cart'] = [];
    }

    public static function add(int $productId, int $qty): array
    {
        if ($qty < 1 || $qty > 10) {
            return ['ok' => false, 'message' => 'Quantity must be between 1 and 10 units'];
        }
        $product = (new ProductRepository())->find($productId);
        if ($product === null || !(int) $product['activo'] || (int) $product['stock'] <= 0) {
            return ['ok' => false, 'message' => 'This product is no longer available'];
        }
        $cart = self::raw();
        $current = (int) ($cart[$productId] ?? 0);
        $newQty = $current + $qty;
        if ($newQty > 10) {
            return ['ok' => false, 'message' => 'Maximum 10 units per product'];
        }
        if ($newQty > (int) $product['stock']) {
            return ['ok' => false, 'message' => 'Only ' . (int) $product['stock'] . ' units available'];
        }
        $cart[$productId] = $newQty;
        $_SESSION['cart'] = $cart;
        return ['ok' => true, 'message' => 'We added the product to your cart'];
    }

    public static function setQuantity(int $productId, int $qty): array
    {
        if ($qty < 1 || $qty > 10) {
            return ['ok' => false, 'message' => 'Quantity must be between 1 and 10 units'];
        }
        $product = (new ProductRepository())->find($productId);
        if ($product === null) {
            return ['ok' => false, 'message' => 'This product is no longer available'];
        }
        if (!(int) $product['activo'] || (int) $product['stock'] <= 0) {
            return ['ok' => false, 'message' => 'This product is no longer available'];
        }
        if ($qty > (int) $product['stock']) {
            return ['ok' => false, 'message' => 'Only ' . (int) $product['stock'] . ' units available'];
        }
        $cart = self::raw();
        $cart[$productId] = $qty;
        $_SESSION['cart'] = $cart;
        return ['ok' => true, 'message' => 'We updated your cart'];
    }

    public static function remove(int $productId): void
    {
        $cart = self::raw();
        unset($cart[$productId]);
        $_SESSION['cart'] = $cart;
    }

    /** @return array{items: array, subtotal: float, shipping: float, total: float, count: int, notices: string[]} */
    public static function sync(): array
    {
        $products = new ProductRepository();
        $cart = self::raw();
        $notices = [];

        foreach ($cart as $productId => $qty) {
            $qty = (int) $qty;
            $product = $products->find((int) $productId);
            if ($product === null || !(int) $product['activo'] || (int) $product['stock'] <= 0) {
                unset($cart[$productId]);
                $notices['removed'] = 'We removed a product that is no longer available';
                continue;
            }
            if ($qty > (int) $product['stock']) {
                $cart[$productId] = (int) $product['stock'];
                $notices['adjusted'] = 'We adjusted the quantity of a product based on available stock';
            } elseif ($qty < 1) {
                unset($cart[$productId]);
                $notices['removed'] = 'We removed a product that is no longer available';
            }
        }
        $_SESSION['cart'] = $cart;

        $details = self::details($cart, $products);
        $details['notices'] = array_values($notices);
        return $details;
    }

    public static function details(?array $cart = null, ?ProductRepository $products = null): array
    {
        $cart ??= self::raw();
        $products ??= new ProductRepository();
        $items = [];
        $subtotal = 0.0;
        $count = 0;

        foreach ($cart as $productId => $qty) {
            $product = $products->find((int) $productId);
            if ($product === null) {
                continue;
            }
            $qty = (int) $qty;
            $line = round((float) $product['precio'] * $qty, 2);
            $subtotal += $line;
            $count += $qty;
            $items[] = [
                'product' => $product,
                'qty' => $qty,
                'subtotal' => $line,
            ];
        }

        $subtotal = round($subtotal, 2);
        $shipping = $subtotal >= 100.0 ? 0.0 : 12.0;
        if ($subtotal <= 0.0) {
            $shipping = 0.0;
        }

        return [
            'items' => $items,
            'subtotal' => $subtotal,
            'shipping' => $shipping,
            'total' => round($subtotal + $shipping, 2),
            'count' => $count,
            'notices' => [],
        ];
    }

    public static function validateForCheckout(): ?string
    {
        $cart = self::raw();
        if ($cart === []) {
            return 'Your cart is empty';
        }
        $products = new ProductRepository();
        foreach ($cart as $productId => $qty) {
            $product = $products->find((int) $productId);
            if ($product === null || !(int) $product['activo']) {
                return 'A product in your cart is no longer available';
            }
            if ((int) $product['stock'] < (int) $qty) {
                return 'Not enough stock for ' . $product['nombre'] . '. Available: ' . (int) $product['stock'];
            }
        }
        return null;
    }
}
