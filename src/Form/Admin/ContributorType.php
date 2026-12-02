<?php

declare(strict_types=1);

namespace App\Form\Admin;

use Symfony\Component\Form\FormBuilderInterface;

final class ContributorType extends AbstractResourceType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        self::text($builder, 'name', 'Nom', 150);
    }
}
