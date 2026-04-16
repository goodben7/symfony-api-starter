<?php

namespace App\Command;

use App\Model\UserProxyInterface;
use App\User\Entity\User;
use App\User\Manager\UserManager;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'app:create-user',
    description: 'Create a user',
)]
class CreateUserCommand extends Command
{
    public function __construct(private UserManager $um)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('email', InputArgument::REQUIRED, 'user unique identifier (email)')
            ->addArgument('password', InputArgument::REQUIRED, 'user password')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $email = $input->getArgument('email');
        $password = $input->getArgument('password');

        
        try {

            $u = new User();
            $u->setEmail($email);
            $u->setPersonType(UserProxyInterface::PERSON_PLATFORM_SUPER_ADMIN);
            $u->setPlainPassword($password);
            $u->setIsConfirmed(true);

            $this->um->create($u);

            $io->success('user successfully created with login '. $u->getEmail());

            return Command::SUCCESS;
        }
        catch(\Exception $e) {
            $io->error($e->getMessage());

            return Command::FAILURE;
        }
    }
}
