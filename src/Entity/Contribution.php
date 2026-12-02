<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\ContributionRole;
use App\Repository\ContributionRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ContributionRepository::class)]
#[ORM\Table(name: 'contribution')]
class Contribution
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'work_id', nullable: false)]
    private Work $work;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'contributor_id', nullable: false)]
    private Contributor $contributor;

    #[ORM\Column(name: 'role', type: 'string', length: 30, enumType: ContributionRole::class)]
    private ContributionRole $role;

    public function __construct(
        Work $work,
        Contributor $contributor,
        ContributionRole $role,
    ) {
        $this->setWork($work);
        $this->setContributor($contributor);
        $this->setRole($role);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getWork(): Work
    {
        return $this->work;
    }

    public function setWork(Work $work): void
    {
        $this->work = $work;
    }

    public function getContributor(): Contributor
    {
        return $this->contributor;
    }

    public function setContributor(Contributor $contributor): void
    {
        $this->contributor = $contributor;
    }

    public function getRole(): ContributionRole
    {
        return $this->role;
    }

    public function setRole(ContributionRole $role): void
    {
        $this->role = $role;
    }
}
