<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Form\Admin\AbstractResourceType;
use Doctrine\DBAL\Exception\ConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;
use Symfony\Component\Routing\Attribute\Route;

abstract class AbstractResourceController extends AbstractController
{
    private const PAGE_SIZE = 25;

    public const NAVIGATION = [
        'admin_branch' => 'Sites',
        'admin_work' => 'Œuvres',
        'admin_contributor' => 'Contributeurs',
        'admin_contribution' => 'Contributions',
        'admin_edition' => 'Éditions',
        'admin_copy' => 'Exemplaires',
        'admin_subscription_plan' => 'Formules',
        'admin_member' => 'Adhérents',
        'admin_loan' => 'Prêts',
        'admin_reservation' => 'Réservations',
        'admin_transfer' => 'Transferts',
    ];

    protected function denySiteManagementToLibrarians(): void
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
    }

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly FormFactoryInterface $forms,
        private readonly PropertyAccessorInterface $properties,
    ) {
    }

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $repository = $this->em->getRepository(static::ENTITY);
        $lastPage = max(1, (int) ceil($repository->count([]) / self::PAGE_SIZE));
        $page = max(1, min($lastPage, $request->query->getInt('page', 1)));
        $columns = [];
        foreach ($this->forms->create(static::FORM) as $field => $child) {
            $columns[$field] = $child->getConfig()->getOption('label');
        }

        $rows = [];
        foreach ($repository->findBy([], ['id' => 'DESC'], self::PAGE_SIZE, ($page - 1) * self::PAGE_SIZE) as $record) {
            $row = ['id' => $this->properties->getValue($record, 'id')];
            foreach ($columns as $field => $label) {
                $value = $this->properties->getValue($record, $field);
                $row[$field] = match (true) {
                    $value instanceof \DateTimeInterface => $value->format('d/m/Y'),
                    $value instanceof \BackedEnum => $value->label(),
                    is_object($value) => AbstractResourceType::recordLabel($value),
                    default => $value,
                };
            }
            $rows[] = $row;
        }

        return $this->render('admin/list.html.twig', $this->pageContext() + [
            'columns' => $columns,
            'rows' => $rows,
            'page' => $page,
            'lastPage' => $lastPage,
        ]);
    }

    #[Route('/nouveau', name: 'new', methods: ['GET', 'POST'])]
    public function new(Request $request): Response
    {
        return $this->save($request, null);
    }

    #[Route('/{id}', name: 'edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Request $request, int $id): Response
    {
        $record = $this->em->getRepository(static::ENTITY)->find($id);
        if ($record === null) {
            throw $this->createNotFoundException('Enregistrement introuvable.');
        }

        return $this->save($request, $record);
    }

    private function save(Request $request, ?object $record): Response
    {
        $id = $record === null ? null : $this->properties->getValue($record, 'id');
        $form = $this->forms->createNamed('', static::FORM, null, $this->formOptions($record) + [
            'csrf_token_id' => static::RESOURCE,
            'csrf_message' => 'Le formulaire a expiré ou le jeton est invalide. Veuillez réessayer.',
            'record_id' => $id,
        ]);
        if ($record !== null) {
            $data = [];
            foreach ($form as $field => $child) {
                if ($child->getConfig()->getMapped()) {
                    $data[$field] = $this->properties->getValue($record, $field);
                }
            }
            $form->setData($data);
        }
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $this->saveRecord($record, $form);
                if ($form->isValid()) {
                    $this->addFlash('success', $record === null ? 'Enregistrement ajouté.' : 'Modifications enregistrées.');

                    return $this->redirectToRoute(static::RESOURCE.'_index', status: Response::HTTP_SEE_OTHER);
                }
            } catch (ConstraintViolationException) {
                $this->addFlash('error', 'L’enregistrement a échoué. Une valeur est déjà utilisée ou une référence est devenue invalide. Veuillez réessayer.');

                return $this->redirectToRoute(
                    static::RESOURCE.($id === null ? '_new' : '_edit'),
                    $id === null ? [] : ['id' => $id],
                    Response::HTTP_SEE_OTHER,
                );
            }
        }

        return $this->render('admin/edit.html.twig', $this->pageContext() + [
            'form' => $form->createView(),
            'id' => $id,
        ], new Response(status: $form->isSubmitted() ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK));
    }

    protected function formOptions(?object $record): array
    {
        return [];
    }

    protected function saveRecord(?object $record, FormInterface $form): void
    {
        $values = $form->getData();
        if ($record === null) {
            $record = $this->createRecord($values);
        } else {
            foreach ($form as $field => $child) {
                if ($child->getConfig()->getMapped() && !$child->isDisabled()) {
                    $this->properties->setValue($record, $field, $values[$field]);
                }
            }
        }

        $this->em->persist($record);
        $this->em->flush();
    }

    abstract protected function createRecord(array $data): object;

    protected function pageContext(): array
    {
        return [
            'resources' => self::NAVIGATION,
            'resource' => static::RESOURCE,
            'title' => self::NAVIGATION[static::RESOURCE],
        ];
    }
}
