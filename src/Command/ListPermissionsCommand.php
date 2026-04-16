<?php

namespace App\Command;

use App\Manager\PermissionManager;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:permissions:list',
    description: 'List configured permissions',
)]
final class ListPermissionsCommand extends Command
{
    public function __construct(private readonly PermissionManager $permissionManager)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $rows = [];
        foreach ($this->permissionManager->getPermissions() as $permission) {
            $rows[] = [$permission->getPermissionId(), $permission->getLabel()];
        }

        $io->table(['Role', 'Label'], $rows);

        return Command::SUCCESS;
    }
}
