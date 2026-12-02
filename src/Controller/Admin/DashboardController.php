<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Repository\CopyRepository;
use App\Repository\LoanRepository;
use App\Repository\WorkRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;

final class DashboardController extends AbstractController
{
    #[Route('/admin', name: 'admin_home', methods: ['GET'])]
    public function index(): Response
    {
        return $this->redirectToRoute('admin_work_index');
    }

    #[Route('/admin/statistiques', name: 'admin_statistics', methods: ['GET'])]
    public function statistics(Request $request, LoanRepository $loans, CopyRepository $copies, WorkRepository $works): Response
    {
        $year = $request->query->getInt('year', (int) date('Y'));
        if ($year < 1000 || $year > 9998) {
            throw new BadRequestHttpException('Année hors limites.');
        }

        $statistics = $loans->catalogueStatistics($year);
        $copyCount = $copies->count([]);

        return $this->render('admin/statistics.html.twig', [
            'title' => 'Statistiques de prêt',
            'resources' => AbstractResourceController::NAVIGATION,
            'resource' => 'admin_statistics',
            'year' => $year,
            'loanCount' => $statistics['total'],
            'copyCount' => $copyCount,
            'turnover' => $copyCount > 0 ? $statistics['total'] / $copyCount : null,
            'topWorks' => $statistics['topWorks'],
            'neverBorrowed' => $works->findNeverBorrowed($request->query->getInt('page', 1)),
        ]);
    }
}
