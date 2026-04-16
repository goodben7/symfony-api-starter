<?php

namespace App\Command;

use App\Repository\RessourceRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:resources:list',
    description: 'List configured resources',
)]
final class ListResourcesCommand extends Command
{
    public function __construct(private readonly RessourceRepository $ressourceRepository)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $rows = [];
        foreach ($this->ressourceRepository->getAllRessources() as $class => $ressource) {
            $rows[] = [
                $ressource->getName(),
                $class,
                $ressource->getIdPrefix(),
                $ressource->isSequenceNeeded() ? 'yes' : 'no',
            ];
        }

        $io->table(['Name', 'Class', 'ID Prefix', 'Needs sequence'], $rows);

        return Command::SUCCESS;
    }
}
