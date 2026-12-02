<?php

declare(strict_types=1);

namespace App\Form\Admin;

use App\Entity\Edition;
use App\Entity\Work;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Validator\Constraints as Assert;

final class EditionType extends AbstractResourceType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        self::entity($builder, 'work', 'Œuvre', Work::class);
        self::text($builder, 'publisher', 'Éditeur', 120);
        self::integer($builder, 'publicationYear', 'Année de publication', 1, (int) date('Y') + 1);
        self::text($builder, 'isbn', 'ISBN-13', 13, required: false, constraints: [
            new Assert\Regex('/^\d{13}$/D', message: 'Saisissez les 13 chiffres de l’ISBN.'),
            $this->unique(Edition::class, 'isbn', $options['record_id'], 'Cet ISBN est déjà utilisé.'),
        ]);
    }
}
