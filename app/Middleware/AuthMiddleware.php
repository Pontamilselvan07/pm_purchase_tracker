<?php

namespace App\Middleware;

use App\Core\Auth;

class AuthMiddleware
{
    /**
     * Require the user to be logged in.
     */
    public function handle(): void
    {
        if (!Auth::check()) {
            header('Location: /login');
            exit;
        }
    }
}