<?php

declare(strict_types=1);

namespace App\Form\Admin;

use App\Entity\Member;
use App\Entity\SubscriptionPlan;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Validator\Constraints\Callback;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

final class MemberType extends AbstractResourceType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        self::entity($builder, 'plan', 'Formule', SubscriptionPlan::class);
        self::text($builder, 'fullName', 'Nom complet', 150);
        self::text($builder, 'email', 'Adresse e-mail', 180, type: EmailType::class, constraints: [
            new Callback(static function (?string $email, ExecutionContextInterface $context): void {
                if ($email !== null && $email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                    $context->buildViolation('Saisissez une adresse e-mail valide.')->addViolation();
                }
            }),
            $this->unique(Member::class, 'email', $options['record_id'], 'Cette adresse e-mail est déjà utilisée.'),
        ]);
        self::date($builder, 'joinedOn', 'Date d’inscription');
    }
}
