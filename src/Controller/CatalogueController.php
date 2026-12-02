<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Copy;
use App\Entity\Edition;
use App\Entity\Work;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class CatalogueController extends AbstractController
{
    #[Route('/catalogue', name: 'catalogue_index', methods: ['GET'])]
    public function index(EntityManagerInterface $em): Response
    {
        return $this->render('catalogue/index.html.twig', [
            'works' => $em->getRepository(Work::class)->findBy([], ['title' => 'ASC', 'id' => 'ASC']),
        ]);
    }

    #[Route('/catalogue/{id}', name: 'catalogue_show', requirements: ['id' => '[0-9]+'], methods: ['GET'])]
    public function show(int $id, EntityManagerInterface $em): Response
    {
        $work = $em->find(Work::class, $id);
        if ($work === null) {
            throw $this->createNotFoundException('Œuvre introuvable.');
        }

        $editions = $em->getRepository(Edition::class)->findBy(
            ['work' => $work],
            ['publicationYear' => 'DESC', 'id' => 'ASC'],
        );
        $copies = $em->createQueryBuilder()
            ->select('copy', 'branch')
            ->from(Copy::class, 'copy')
            ->join('copy.edition', 'edition')
            ->join('copy.branch', 'branch')
            ->where('edition.work = :work')
            ->setParameter('work', $work)
            ->orderBy('branch.name', 'ASC')
            ->addOrderBy('copy.barcode', 'ASC')
            ->getQuery()
            ->getResult();

        $copiesByEdition = [];
        foreach ($copies as $copy) {
            $copiesByEdition[$copy->getEdition()->getId()][] = $copy;
        }

        return $this->render('catalogue/show.html.twig', [
            'work' => $work,
            'editions' => $editions,
            'copiesByEdition' => $copiesByEdition,
        ]);
    }
}
