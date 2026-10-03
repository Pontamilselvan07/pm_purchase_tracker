    <?php

// =========================================================
// Front Controller — single entry point
// =========================================================

// Set default timezone to Indian Standard Time (IST)
date_default_timezone_set('Asia/Kolkata');

// Base path auto-detection: works when deployed at a domain root
// OR inside a subdirectory (e.g. /purchase_tracker/public).
// SCRIPT_NAME examples:
//   /index.php                          -> BASE_PATH = ''
//   /purchase_tracker/public/index.php  -> BASE_PATH = /purchase_tracker/public
define('BASE_PATH', rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/'));

/**
 * Prefix a root-absolute app path with the detected base path.
 * Global helper so views can build subdirectory-safe URLs.
 */
function base_path(string $path = '/'): string
{
    if ($path === '' || $path[0] !== '/') {
        $path = '/' . $path;
    }
    return BASE_PATH . $path;
}

// Autoloader (simple PSR-4 style for App namespace)
spl_autoload_register(function ($class) {
    $prefix = 'App\\';
    $baseDir = __DIR__ . '/../app/';

    if (strpos($class, $prefix) === 0) {
        $relativeClass = substr($class, strlen($prefix));
        $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';
        if (file_exists($file)) {
            require $file;
        }
    }
});

// Register global class aliases for view templates and helpers
class_alias(\App\Core\View::class, 'View');
class_alias(\App\Core\Auth::class, 'Auth');
class_alias(\App\Core\CSRF::class, 'CSRF');

// Load config
$config = require __DIR__ . '/../config/config.php';

// Start session
\App\Core\Auth::startSession();

// Load routes — pass the detected PATH (not the full base URL) so the
// router can strip the subdirectory prefix before matching routes.
$router = new \App\Core\Router(BASE_PATH);
require __DIR__ . '/../routes.php';

// Dispatch
$router->dispatch($_SERVER['REQUEST_URI'], $_SERVER['REQUEST_METHOD']);