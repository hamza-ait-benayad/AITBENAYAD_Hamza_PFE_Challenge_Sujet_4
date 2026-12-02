<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Branch;
use App\Entity\User;
use App\Entity\Work;
use App\Exception\LoanRejected;
use App\Repository\CopyRepository;
use App\Repository\LoanRepository;
use App\Repository\ReservationRepository;
use App\Service\LoanService;
use App\Service\ReservationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

final class MemberAreaController extends AbstractController
{
    #[Route('/espace-adherent/reserver/{id}', name: 'member_reserve', requirements: ['id' => '[0-9]+'], methods: ['POST'])]
    public function reserve(
        int $id,
        #[CurrentUser] User $user,
        Request $request,
        EntityManagerInterface $em,
        ReservationService $reservations,
    ): Response {
        $member = $user->getMember() ?? throw $this->createAccessDeniedException('Ce compte n’est associé à aucun adhérent.');
        if (!$this->isCsrfTokenValid('member-reserve-'.$id, $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Le formulaire a expiré. Rechargez la page et réessayez.');
        }

        $work = $em->find(Work::class, $id) ?? throw $this->createNotFoundException('Œuvre introuvable.');
        $branchId = $request->request->getString('branch');
        $branch = ctype_digit($branchId) ? $em->find(Branch::class, (int) $branchId) : null;
        if ($branch === null) {
            $this->addFlash('error', 'Choisissez un site de retrait valide.');

            return $this->redirectToRoute('catalogue_show', ['id' => $id], Response::HTTP_SEE_OTHER);
        }

        if (!$reservations->request($work, $member, $branch, new \DateTimeImmutable('today'))) {
            $this->addFlash('error', 'Vous avez déjà une réservation active pour cette œuvre.');
        } else {
            $this->addFlash('success', 'Réservation enregistrée pour le site '.$branch->getName().'.');
        }

        return $this->redirectToRoute('member_area', ['_fragment' => 'reservations'], Response::HTTP_SEE_OTHER);
    }

    #[Route('/espace-adherent/emprunter/{id}', name: 'member_borrow', requirements: ['id' => '[0-9]+'], methods: ['POST'])]
    public function borrow(
        int $id,
        #[CurrentUser] User $user,
        Request $request,
        CopyRepository $copies,
        LoanService $loans,
    ): Response {
        $memberId = $user->getMember()?->getId();
        if ($memberId === null) {
            throw $this->createAccessDeniedException('Ce compte n’est associé à aucun adhérent.');
        }
        if (!$this->isCsrfTokenValid('member-borrow-'.$id, $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Le formulaire a expiré. Rechargez la page et réessayez.');
        }

        $copy = $copies->find($id) ?? throw $this->createNotFoundException('Exemplaire introuvable.');
        $workId = $copy->getEdition()->getWork()->getId();
        try {
            $loan = $loans->create($id, $memberId, new \DateTimeImmutable('today'));
            $this->addFlash('success', 'Emprunt enregistré. À rendre le '.$loan->getDueOn()->format('d/m/Y').'.');
        } catch (LoanRejected $error) {
            $this->addFlash('error', $error->getMessage());

            return $this->redirectToRoute('catalogue_show', ['id' => $workId], Response::HTTP_SEE_OTHER);
        }

        return $this->redirectToRoute('member_area', status: Response::HTTP_SEE_OTHER);
    }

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
