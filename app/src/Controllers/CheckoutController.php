<?php
declare(strict_types=1);

namespace Faro\Controllers;

use Faro\Repositories\OrderRepository;
use Faro\Services\StockException;
use Faro\Support\Auth;
use Faro\Support\Cart;

final class CheckoutController extends BaseController
{
    public function show(): void
    {
        $user = $this->requireRole('cliente');
        if (Cart::raw() === []) {
            flash('warning', 'Your cart is empty');
            $this->redirect('/cart');
        }
        $stockError = Cart::validateForCheckout();
        if ($stockError !== null) {
            flash('error', $stockError);
            $this->redirect('/cart');
        }

        $this->view('checkout', [
            'title' => 'Checkout — Faro Store',
            'cart' => Cart::details(),
            'old' => [
                'nombre_entrega' => $user['nombre'],
                'telefono' => '',
                'direccion' => '',
                'ciudad' => '',
                'referencia' => '',
            ],
            'errors' => [],
        ]);
    }

    public function store(): void
    {
        $user = $this->requireRole('cliente');
        $this->requireCsrf();

        if (Cart::raw() === []) {
            flash('warning', 'Your cart is empty');
            $this->redirect('/cart');
        }

        $old = [
            'nombre_entrega' => trim((string) ($_POST['nombre_entrega'] ?? '')),
            'telefono' => trim((string) ($_POST['telefono'] ?? '')),
            'direccion' => trim((string) ($_POST['direccion'] ?? '')),
            'ciudad' => trim((string) ($_POST['ciudad'] ?? '')),
            'referencia' => trim((string) ($_POST['referencia'] ?? '')),
        ];
        $errors = [];

        $nameLen = mb_strlen($old['nombre_entrega']);
        if ($nameLen < 2 || $nameLen > 80) {
            $errors['nombre_entrega'] = "Enter the recipient's full name";
        }

        $compactPhone = preg_replace('/\s+/', '', $old['telefono']) ?? '';
        if ($old['telefono'] === '') {
            $errors['telefono'] = 'Enter a contact phone number';
        } elseif (!preg_match('/^\+?\d{6,15}$/', $compactPhone)) {
            $errors['telefono'] = 'Enter a valid phone number (6 to 15 digits)';
        }

        $addressLen = mb_strlen($old['direccion']);
        if ($addressLen < 10) {
            $errors['direccion'] = 'Address must be at least 10 characters';
        } elseif ($addressLen > 150) {
            $errors['direccion'] = 'Address cannot exceed 150 characters';
        }

        $cityLen = mb_strlen($old['ciudad']);
        if ($cityLen < 2 || $cityLen > 60) {
            $errors['ciudad'] = 'City must be between 2 and 60 characters';
        }
        if (mb_strlen($old['referencia']) > 120) {
            $errors['referencia'] = 'Reference cannot exceed 120 characters';
        }

        if ($errors !== []) {
            $this->view('checkout', [
                'title' => 'Checkout — Faro Store',
                'cart' => Cart::details(),
                'old' => $old,
                'errors' => $errors,
            ]);
            return;
        }

        $delivery = [
            'nombre_entrega' => $old['nombre_entrega'],
            'telefono' => $old['telefono'],
            'direccion' => $old['direccion'],
            'ciudad' => $old['ciudad'],
            'referencia' => $old['referencia'],
        ];

        try {
            $order = (new OrderRepository())->createOrder((int) $user['id'], $delivery, Cart::raw());
        } catch (StockException $e) {
            flash('error', $e->getMessage());
            $this->redirect('/cart');
        } catch (\Throwable) {
            flash('error', 'We could not confirm your order. Please try again.');
            $this->redirect('/cart');
        }

        Cart::clear();
        $this->redirect('/checkout/confirmation/' . rawurlencode($order['numero']));
    }

    public function confirmation(array $params): void
    {
        $user = $this->requireRole('cliente');
        $repo = new OrderRepository();
        $order = $repo->findByNumeroForCustomer($params['numero'] ?? '', (int) $user['id']);
        if ($order === null) {
            $this->notFound("We couldn't find that order", 'Check the link or go back to your order history.', '/account/orders', 'Go to my orders');
        }
        $this->view('confirmation', [
            'title' => 'Order confirmed — Faro Store',
            'order' => $order,
            'items' => $repo->items((int) $order['id']),
        ]);
    }
}
