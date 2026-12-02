<?php

declare(strict_types=1);

namespace App\Form\Admin;

use Doctrine\ORM\EntityRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\CallbackTransformer;
use Symfony\Component\Form\Exception\TransformationFailedException;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Validator\Constraints as Assert;

abstract class AbstractResourceType extends AbstractType
{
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

    protected static function date(FormBuilderInterface $builder, string $name, string $label, bool $required = true): void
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

    protected static function entity(FormBuilderInterface $builder, string $name, string $label, string $class): void
    {
        $builder->add($name, EntityType::class, [
            'label' => $label,
            'class' => $class,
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
            $item instanceof \App\Entity\Edition => $item->work->title.' · '.$item->publisher.' · '.$item->publicationYear,
            $item instanceof \App\Entity\Copy => $item->barcode.' · '.$item->edition->work->title,
            default => $item->name ?? $item->title ?? $item->fullName ?? '#'.$item->id,
        };
    }

    private static function required(): Assert\NotBlank
    {
        return new Assert\NotBlank(message: 'Ce champ est obligatoire.');
    }
}
