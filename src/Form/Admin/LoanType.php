<?php

declare(strict_types=1);

namespace App\Form\Admin;

use App\Entity\Copy;
use App\Entity\Member;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class LoanType extends AbstractResourceType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $create = $options['create_loan'];
        self::entity($builder, 'copy', 'Exemplaire', Copy::class, disabled: !$create);
        self::entity($builder, 'member', 'Adhérent', Member::class, disabled: !$create);
        self::date($builder, 'borrowedOn', 'Date d’emprunt', disabled: !$create);
        if (!$create) {
            self::date($builder, 'dueOn', 'Date d’échéance', disabled: true);
            self::date($builder, 'returnedOn', 'Date de retour', disabled: true);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        parent::configureOptions($resolver);
        $resolver->setDefault('create_loan', false);
    }
}
