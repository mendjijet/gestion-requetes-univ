<?php
declare(strict_types=1);

class Auth {

    public static function start(): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    public static function login(array $apiLoginResponse): void {
        $_SESSION['token']                 = $apiLoginResponse['token'];
        $_SESSION['email']                 = $apiLoginResponse['email'];
        $_SESSION['nom']                   = $apiLoginResponse['nom'];
        $_SESSION['prenom']                = $apiLoginResponse['prenom'];
        $_SESSION['roles']                 = $apiLoginResponse['roles'];
        $_SESSION['must_change_password']  = $apiLoginResponse['mustChangePassword'] ?? false;
    }

    public static function isLogged(): bool {
        return !empty($_SESSION['token']);
    }

    public static function token(): ?string {
        return $_SESSION['token'] ?? null;
    }

    public static function roles(): array {
        return $_SESSION['roles'] ?? [];
    }

    public static function hasRole(string $role): bool {
        return in_array($role, self::roles(), true);
    }

    public static function primaryRole(): string {
        foreach (['ADMIN', 'SCOLARITE', 'CELLULE_INFO', 'ETUDIANT'] as $r) {
            if (self::hasRole($r)) return $r;
        }
        return 'UNKNOWN';
    }

    public static function mustChangePassword(): bool {
        return !empty($_SESSION['must_change_password']);
    }

    public static function markPasswordChanged(): void {
        $_SESSION['must_change_password'] = false;
    }

    public static function user(): array {
        return [
            'email'  => $_SESSION['email']  ?? '',
            'nom'    => $_SESSION['nom']    ?? '',
            'prenom' => $_SESSION['prenom'] ?? '',
            'roles'  => self::roles(),
        ];
    }

    public static function logout(): void {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 3600,
                $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }

    /** Redirige vers /login.php si pas connecté. */
    public static function requireLogin(): void {
        if (!self::isLogged()) {
            redirect('/login.php');
        }
    }

    /** Redirige vers /change-password.php si mot de passe par défaut. */
    public static function requirePasswordChanged(): void {
        if (self::mustChangePassword()) {
            $path = $_SERVER['REQUEST_URI'] ?? '';
            if (!str_starts_with($path, '/change-password.php')
                && !str_starts_with($path, '/logout.php')
                && !str_starts_with($path, '/proxy.php')) {
                redirect('/change-password.php');
            }
        }
    }
}