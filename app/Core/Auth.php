<?php

namespace App\Core;

class Auth
{
    /**
     * Start the session if not already started.
     */
    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            $config = require __DIR__ . '/../../config/config.php';
            session_name($config['session']['name']);
            session_set_cookie_params($config['session']['lifetime']);
            session_start();
        }
    }

    /**
     * Attempt to log in a user with username + password.
     */
    public static function attempt(string $username, string $password): bool
    {
        $db = Database::getInstance();
        $user = $db->fetchOne(
            'SELECT * FROM users WHERE username = ? AND status = ?',
            [$username, 'active']
        );

        if ($user && password_verify($password, $user['password'])) {
            // Regenerate session ID to prevent session fixation
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $user['id'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['user_name'] = $user['name'];
            return true;
        }

        return false;
    }

    /**
     * Check if a user is logged in.
     */
    public static function check(): bool
    {
        return isset($_SESSION['user_id']);
    }

    /**
     * Get the currently logged-in user's ID, or null.
     */
    public static function id(): ?int
    {
        return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
    }

    /**
     * Get the currently logged-in user's role, or null.
     */
    public static function role(): ?string
    {
        return $_SESSION['user_role'] ?? null;
    }

    /**
     * Get the currently logged-in user's name, or null.
     */
    public static function name(): ?string
    {
        return $_SESSION['user_name'] ?? null;
    }

    /**
     * Get the full user record from the database.
     */
    public static function user(): ?array
    {
        $id = self::id();
        if ($id === null) {
            return null;
        }
        return Database::getInstance()->fetchOne('SELECT * FROM users WHERE id = ?', [$id]);
    }

    /**
     * Check if the current user has the given role.
     */
    public static function hasRole(string $role): bool
    {
        return self::role() === $role;
    }

    /**
     * Check if the current user is an admin.
     */
    public static function isAdmin(): bool
    {
        return self::hasRole('admin');
    }

    /**
     * Check if the current user is a manager.
     */
    public static function isManager(): bool
    {
        return self::hasRole('manager');
    }

    /**
     * Check if the current user is a customer.
     */
    public static function isCustomer(): bool
    {
        return self::hasRole('customer');
    }

    /**
     * Check if the current user is admin or manager.
     */
    public static function isStaff(): bool
    {
        return self::isAdmin() || self::isManager();
    }

    /**
     * Log the user out.
     */
    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params['path'], $params['domain'],
                $params['secure'], $params['httponly']
            );
        }
        session_destroy();
    }
}