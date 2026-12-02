<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Enum\DocumentFormat;
use App\Service\CatalogueImportService;
use App\Service\OpenLibraryClient;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;

final class CatalogueImportController extends AbstractController
{
    private const SESSION_KEY = 'open_library_preview';

    #[Route('/admin/import-isbn', name: 'admin_catalogue_import', methods: ['GET', 'POST'])]
    public function index(Request $request, OpenLibraryClient $openLibrary, CatalogueImportService $importer): Response
    {
        $session = $request->getSession();
        $preview = $session->get(self::SESSION_KEY);
        $error = null;
        $input = $preview['input'] ?? '';

        if ($request->isMethod('POST')) {
            $action = $request->request->getString('action');
            $token = $request->request->getString('_token');
            if ($action === 'preview' && $this->isCsrfTokenValid('isbn-preview', $token)) {
                $input = trim($request->request->getString('isbns'));
                $session->remove(self::SESSION_KEY);
                $preview = null;
                try {
                    $isbns = $this->parseIsbns($input);
                    $notices = $openLibrary->lookup($isbns);
                    foreach ($notices as &$notice) {
                        $notice += ['workId' => '', 'format' => DocumentFormat::BOOK, 'selected' => $notice['found']];
                    }
                    unset($notice);
                    $preview = ['key' => bin2hex(random_bytes(16)), 'input' => $input, 'notices' => $notices];
                    $session->set(self::SESSION_KEY, $preview);

                    return $this->redirectToRoute('admin_catalogue_import', status: Response::HTTP_SEE_OTHER);
                } catch (\InvalidArgumentException $exception) {
                    $error = $exception->getMessage();
                } catch (ExceptionInterface) {
                    $error = 'Open Library est indisponible. Réessayez dans quelques instants.';
                }
            } elseif ($action === 'import' && $preview !== null && $this->isCsrfTokenValid('isbn-import-'.$preview['key'], $token)) {
                $submitted = $request->request->all('rows');
                $selected = [];
                foreach ($preview['notices'] as $isbn => &$notice) {
                    $fields = $submitted[$isbn] ?? [];
                    if (!is_array($fields)) {
                        continue;
                    }
                    foreach (['title', 'publisher', 'year', 'authors', 'workId'] as $field) {
                        if (is_string($fields[$field] ?? null)) {
                            $notice[$field] = trim($fields[$field]);
                        }
                    }
                    $notice['format'] = ($fields['format'] ?? null) === DocumentFormat::COMIC->value ? DocumentFormat::COMIC : DocumentFormat::BOOK;
                    $notice['selected'] = ($fields['selected'] ?? null) === '1';
                    if ($notice['selected']) {
                        $selected[$isbn] = $notice;
                    }
                }
                unset($notice);

                try {
                    if ($selected === []) {
                        throw new \InvalidArgumentException('Sélectionnez au moins une notice à importer.');
                    }
                    $result = $importer->import($selected);
                    $session->remove(self::SESSION_KEY);
                    $this->addFlash('success', sprintf('Éditions créées : %d. ISBN déjà présents : %d.', $result['created'], $result['skipped']));

                    return $this->redirectToRoute('admin_catalogue_import', status: Response::HTTP_SEE_OTHER);
                } catch (\InvalidArgumentException $exception) {
                    $error = $exception->getMessage();
                } catch (UniqueConstraintViolationException) {
                    $session->set(self::SESSION_KEY, $preview);
                    $this->addFlash('error', 'Un ISBN a été enregistré entre-temps. Vérifiez les notices et relancez l’import.');

                    return $this->redirectToRoute('admin_catalogue_import', status: Response::HTTP_SEE_OTHER);
                }
            } else {
                $error = 'Cet aperçu a expiré. Recherchez de nouveau les ISBN.';
            }
        }

        return $this->render('admin/catalogue_import.html.twig', [
            'title' => 'Importer par ISBN',
            'resources' => AbstractResourceController::NAVIGATION,
            'resource' => 'admin_catalogue_import',
            'input' => $input,
            'error' => $error,
            'preview' => $preview,
            'existing' => $preview === null ? [] : $importer->existingEditions(array_keys($preview['notices'])),
        ], new Response(status: $error === null ? Response::HTTP_OK : Response::HTTP_UNPROCESSABLE_ENTITY));
    }

    /** @return list<string> */
    private function parseIsbns(string $input): array
    {
        $values = preg_split('/[\r\n,;]+/', $input, -1, PREG_SPLIT_NO_EMPTY);
        if (!$values || count($values) > 20 || strlen($input) > 1000) {
            throw new \InvalidArgumentException('Saisissez de 1 à 20 ISBN, un par ligne.');
        }

        $isbns = [];
        foreach ($values as $value) {
            $isbn = OpenLibraryClient::normalizeIsbn(trim($value));
            if ($isbn === null) {
                throw new \InvalidArgumentException(sprintf('ISBN invalide — %s.', trim($value)));
            }
            $isbns[] = $isbn;
        }

        return array_values(array_unique($isbns));
    }
}
