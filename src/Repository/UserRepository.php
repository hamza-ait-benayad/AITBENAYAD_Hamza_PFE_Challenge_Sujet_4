<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;

/** @extends ServiceEntityRepository<User> */
final class UserRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }

    public function loadUserByIdentifier(string $identifier): ?User
    {
        return $this->findOneBy(['email' => strtolower($identifier)]);
    }

    public function refreshUser(PasswordAuthenticatedUserInterface $user): User
    {
        if (!$user instanceof User) {
            throw new \InvalidArgumentException('Type utilisateur non pris en charge.');
        }

        return $this->find($user->getId()) ?? throw new \Symfony\Component\Security\Core\Exception\UserNotFoundException();
    }

    public function supportsClass(string $class): bool
    {
        return is_a($class, User::class, true);
    }
}
