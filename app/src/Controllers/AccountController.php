<?php
declare(strict_types=1);

namespace Faro\Controllers;

use Faro\Repositories\OrderRepository;

final class AccountController extends BaseController
{
    public function orders(): void
    {
        $user = $this->requireRole('cliente');
        $this->view('account/orders', [
            'title' => 'My orders — Faro Store',
            'orders' => (new OrderRepository())->forCustomer((int) $user['id']),
        ]);
    }

    public function order(array $params): void
    {
        $user = $this->requireRole('cliente');
        $repo = new OrderRepository();
        $order = $repo->findByNumeroForCustomer($params['numero'] ?? '', (int) $user['id']);
        if ($order === null) {
            $this->notFound("We couldn't find that order", "The order number may not exist or the order isn't in your account.", '/account/orders', 'Back to my orders');
        }
        $this->view('account/order', [
            'title' => 'Order ' . $order['numero'] . ' — Faro Store',
            'order' => $order,
            'items' => $repo->items((int) $order['id']),
        ]);
    }
}
