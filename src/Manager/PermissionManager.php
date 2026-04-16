<?php

namespace App\Manager;

use App\Model\Permission;

class PermissionManager
{
    private static ?PermissionManager $instance = null;

    public function __construct(private readonly string $projectDir)
    {
        self::$instance ??= $this;
    }

    public static function getInstance(): self
    {
        return self::$instance ??= new self(\dirname(__DIR__, 2));
    }

    /**
     * @return array<Permission>
     */
    public function getPermissions(): array
    {
        $configFile = sprintf('%s/config/permissions.php', $this->projectDir);
        $appConfigFile = sprintf('%s/config/app.php', $this->projectDir);

        if (file_exists($appConfigFile)) {
            $app = require $appConfigFile;
            $permissions = $app['permissions'] ?? null;

            if (!is_callable($permissions)) {
                throw new \RuntimeException(sprintf('Invalid app config (missing "permissions" callable): %s', $appConfigFile));
            }

            return iterator_to_array($permissions());
        }
        
        if (!file_exists($configFile)) {
            throw new \RuntimeException(sprintf('Le fichier de configuration des permissions n\'existe pas: %s', $configFile));
        }
        
        $list = require $configFile;

        // Convertir le Generator en array
        return iterator_to_array($list());
    }

    /**
     * @return array<string, string> Tableau associatif [label => permissionId]
     */
    public function getPermissionsAsListChoices(): array
    {
        $choices = [];
        
        /** @var Permission $permission */
        foreach ($this->getPermissions() as $permission) {
            $choices[$permission->getLabel()] = $permission->getPermissionId();
        }

        return $choices;
    }
}
