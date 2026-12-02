<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\BranchRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: BranchRepository::class)]
#[ORM\Table(name: 'branch')]
class Branch
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(name: 'name', type: 'string', length: 100)]
    private string $name;

    #[ORM\Column(name: 'address', type: 'string', length: 200)]
    private string $address;

    public function __construct(string $name, string $address)
    {
        $this->setName($name);
        $this->setAddress($address);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): void
    {
        $name = trim($name);
        if ($name === '') {
            throw new \InvalidArgumentException('Le nom du site est obligatoire.');
        }

        $this->name = $name;
    }

    public function getAddress(): string
    {
        return $this->address;
    }

    public function setAddress(string $address): void
    {
        $address = trim($address);
        if ($address === '') {
            throw new \InvalidArgumentException('L’adresse du site est obligatoire.');
        }

        $this->address = $address;
    }
}
