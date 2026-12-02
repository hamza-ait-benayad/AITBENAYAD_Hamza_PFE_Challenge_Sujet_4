<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Branch;
use App\Entity\Copy;
use App\Entity\Edition;
use App\Entity\Work;
use App\Enum\DocumentFormat;
use App\Repository\CopyRepository;
use App\Repository\WorkRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class CatalogueController extends AbstractController
{
    #[Route('/catalogue', name: 'catalogue_index', methods: ['GET'])]
    public function index(Request $request, WorkRepository $repository): Response
    {
        $search = trim($request->query->getString('q'));
        $format = DocumentFormat::tryFrom($request->query->getString('format'));
        $results = $repository->searchCatalogue($search, $format, $request->query->getInt('page', 1));

        return $this->render('catalogue/index.html.twig', $results + [
            'search' => $search,
            'format' => $format?->value ?? '',
            'formats' => DocumentFormat::cases(),
        ]);
    }

    #[Route('/catalogue/{id}', name: 'catalogue_show', requirements: ['id' => '[0-9]+'], methods: ['GET'])]
    public function show(int $id, EntityManagerInterface $em, CopyRepository $copyRepository): Response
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

        $isMember = $this->isGranted('ROLE_MEMBER');

        return $this->render('catalogue/show.html.twig', [
            'work' => $work,
            'editions' => $editions,
            'copiesByEdition' => $copiesByEdition,
            'pickupBranches' => $isMember ? $em->getRepository(Branch::class)->findBy([], ['name' => 'ASC']) : [],
            'borrowableCopies' => $isMember
                ? array_fill_keys($copyRepository->findBorrowableIdsForWork($work), true)
                : [],
        ]);
    }
}
