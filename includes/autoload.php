<?php

declare(strict_types=1);

/**
 * Simple class autoloader for project classes.
 */
spl_autoload_register(function (string $class): void {
    $paths = [
        ROOT_PATH . '/controllers/' . $class . '.php',
        ROOT_PATH . '/models/' . $class . '.php',
        ROOT_PATH . '/middleware/' . $class . '.php',
        ROOT_PATH . '/database/' . $class . '.php',
    ];

    foreach ($paths as $path) {
        if (is_file($path)) {
            require_once $path;
            return;
        }
    }
});
