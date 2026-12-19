<?php

namespace Tests\Unit;

use App\Commands\AdminResetPassword;
use App\Controllers\AdminAuth;
use App\Models\PortalAdminModel;
use CodeIgniter\Config\Services;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class AdminPasswordResetTest extends CIUnitTestCase
{
    private ?int $savedAdminId = null;
    private ?string $savedOriginalHash = null;

    protected function setUp(): void
    {
        parent::setUp();
        Services::resetSingle('response');
        session()->destroy();

        // Hard safety assertion: Verify connection is exclusively atlanta_test_db
        $db = \Config\Database::connect();
        $dbName = strtolower($db->getDatabase());
        $this->assertSame(
            'atlanta_test_db',
            $dbName,
            "CRITICAL SAFETY ERROR: AdminPasswordResetTest must exclusively run against 'atlanta_test_db'. Detected: '{$dbName}'."
        );
        $this->assertNotSame(
            'atlanta_local_db',
            $dbName,
            "CRITICAL SAFETY ERROR: Test cannot run against development database 'atlanta_local_db'."
        );

        // Capture original state for guaranteed tearDown restoration
        $adminModel = model(PortalAdminModel::class);
        $admin = $adminModel->where('username', 'admin')->first();
        if ($admin !== null) {
            $this->savedAdminId = (int) $admin['id'];
            $this->savedOriginalHash = (string) $admin['password_hash'];
        }
    }

    protected function tearDown(): void
    {
        // Guaranteed restoration of original admin password hash regardless of test assertions or exceptions
        if ($this->savedAdminId !== null && $this->savedOriginalHash !== null) {
            $adminModel = model(PortalAdminModel::class);
            $currentAdmin = $adminModel->find($this->savedAdminId);
            if ($currentAdmin !== null && $currentAdmin['password_hash'] !== $this->savedOriginalHash) {
                $adminModel->update($this->savedAdminId, [
                    'password_hash' => $this->savedOriginalHash,
                ]);
            }
            $this->savedAdminId = null;
            $this->savedOriginalHash = null;
        }

        session()->destroy();
        Services::resetSingle('response');
        parent::tearDown();
    }

    public function testAdminAccountExistsAndRetainsIntegrity(): void
    {
        $adminModel = model(PortalAdminModel::class);
        $admin = $adminModel->where('username', 'admin')->first();

        $this->assertNotNull($admin, 'Default administrator account must exist in portal_admins');
        $this->assertSame('admin', $admin['username']);
        $this->assertSame('super_admin', $admin['role']);
        $this->assertSame(1, (int) $admin['is_active']);
        $this->assertNotEmpty($admin['password_hash']);

        // Verify count of admins is exactly 1 (no duplicate accounts created)
        $this->assertSame(1, $adminModel->countAllResults());
    }

    public function testAdminPasswordResetTestsExecuteExclusivelyAgainstTestDatabase(): void
    {
        $db = \Config\Database::connect();
        $dbName = strtolower($db->getDatabase());

        $this->assertSame('atlanta_test_db', $dbName);
        $this->assertNotSame('atlanta_local_db', $dbName);

        // Verify that atlanta_local_db cannot be resolved by default model calls during tests
        $adminModel = model(PortalAdminModel::class);
        $modelDb = strtolower($adminModel->db->getDatabase());
        $this->assertSame('atlanta_test_db', $modelDb);
    }

    public function testResetPasswordCommandUpdatesHashAndAllowsAuthentication(): void
    {
        $adminModel = model(PortalAdminModel::class);
        $originalAdmin = $adminModel->where('username', 'admin')->first();
        $this->assertNotNull($originalAdmin);
        $originalHash = $originalAdmin['password_hash'];

        // Unique test password for verification
        $testPassword = 'TestAdmin#' . bin2hex(random_bytes(4)) . '!9';

        try {
            // 1. Execute password update through the Command logic
            $command = new AdminResetPassword(Services::logger(), Services::commands());
            $exitCode = $command->run(['admin', '--password' => $testPassword]);

            $this->assertSame(0, $exitCode);

            // 2. Verify database record updated
            $updatedAdmin = $adminModel->find($originalAdmin['id']);
            $this->assertNotNull($updatedAdmin);
            $this->assertSame($originalAdmin['id'], $updatedAdmin['id']);
            $this->assertSame('admin', $updatedAdmin['username']);
            $this->assertSame('super_admin', $updatedAdmin['role']);
            $this->assertSame(1, (int) $updatedAdmin['is_active']);
            $this->assertTrue(password_verify($testPassword, $updatedAdmin['password_hash']));

            // 3. Test AdminAuth::authenticate with the new password
            $request = Services::incomingrequest(null, false);
            $request->setMethod('POST');
            $request->setGlobal('post', [
                'username' => 'admin',
                'password' => $testPassword,
            ]);

            $controller = new AdminAuth();
            $controller->initController($request, Services::response(), Services::logger());

            $response = $controller->authenticate();
            $this->assertTrue($response->getStatusCode() === 302 || $response->getStatusCode() === 303);
            $this->assertSame(site_url('admin/dashboard'), $response->getHeaderLine('Location'));

            // Verify session credentials are set
            $this->assertSame((int) $updatedAdmin['id'], (int) session('portal_admin_id'));
            $this->assertSame('super_admin', session('portal_admin_role'));

            // 4. Test wrong password fails
            $wrongRequest = Services::incomingrequest(null, false);
            $wrongRequest->setMethod('POST');
            $wrongRequest->setGlobal('post', [
                'username' => 'admin',
                'password' => 'WrongPassword123!',
            ]);

            $controller = new AdminAuth();
            $controller->initController($wrongRequest, Services::response(), Services::logger());

            $wrongResponse = $controller->authenticate();
            $this->assertSame(site_url('admin/login'), $wrongResponse->getHeaderLine('Location'));
            $this->assertSame('Invalid credentials.', session('error'));
        } finally {
            // Immediately restore in finally block as primary safeguard
            $adminModel->update($originalAdmin['id'], [
                'password_hash' => $originalHash,
            ]);
        }
    }

    public function testFailedOperationOrExceptionCannotLeaveModifiedAdminPassword(): void
    {
        $adminModel = model(PortalAdminModel::class);
        $originalAdmin = $adminModel->where('username', 'admin')->first();
        $this->assertNotNull($originalAdmin);
        $originalHash = (string) $originalAdmin['password_hash'];

        $temporaryPassword = 'SimulatedFailure#' . bin2hex(random_bytes(4)) . '!9';

        // Simulate an operation that mutates the password and then encounters an assertion/exception failure
        $exceptionCaught = false;
        try {
            try {
                $command = new AdminResetPassword(Services::logger(), Services::commands());
                $command->run(['admin', '--password' => $temporaryPassword]);

                // Confirm it changed temporarily
                $mutated = $adminModel->find($originalAdmin['id']);
                $this->assertTrue(password_verify($temporaryPassword, $mutated['password_hash']));

                // Simulate an assertion failure or exception interrupting the flow
                throw new \RuntimeException('Simulated unexpected assertion/exception interruption');
            } finally {
                // Guaranteed cleanup block restores original hash
                $adminModel->update($originalAdmin['id'], [
                    'password_hash' => $originalHash,
                ]);
            }
        } catch (\RuntimeException $e) {
            $exceptionCaught = true;
            $this->assertSame('Simulated unexpected assertion/exception interruption', $e->getMessage());
        }

        $this->assertTrue($exceptionCaught, 'Expected simulated interruption exception to be caught');

        // Verify post-interruption state: database hash must match original hash exactly
        $restoredAdmin = $adminModel->find($originalAdmin['id']);
        $this->assertSame($originalHash, $restoredAdmin['password_hash']);
        $this->assertFalse(password_verify($temporaryPassword, $restoredAdmin['password_hash']));
    }
}
