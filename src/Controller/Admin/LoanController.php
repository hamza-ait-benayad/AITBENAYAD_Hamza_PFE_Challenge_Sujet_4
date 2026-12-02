<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Loan;
use App\Form\Admin\LoanType;
use App\Form\Admin\LoanReturnType;
use App\Repository\LoanRepository;
use App\Exception\LoanRejected;
use App\Service\LoanService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/loan', name: 'admin_loan_')]
final class LoanController extends AbstractResourceController
{
    protected const ENTITY = Loan::class;
    protected const FORM = LoanType::class;
    protected const RESOURCE = 'admin_loan';

    public function __construct(
        EntityManagerInterface $em,
        FormFactoryInterface $forms,
        PropertyAccessorInterface $properties,
        private readonly LoanService $loans,
    ) {
        parent::__construct($em, $forms, $properties);
    }

    protected function formOptions(?object $record): array
    {
        return ['create_loan' => true];
    }

    #[Route('/{id}', name: 'edit', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function edit(Request $request, int $id): Response
    {
        return $this->redirectToRoute('admin_loan_return', ['id' => $id]);
    }

    #[Route('/{id}/retour', name: 'return', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function recordReturn(Request $request, int $id, LoanRepository $repository): Response
    {
        $loan = $repository->find($id);
        if ($loan === null) {
            throw $this->createNotFoundException('Prêt introuvable.');
        }

        $form = $this->createForm(LoanReturnType::class, options: [
            'csrf_token_id' => 'loan-return-'.$id,
            'csrf_message' => 'Le formulaire a expiré ou le jeton est invalide. Veuillez réessayer.',
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $recorded = $this->loans->recordReturn(
                    $id,
                    $form->get('returnedOn')->getData(),
                    $form->get('condition')->getData(),
                );
                if ($recorded === null) {
                    throw $this->createNotFoundException('Prêt introuvable.');
                }
                $this->addFlash('success', $recorded ? 'Clôture du prêt enregistrée.' : 'Ce prêt est déjà clôturé.');

                return $this->redirectToRoute('admin_loan_index', status: Response::HTTP_SEE_OTHER);
            } catch (LoanRejected $error) {
                $form->get($error->field)->addError(new FormError($error->getMessage()));
            }
        }

        return $this->render('admin/loan_return.html.twig', $this->pageContext() + [
            'loan' => $loan,
            'form' => $form->createView(),
        ], new Response(status: $request->isMethod('POST') ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK));
    }

    protected function saveRecord(?object $record, FormInterface $form): void
    {
        try {
            $this->createRecord($form->getData());
        } catch (LoanRejected $error) {
            $form->get($error->field)->addError(new FormError($error->getMessage()));
        }
    }

    #[Route('/{id}/prolonger', name: 'extend', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function extend(Request $request, int $id, LoanRepository $repository): Response
    {
        $loan = $repository->find($id);
        if ($loan === null) {
            throw $this->createNotFoundException('Prêt introuvable.');
        }

        $expectedDueOn = $loan->getDueOn()->format('Y-m-d');
        if (!$this->isCsrfTokenValid('loan-extend-'.$id.'-'.$expectedDueOn, $request->request->getString('_token'))) {
            $this->addFlash('error', 'Le formulaire de prolongation a expiré ou l’échéance a changé.');

            return $this->redirectToRoute('admin_loan_return', ['id' => $id], Response::HTTP_SEE_OTHER);
        }

        try {
            $dueOn = $this->loans->extend($id, $expectedDueOn);
            if ($dueOn === null) {
                throw $this->createNotFoundException('Prêt introuvable.');
            }
            $this->addFlash('success', 'Prêt prolongé jusqu’au '.$dueOn->format('d/m/Y').'.');
        } catch (LoanRejected $error) {
            $this->addFlash('error', $error->getMessage());
        }

        return $this->redirectToRoute('admin_loan_return', ['id' => $id], Response::HTTP_SEE_OTHER);
    }

    protected function createRecord(array $data): Loan
    {
        return $this->loans->create($data['copy']->getId(), $data['member']->getId(), $data['borrowedOn']);
    }
}
