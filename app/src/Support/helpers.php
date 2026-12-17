<?php
declare(strict_types=1);

use Faro\Config;
use Faro\Database;
use Faro\Support\View;

function config(?string $key = null, mixed $default = null): mixed
{
    return Config::get($key, $default);
}

function db(): PDO
{
    return Database::pdo();
}

function profile_is_fixed(): bool
{
    return Config::get('profile') === 'fixed';
}

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function view(string $template, array $data = [], string $layout = 'public'): void
{
    View::render($template, $data, $layout);
}

function flash(string $type, string $message): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return;
    }
    $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(): array
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return [];
    }
    $flashes = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $flashes;
}

function csrf_token(): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return '';
    }
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(24));
    }
    return $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): bool
{
    $token = $_POST['_token'] ?? '';
    return is_string($token) && $token !== '' && hash_equals(csrf_token(), $token);
}

function strftime_es(?int $timestamp = null): string
{
    $timestamp ??= time();
    $days = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
    $months = ['', 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
    return $days[(int) date('w', $timestamp)] . ', ' . $months[(int) date('n', $timestamp)] . ' ' . (int) date('j', $timestamp) . ', ' . date('Y', $timestamp);
}

function format_price(float|int|string $amount): string
{
    return 'S/ ' . number_format((float) $amount, 2, '.', ',');
}

function format_date(?string $datetime, bool $withTime = false): string
{
    if (!$datetime) {
        return '';
    }
    $ts = strtotime($datetime);
    return $ts ? date($withTime ? 'd/m/Y H:i' : 'd/m/Y', $ts) : '';
}

function status_label(string $status): string
{
    return [
        'pendiente' => 'Pending',
        'preparando' => 'Preparing',
        'enviado' => 'Shipped',
        'entregado' => 'Delivered',
        'cancelado' => 'Cancelled',
    ][$status] ?? ucfirst($status);
}

function status_badge_class(string $status): string
{
    return [
        'pendiente' => 'text-bg-warning',
        'preparando' => 'text-bg-info',
        'enviado' => 'text-bg-primary',
        'entregado' => 'text-bg-success',
        'cancelado' => 'text-bg-secondary',
    ][$status] ?? 'text-bg-light';
}

function slugify(string $text): string
{
    $text = trim($text);
    $text = strtr($text, [
        'á' => 'a', 'à' => 'a', 'ä' => 'a', 'â' => 'a', 'ã' => 'a', 'å' => 'a',
        'Á' => 'A', 'À' => 'A', 'Ä' => 'A', 'Â' => 'A', 'Ã' => 'A', 'Å' => 'A',
        'é' => 'e', 'è' => 'e', 'ë' => 'e', 'ê' => 'e',
        'É' => 'E', 'È' => 'E', 'Ë' => 'E', 'Ê' => 'E',
        'í' => 'i', 'ì' => 'i', 'ï' => 'i', 'î' => 'i',
        'Í' => 'I', 'Ì' => 'I', 'Ï' => 'I', 'Î' => 'I',
        'ó' => 'o', 'ò' => 'o', 'ö' => 'o', 'ô' => 'o', 'õ' => 'o',
        'Ó' => 'O', 'Ò' => 'O', 'Ö' => 'O', 'Ô' => 'O', 'Õ' => 'O',
        'ú' => 'u', 'ù' => 'u', 'ü' => 'u', 'û' => 'u',
        'Ú' => 'U', 'Ù' => 'U', 'Ü' => 'U', 'Û' => 'U',
        'ñ' => 'n', 'Ñ' => 'N', 'ç' => 'c', 'Ç' => 'C',
    ]);
    $translit = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
    $text = $translit !== false ? $translit : $text;
    $text = strtolower($text);
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    return trim($text, '-') ?: 'product';
}

function product_image(?string $path): string
{
    $path = trim((string) $path);
    return $path !== '' ? $path : '/assets/img/products/default.svg';
}

function is_internal_path(?string $path): bool
{
    if (!is_string($path) || $path === '') {
        return false;
    }
    return str_starts_with($path, '/') && !str_starts_with($path, '//') && !str_contains($path, "\r") && !str_contains($path, "\n");
}

function safe_next(?string $path, string $default): string
{
    return is_internal_path($path) ? $path : $default;
}

function current_path(): string
{
    return parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
}

function order_total_units(array $items): int
{
    $total = 0;
    foreach ($items as $item) {
        $total += (int) $item['cantidad'];
    }
    return $total;
}
