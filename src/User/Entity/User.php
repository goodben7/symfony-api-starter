<?php

namespace App\User\Entity;

use ApiPlatform\Doctrine\Orm\Filter\DateFilter;
use ApiPlatform\Doctrine\Orm\Filter\OrderFilter;
use ApiPlatform\Doctrine\Orm\Filter\SearchFilter;
use ApiPlatform\Doctrine\Orm\State\CollectionProvider;
use ApiPlatform\Doctrine\Orm\State\ItemProvider;
use ApiPlatform\Metadata\ApiFilter;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use App\Doctrine\IdGenerator;
use App\Enum\EntityType;
use App\Manager\PermissionManager;
use App\Model\RessourceInterface;
use App\Model\UserProxyInterface;
use App\Profile\Entity\Profile;
use App\User\Dto\ChangePasswordDto;
use App\User\Dto\CreateUserDto;
use App\User\Dto\UpdateUserDto;
use App\User\Provider\UserInfoProvider;
use App\User\Repository\UserRepository;
use App\User\State\ChangeUserPasswordProcessor;
use App\User\State\CreateUserProcessor;
use App\User\State\DeleteUserProcessor;
use App\User\State\ToggleLockUserProcessor;
use App\User\State\UpdateUserProcessor;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: '`user`')]
#[ORM\UniqueConstraint(name: 'UNIQ_USER_EMAIL', fields: ['email'])]
#[ORM\UniqueConstraint(name: 'UNIQ_USER_PHONE', fields: ['phone'])]
#[ORM\UniqueConstraint(name: 'UNIQ_HOLDER', fields: ['holderId'])]
#[Get(
    uriTemplate: 'users/about',
    security: 'is_granted("ROLE_USER")',
    normalizationContext: ['groups' => 'user:get'],
    provider: UserInfoProvider::class,
)]
#[ApiResource(
    normalizationContext: ['groups' => 'user:get'],
    operations: [
        new Get(
            security: 'is_granted("ROLE_USER_DETAILS")',
            provider: ItemProvider::class
        ),
        new GetCollection(
            security: 'is_granted("ROLE_USER_LIST")',
            provider: CollectionProvider::class
        ),
        new Post(
            security: 'is_granted("ROLE_USER_CREATE")',
            input: CreateUserDto::class,
            processor: CreateUserProcessor::class,
        ),
        new Patch(
            security: 'is_granted("ROLE_USER_EDIT")',
            input: UpdateUserDto::class,
            processor: UpdateUserProcessor::class,
        ),
        new Patch(
            uriTemplate: 'users/{id}/credentials',
            security: 'is_granted("ROLE_USER_CHANGE_PWD", object)',
            input: ChangePasswordDto::class,
            processor: ChangeUserPasswordProcessor::class,
        ),
        new Delete(
            security: 'is_granted("ROLE_USER_DELETE")',
            processor: DeleteUserProcessor::class
        ),
        new Post(
            uriTemplate: 'users/{id}/lock_toggle',
            status: 200,
            denormalizationContext: ['groups' => 'user:lock'],
            security: 'is_granted("ROLE_USER_LOCK")',
            processor: ToggleLockUserProcessor::class
        )
    ]
)]
#[ApiFilter(SearchFilter::class, properties: [
    'id' => 'exact',
    'email' => 'exact',
    'roles' => 'exact',
    'phone' => 'exact',
    'displayName' => 'ipartial',
    'deleted' => 'exact',
    'profile' => 'exact',
    'locked' => 'exact',
    'isConfirmed' => 'exact',
    'mustChangePassword' => 'exact',
    'holderId' => 'exact',
    'holderType' => 'exact',
])]
#[ApiFilter(OrderFilter::class, properties: ['createdAt', 'updatedAt'])]
#[ApiFilter(DateFilter::class, properties: ['createdAt', 'updatedAt'])]
class User implements UserInterface, PasswordAuthenticatedUserInterface, RessourceInterface
{
    public const string ID_PREFIX = 'US';

