<?php

namespace App\Core;

class View
{
    /**
     * Render a view file with data, wrapped in a layout.
     */
    public static function render(string $view, array $data = [], string $layout = 'app'): void
    {
        // Extract data into variables for the view
        extract($data);

        // Capture the view content
        ob_start();
        $viewPath = __DIR__ . '/../Views/' . $view . '.php';
        if (!file_exists($viewPath)) {
            throw new \Exception("View not found: {$view}");
        }
        include $viewPath;
        $content = ob_get_clean();

        // Render layout
        $layoutPath = __DIR__ . '/../Views/layouts/' . $layout . '.php';
        if (!file_exists($layoutPath)) {
            throw new \Exception("Layout not found: {$layout}");
        }
        include $layoutPath;
    }

    /**
     * Render a view without a layout (e.g. for PDFs or partials).
     */
    public static function renderPartial(string $view, array $data = []): string
    {
        extract($data, EXTR_SKIP);
        ob_start();
        $viewPath = __DIR__ . '/../Views/' . $view . '.php';
        if (!file_exists($viewPath)) {
            throw new \Exception("View not found: {$view}");
        }
        include $viewPath;
        return ob_get_clean();
    }

    /**
     * Escape output for safe HTML rendering.
     */
    public static function e($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }

    /**
     * Format a number as currency (₹).
     */
    public static function money($value): string
    {
        return '₹' . number_format((float) $value, 2);
    }

    /**
     * Format a date for display (DD-MM-YYYY).
     */
    public static function date($value): string
    {
        if (empty($value)) {
            return '';
        }
        $d = new \DateTime($value);
        return $d->format('d-m-Y');
    }

    /**
     * Format a time for display in 12-hour format with AM/PM (e.g. 08:30 PM).
     */
    public static function time($value): string
    {
        if (empty($value)) {
            return '';
        }
        $d = new \DateTime($value);
        return $d->format('h:i A');
    }

    /**
     * Get the 3-letter abbreviated day name for a date (SUN, MON, TUE, WED, THU, FRI, SAT).
     */
    public static function dayName($value): string
    {
        if (empty($value)) {
            return '';
        }
        $d = new \DateTime($value);
        return strtoupper($d->format('D'));
    }

    /**
     * Flash a success message.
     */
    public static function flash(string $type, string $message): void
    {
        $_SESSION['flash'][$type] = $message;
    }

    /**
     * Get and clear flash messages.
     */
    public static function getFlash(): array
    {
        $flash = $_SESSION['flash'] ?? [];
        unset($_SESSION['flash']);
        return $flash;
    }
}