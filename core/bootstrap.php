<?php
declare(strict_types=1);

require_once __DIR__ . DIRECTORY_SEPARATOR . 'Config.php';

spl_autoload_register(static function (string $class): void {
    $prefixes = [
        'App\\Core\\' => __DIR__ . DIRECTORY_SEPARATOR,
        'App\\Controllers\\' => dirname(__DIR__) . DIRECTORY_SEPARATOR . 'controllers' . DIRECTORY_SEPARATOR,
        'App\\Models\\' => dirname(__DIR__) . DIRECTORY_SEPARATOR . 'models' . DIRECTORY_SEPARATOR,
    ];

    foreach ($prefixes as $prefix => $directory) {
        if (!str_starts_with($class, $prefix)) {
            continue;
        }
        $relative = substr($class, strlen($prefix));
        $file = $directory . str_replace('\\', DIRECTORY_SEPARATOR, $relative) . '.php';
        if (is_file($file)) {
            require_once $file;
        }
        return;
    }
});

require_once __DIR__ . DIRECTORY_SEPARATOR . 'Response.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'Request.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'Session.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'Validator.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'View.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'Support.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'Router.php';
