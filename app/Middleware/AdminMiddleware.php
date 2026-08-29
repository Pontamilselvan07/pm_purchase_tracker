<?php

namespace App\Middleware;

use App\Core\Auth;

class AdminMiddleware
{
    /**
     * Require the user to be an admin.
     */
    public function handle(): void
    {
        if (!Auth::check()) {
            header('Location: /login');
            exit;
        }
        if (!Auth::isAdmin()) {
            http_response_code(403);
            die('Access denied. Admin only.');
        }
    }
}