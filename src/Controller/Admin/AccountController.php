<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\User;
use App\Enum\AccountRole;
use App\Form\Admin\AccountType;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/comptes', name: 'admin_account_')]
final class AccountController extends AbstractController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(EntityManagerInterface $em): Response
    {
        return $this->render('admin/accounts.html.twig', [
            'title' => 'Comptes utilisateurs',
            'resources' => AbstractResourceController::NAVIGATION,
            'resource' => 'admin_account',
            'accounts' => $em->getRepository(User::class)->findBy([], ['email' => 'ASC']),
        ]);
    }

    #[Route('/nouveau', name: 'new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em, UserPasswordHasherInterface $hasher): Response
    {
        return $this->editAccount($request, new User('', AccountRole::MEMBER), $em, $hasher, true);
    }

    #[Route('/{id}', name: 'edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(int $id, Request $request, EntityManagerInterface $em, UserPasswordHasherInterface $hasher): Response
    {
        $account = $em->find(User::class, $id) ?? throw $this->createNotFoundException('Compte introuvable.');

        return $this->editAccount($request, $account, $em, $hasher, false);
    }

    private function editAccount(Request $request, User $account, EntityManagerInterface $em, UserPasswordHasherInterface $hasher, bool $creating): Response
    {
        $form = $this->createForm(AccountType::class, $account, ['creating' => $creating]);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            if ($account->getRole() !== AccountRole::MEMBER) {
                $account->setMember(null);
            }

            $accounts = $em->getRepository(User::class);
            $emailOwner = $accounts->findOneBy(['email' => $account->getEmail()]);
            if ($emailOwner !== null && $emailOwner->getId() !== $account->getId()) {
                $form->get('email')->addError(new FormError('Cette adresse est déjà associée à un compte.'));
            }

            $member = $account->getMember();
            if ($account->getRole() === AccountRole::MEMBER && $member === null) {
                $form->get('member')->addError(new FormError('Un compte adhérent doit être lié à une fiche adhérent.'));
            } elseif ($member !== null) {
                $memberOwner = $accounts->findOneBy(['member' => $member]);
                if ($memberOwner !== null && $memberOwner->getId() !== $account->getId()) {
                    $form->get('member')->addError(new FormError('Cette fiche adhérent est déjà associée à un compte.'));
                }
            }

            if ($form->isValid()) {
                $password = $form->get('newPassword')->getData();
                if ($password !== null && $password !== '') {
                    $account->setPassword($hasher->hashPassword($account, $password));
                }

                try {
                    $em->persist($account);
                    $em->flush();
                    $this->addFlash('success', $creating ? 'Compte créé.' : 'Compte modifié.');

                    return $this->redirectToRoute('admin_account_index', status: Response::HTTP_SEE_OTHER);
                } catch (UniqueConstraintViolationException) {
                    $this->addFlash('error', 'Cette adresse ou cette fiche adhérent est déjà associée à un compte.');

                    return $this->redirectToRoute(
                        $creating ? 'admin_account_new' : 'admin_account_edit',
                        $creating ? [] : ['id' => $account->getId()],
                        Response::HTTP_SEE_OTHER,
                    );
                }
            }
        }

        return $this->render('admin/account_edit.html.twig', [
            'title' => $creating ? 'Créer un compte' : 'Modifier un compte',
            'resources' => AbstractResourceController::NAVIGATION,
            'resource' => 'admin_account',
            'form' => $form,
            'creating' => $creating,
        ], new Response(status: $form->isSubmitted() ? 422 : 200));
    }
}
