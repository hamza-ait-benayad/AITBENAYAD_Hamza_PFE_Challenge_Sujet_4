<?php

declare(strict_types=1);

namespace App\Form\Admin;

use Symfony\Component\Form\FormBuilderInterface;

final class LoanReturnType extends AbstractResourceType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        self::date($builder, 'returnedOn', 'Date de retour');
    }
}
