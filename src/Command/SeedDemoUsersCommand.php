<?php

namespace App\Command;

use App\Profile\Entity\Profile;
use App\User\Entity\User;
use App\User\Manager\UserManager;
use App\User\Repository\UserRepository;
use App\Model\UserProxyInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(
    name: 'app:seed-demo-users',
    description: 'Create demo users (platform super admin, organization admin, basic user)',
)]
final class SeedDemoUsersCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly UserRepository $userRepository,
        private readonly UserManager $userManager,
        private readonly UserPasswordHasherInterface $hasher,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('update', null, InputOption::VALUE_NONE, 'Update existing users/passwords instead of skipping')
            ->addOption('super-admin-email', null, InputOption::VALUE_REQUIRED, 'Platform super admin email', 'superadmin@demo.local')
            ->addOption('super-admin-password', null, InputOption::VALUE_REQUIRED, 'Platform super admin password', 'SuperAdmin123!')
            ->addOption('org-admin-email', null, InputOption::VALUE_REQUIRED, 'Organization admin email', 'orgadmin@demo.local')
            ->addOption('org-admin-password', null, InputOption::VALUE_REQUIRED, 'Organization admin password', 'OrgAdmin123!')
            ->addOption('user-email', null, InputOption::VALUE_REQUIRED, 'Basic user email', 'user@demo.local')
            ->addOption('user-password', null, InputOption::VALUE_REQUIRED, 'Basic user password', 'User123!')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $update = (bool) $input->getOption('update');

        $orgAdminProfile = $this->getOrCreateProfile(
            label: 'Organization Admin',
            personType: UserProxyInterface::PERSON_ORGANIZATION_ADMIN,
            permissions: [
                'ROLE_USER_CREATE',
                'ROLE_USER_LOCK',
                'ROLE_USER_CHANGE_PWD',
                'ROLE_USER_DETAILS',
                'ROLE_USER_LIST',
                'ROLE_USER_EDIT',
                'ROLE_USER_DELETE',
                'ROLE_USER_SET_PROFILE',
                'ROLE_PROFILE_CREATE',
                'ROLE_PROFILE_LIST',
                'ROLE_PROFILE_UPDATE',
                'ROLE_PROFILE_DETAILS',
                'ROLE_ACTIVITY_LIST',
                'ROLE_ACTIVITY_VIEW',
            ],
            active: true,
        );

        $basicUserProfile = $this->getOrCreateProfile(
            label: 'Basic User',
            personType: UserProxyInterface::PERSON_USER,
            permissions: [
                'ROLE_USER_DETAILS',
            ],
            active: true,
        );

        $superAdmin = $this->getOrCreateUser(
            email: (string) $input->getOption('super-admin-email'),
            password: (string) $input->getOption('super-admin-password'),
            personType: UserProxyInterface::PERSON_PLATFORM_SUPER_ADMIN,
            profile: null,
            update: $update,
            phone: '0600000001',
            displayName: 'Platform Super Admin',
        );

        $orgAdmin = $this->getOrCreateUser(
            email: (string) $input->getOption('org-admin-email'),
            password: (string) $input->getOption('org-admin-password'),
            personType: UserProxyInterface::PERSON_ORGANIZATION_ADMIN,
            profile: $orgAdminProfile,
            update: $update,
            phone: '0600000002',
            displayName: 'Organization Admin',
        );

        $basicUser = $this->getOrCreateUser(
            email: (string) $input->getOption('user-email'),
            password: (string) $input->getOption('user-password'),
            personType: UserProxyInterface::PERSON_USER,
            profile: $basicUserProfile,
            update: $update,
            phone: '0600000003',
            displayName: 'Basic User',
        );

        $io->success('Demo users ready.');
        $io->table(
            ['Kind', 'Email', 'PersonType', 'UserId'],
            [
                ['Platform super admin', $superAdmin->getEmail(), $superAdmin->getPersonType(), $superAdmin->getId()],
                ['Organization admin', $orgAdmin->getEmail(), $orgAdmin->getPersonType(), $orgAdmin->getId()],
                ['Basic user', $basicUser->getEmail(), $basicUser->getPersonType(), $basicUser->getId()],
            ]
        );

        return Command::SUCCESS;
    }

    private function getOrCreateProfile(string $label, string $personType, array $permissions, bool $active): Profile
    {
        $existing = $this->em->getRepository(Profile::class)->findOneBy(['label' => $label]);
        if ($existing instanceof Profile) {
            $existing->setPersonType($personType);
            $existing->setPermission($permissions);
            $existing->setActive($active);
            $this->em->flush();

            return $existing;
        }

        $profile = (new Profile())
            ->setLabel($label)
            ->setPersonType($personType)
            ->setPermission($permissions)
            ->setActive($active)
            ->setCreatedAt(new \DateTimeImmutable('now'));

        $this->em->persist($profile);
        $this->em->flush();

        return $profile;
    }

    private function getOrCreateUser(
        string $email,
        string $password,
        string $personType,
        ?Profile $profile,
        bool $update,
        string $phone,
        string $displayName,
    ): User {
        $existing = $this->userRepository->findByEmailOrPhone($email);
        if ($existing instanceof User) {
            if (!$update) {
                return $existing;
            }

            $existing->setEmail($email);
            $existing->setPersonType($personType);
            $existing->setProfile($profile);
            $existing->setPhone($phone);
            $existing->setDisplayName($displayName);
            $existing->setIsConfirmed(true);
            $existing->setLocked(false);
            $existing->setDeleted(false);
            $existing->setMustChangePassword(false);
            $existing->setPassword($this->hasher->hashPassword($existing, $password));
            $existing->setUpdatedAt(new \DateTimeImmutable('now'));
            $this->em->flush();

            return $existing;
        }

        $user = (new User())
            ->setEmail($email)
            ->setPersonType($personType)
            ->setProfile($profile)
            ->setPhone($phone)
            ->setDisplayName($displayName)
            ->setIsConfirmed(true)
            ->setLocked(false)
            ->setDeleted(false)
            ->setMustChangePassword(false)
            ->setPlainPassword($password);

        $this->userManager->create($user);

        return $user;
    }
}
