<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/User.php';

final class AuthController
{
    public function show(): void
    {
        if (is_logged_in()) redirect('dashboard');
        view('auth/login', ['title' => 'Acceso', 'flash' => take_flash(), 'error' => null]);
    }

    public function login(): void
    {
        verify_csrf();
        $username = trim((string)($_POST['username'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        if ($username === '' || $password === '') {
            view('auth/login', ['title' => 'Acceso', 'flash' => null, 'error' => 'Escribe el usuario y la contraseña.']);
            return;
        }
        try {
            $user = User::fromDatabase()->authenticate($username, $password);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            view('auth/login', ['title' => 'Acceso', 'flash' => null, 'error' => 'No se pudo conectar a MySQL. Revisa config/database.php e importa database/bodegapp.sql.']);
            return;
        }
        if (!$user) {
            view('auth/login', ['title' => 'Acceso', 'flash' => null, 'error' => 'Usuario o contraseña incorrectos.']);
            return;
        }
        session_regenerate_id(true);
        $_SESSION['user'] = $user;
        redirect('dashboard');
    }

    public function logout(): void
    {
        verify_csrf();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
        redirect('login');
    }
}
