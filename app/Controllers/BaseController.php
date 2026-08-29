<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\CSRF;
use App\Core\View;

abstract class BaseController
{
    /**
     * Render a view with the default layout.
     */
    protected function view(string $view, array $data = []): void
    {
        View::render($view, $data);
    }

    /**
     * Redirect to a URL.
     */
    protected function redirect(string $url): void
    {
        $basePath = dirname($_SERVER['SCRIPT_NAME']);
        if ($basePath !== '/' && $basePath !== '\\' && strpos($url, '/') === 0) {
            $url = $basePath . $url;
        }
        header('Location: ' . $url);
        exit;
    }

    /**
     * Redirect back to the previous page.
     */
    protected function redirectBack(): void
    {
        $referer = $_SERVER['HTTP_REFERER'] ?? '/';
        $this->redirect($referer);
    }

    /**
     * Validate CSRF token on POST requests.
     */
    protected function csrfCheck(): void
    {
        CSRF::check();
    }

    /**
     * Get the current authenticated user.
     */
    protected function currentUser(): ?array
    {
        return Auth::user();
    }

    /**
     * Get a POST value.
     */
    protected function post(string $key, $default = null)
    {
        return $_POST[$key] ?? $default;
    }

    /**
     * Get a GET/query value.
     */
    protected function get(string $key, $default = null)
    {
        return $_GET[$key] ?? $default;
    }
}