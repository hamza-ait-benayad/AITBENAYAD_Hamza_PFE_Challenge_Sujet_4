<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\User;
use App\Repository\LoanRepository;
use App\Repository\ReservationRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

final class MemberAreaController extends AbstractController
{
    #[Route('/espace-adherent', name: 'member_area', methods: ['GET'])]
    public function index(#[CurrentUser] User $user, LoanRepository $loans, ReservationRepository $reservations): Response
    {
        $member = $user->getMember();
        if ($member === null) {
            throw $this->createAccessDeniedException('Ce compte n’est associé à aucun adhérent.');
        }

        $activeLoans = [];
        $loanHistory = [];
        foreach ($loans->findForMember($member) as $loan) {
            if ($loan->getReturnedOn() === null) {
                $activeLoans[] = $loan;
            } else {
                $loanHistory[] = $loan;
            }
        }

        $response = $this->render('member/index.html.twig', [
            'activeLoans' => $activeLoans,
            'loanHistory' => $loanHistory,
            'reservations' => $reservations->findForMember($member),
        ]);
        $response->setPrivate();
        $response->headers->addCacheControlDirective('no-store');

        return $response;
    }
}
