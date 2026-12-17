<?php
declare(strict_types=1);

namespace Faro\Controllers;

use Faro\Support\Auth;

abstract class BaseController
{
    protected function view(string $template, array $data = [], string $layout = 'public'): void
    {
        view($template, $data, $layout);
    }

    protected function redirect(string $path): never
    {
        header('Location: ' . $path, true, 302);
        exit;
    }

    protected function requireCsrf(): void
    {
        if (!verify_csrf()) {
            http_response_code(419);
            $this->view('errors/error', [
                'title' => 'Session expired',
                'heading' => 'Your session has expired',
                'message' => 'Go back, reload the page and try again.',
                'linkHref' => '/',
                'linkText' => 'Back to home',
            ]);
            exit;
        }
    }

    protected function currentUser(): ?array
    {
        return Auth::user();
    }

    protected function requireRole(string $role): array
    {
        $user = Auth::user();
        if ($user === null) {
            $next = $_SERVER['REQUEST_URI'] ?? '/';
            flash('info', 'Sign in to continue');
            $this->redirect('/login?next=' . rawurlencode($next));
        }
        if ($user['rol'] !== $role) {
            http_response_code(403);
            $home = $user['rol'] === 'administrador' ? '/admin' : '/account/orders';
            $this->view('errors/error', [
                'title' => 'Restricted access',
                'heading' => "You don't have permission to view this page",
                'message' => "Your account doesn't have access to this section of Faro Store.",
                'linkHref' => $home,
                'linkText' => $user['rol'] === 'administrador' ? 'Go to the backoffice' : 'Go to my orders',
            ]);
            exit;
        }
        return $user;
    }

    protected function notFound(string $heading, string $message, string $linkHref, string $linkText): never
    {
        http_response_code(404);
        $this->view('errors/error', [
            'title' => 'Not found',
            'heading' => $heading,
            'message' => $message,
            'linkHref' => $linkHref,
            'linkText' => $linkText,
        ]);
        exit;
    }

    protected function backWith(string $fallback, string $type, string $message): never
    {
        flash($type, $message);
        $target = safe_next($_POST['redirect'] ?? null, $fallback);
        $this->redirect($target);
    }
}
