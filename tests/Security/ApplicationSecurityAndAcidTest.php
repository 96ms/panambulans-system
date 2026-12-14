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
use App\Shared\Value\Cast;
use PDO;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use Tests\TestConfigFactory;

final class ApplicationSecurityAndAcidTest extends TestCase
{
    #[RunInSeparateProcess]
    public function testUnauthenticatedAndInvalidRoutesEnforceSecurityAnd404(): void
    {
        $dsn = getenv('TEST_DB_DSN');
        if ($dsn === false || $dsn === '') {
            self::markTestSkipped('Set TEST_DB_DSN, TEST_DB_USER, TEST_DB_PASS to run full HTTP/DB integration tests.');
        }

        $config = TestConfigFactory::create();
        $app = new Application(new AppContext($config));

        $unauthResp = $app->handle(new Request('GET', '/admin/users', [], [], ['HTTPS' => 'on', 'REMOTE_ADDR' => '127.0.0.1'], []));
        self::assertSame(302, $unauthResp->statusCode);

        $csrfFailResp = $app->handle(new Request('POST', '/login', [], ['_csrf' => 'bad'], ['HTTPS' => 'on', 'REMOTE_ADDR' => '127.0.0.1'], []));
        self::assertSame(403, $csrfFailResp->statusCode);

        $notFoundResp = $app->handle(new Request('GET', '/non-existent-route-xyz', [], [], ['HTTPS' => 'on', 'REMOTE_ADDR' => '127.0.0.1'], []));
        self::assertSame(404, $notFoundResp->statusCode);
    }

    public function testAcidStockNeverGoesNegativeAndRollbackWorks(): void
    {
        $dsn = getenv('TEST_DB_DSN');
        if ($dsn === false || $dsn === '') {
            self::markTestSkipped('Set TEST_DB_DSN, TEST_DB_USER, TEST_DB_PASS to run InnoDB ACID tests.');
        }

        $pdo = new PDO(
            $dsn,
            (string) getenv('TEST_DB_USER'),
            (string) getenv('TEST_DB_PASS'),
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );

        $suffix = bin2hex(random_bytes(4));
        $userIds = [];
        $ambulanceId = 0;
        $productId = 0;

        $catStmt = $pdo->query('SELECT id FROM product_categories ORDER BY id ASC LIMIT 1');
        $unitStmt = $pdo->query('SELECT id FROM measurement_units ORDER BY id ASC LIMIT 1');
        $categoryId = $catStmt !== false ? Cast::int($catStmt->fetchColumn()) : 0;
        $unitId = $unitStmt !== false ? Cast::int($unitStmt->fetchColumn()) : 0;

        if ($categoryId <= 0 || $unitId <= 0) {
            self::markTestSkipped('Database must be seeded with database/seed.sql first.');
        }

        try {
            $insertUser = $pdo->prepare(
                'INSERT INTO users (username, email, full_name, password_hash, role, is_active, must_change_password)
                 VALUES (:u, :e, :f, :p, :r, 1, 0)'
            );
            foreach ([['adm', 'admin'], ['cln', 'cleaner'], ['oth', 'cleaner']] as [$prefix, $role]) {
                $insertUser->execute([
                    'u' => $prefix . '_' . $suffix,
                    'e' => $prefix . '_' . $suffix . '@local.test',
                    'f' => 'Test ' . $prefix,
                    'p' => 'dummy_hash',
                    'r' => $role,
                ]);
                $userIds[] = (int) $pdo->lastInsertId();
            }

            $pdo->prepare('INSERT INTO ambulances (code, is_active) VALUES (:c, 1)')->execute(['c' => 'AMB-' . $suffix]);
            $ambulanceId = (int) $pdo->lastInsertId();

            $pdo->prepare(
                'INSERT INTO products (name, category_id, unit_id, current_stock, is_active) VALUES (:n, :c, :u, 0.000, 1)'
            )->execute(['n' => 'Prod ' . $suffix, 'c' => $categoryId, 'u' => $unitId]);
            $productId = (int) $pdo->lastInsertId();

            $config = TestConfigFactory::create();
            $admin = new AuthenticatedUser($userIds[0], 'adm_' . $suffix, 'adm_' . $suffix . '@local.test', 'Test adm', UserRole::Admin, false, 1);
            $cleaner = new AuthenticatedUser($userIds[1], 'cln_' . $suffix, 'cln_' . $suffix . '@local.test', 'Test cln', UserRole::Cleaner, false, 1);
            $idorUser = new AuthenticatedUser($userIds[2], 'oth_' . $suffix, 'oth_' . $suffix . '@local.test', 'Test oth', UserRole::Cleaner, false, 1);

            $receiptHandler = new ReceiptHandler($pdo, $config);
            self::assertSame([], $receiptHandler->handle($admin, new ReceiptInput($productId, '10', '2026-01-10T10:00', false, 'init')));

            $createIssue = new CreateIssueHandler($pdo);
            $tooMuch = $createIssue->handle($cleaner, new IssueInput($ambulanceId, $productId, '15', '2026-01-10T11:00'));
            self::assertNotEmpty($tooMuch);

            self::assertSame([], $createIssue->handle($cleaner, new IssueInput($ambulanceId, $productId, '4', '2026-01-10T11:05')));

            $issueStmt = $pdo->prepare('SELECT id FROM stock_issues WHERE product_id = :pid ORDER BY id DESC LIMIT 1');
            $issueStmt->execute(['pid' => $productId]);
            $issueId = Cast::int($issueStmt->fetchColumn());
            $updateIssue = new UpdateIssueHandler($pdo, $config);

            $idorAttempt = $updateIssue->handle($idorUser, $issueId, new IssueInput($ambulanceId, $productId, '2', '2026-01-10T11:05', 'idor'));
            self::assertNotEmpty($idorAttempt);

            $exceedAttempt = $updateIssue->handle($cleaner, $issueId, new IssueInput($ambulanceId, $productId, '12', '2026-01-10T11:05', 'too much'));
            self::assertNotEmpty($exceedAttempt);
        } finally {
            if ($productId > 0) {
                $pdo->prepare('DELETE FROM inventory_ledger WHERE product_id = :id')->execute(['id' => $productId]);
                $pdo->prepare('DELETE FROM stock_issue_audits WHERE old_product_id = :id OR new_product_id = :id')->execute(['id' => $productId]);
                $pdo->prepare('DELETE FROM stock_issues WHERE product_id = :id')->execute(['id' => $productId]);
                $pdo->prepare('DELETE FROM stock_receipts WHERE product_id = :id')->execute(['id' => $productId]);
                $pdo->prepare('DELETE FROM products WHERE id = :id')->execute(['id' => $productId]);
            }
            if ($ambulanceId > 0) {
                $pdo->prepare('DELETE FROM ambulances WHERE id = :id')->execute(['id' => $ambulanceId]);
            }
            if ($userIds !== []) {
                $placeholders = implode(',', array_fill(0, count($userIds), '?'));
                $pdo->prepare("DELETE FROM users WHERE id IN ({$placeholders})")->execute($userIds);
            }
        }
    }
}
