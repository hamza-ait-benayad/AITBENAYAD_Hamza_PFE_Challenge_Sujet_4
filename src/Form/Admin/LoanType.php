<?php

declare(strict_types=1);

namespace App\Form\Admin;

use App\Entity\Copy;
use App\Entity\Member;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Callback;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

final class LoanType extends AbstractResourceType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        self::entity($builder, 'copy', 'Exemplaire', Copy::class);
        self::entity($builder, 'member', 'Adhérent', Member::class);
        self::date($builder, 'borrowedOn', 'Date d’emprunt');
        self::date($builder, 'dueOn', 'Date d’échéance');
        self::date($builder, 'returnedOn', 'Date de retour', required: false);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefault('constraints', [new Callback(self::validateDates(...))]);
    }

    public static function validateDates(array $data, ExecutionContextInterface $context): void
    {
        if ($data['dueOn'] !== null && $data['borrowedOn'] !== null && $data['dueOn'] < $data['borrowedOn']) {
            $context->buildViolation('L’échéance précède l’emprunt.')->atPath('[dueOn]')->addViolation();
        }
        if ($data['returnedOn'] !== null && $data['borrowedOn'] !== null && $data['returnedOn'] < $data['borrowedOn']) {
            $context->buildViolation('Le retour précède l’emprunt.')->atPath('[returnedOn]')->addViolation();
        }
    }
}
