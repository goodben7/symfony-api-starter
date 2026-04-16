<?php

namespace App\Tests\Functional;

use App\Model\UserProxyInterface;
use App\Profile\Entity\Profile;
use App\User\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class ApiUserWorkflowTest extends WebTestCase
{
    private const string ADMIN_EMAIL = 'admin@test.local';
    private const string ADMIN_PASSWORD = 'Admin1234!';
    private const string LOCKED_EMAIL = 'locked@test.local';
    private const string LOCKED_PASSWORD = 'Locked1234!';
    private const string DELETED_EMAIL = 'deleted@test.local';
    private const string DELETED_PASSWORD = 'Deleted1234!';
    private const string UNCONFIRMED_EMAIL = 'unconfirmed@test.local';
    private const string UNCONFIRMED_PASSWORD = 'Unconfirmed1234!';
    private KernelBrowser $client;

    protected function setUp(): void
    {
        parent::setUp();
        $this->client = static::createClient();
        $this->resetDatabaseAndSeedAdmin();
    }

    public function testAuthenticationReturnsToken(): void
    {
        $this->client->request('POST', '/api/authentication_token', server: ['CONTENT_TYPE' => 'application/json'], content: json_encode([
            'username' => self::ADMIN_EMAIL,
            'password' => self::ADMIN_PASSWORD,
        ], JSON_THROW_ON_ERROR));

        self::assertResponseIsSuccessful();
        $data = json_decode($this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertArrayHasKey('token', $data);
        self::assertNotEmpty($data['token']);
    }

    public function testCreateAndReadUserWorkflow(): void
    {
        $token = $this->authenticate($this->client);
        $profileId = $this->getFirstProfileId();

        $this->client->request(
            'POST',
            '/api/users',
            server: [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_AUTHORIZATION' => sprintf('Bearer %s', $token),
            ],
            content: json_encode([
                'email' => 'new.user@test.local',
                'plainPassword' => 'NewUser123!',
                'profile' => sprintf('/api/profiles/%s', $profileId),
                'phone' => '0600000000',
                'displayName' => 'New User',
            ], JSON_THROW_ON_ERROR)
        );

        self::assertResponseStatusCodeSame(201);
        $created = json_decode($this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertArrayHasKey('id', $created);

        $this->client->request(
            'GET',
            sprintf('/api/users/%s', $created['id']),
            server: ['HTTP_AUTHORIZATION' => sprintf('Bearer %s', $token)]
        );

        self::assertResponseIsSuccessful();
        $read = json_decode($this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('new.user@test.local', $read['email'] ?? null);
    }

    public function testAuthenticationIsDeniedForLockedDeletedAndUnconfirmedUsers(): void
    {
        $scenarios = [
            [self::LOCKED_EMAIL, self::LOCKED_PASSWORD],
            [self::DELETED_EMAIL, self::DELETED_PASSWORD],
            [self::UNCONFIRMED_EMAIL, self::UNCONFIRMED_PASSWORD],
        ];

        foreach ($scenarios as [$email, $password]) {
            $this->client->request('POST', '/api/authentication_token', server: ['CONTENT_TYPE' => 'application/json'], content: json_encode([
                'username' => $email,
                'password' => $password,
            ], JSON_THROW_ON_ERROR));

            self::assertResponseStatusCodeSame(401);
            $data = json_decode($this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
            self::assertArrayNotHasKey('token', $data);
        }
    }

    private function authenticate($client): string
    {
        $client->request('POST', '/api/authentication_token', server: ['CONTENT_TYPE' => 'application/json'], content: json_encode([
            'username' => self::ADMIN_EMAIL,
            'password' => self::ADMIN_PASSWORD,
        ], JSON_THROW_ON_ERROR));

        self::assertResponseIsSuccessful();
        $data = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);

        return $data['token'];
    }

    private function getFirstProfileId(): string
    {
        $em = static::getContainer()->get(EntityManagerInterface::class);
        /** @var Profile $profile */
        $profile = $em->getRepository(Profile::class)->findOneBy(['label' => 'Default Profile']);

        return (string) $profile->getId();
    }

    private function resetDatabaseAndSeedAdmin(): void
    {
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $metadata = $em->getMetadataFactory()->getAllMetadata();
        $tool = new SchemaTool($em);
        $tool->dropSchema($metadata);
        $tool->createSchema($metadata);

        $profile = (new Profile())
            ->setLabel('Default Profile')
            ->setPersonType(UserProxyInterface::PERSON_USER)
            ->setPermission([
                'ROLE_USER_CREATE',
                'ROLE_USER_DETAILS',
                'ROLE_USER_LIST',
            ])
            ->setActive(true)
            ->setCreatedAt(new \DateTimeImmutable('now'));

        $admin = (new User())
            ->setEmail(self::ADMIN_EMAIL)
            ->setPersonType(UserProxyInterface::PERSON_PLATFORM_SUPER_ADMIN)
            ->setPhone('0611111111')
            ->setDisplayName('Admin Test')
            ->setCreatedAt(new \DateTimeImmutable('now'))
            ->setIsConfirmed(true)
            ->setProfile($profile);

        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        $admin->setPassword($hasher->hashPassword($admin, self::ADMIN_PASSWORD));

        $locked = (new User())
            ->setEmail(self::LOCKED_EMAIL)
            ->setPersonType(UserProxyInterface::PERSON_USER)
            ->setPhone('0622222222')
            ->setDisplayName('Locked Test')
            ->setCreatedAt(new \DateTimeImmutable('now'))
            ->setIsConfirmed(true)
            ->setLocked(true)
            ->setProfile($profile);
        $locked->setPassword($hasher->hashPassword($locked, self::LOCKED_PASSWORD));

        $deleted = (new User())
            ->setEmail(self::DELETED_EMAIL)
            ->setPersonType(UserProxyInterface::PERSON_USER)
            ->setPhone('0633333333')
            ->setDisplayName('Deleted Test')
            ->setCreatedAt(new \DateTimeImmutable('now'))
            ->setIsConfirmed(true)
            ->setDeleted(true)
            ->setProfile($profile);
        $deleted->setPassword($hasher->hashPassword($deleted, self::DELETED_PASSWORD));

        $unconfirmed = (new User())
            ->setEmail(self::UNCONFIRMED_EMAIL)
            ->setPersonType(UserProxyInterface::PERSON_USER)
            ->setPhone('0644444444')
            ->setDisplayName('Unconfirmed Test')
            ->setCreatedAt(new \DateTimeImmutable('now'))
            ->setIsConfirmed(false)
            ->setProfile($profile);
        $unconfirmed->setPassword($hasher->hashPassword($unconfirmed, self::UNCONFIRMED_PASSWORD));

        $em->persist($profile);
        $em->persist($admin);
        $em->persist($locked);
        $em->persist($deleted);
        $em->persist($unconfirmed);
        $em->flush();
    }
}
