<?php

declare(strict_types=1);

namespace App\Form\Admin;

use App\Entity\Contributor;
use App\Entity\Work;
use App\Enum\ContributionRole;
use Symfony\Component\Form\FormBuilderInterface;

final class ContributionType extends AbstractResourceType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        self::entity($builder, 'work', 'Œuvre', Work::class);
        self::entity($builder, 'contributor', 'Contributeur', Contributor::class);
        self::enum($builder, 'role', 'Rôle', ContributionRole::class);
    }
}
