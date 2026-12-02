<?php

declare(strict_types=1);

namespace App\Form\Admin;

use Doctrine\ORM\EntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\CallbackTransformer;
use Symfony\Component\Form\Exception\TransformationFailedException;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

abstract class AbstractResourceType extends AbstractType
{
    public function __construct(private readonly ManagerRegistry $doctrine)
    {
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefault('record_id', null);
        $resolver->setAllowedTypes('record_id', ['null', 'int']);
    }

    protected function unique(string $class, string $field, ?int $id, string $message): Assert\Callback
    {
        return new Assert\Callback(function (?string $value, ExecutionContextInterface $context) use ($class, $field, $id, $message): void {
            if ($value === null || $value === '') {
                return;
            }

            $match = $this->doctrine->getRepository($class)->findOneBy([$field => $value]);
            if ($match !== null && $match->getId() !== $id) {
                $context->buildViolation($message)->addViolation();
            }
        });
    }

    protected static function text(FormBuilderInterface $builder, string $name, string $label, int $max, bool $required = true, string $type = TextType::class, array $constraints = []): void
    {
        if ($required) {
            $constraints[] = self::required();
        }
        $constraints[] = new Assert\Length(max: $max, maxMessage: 'Cette valeur est trop longue.');

        $builder->add($name, $type, [
            'label' => $label,
            'required' => $required,
            'empty_data' => null,
            'constraints' => $constraints,
        ]);
    }

    protected static function integer(FormBuilderInterface $builder, string $name, string $label, int $min, int $max): void
    {
        $message = "Saisissez un entier entre $min et $max.";
        $builder->add($name, TextType::class, [
            'label' => $label,
            'attr' => ['inputmode' => 'numeric'],
            'invalid_message' => $message,
            'constraints' => [new Assert\NotNull(message: 'Ce champ est obligatoire.')],
        ]);
        $builder->get($name)->addModelTransformer(new CallbackTransformer(
            static fn (?int $value): ?string => $value === null ? null : (string) $value,
            static function (?string $value) use ($min, $max, $message): ?int {
                if ($value === null || $value === '') {
                    return null;
                }

                $number = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]);
                if ($number === false) {
                    throw new TransformationFailedException($message);
                }

                return $number;
            },
        ));
    }

    protected static function date(FormBuilderInterface $builder, string $name, string $label, bool $required = true, bool $disabled = false): void
    {
        $constraints = [new Assert\GreaterThanOrEqual(new \DateTimeImmutable('1000-01-01'), message: 'Saisissez une date valide.')];
        if ($required) {
            $constraints[] = self::required();
        }

        $builder->add($name, DateType::class, [
            'label' => $label,
            'widget' => 'single_text',
            'input' => 'datetime_immutable',
            'required' => $required,
            'disabled' => $disabled,
            'invalid_message' => 'Saisissez une date valide.',
            'constraints' => $constraints,
        ]);
        $builder->get($name)->addViewTransformer(new CallbackTransformer(
            static fn (?string $value): ?string => $value,
            static function (?string $value): ?string {
                if ($value === null || $value === '') {
                    return $value;
                }

                $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
                if ($date === false || $date->format('Y-m-d') !== $value) {
                    throw new TransformationFailedException('Saisissez une date valide.');
                }

                return $value;
            },
        ));
    }

    protected static function entity(FormBuilderInterface $builder, string $name, string $label, string $class, bool $disabled = false): void
    {
        $builder->add($name, EntityType::class, [
            'label' => $label,
            'class' => $class,
            'disabled' => $disabled,
            'choice_label' => self::recordLabel(...),
            'query_builder' => static fn (EntityRepository $repository) => $repository->createQueryBuilder('record')->orderBy('record.id', 'ASC'),
            'placeholder' => 'Choisir…',
            'invalid_message' => 'Choisissez une valeur de la liste.',
            'constraints' => [self::required()],
        ]);
    }

    protected static function enum(FormBuilderInterface $builder, string $name, string $label, string $class): void
    {
        $builder->add($name, EnumType::class, [
            'label' => $label,
            'class' => $class,
            'choice_label' => static fn (\BackedEnum $case): string => $case->label(),
            'placeholder' => 'Choisir…',
            'invalid_message' => 'Choisissez une valeur de la liste.',
            'constraints' => [self::required()],
        ]);
    }

    public static function recordLabel(object $item): string
    {
        return match (true) {
            $item instanceof \App\Entity\Branch,
            $item instanceof \App\Entity\Contributor,
            $item instanceof \App\Entity\SubscriptionPlan => $item->getName(),
            $item instanceof \App\Entity\Work => $item->getTitle(),
            $item instanceof \App\Entity\Member => $item->getFullName(),
            $item instanceof \App\Entity\Edition => $item->getWork()->getTitle().' · '.$item->getPublisher().' · '.$item->getPublicationYear(),
            $item instanceof \App\Entity\Copy => $item->getBarcode().' · '.$item->getEdition()->getWork()->getTitle(),
            default => '#'.$item->getId(),
        };
    }

    private static function required(): Assert\NotBlank
    {
        return new Assert\NotBlank(message: 'Ce champ est obligatoire.');
    }
}
