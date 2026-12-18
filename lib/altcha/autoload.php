<?php
/**
 * Minimal PSR-4 autoloader for the bundled ALTCHA PHP library.
 * No Composer installation is required on the target host.
 */
spl_autoload_register(function ($class) {
    $prefix = 'AltchaOrg\\Altcha\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $file = __DIR__ . '/src/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($file)) {
        require $file;
    }
});
