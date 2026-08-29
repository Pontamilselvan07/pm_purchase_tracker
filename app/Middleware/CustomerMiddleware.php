<?php

namespace App\Middleware;

use App\Core\Auth;

class CustomerMiddleware
{
    /**
     * Require the user to be a customer.
     */
    public function handle(): void
    {
        if (!Auth::check()) {
            header('Location: /login');
            exit;
        }
        if (!Auth::isCustomer()) {
            http_response_code(403);
            die('Access denied. Customer only.');
        }
    }
}