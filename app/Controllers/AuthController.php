<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\CSRF;
use App\Core\View;

class AuthController extends BaseController
{
    /**
     * Show the login form.
     */
    public function showLogin(): void
    {
        if (Auth::check()) {
            $this->redirectToDashboard();
        }
        $this->view('auth/login');
    }

    /**
     * Handle login POST.
     */
    public function login(): void
    {
        $this->csrfCheck();

        $username = $this->post('username', '');
        $password = $this->post('password', '');

        if (empty($username) || empty($password)) {
            View::flash('error', 'Username and password are required.');
            $this->redirect('/login');
        }

        if (Auth::attempt($username, $password)) {
            $this->redirectToDashboard();
        }

        View::flash('error', 'Invalid username or password.');
        $this->redirect('/login');
    }

    /**
     * Log the user out.
     */
    public function logout(): void
    {
        Auth::logout();
        $this->redirect('/login');
    }

    /**
     * Redirect based on user role.
     */
    private function redirectToDashboard(): void
    {
        if (Auth::isAdmin()) {
            $this->redirect('/admin/dashboard');
        } elseif (Auth::isManager()) {
            $this->redirect('/manager/dashboard');
        } else {
            $this->redirect('/customer/dashboard');
        }
    }
}