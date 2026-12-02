<?php

declare(strict_types=1);

namespace App\Form\Admin;

use App\Entity\Member;
use App\Entity\User;
use App\Enum\AccountRole;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

final class AccountType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('email', null, [
                'label' => 'Adresse e-mail',
                'constraints' => [new Assert\NotBlank(), new Assert\Email(), new Assert\Length(max: 180)],
            ])
            ->add('role', EnumType::class, [
                'class' => AccountRole::class,
                'label' => 'Rôle',
                'choice_label' => static fn (AccountRole $role): string => $role->label(),
            ])
            ->add('member', EntityType::class, [
                'class' => Member::class,
                'choice_label' => static fn (Member $member): string => $member->getFullName().' · '.$member->getEmail(),
                'query_builder' => static fn ($repository) => $repository->createQueryBuilder('m')
                    ->orderBy('m.fullName', 'ASC'),
                'label' => 'Fiche adhérent associée',
                'placeholder' => 'Choisir un adhérent',
                'required' => false,
            ])
            ->add('newPassword', PasswordType::class, [
                'mapped' => false,
                'label' => $options['creating'] ? 'Mot de passe (12 caractères minimum)' : 'Nouveau mot de passe (facultatif)',
                'required' => $options['creating'],
                'empty_data' => '',
                'constraints' => $options['creating'] ? [
                    new Assert\NotBlank(),
                    new Assert\Length(min: 12, max: 72, minMessage: 'Le mot de passe doit contenir au moins 12 caractères.'),
                ] : [new Assert\Length(min: 12, max: 72, minMessage: 'Le mot de passe doit contenir au moins 12 caractères.')],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => User::class, 'creating' => false]);
        $resolver->setAllowedTypes('creating', 'bool');
    }
}
