<?php

declare(strict_types=1);

use App\Entity\Copy;
use App\Entity\Loan;
use App\Entity\Member;
use App\Entity\Reservation;
use App\Entity\SubscriptionPlan;
use App\Enum\CopyCondition;
use App\Kernel;
use App\Service\LoanService;
use App\Service\CatalogueImportService;
use App\Service\OpenLibraryClient;
use App\Service\ReservationService;
use App\Exception\LoanRejected;
use Doctrine\DBAL\Connection;
use Symfony\Component\Dotenv\Dotenv;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;

require dirname(__DIR__).'/vendor/autoload.php';
(new Dotenv())->bootEnv(dirname(__DIR__).'/.env.local');
$kernel = new Kernel($_SERVER['APP_ENV'], false);
$kernel->boot();
$em = $kernel->getContainer()->get('doctrine')->getManager();
$db = $em->getConnection();
$service = new LoanService(
    $em,
    $em->getRepository(Copy::class),
    $em->getRepository(Member::class),
    $em->getRepository(Loan::class),
    new ReservationService($em, $em->getRepository(Reservation::class)),
);
$borrowedOn = new DateTimeImmutable('2026-12-31');

if (($argv[1] ?? null) === '--worker') {
    echo "ready\n";
    try {
        $service->create((int) $argv[2], (int) $argv[3], $borrowedOn);
        echo "created\n";
    } catch (LoanRejected $error) {
        echo $error->field.PHP_EOL;
    }

    exit;
}

