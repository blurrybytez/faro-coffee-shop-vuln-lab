<?php
declare(strict_types=1);

namespace Faro\Controllers;

use Faro\Support\Cart;

final class CartController extends BaseController
{
    public function show(): void
    {
        $details = Cart::sync();
        foreach ($details['notices'] as $notice) {
            flash('warning', $notice);
        }
        $this->view('cart', [
            'title' => 'Your cart — Faro Store',
            'cart' => $details,
        ]);
    }

    public function add(): void
    {
        $this->requireCsrf();
        $productId = (int) ($_POST['producto_id'] ?? 0);
        $qty = filter_var($_POST['cantidad'] ?? 1, FILTER_VALIDATE_INT);
        if ($qty === false) {
            $qty = 0;
        }
        $result = Cart::add($productId, (int) $qty);
        $this->backWith('/cart', $result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function update(): void
    {
        $this->requireCsrf();
        $productId = (int) ($_POST['producto_id'] ?? 0);
        $qty = filter_var($_POST['cantidad'] ?? 0, FILTER_VALIDATE_INT);
        if ($qty === false) {
            $qty = 0;
        }
        $result = Cart::setQuantity($productId, (int) $qty);
        flash($result['ok'] ? 'success' : 'error', $result['message']);
        $this->redirect('/cart');
    }

    public function remove(): void
    {
        $this->requireCsrf();
        Cart::remove((int) ($_POST['producto_id'] ?? 0));
        flash('success', 'We removed the product from your cart');
        $this->redirect('/cart');
    }
}
