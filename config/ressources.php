<?php

declare(strict_types=1);

return static function (): iterable {
    $app = require __DIR__ . '/app.php';
    $resources = $app['resources'] ?? null;

    if (!is_callable($resources)) {
        throw new RuntimeException('Invalid app configuration: missing "resources" callable.');
    }

    return $resources();
};