function expect(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function attachSession(Request $request, Session $session): void
{
    $request->setSession($session);
    if ($session->getId() !== '') {
        $request->cookies->set($session->getName(), $session->getId());
    }
}

function insert(Connection $db, string $table, array $data): int
{
    $db->insert($table, $data);

    return (int) $db->lastInsertId();
}

function reject(LoanService $service, int $copy, int $member, DateTimeImmutable $date, string $field): void
{
    try {
        $service->create($copy, $member, $date);
    } catch (LoanRejected $error) {
        expect($error->field === $field, 'Unexpected rejection field.');

        return;
    }

    throw new RuntimeException('Expected loan creation to be rejected.');
}

function compete(Connection $db, string $lockTable, int $lockId, array $attempts): array
{
    $workers = [];
    $db->beginTransaction();
    try {
        $db->fetchOne("SELECT id FROM $lockTable WHERE id = ? FOR UPDATE", [$lockId]);
        foreach ($attempts as [$copy, $member]) {
            $process = proc_open(
                [PHP_BINARY, __FILE__, '--worker', (string) $copy, (string) $member],
                [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => STDERR],
                $pipes,
                dirname(__DIR__),
            );
            expect(is_resource($process), 'Could not start the loan worker.');
            fclose($pipes[0]);
            $workers[] = [$process, $pipes[1]];
            expect(trim((string) fgets($pipes[1])) === 'ready', 'Worker failed to start.');
        }
    } finally {
        $db->rollBack();
    }

    $outcomes = [];
    foreach ($workers as [$process, $output]) {
        $outcomes[] = trim((string) stream_get_contents($output));
        fclose($output);
        expect(proc_close($process) === 0, 'Worker failed.');
    }
    sort($outcomes);

    return $outcomes;
}

$suffix = bin2hex(random_bytes(8));
$db->beginTransaction();
try {
    $branch = insert($db, 'branch', ['name' => 'Test '.$suffix, 'address' => 'Test']);
    $destination = insert($db, 'branch', ['name' => 'Destination '.$suffix, 'address' => 'Test']);
    $work = insert($db, 'work', ['title' => 'Test '.$suffix, 'format' => 'book']);
    $isbn = '978'.random_int(1000000000, 9999999999);
    $edition = insert($db, 'edition', ['work_id' => $work, 'publisher' => 'Test', 'publication_year' => 2026, 'isbn' => $isbn]);
    $contributor = insert($db, 'contributor', ['name' => 'Auteur '.$suffix]);
    insert($db, 'contribution', ['work_id' => $work, 'contributor_id' => $contributor, 'role' => 'author']);
    $catalogueWorks = [];
    for ($index = 1; $index <= 25; ++$index) {
        $catalogueWorks[] = insert($db, 'work', ['title' => "Test $suffix $index", 'format' => 'book']);
    }
    $plan = insert($db, 'subscription_plan', ['name' => 'Test '.$suffix, 'loan_limit' => 1, 'loan_days' => 7]);
    $members = [];
    for ($index = 0; $index < 5; ++$index) {
        $members[] = insert($db, 'library_member', [
            'plan_id' => $plan, 'full_name' => 'Test', 'email' => "$suffix-$index@example.test", 'joined_on' => '2026-01-01',
        ]);
    }
    $accountPassword = bin2hex(random_bytes(16));
    $accountHash = password_hash($accountPassword, PASSWORD_BCRYPT);
    foreach (['MEMBER', 'LIBRARIAN', 'ADMIN'] as $role) {
        insert($db, 'user_account', [
            'email' => "$suffix-$role@example.test",
            'password' => $accountHash,
            'role' => 'ROLE_'.$role,
            'member_id' => $role === 'MEMBER' ? $members[4] : null,
        ]);
    }
    $copies = [];
    foreach (['good', 'good', 'good', 'lost', 'good', 'good', 'good', 'good', 'good'] as $index => $condition) {
        $copies[] = insert($db, 'copy', [
            'edition_id' => $edition, 'branch_id' => $branch, 'barcode' => "TEST-$suffix-$index", 'condition_status' => $condition,
        ]);
    }
    $transfer = insert($db, 'transfer', [
        'copy_id' => $copies[8], 'origin_id' => $branch, 'destination_id' => $destination, 'sent_on' => '2026-12-30',
    ]);
    $db->commit();
} catch (Throwable $error) {
    $db->rollBack();
    throw $error;
}

$importIsbnBase = '978'.random_int(100000000, 999999999);
for ($digit = 0; $digit < 10; ++$digit) {
    $importIsbn = $importIsbnBase.$digit;
    if (OpenLibraryClient::normalizeIsbn($importIsbn) !== null) {
        break;
    }
}
try {
    expect($em->find(SubscriptionPlan::class, $plan)->getLoanDays() === 7, 'Expected a cached plan.');
    expect($em->find(Copy::class, $copies[2])->getConditionStatus() === CopyCondition::GOOD, 'Expected a cached copy.');
    $db->update('subscription_plan', ['loan_days' => 14], ['id' => $plan]);
    $db->update('copy', ['condition_status' => 'damaged'], ['id' => $copies[2]]);

    $loan = $service->create($copies[0], $members[0], $borrowedOn);
    expect($loan->getDueOn()->format('Y-m-d') === '2027-01-14', 'Due date must use the plan duration.');
    expect($db->fetchOne('SELECT due_on FROM loan WHERE id = ?', [$loan->getId()]) === '2027-01-14', 'Due date was not persisted.');
    reject($service, $copies[0], $members[1], $borrowedOn, 'copy');
    reject($service, $copies[1], $members[0], $borrowedOn, 'member');
    reject($service, $copies[2], $members[1], $borrowedOn, 'copy');
    reject($service, $copies[3], $members[1], $borrowedOn, 'copy');
    reject($service, $copies[8], $members[1], $borrowedOn, 'copy');
    reject($service, $copies[1], $members[1], new DateTimeImmutable('9999-12-31'), 'borrowedOn');

    expect($service->recordReturn($loan->getId(), $borrowedOn) === true, 'The first loan should be returned.');
    $service->create($copies[0], $members[0], $borrowedOn);

    expect(compete($db, 'copy', $copies[4], [
        [$copies[4], $members[1]], [$copies[4], $members[2]],
    ]) === ['copy', 'created'], 'Concurrent requests both lent the same copy.');
    expect(compete($db, 'library_member', $members[3], [
        [$copies[5], $members[3]], [$copies[6], $members[3]],
    ]) === ['created', 'member'], 'Concurrent requests exceeded the member quota.');

    $send = static function (Session $session, string $path, string $method = 'GET', array $data = []) use ($kernel): \Symfony\Component\HttpFoundation\Response {
        $request = Request::create($path, $method, $data);
        attachSession($request, $session);
        $response = $kernel->handle($request);
        $kernel->terminate($request, $response);

        return $response;
    };
    $login = static function (string $role) use ($send, $suffix, $accountPassword): Session {
        $session = new Session(new MockArraySessionStorage());
        $response = $send($session, '/connexion');
        expect($response->getStatusCode() === 200, 'Login form must be reachable.');
        expect(preg_match('/name="_csrf_token" value="([^"]+)"/', $response->getContent(), $token) === 1, 'Login CSRF token missing.');
        $response = $send($session, '/connexion', 'POST', [
            '_username' => "$suffix-$role@example.test",
            '_password' => $accountPassword,
            '_csrf_token' => $token[1],
        ]);
        expect($response->getStatusCode() === 302 && $response->headers->get('Location') !== '/connexion', 'Login failed.');

        return $session;
    };
    $anonymous = new Session(new MockArraySessionStorage());
    expect($send($anonymous, '/catalogue')->getStatusCode() === 200, 'Catalogue should stay public.');
    $catalogueLink = 'href="/catalogue/'.$work.'"';
    foreach (['Test '.$suffix, 'Auteur '.$suffix, substr($isbn, 0, 3).'-'.substr($isbn, 3)] as $query) {
        $response = $send($anonymous, '/catalogue?'.http_build_query(['q' => $query, 'format' => 'book']));
        expect($response->getStatusCode() === 200 && str_contains($response->getContent(), $catalogueLink), 'Catalogue search missed a matching work.');
    }
    foreach ([['q' => 'Auteur '.$suffix, 'format' => 'dvd'], ['q' => 'Test '.$suffix.'%']] as $filters) {
        $response = $send($anonymous, '/catalogue?'.http_build_query($filters));
        expect($response->getStatusCode() === 200 && str_contains($response->getContent(), 'Aucune œuvre ne correspond'), 'Unexpected catalogue match.');
    }
    $response = $send($anonymous, '/catalogue?'.http_build_query(['q' => 'Test '.$suffix, 'format' => 'book', 'page' => 2]));
    expect($response->getStatusCode() === 200 && str_contains($response->getContent(), 'Page 2 sur 2'), 'Catalogue pagination did not keep the search.');
    expect($send($anonymous, '/admin')->getStatusCode() === 302, 'Anonymous users should be prompted to sign in.');
    expect($send($anonymous, '/espace-adherent')->getStatusCode() === 302, 'The member area must require login.');
    $memberSession = $login('MEMBER');
    expect($send($memberSession, '/admin')->getStatusCode() === 403, 'Members should not reach the back office.');
    expect($send($memberSession, '/admin/statistiques')->getStatusCode() === 403, 'Members should not see staff statistics.');
    $memberHome = $send($memberSession, '/');
    expect(str_contains($memberHome->getContent(), 'href="/espace-adherent"'), 'Members should be able to open their dashboard from home.');
    $emptyMemberArea = $send($memberSession, '/espace-adherent');
    expect($emptyMemberArea->getStatusCode() === 200 && str_contains($emptyMemberArea->getContent(), 'Vous n’avez aucun prêt en cours.'), 'An empty member dashboard should open.');

    $borrowPath = '/espace-adherent/emprunter/'.$copies[1];
    $detail = $send($memberSession, '/catalogue/'.$work);
    expect($detail->getStatusCode() === 200, 'Member catalogue detail should open.');
    $borrowForm = '/action="'.preg_quote($borrowPath, '/').'"[^>]*>\s*<input[^>]*name="_token" value="([^"]+)"/';
    expect(preg_match($borrowForm, $detail->getContent(), $borrowToken) === 1, 'The available copy should show a borrowing form.');
    foreach ([0, 2, 3, 8] as $index) {
        expect(!str_contains($detail->getContent(), 'action="/espace-adherent/emprunter/'.$copies[$index].'"'), 'An unavailable copy showed a borrowing form.');
    }
    expect($send($anonymous, $borrowPath, 'POST')->getStatusCode() === 302, 'Borrowing requires login.');
    expect($send($memberSession, $borrowPath, 'POST', ['_token' => 'invalid'])->getStatusCode() === 403, 'Borrowing requires a valid CSRF token.');
    $borrow = $send($memberSession, $borrowPath, 'POST', ['_token' => $borrowToken[1], 'member' => $members[0]]);
    expect($borrow->getStatusCode() === 303 && $borrow->headers->get('Location') === '/espace-adherent', 'Successful borrowing should open the member dashboard.');
    $borrowed = $db->fetchAssociative('SELECT id, member_id, due_on FROM loan WHERE copy_id = ?', [$copies[1]]);
    expect($borrowed !== false && (int) $borrowed['member_id'] === $members[4], 'Borrowing should use the linked member account.');
    $memberDashboard = $send($memberSession, '/espace-adherent')->getContent();
    $dueOn = (new DateTimeImmutable($borrowed['due_on']))->format('d/m/Y');
    expect(str_contains($memberDashboard, "TEST-$suffix-1") && str_contains($memberDashboard, 'À rendre le '.$dueOn), 'The new loan and its due date should appear in the dashboard.');
    expect($service->recordReturn((int) $borrowed['id'], new DateTimeImmutable('today')) === true, 'The test loan should be returned before the staff flow.');

    expect(preg_match('/name="_csrf_token" value="([^"]+)"/', $memberHome->getContent(), $logoutToken) === 1, 'Logout token missing.');
    expect($send($memberSession, '/deconnexion', 'POST', ['_csrf_token' => $logoutToken[1]])->getStatusCode() === 302, 'Logout should redirect.');
    expect($send($memberSession, '/admin')->getStatusCode() === 302, 'Logged-out users should be prompted to sign in.');
    $adminSession = $login('ADMIN');
    foreach (['/admin/subscription-plan', '/admin/branch', '/admin/statistiques', '/admin/comptes', '/admin/comptes/nouveau'] as $path) {
        expect($send($adminSession, $path)->getStatusCode() === 200, 'Administrator screen should open: '.$path);
    }
    $session = $login('LIBRARIAN');
    expect($send($session, '/admin/subscription-plan')->getStatusCode() === 403, 'Librarians should not manage subscription plans.');
    expect($send($session, '/espace-adherent')->getStatusCode() === 403, 'Staff accounts should not access the member area.');
    expect($send($session, $borrowPath, 'POST')->getStatusCode() === 403, 'Staff accounts should not borrow through the member interface.');
    foreach (['/admin/branch', '/admin/statistiques', '/admin/comptes'] as $path) {
        expect($send($session, $path)->getStatusCode() === 403, 'Administrator screen should reject librarian access: '.$path);
    }
    $request = Request::create('/admin/loan/nouveau');
    attachSession($request, $session);
    $response = $kernel->handle($request);
    $html = $response->getContent();
    expect($response->getStatusCode() === 200 && !str_contains($html, 'name="dueOn"'), 'Due date should not be editable on creation.');
    expect(preg_match('/name="_token"[^>]*value="([^"]+)"/', $html, $match) === 1, 'Missing CSRF token.');
    $kernel->terminate($request, $response);
    $data = [
        '_token' => $match[1], 'copy' => (string) $copies[7], 'member' => (string) $members[4], 'borrowedOn' => '2026-12-31',
    ];
    foreach ([[['dueOn' => '2028-01-01'], 422], [[], 303], [[], 422]] as [$extra, $status]) {
        $request = Request::create('/admin/loan/nouveau', 'POST', $data + $extra);
        attachSession($request, $session);
        $response = $kernel->handle($request);
        $kernel->terminate($request, $response);
        expect($response->getStatusCode() === $status, 'Unexpected loan form response.');
    }
    expect($db->fetchOne('SELECT due_on FROM loan WHERE copy_id = ?', [$copies[7]]) === '2027-01-14', 'Browser form did not persist the calculated due date.');

    $id = $db->fetchOne('SELECT id FROM loan WHERE copy_id = ?', [$copies[7]]);
    $returnPath = "/admin/loan/$id/retour";
    $request = Request::create($returnPath);
    attachSession($request, $session);
    $response = $kernel->handle($request);
    expect($response->getStatusCode() === 200, 'Return form is missing.');
    expect(preg_match('/name="loan_return\[_token\]"[^>]*value="([^"]+)"/', $response->getContent(), $token) === 1, 'Return form CSRF token is missing.');
    expect(preg_match('/name="_token" value="([^"]+)"/', $response->getContent(), $extensionToken) === 1, 'Extension form CSRF token is missing.');
    $kernel->terminate($request, $response);

    foreach (['invalid-token' => '2027-01-14', $extensionToken[1] => '2027-01-28'] as $csrf => $expectedDueOn) {
        $request = Request::create("/admin/loan/$id/prolonger", 'POST', ['_token' => $csrf]);
        attachSession($request, $session);
        $response = $kernel->handle($request);
        $kernel->terminate($request, $response);
        expect($response->getStatusCode() === 303, 'Extension form must redirect.');
        expect($db->fetchOne('SELECT due_on FROM loan WHERE id = ?', [$id]) === $expectedDueOn, 'Extension form saved an unexpected deadline.');
    }
    $request = Request::create("/admin/loan/$id/prolonger", 'POST', ['_token' => $extensionToken[1]]);
    attachSession($request, $session);
    $response = $kernel->handle($request);
    $kernel->terminate($request, $response);
    expect($db->fetchOne('SELECT due_on FROM loan WHERE id = ?', [$id]) === '2027-01-28', 'A repeated submission extended the loan twice.');

    foreach ([
        ['2027-01-01', 'fake-token', 422],
        ['2026-12-30', $token[1], 422],
        ['2027-01-01', $token[1], 303],
        ['2027-01-02', $token[1], 303],
    ] as [$date, $csrf, $expectedStatus]) {
        $request = Request::create($returnPath, 'POST', ['loan_return' => ['_token' => $csrf, 'returnedOn' => $date]]);
        attachSession($request, $session);
        $response = $kernel->handle($request);
        $kernel->terminate($request, $response);
        expect($response->getStatusCode() === $expectedStatus, 'Unexpected return form response.');
        if ($expectedStatus === 422) {
            expect($db->fetchOne('SELECT returned_on FROM loan WHERE id = ?', [$id]) === null, 'Invalid form closed the loan.');
        }
    }
    $saved = $db->fetchAssociative('SELECT copy_id, member_id, borrowed_on, due_on, returned_on FROM loan WHERE id = ?', [$id]);
    expect($saved['returned_on'] === '2027-01-01', 'A second submission changed the original return date.');
    expect(
        (int) $saved['copy_id'] === $copies[7] && (int) $saved['member_id'] === $members[4]
            && $saved['borrowed_on'] === '2026-12-31' && $saved['due_on'] === '2027-01-28',
        'A return changed protected loan fields.',
    );
    $request = Request::create("/admin/loan/$id", 'POST', ['returnedOn' => '']);
    attachSession($request, $session);
    $response = $kernel->handle($request);
    $kernel->terminate($request, $response);
    expect($response->getStatusCode() === 405, 'The generic edit route must reject writes.');
    $loan = $service->create($copies[7], $members[4], new DateTimeImmutable('2027-01-01'));

    $reserve = static fn (int $member, string $status, ?int $pickupBranch = null): int => insert($db, 'reservation', [
        'work_id' => $work,
        'member_id' => $member,
        'pickup_branch_id' => $pickupBranch ?? $branch,
        'requested_on' => '2027-01-01',
        'status' => $status,
    ]);
    $reserve($members[3], 'cancelled', $destination);
    $first = $reserve($members[4], 'pending');
    $second = $reserve($members[0], 'pending');
    $response = $send($login('MEMBER'), '/espace-adherent?member='.$members[0]);
    $dashboard = $response->getContent();
    expect($response->getStatusCode() === 200 && $response->headers->hasCacheControlDirective('no-store'), 'Private dashboard content should not be cached.');
    expect(str_contains($dashboard, 'À rendre le 15/01/2027') && str_contains($dashboard, 'Clôturé le 01/01/2027'), 'Dashboard must display active and closed loans.');
    expect(str_contains($dashboard, 'En attente') && str_contains($dashboard, 'Test '.$suffix), 'Dashboard should display the member’s reservation.');
    expect(!str_contains($dashboard, "TEST-$suffix-0") && !str_contains($dashboard, 'Destination '.$suffix), 'Dashboard exposed another member’s data.');
    try {
        $service->extend($loan->getId(), $loan->getDueOn()->format('Y-m-d'));
        throw new RuntimeException('A waiting reservation must block extension.');
    } catch (LoanRejected $error) {
        expect($error->field === 'dueOn', 'The queue should block the extension.');
    }
    expect($service->recordReturn($loan->getId(), new DateTimeImmutable('2027-01-08')) === true, 'Reservation return failed.');
    $assigned = $db->fetchAssociative('SELECT status, ready_until FROM reservation WHERE id = ?', [$first]);
    expect($assigned === ['status' => 'ready', 'ready_until' => '2027-01-13'], 'The first reservation must be held for three weekdays.');
    $request = Request::create('/admin/reservation');
    attachSession($request, $session);
    $response = $kernel->handle($request);
    $kernel->terminate($request, $response);
    expect($response->getStatusCode() === 200 && str_contains($response->getContent(), '13/01/2027'), 'The reservation list must display the pickup deadline.');
    expect($db->fetchOne('SELECT status FROM reservation WHERE id = ?', [$second]) === 'pending', 'The second reservation was promoted too early.');
    reject($service, $copies[7], $members[0], new DateTimeImmutable('2027-01-13'), 'member');
    $db->update('subscription_plan', ['loan_limit' => 2], ['id' => $plan]);
    reject($service, $copies[7], $members[0], new DateTimeImmutable('2027-01-13'), 'copy');
    $lateLoan = $service->create($copies[7], $members[0], new DateTimeImmutable('2027-01-14'));
    expect($db->fetchOne('SELECT status FROM reservation WHERE id = ?', [$first]) === 'expired', 'Uncollected reservation should expire.');
    expect($db->fetchOne('SELECT status FROM reservation WHERE id = ?', [$second]) === 'fulfilled', 'The next reservation should be fulfilled at checkout.');

    $waiting = $reserve($members[4], 'pending');
    expect($service->recordReturn($lateLoan->getId(), new DateTimeImmutable('2027-01-31'), CopyCondition::DAMAGED) === true, 'Damaged copy closure failed.');
    expect((int) $db->fetchOne('SELECT late_penalty_cents FROM loan WHERE id = ?', [$lateLoan->getId()]) === 300, 'Expected a penalty for three days.');
    expect($db->fetchOne('SELECT status FROM reservation WHERE id = ?', [$waiting]) === 'pending', 'An unusable copy must not activate a reservation.');
    expect($service->recordReturn($lateLoan->getId(), new DateTimeImmutable('2027-02-01'), CopyCondition::GOOD) === false, 'The closure was recorded twice.');
    expect($db->fetchOne('SELECT condition_status FROM copy WHERE id = ?', [$copies[7]]) === 'damaged', 'Repeated closure changed the copy condition.');
    expect((int) $db->fetchOne('SELECT late_penalty_cents FROM loan WHERE id = ?', [$lateLoan->getId()]) === 300, 'Repeated closure changed the penalty.');
    reject($service, $copies[7], $members[4], new DateTimeImmutable('2027-02-01'), 'copy');

    $lostId = (int) $db->fetchOne('SELECT id FROM loan WHERE copy_id = ? AND returned_on IS NULL', [$copies[0]]);
    expect($service->recordReturn($lostId, new DateTimeImmutable('2027-01-14'), CopyCondition::LOST) === true, 'Lost copy closure failed.');
    expect($db->fetchOne('SELECT condition_status FROM copy WHERE id = ?', [$copies[0]]) === 'lost', 'The loss was not saved.');
    expect((int) $db->fetchOne('SELECT late_penalty_cents FROM loan WHERE id = ?', [$lostId]) === 0, 'A closure on the due date must carry no penalty.');
    reject($service, $copies[0], $members[4], new DateTimeImmutable('2027-02-01'), 'copy');

    insert($db, 'loan', [
        'copy_id' => $copies[7], 'member_id' => $members[4],
        'borrowed_on' => '9971-12-31', 'due_on' => '9972-01-14', 'returned_on' => '9972-01-01',
    ]);
    $response = $send($adminSession, '/admin/statistiques?year=9971');
    expect($response->getStatusCode() === 200, 'Administrator statistics should open.');
    [$turnoverAndRanking, $neverBorrowed] = explode('id="never-borrowed"', $response->getContent(), 2);
    expect(str_contains($turnoverAndRanking, '1 prêt commencé en 9971'), 'Rotation should count loans by their start date.');
    expect(str_contains($turnoverAndRanking, $catalogueLink), 'Ranking should include the borrowed work.');
    expect(!str_contains($neverBorrowed, $catalogueLink), 'An already borrowed work should be excluded from the never-borrowed list.');

    $response = $send($session, '/admin/import-isbn');
    expect($response->getStatusCode() === 200 && str_contains($response->getContent(), 'Rechercher sur Open Library'), 'The ISBN import form should open.');
    expect(OpenLibraryClient::normalizeIsbn('0-14-032872-6') === '9780140328721', 'ISBN-10 conversion failed.');
    expect(OpenLibraryClient::normalizeIsbn('9780140328720') === null, 'ISBN checksum validation failed.');
    $http = new MockHttpClient(new MockResponse(json_encode(['ISBN:'.$importIsbn => [
        'title' => 'Import '.$suffix, 'publishers' => [['name' => 'Éditeur test']], 'publish_date' => 'May 2009',
        'authors' => [['name' => 'Auteur import '.$suffix]],
        'cover' => ['medium' => 'https://covers.openlibrary.org/b/id/5546156-M.jpg'],
    ]], JSON_THROW_ON_ERROR)));
    $client = new OpenLibraryClient($http, new ArrayAdapter());
    $notices = $client->lookup([$importIsbn, '9780140328721']);
    expect($notices[$importIsbn]['year'] === '2009' && !$notices['9780140328721']['found'], 'The Open Library response was not mapped correctly.');
    expect($client->lookup(['9780140328721', $importIsbn]) === $notices && $http->getRequestsCount() === 1, 'The batch was not cached.');
    $importer = new CatalogueImportService($em);
    $rows = [$importIsbn => $notices[$importIsbn] + ['workId' => '', 'format' => \App\Enum\DocumentFormat::BOOK, 'selected' => true]];
    $session->set('open_library_preview', ['key' => bin2hex(random_bytes(16)), 'input' => $importIsbn, 'notices' => $rows]);
    $response = $send($session, '/admin/import-isbn');
    expect($response->getStatusCode() === 200 && str_contains($response->getContent(), 'Import '.$suffix), 'The imported notice should appear in the preview.');
    expect(preg_match_all('/name="_token" value="([^"]+)"/', $response->getContent(), $importTokens) === 2, 'The preview must include a confirmation token.');
    $response = $send($session, '/admin/import-isbn', 'POST', [
        'action' => 'import', '_token' => $importTokens[1][1],
        'rows' => [$importIsbn => ['selected' => '1', 'publisher' => 'Éditeur corrigé']],
    ]);
    expect($response->getStatusCode() === 303, 'The confirmed import should redirect.');
    expect($importer->import($rows) === ['created' => 0, 'skipped' => 1], 'Duplicate ISBN should be skipped.');
    $imported = $db->fetchAssociative('SELECT * FROM edition WHERE isbn = ?', [$importIsbn]);
    expect($imported['publisher'] === 'Éditeur corrigé' && $imported['cover_url'] === $notices[$importIsbn]['cover'], 'Confirmed metadata was not saved.');
    expect(str_contains($send($anonymous, '/catalogue/'.$imported['work_id'])->getContent(), $imported['cover_url']), 'The catalogue should display the imported cover.');

    echo "Loan creation, concurrency, reservations, extensions, penalties and copy condition passed.\n";
} finally {
    $db->transactional(static function (Connection $db) use ($copies, $members, $plan, $edition, $work, $branch, $destination, $transfer, $suffix, $contributor, $catalogueWorks, $importIsbn): void {
        $db->delete('edition', ['isbn' => $importIsbn]);
        $importedAuthor = $db->fetchOne('SELECT id FROM contributor WHERE name = ?', ['Auteur import '.$suffix]);
        if ($importedAuthor !== false) {
            $db->delete('contribution', ['contributor_id' => $importedAuthor]);
            $db->delete('contributor', ['id' => $importedAuthor]);
        }
        $db->delete('work', ['title' => 'Import '.$suffix]);
        foreach (['MEMBER', 'LIBRARIAN', 'ADMIN'] as $role) {
            $db->delete('user_account', ['email' => "$suffix-$role@example.test"]);
        }
        $db->delete('reservation', ['work_id' => $work]);
        $db->delete('transfer', ['id' => $transfer]);
        foreach ($copies as $copy) {
            $db->delete('loan', ['copy_id' => $copy]);
            $db->delete('copy', ['id' => $copy]);
        }
        foreach ($members as $member) {
            $db->delete('library_member', ['id' => $member]);
        }
        $db->delete('subscription_plan', ['id' => $plan]);
        $db->delete('edition', ['id' => $edition]);
        $db->delete('contribution', ['contributor_id' => $contributor]);
        $db->delete('contributor', ['id' => $contributor]);
        $db->delete('work', ['id' => $work]);
        foreach ($catalogueWorks as $catalogueWork) {
            $db->delete('work', ['id' => $catalogueWork]);
        }
        $db->delete('branch', ['id' => $branch]);
        $db->delete('branch', ['id' => $destination]);
    });
}
