<?php

namespace App\Entity;

use App\Entity\Traits\AuditTrait;
use App\Repository\UserRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\HasLifecycleCallbacks]
#[ORM\UniqueConstraint(name: 'UNIQ_IDENTIFIER_EMAIL', fields: ['email'])]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    use AuditTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    // Store the user's unique email address.
    #[ORM\Column(length: 180)]
    private ?string $email = null;

    // Store the full name of the registered user.
    #[ORM\Column(length: 255)]
    private ?string $fullName = null;

    /**
     * @var list<string> The user roles
     */
    #[ORM\Column]
    private array $roles = [];

    /**
     * @var string The hashed password
     */
    #[ORM\Column]
    private ?string $password = null;

    // Store the email verification status.
    #[ORM\Column]
    private bool $isVerified = false;

    // Store the administrative activation status of the account.
    #[ORM\Column(options: ['default' => true])]
    private bool $isActive = true;

    // Return the user's unique identifier.
    public function getId(): ?int
    {
        return $this->id;
    }

    // Return the user's email address.
    public function getEmail(): ?string
    {
        return $this->email;
    }

    // Set the user's email address.
    public function setEmail(string $email): static
    {
        $this->email = $email;

        return $this;
    }

    // Return the user's full name.
    public function getFullName(): ?string
    {
        return $this->fullName;
    }

    // Set the user's full name.
    public function setFullName(string $fullName): static
    {
        $this->fullName = $fullName;

        return $this;
    }

    /**
     * A visual identifier that represents this user.
     *
     * @see UserInterface
     */
    public function getUserIdentifier(): string
    {
        return (string) $this->email;
    }

    /**
     * @see UserInterface
     */
    public function getRoles(): array
    {
        $roles = $this->roles;

        // Guarantee every user at least has ROLE_USER.
        $roles[] = 'ROLE_USER';

        return array_unique($roles);
    }

    /**
     * @param list<string> $roles
     */
    public function setRoles(array $roles): static
    {
        $this->roles = $roles;

        return $this;
    }

    /**
     * @see PasswordAuthenticatedUserInterface
     */
    public function getPassword(): ?string
    {
        return $this->password;
    }

    // Store the user's hashed password.
    public function setPassword(string $password): static
    {
        $this->password = $password;

        return $this;
    }

    /**
     * Ensure the session doesn't contain actual password hashes
     * by CRC32C-hashing them, as supported since Symfony 7.3.
     */
    public function __serialize(): array
    {
        $data = (array) $this;
        $data["\0" . self::class . "\0password"] = hash(
            'crc32c',
            $this->password
        );

        return $data;
    }

    #[\Deprecated]
    public function eraseCredentials(): void
    {
        // @deprecated, to be removed when upgrading to Symfony 8
    }

    // Return the email verification status.
    public function isVerified(): ?bool
    {
        return $this->isVerified;
    }

    // Update the email verification status.
    public function setIsVerified(bool $isVerified): static
    {
        $this->isVerified = $isVerified;

        return $this;
    }

    // Return the administrative activation status.
    public function isActive(): bool
    {
        return $this->isActive;
    }

    // Activate or deactivate the account without deleting its data.
    public function setIsActive(bool $isActive): static
    {
        $this->isActive = $isActive;

        return $this;
    }
}