    public const string EVENT_USER_CREATED = 'registrated';

    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'CUSTOM')]
    #[ORM\CustomIdGenerator(IdGenerator::class)]
    #[ORM\Column(name: 'US_ID', length: 16)]
    #[Groups(['user:get'])]
    private ?string $id = null;

    #[ORM\Column(name: 'US_EMAIL', length: 180, nullable: true)]
    #[Groups(['user:get'])]
    private ?string $email = null;

    #[ORM\Column(name: 'US_ROLES')]
    #[Groups(['user:get'])]
    private array $roles = [];

    #[ORM\Column(name: 'US_PASSWORD', nullable: true)]
    private ?string $password = null;

    public ?string $plainPassword = null;

    #[ORM\Column(name: 'US_PHONE', length: 15, nullable: true)]
    #[Groups(['user:get'])]
    private ?string $phone = null;

    #[ORM\Column(name: 'US_DISPLAY_NAME', length: 120, nullable: true)]
    #[Groups(['user:get'])]
    private ?string $displayName = null;

    #[ORM\Column(name: 'US_DELETED', options: ['default' => false])]
    #[Groups(['user:get'])]
    private ?bool $deleted = false;

    #[ORM\Column(name: 'US_LOCKED', options: ['default' => false])]
    #[Groups(['user:get'])]
    private ?bool $locked = false;

    #[ORM\Column(name: 'US_IS_CONFIRMED', options: ['default' => false])]
    #[Groups(['user:get'])]
    private ?bool $isConfirmed = false;

    #[ORM\Column(name: 'US_MUST_CHANGE_PASSWORD', options: ['default' => false])]
    #[Groups(['user:get'])]
    private ?bool $mustChangePassword = false;

    #[ORM\Column(name: 'US_PERSON_TYPE', length: 6)]
    #[Groups(['user:get'])]
    private ?string $personType = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'US_PROFILE', nullable: true, referencedColumnName: 'PR_ID')]
    #[Groups(['user:get'])]
    private ?Profile $profile = null;

    #[ORM\Column(name: 'US_HOLDER_ID', length: 16, nullable: true)]
    #[Groups(['user:get'])]
    private ?string $holderId = null;

    #[ORM\Column(name: 'US_HOLDER_TYPE', length: 255, nullable: true)]
    #[Assert\Choice(callback: [EntityType::class, 'getAll'], message: 'Invalid holder type.')]
    #[Groups(['user:get'])]
    private ?string $holderType = null;

    #[ORM\Column(name: 'US_CREATED_AT')]
    #[Groups(['user:get'])]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(name: 'US_UPDATED_AT', nullable: true)]
    #[Groups(['user:get'])]
    private ?\DateTimeImmutable $updatedAt = null;

    public function getId(): ?string
    {
        return $this->id;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(?string $email): static
    {
        $this->email = $email;

        return $this;
    }

    public function getUserIdentifier(): string
    {
        return (string) ($this->email ?: $this->phone);
    }

    public function getRoles(): array
    {
        $roles[] = 'ROLE_USER';
        $roles[] = $this->getPersonRole();

        if (UserProxyInterface::PERSON_PLATFORM_SUPER_ADMIN === $this->personType) {
            $roles = array_merge($roles, array_values((array) PermissionManager::getInstance()->getPermissionsAsListChoices()));
        } elseif (null !== $this->profile) {
            $roles = array_merge($roles, $this->profile->getPermission());
        }

        return array_values(array_unique($roles));
    }

    public function setRoles(array $roles): static
    {
        $this->roles = $roles;

        return $this;
    }

    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(?string $password): static
    {
        $this->password = $password;

        return $this;
    }

    public function __serialize(): array
    {
        $data = (array) $this;
        $data["\0" . self::class . "\0password"] = hash('crc32c', $this->password);

        return $data;
    }

    #[\Deprecated]
    public function eraseCredentials(): void
    {
    }

    public function getPhone(): ?string
    {
        return $this->phone;
    }

    public function setPhone(?string $phone): static
    {
        $this->phone = $phone;

        return $this;
    }

    public function getDisplayName(): ?string
    {
        return $this->displayName;
    }

    public function setDisplayName(?string $displayName): static
    {
        $this->displayName = $displayName;

        return $this;
    }

    public function isDeleted(): ?bool
    {
        return $this->deleted;
    }

    public function setDeleted(bool $deleted): static
    {
        $this->deleted = $deleted;

        return $this;
    }

    public function isLocked(): ?bool
    {
        return $this->locked;
    }

    public function setLocked(bool $locked): static
    {
        $this->locked = $locked;

        return $this;
    }

    #[Groups(['user:get'])]
    public function isConfirmed(): ?bool
    {
        return $this->isConfirmed;
    }

    public function setIsConfirmed(bool $isConfirmed): static
    {
        $this->isConfirmed = $isConfirmed;

        return $this;
    }

    public function isMustChangePassword(): ?bool
    {
        return $this->mustChangePassword;
    }

    public function setMustChangePassword(bool $mustChangePassword): static
    {
        $this->mustChangePassword = $mustChangePassword;

        return $this;
    }

    public function getPersonType(): ?string
    {
        return $this->personType;
    }

    public function setPersonType(string $personType): static
    {
        $this->personType = $personType;

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(?\DateTimeImmutable $updatedAt): static
    {
        $this->updatedAt = $updatedAt;

        return $this;
    }

    public function getPlainPassword(): string|null
    {
        return $this->plainPassword;
    }

    public function setPlainPassword(string $plainPassword): static
    {
        $this->plainPassword = $plainPassword;

        return $this;
    }

    public function getProfile(): Profile|null
    {
        return $this->profile;
    }

    public function setProfile(?Profile $profile): static
    {
        $this->profile = $profile;

        return $this;
    }

    private function getPersonRole(): string
    {
        return match ($this->personType) {
            UserProxyInterface::PERSON_PLATFORM_SUPER_ADMIN => 'ROLE_SUPER_ADMIN',
            UserProxyInterface::PERSON_PLATFORM_ADMIN => 'ROLE_ADMIN',
            UserProxyInterface::PERSON_ORGANIZATION_ADMIN => 'ROLE_ORG_ADMIN',
            UserProxyInterface::PERSON_STAFF => 'ROLE_STAFF',
            UserProxyInterface::PERSON_MANAGER => 'ROLE_MANAGER',
            UserProxyInterface::PERSON_REVIEWER => 'ROLE_REVIEWER',
            UserProxyInterface::PERSON_AUDITOR => 'ROLE_AUDITOR',
            UserProxyInterface::PERSON_USER => 'ROLE_USER',
            default => 'ROLE_USER',
        };
    }

    public static function getAcceptedPersonList(): array
    {
        return [
            UserProxyInterface::PERSON_PLATFORM_SUPER_ADMIN,
            UserProxyInterface::PERSON_PLATFORM_ADMIN,
            UserProxyInterface::PERSON_ORGANIZATION_ADMIN,
            UserProxyInterface::PERSON_STAFF,
            UserProxyInterface::PERSON_MANAGER,
            UserProxyInterface::PERSON_REVIEWER,
            UserProxyInterface::PERSON_AUDITOR,
            UserProxyInterface::PERSON_USER,
        ];
    }

    public static function getPersonTypesAsChoices(): array
    {
        return [
            'Super administrateur' => UserProxyInterface::PERSON_PLATFORM_SUPER_ADMIN,
            'Administrateur' => UserProxyInterface::PERSON_PLATFORM_ADMIN,
            'Administrateur organisation' => UserProxyInterface::PERSON_ORGANIZATION_ADMIN,
            'Personnel' => UserProxyInterface::PERSON_STAFF,
            'Manager' => UserProxyInterface::PERSON_MANAGER,
            'Relecteur' => UserProxyInterface::PERSON_REVIEWER,
            'Auditeur' => UserProxyInterface::PERSON_AUDITOR,
            'Utilisateur' => UserProxyInterface::PERSON_USER,
        ];
    }

    public static function getPersonTypesAsList(): array
    {
        return array_values(self::getPersonTypesAsChoices());
    }

    public function __toString(): string
    {
        return $this->getDisplayName() ?? sprintf('User %s', $this->id);
    }

    public function getHolderId(): string|null
    {
        return $this->holderId;
    }

    public function setHolderId(?string $holderId): static
    {
        $this->holderId = $holderId;

        return $this;
    }

    public function getHolderType(): string|null
    {
        return $this->holderType;
    }

    public function setHolderType(?string $holderType): static
    {
        $this->holderType = $holderType;

        return $this;
    }
}
