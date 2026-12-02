<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\AccountRole;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

#[ORM\Entity]
#[ORM\Table(name: 'user_account')]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180, unique: true)]
    private string $email;

    #[ORM\Column(length: 255)]
    private string $password;

    #[ORM\Column(length: 20, enumType: AccountRole::class)]
    private AccountRole $role;

    #[ORM\OneToOne]
    #[ORM\JoinColumn(name: 'member_id', nullable: true, onDelete: 'CASCADE')]
    private ?Member $member;

    public function __construct(string $email, AccountRole $role, ?Member $member = null)
    {
        $this->email = $email;
        $this->role = $role;
        $this->member = $member;
    }

    public function getUserIdentifier(): string
    {
        return $this->email;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getRoles(): array
    {
        return [$this->role->value];
    }

    public function getRole(): AccountRole
    {
        return $this->role;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getMember(): ?Member
    {
        return $this->member;
    }

    public function setEmail(string $email): void
    {
        $this->email = strtolower(trim($email));
    }

    public function setRole(AccountRole $role): void
    {
        $this->role = $role;
    }

    public function setMember(?Member $member): void
    {
        $this->member = $member;
    }

    public function getPassword(): string
    {
        return $this->password;
    }

    public function setPassword(string $hash): void
    {
        $this->password = $hash;
    }

    public function __serialize(): array
    {
        $data = (array) $this;
        $data["\0".self::class."\0password"] = hash('crc32c', $this->password);
        $data["\0".self::class."\0member"] = null;

        return $data;
    }

    public function eraseCredentials(): void
    {
    }
}
