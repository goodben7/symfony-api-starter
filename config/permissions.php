<?php

declare(strict_types=1);

return static function (): iterable {
    $app = require __DIR__ . '/app.php';
    $permissions = $app['permissions'] ?? null;

    if (!is_callable($permissions)) {
        throw new RuntimeException('Invalid app configuration: missing "permissions" callable.');
    }

    return $permissions();
};
