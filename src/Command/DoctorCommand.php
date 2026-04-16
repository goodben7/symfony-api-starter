<?php

namespace App\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:doctor',
    description: 'Check minimal project setup',
)]
final class DoctorCommand extends Command
{
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $checks = [
            'APP_ENV' => (string) ($_SERVER['APP_ENV'] ?? $_ENV['APP_ENV'] ?? ''),
            'APP_SECRET' => (string) ($_SERVER['APP_SECRET'] ?? $_ENV['APP_SECRET'] ?? ''),
            'DATABASE_URL' => (string) ($_SERVER['DATABASE_URL'] ?? $_ENV['DATABASE_URL'] ?? ''),
            'MESSENGER_TRANSPORT_DSN' => (string) ($_SERVER['MESSENGER_TRANSPORT_DSN'] ?? $_ENV['MESSENGER_TRANSPORT_DSN'] ?? ''),
            'JWT_SECRET_KEY' => (string) ($_SERVER['JWT_SECRET_KEY'] ?? $_ENV['JWT_SECRET_KEY'] ?? ''),
            'JWT_PUBLIC_KEY' => (string) ($_SERVER['JWT_PUBLIC_KEY'] ?? $_ENV['JWT_PUBLIC_KEY'] ?? ''),
            'JWT_PASSPHRASE' => (string) ($_SERVER['JWT_PASSPHRASE'] ?? $_ENV['JWT_PASSPHRASE'] ?? ''),
        ];

        $hasErrors = false;
        foreach ($checks as $name => $value) {
            $ok = $value !== '';
            $hasErrors = $hasErrors || !$ok;
            $io->writeln(sprintf('%s: %s', $name, $ok ? 'OK' : 'MISSING'));
        }

        $pathsToCheck = [
            $checks['JWT_SECRET_KEY'],
            $checks['JWT_PUBLIC_KEY'],
        ];

        foreach ($pathsToCheck as $path) {
            if ($path === '') {
                continue;
            }

            $resolved = str_replace('%kernel.project_dir%', getcwd() ?: '', $path);
            $exists = is_file($resolved);
            $hasErrors = $hasErrors || !$exists;
            $io->writeln(sprintf('JWT key file %s: %s', $resolved, $exists ? 'OK' : 'MISSING'));
        }

        if ($hasErrors) {
            $io->warning('Some checks failed.');
            return Command::FAILURE;
        }

        $io->success('All checks passed.');
        return Command::SUCCESS;
    }
}
