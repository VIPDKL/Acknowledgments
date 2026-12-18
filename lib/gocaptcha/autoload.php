<?php
/**
 * Minimal PSR-4 autoloader for phgors/gocaptcha, so the library can run
 * without Composer on shared hosting.
 */
spl_autoload_register(function ($class) {
    $prefix = 'Phgors\\GoCaptcha\\';
    $len = strlen($prefix);
    if (strncmp($class, $prefix, $len) !== 0) {
        return;
    }
    $relative = substr($class, $len);
    $file = __DIR__ . '/src/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($file)) {
        require $file;
    }
});
