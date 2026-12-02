<?php

declare(strict_types=1);

namespace App\Form\Admin;

use App\Entity\Branch;
use App\Entity\Copy;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Callback;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

final class TransferType extends AbstractResourceType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        self::entity($builder, 'copy', 'Exemplaire', Copy::class);
        self::entity($builder, 'origin', 'Site de départ', Branch::class);
        self::entity($builder, 'destination', 'Site de destination', Branch::class);
        self::date($builder, 'sentOn', 'Date d’envoi');
        self::date($builder, 'receivedOn', 'Date de réception', required: false);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        parent::configureOptions($resolver);
        $resolver->setDefault('constraints', [new Callback(self::validateDates(...))]);
    }

    public static function validateDates(array $data, ExecutionContextInterface $context): void
    {
        if ($data['origin'] !== null && $data['origin'] === $data['destination']) {
            $context->buildViolation('Choisissez un site différent.')->atPath('[destination]')->addViolation();
        }
        if ($data['receivedOn'] !== null && $data['sentOn'] !== null && $data['receivedOn'] < $data['sentOn']) {
            $context->buildViolation('La réception précède l’envoi.')->atPath('[receivedOn]')->addViolation();
        }
    }
}
