<?php
declare(strict_types=1);

namespace Faro\Controllers;

use Faro\Repositories\UserRepository;
use Faro\Services\AuthService;
use Faro\Support\Auth;

final class AuthController extends BaseController
{
    private function homeForRole(string $role): string
    {
        return $role === 'administrador' ? '/admin' : '/account/orders';
    }

    private function destinationForRole(string $role, ?string $next): string
    {
        $default = $this->homeForRole($role);
        if (!is_internal_path($next)) {
            return $default;
        }
        if ($role === 'cliente') {
            foreach (['/account', '/checkout', '/cart'] as $prefix) {
                if ($next === $prefix || str_starts_with($next, $prefix . '/') || str_starts_with($next, $prefix . '?')) {
                    return $next;
                }
            }
        }
        if ($role === 'administrador' && ($next === '/admin' || str_starts_with($next, '/admin/'))) {
            return $next;
        }
        return $default;
    }

    public function loginForm(): void
    {
        if (Auth::check()) {
            $this->redirect($this->homeForRole(Auth::user()['rol']));
        }
        $next = is_internal_path($_GET['next'] ?? null) ? (string) $_GET['next'] : '';
        $this->view('login', [
            'title' => 'Sign in — Faro Store',
            'next' => $next,
            'old' => ['correo' => ''],
            'errors' => [],
        ]);
    }

    public function login(): void
    {
        $this->requireCsrf();
        if (Auth::check()) {
            $this->redirect($this->homeForRole(Auth::user()['rol']));
        }

        $next = is_internal_path($_POST['next'] ?? null) ? (string) $_POST['next'] : '';
        $correo = trim((string) ($_POST['correo'] ?? ''));
        $password = (string) ($_POST['contrasena'] ?? '');
        $errors = [];

        if ($correo === '' || $password === '') {
            $errors['general'] = 'Enter your email and password';
        } else {
            $user = (new AuthService())->attempt($correo, $password);
            if ($user === null) {
                $errors['general'] = 'Incorrect email or password';
            } else {
                Auth::login($user);
                flash('success', 'Welcome back, ' . $user['nombre'] . '!');
                $this->redirect($this->destinationForRole($user['rol'], $next));
            }
        }

        $this->view('login', [
            'title' => 'Sign in — Faro Store',
            'next' => $next,
            'old' => ['correo' => $correo],
            'errors' => $errors,
        ]);
    }

    public function registerForm(): void
    {
        if (Auth::check()) {
            $this->redirect($this->homeForRole(Auth::user()['rol']));
        }
        $this->view('register', [
            'title' => 'Create account — Faro Store',
            'old' => ['nombre' => '', 'correo' => ''],
            'errors' => [],
        ]);
    }

    public function register(): void
    {
        $this->requireCsrf();
        if (Auth::check()) {
            $this->redirect($this->homeForRole(Auth::user()['rol']));
        }

        $nombre = trim((string) ($_POST['nombre'] ?? ''));
        $correo = strtolower(trim((string) ($_POST['correo'] ?? '')));
        $password = (string) ($_POST['contrasena'] ?? '');
        $confirmation = (string) ($_POST['contrasena_confirmacion'] ?? '');
        $errors = [];
        $users = new UserRepository();

        $nameLen = mb_strlen($nombre);
        if ($nameLen < 2 || $nameLen > 80) {
            $errors['nombre'] = 'Name must be between 2 and 80 characters';
        }
        if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $errors['correo'] = 'Enter a valid email address';
        } elseif ($users->emailExists($correo)) {
            $errors['correo'] = 'An account with that email already exists';
        }

        $passLen = strlen($password);
        if ($passLen < 8 || $passLen > 64) {
            $errors['contrasena'] = 'Password must be between 8 and 64 characters';
        } elseif (!preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
            $errors['contrasena'] = 'Password must include at least one letter and one number';
        }
        if ($confirmation !== $password) {
            $errors['contrasena_confirmacion'] = "Passwords don't match";
        }

        if ($errors !== []) {
            $this->view('register', [
                'title' => 'Create account — Faro Store',
                'old' => ['nombre' => $nombre, 'correo' => $correo],
                'errors' => $errors,
            ]);
            return;
        }

        $hash = (new AuthService())->hashPassword($password);
        $id = $users->create([
            'nombre' => $nombre,
            'correo' => $correo,
            'contrasena_hash' => $hash,
            'rol' => 'cliente',
        ]);
        Auth::login(['id' => $id, 'nombre' => $nombre, 'correo' => $correo, 'rol' => 'cliente']);
        flash('success', 'Your account is ready. Enjoy Faro Store.');
        $this->redirect('/');
    }

    public function logout(): void
    {
        $this->requireCsrf();
        Auth::logout();
        flash('info', 'You have signed out successfully');
        $this->redirect('/');
    }
}
