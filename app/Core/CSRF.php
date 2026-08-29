<?php

namespace App\Core;

class CSRF
{
    /**
     * Generate a CSRF token and store it in the session.
     */
    public static function token(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    /**
     * Output a hidden input field with the CSRF token.
     */
    public static function field(): string
    {
        return '<input type="hidden" name="csrf_token" value="' . self::token() . '">';
    }

    /**
     * Validate the CSRF token from the request.
     */
    public static function validate(): bool
    {
        $token = $_POST['csrf_token'] ?? '';
        return !empty($token) && hash_equals($_SESSION['csrf_token'] ?? '', $token);
    }

    /**
     * Validate the CSRF token and abort with 403 if invalid.
     */
    public static function check(): void
    {
        if (!self::validate()) {
            http_response_code(403);
            die('CSRF token validation failed.');
        }
    }
}