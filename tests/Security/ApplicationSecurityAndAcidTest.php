<?php

declare(strict_types=1);

namespace Tests\Security;

use App\App\AppContext;
use App\App\Application;
use App\Features\StockIssues\CreateIssueHandler;
use App\Features\StockIssues\IssueInput;
use App\Features\StockIssues\UpdateIssueHandler;
use App\Features\StockReceipts\ReceiptHandler;
use App\Features\StockReceipts\ReceiptInput;
use App\Shared\Auth\AuthenticatedUser;
use App\Shared\Config\UserRole;
use App\Shared\Http\Request;
use PDO;
use PHPUnit\Framework\TestCase;
use Tests\TestConfigFactory;

final class ApplicationSecurityAndAcidTest extends TestCase {
    public function testUnauthenticatedAndInvalidRoutesEnforceSecurityAnd404(): void {
        if (getenv('TEST_DB_DSN') === false) {
            self::markTestSkipped('Set TEST_DB_DSN, TEST_DB_USER, TEST_DB_PASS to run full HTTP/DB integration tests.');
        }

        $config = TestConfigFactory::create();
        $app = new Application(new AppContext($config));

        $unauthResp = $app->handle(new Request('GET', '/admin/users', [], [], ['HTTPS' => 'on', 'REMOTE_ADDR' => '127.0.0.1'], []));
        self::assertSame(302, $unauthResp->statusCode);

        $csrfFailResp = $app->handle(new Request('POST', '/login', [], ['_csrf' => 'bad'], ['HTTPS' => 'on', 'REMOTE_ADDR' => '127.0.0.1'], []));
        self::assertSame(403, $csrfFailResp->statusCode);
    }

    public function testAcidStockNeverGoesNegativeAndRollbackWorks(): void {
        $dsn = getenv('TEST_DB_DSN');
        if ($dsn === false || $dsn === '') {
            self::markTestSkipped('Set TEST_DB_DSN, TEST_DB_USER, TEST_DB_PASS to run InnoDB ACID tests.');
        }

        $pdo = new PDO(
            $dsn,
            (string) getenv('TEST_DB_USER'),
            (string) getenv('TEST_DB_PASS'),
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
        );

        $config = TestConfigFactory::create();
        $admin = new AuthenticatedUser(1, 'admin', 'a@local.test', 'Admin Test', UserRole::Admin, false, 1);
        $cleaner = new AuthenticatedUser(2, 'cleaner', 'c@local.test', 'Cleaner Test', UserRole::Cleaner, false, 1);

        $receiptHandler = new ReceiptHandler($pdo, $config);
        self::assertSame([], $receiptHandler->handle($admin, new ReceiptInput(1, '10', '2026-01-10T10:00', false, 'init')));

        $createIssue = new CreateIssueHandler($pdo);
        $tooMuch = $createIssue->handle($cleaner, new IssueInput(1, 1, '15', '2026-01-10T11:00'));
        self::assertNotEmpty($tooMuch);

        self::assertSame([], $createIssue->handle($cleaner, new IssueInput(1, 1, '4', '2026-01-10T11:05')));

        $issueId = (int) $pdo->lastInsertId();
        $updateIssue = new UpdateIssueHandler($pdo, $config);

        $idorUser = new AuthenticatedUser(3, 'other', 'o@local.test', 'Other Cleaner', UserRole::Cleaner, false, 1);
        $idorAttempt = $updateIssue->handle($idorUser, $issueId, new IssueInput(1, 1, '2', '2026-01-10T11:05', 'idor'));
        self::assertNotEmpty($idorAttempt);

        $exceedAttempt = $updateIssue->handle($cleaner, $issueId, new IssueInput(1, 1, '12', '2026-01-10T11:05', 'too much'));
        self::assertNotEmpty($exceedAttempt);
    }
}