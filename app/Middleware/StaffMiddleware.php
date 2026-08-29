<?php

namespace App\Middleware;

use App\Core\Auth;

class StaffMiddleware
{
    /**
     * Require the user to be admin or manager.
     */
    public function handle(): void
    {
        if (!Auth::check()) {
            header('Location: /login');
            exit;
        }
        if (!Auth::isStaff()) {
            http_response_code(403);
            die('Access denied. Admin/Manager only.');
        }
    }
}