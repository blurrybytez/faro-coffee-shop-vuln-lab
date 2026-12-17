<?php
declare(strict_types=1);

use Faro\Controllers\AccountController;
use Faro\Controllers\AdminController;
use Faro\Controllers\AuthController;
use Faro\Controllers\CartController;
use Faro\Controllers\CheckoutController;
use Faro\Controllers\MediaController;
use Faro\Controllers\PublicController;
use Faro\Router;

require dirname(__DIR__) . '/src/bootstrap.php';

ini_set('display_errors', '0');
ini_set('log_errors', '1');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => false,
    ]);
    session_start();
}

$router = new Router();

$router->get('/', [PublicController::class, 'home']);
$router->get('/products', [PublicController::class, 'catalog']);
$router->get('/products/{slug}', [PublicController::class, 'product']);

$router->get('/cart', [CartController::class, 'show']);
$router->post('/cart/add', [CartController::class, 'add']);
$router->post('/cart/update', [CartController::class, 'update']);
$router->post('/cart/remove', [CartController::class, 'remove']);

$router->get('/register', [AuthController::class, 'registerForm']);
$router->post('/register', [AuthController::class, 'register']);
$router->get('/login', [AuthController::class, 'loginForm']);
$router->post('/login', [AuthController::class, 'login']);
$router->post('/logout', [AuthController::class, 'logout']);

$router->get('/checkout', [CheckoutController::class, 'show']);
$router->post('/checkout', [CheckoutController::class, 'store']);
$router->get('/checkout/confirmation/{numero}', [CheckoutController::class, 'confirmation']);

$router->get('/account/orders', [AccountController::class, 'orders']);
$router->get('/account/orders/{numero}', [AccountController::class, 'order']);

$router->get('/admin', [AdminController::class, 'dashboard']);
$router->get('/admin/products', [AdminController::class, 'products']);
$router->get('/admin/products/new', [AdminController::class, 'productCreate']);
$router->post('/admin/products', [AdminController::class, 'productStore']);
$router->get('/admin/products/{id}/edit', [AdminController::class, 'productEdit']);
$router->post('/admin/products/{id}', [AdminController::class, 'productUpdate']);
$router->post('/admin/products/{id}/deactivate', [AdminController::class, 'productDeactivate']);
$router->post('/admin/products/{id}/reactivate', [AdminController::class, 'productActivate']);
$router->get('/admin/orders', [AdminController::class, 'orders']);
$router->get('/admin/orders/{numero}', [AdminController::class, 'orderShow']);
$router->post('/admin/orders/{numero}/status', [AdminController::class, 'orderStatus']);
$router->get('/admin/import', [AdminController::class, 'importForm']);
$router->post('/admin/import', [AdminController::class, 'importStore']);

$router->get('/media/imports/{file}', [MediaController::class, 'importedImage']);

try {
    $router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/');
} catch (Throwable $e) {
    error_log('[Faro Store] ' . $e::class . ': ' . $e->getMessage() . ' at ' . $e->getFile() . ':' . $e->getLine());
    http_response_code(500);
    if (!headers_sent()) {
        header('Content-Type: text/html; charset=UTF-8');
    }
    view('errors/error', [
        'title' => 'Something went wrong',
        'heading' => 'Something went wrong',
        'message' => 'We could not complete the operation. Please try again in a moment.',
        'linkHref' => '/',
        'linkText' => 'Back to home',
    ]);
}
