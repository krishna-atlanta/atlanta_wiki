<?php

namespace Tests\Unit;

use App\Controllers\AdminUsers;
use App\Filters\AdminAuthFilter;
use App\Filters\UserAuthFilter;
use App\Models\RegistrationStateModel;
use App\Models\RegistrationUserModel;
use CodeIgniter\Config\Services;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\Response;
use CodeIgniter\HTTP\URI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class AdminUsersTest extends CIUnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Services::resetSingle('response');
        session()->destroy();
    }

    protected function tearDown(): void
    {
        session()->destroy();
        Services::resetSingle('response');
        parent::tearDown();
    }

    private function authenticateAdmin(int $adminId = 1, string $role = 'admin'): void
    {
        session()->set([
            'portal_admin_id'       => $adminId,
            'portal_admin_role'     => $role,
            'portal_admin_username' => 'testadmin',
        ]);
    }

    private function createController(string $uri = 'admin/users', string $method = 'GET', array $params = []): AdminUsers
    {
        $queryString = http_build_query($params);
        $fullUri = site_url($uri) . ($queryString !== '' ? '?' . $queryString : '');

        $request = new IncomingRequest(config('App'), new URI($fullUri), null, new UserAgent());
        $request->setMethod($method);
        if ($method === 'GET' && ! empty($params)) {
            $request->setGlobal('get', $params);
        }
        if ($method === 'POST' && ! empty($params)) {
            $request->setGlobal('post', $params);
        }

        $controller = new AdminUsers();
        $controller->initController($request, new Response(config('App')), Services::logger());

        return $controller;
    }

    public function testAdminUsersRequiresAdminAuth(): void
    {
        $filter = new AdminAuthFilter();
        $request = Services::incomingrequest();
        $result = $filter->before($request);

        $this->assertInstanceOf(RedirectResponse::class, $result);
        $this->assertSame(site_url('admin/login'), $result->getHeaderLine('Location'));
    }

    public function testAdminUsersRendersIndexForAuthenticatedAdmin(): void
    {
        $this->authenticateAdmin();

        $controller = $this->createController('admin/users');
        $html = (string) $controller->index();

        $this->assertStringContainsString('Partner User Management', $html);
        $this->assertStringContainsString('Pending Approval', $html);
        $this->assertStringContainsString('Approved', $html);
        $this->assertStringContainsString('Rejected', $html);
        $this->assertStringContainsString('All Users', $html);
    }

    public function testStatusCountsAccuracy(): void
    {
        $this->authenticateAdmin();

        $db = db_connect();
        $expectedPending = $db->table('user_registration_states s')
            ->join('users u', 'u.id = s.user_id')
            ->where('s.state', 'PENDING_ADMIN_APPROVAL')
            ->countAllResults();

        $expectedApproved = $db->table('users u')
            ->join('user_registration_states s', 's.user_id = u.id', 'left')
            ->groupStart()
                ->where('s.state', 'APPROVED')
                ->orGroupStart()
                    ->where('s.state IS NULL', null, false)
                    ->where('u.status', 1)
                ->groupEnd()
            ->groupEnd()
            ->countAllResults();

        $expectedRejected = $db->table('users u')
            ->join('user_registration_states s', 's.user_id = u.id', 'left')
            ->groupStart()
                ->where('s.state', 'REJECTED')
                ->orGroupStart()
                    ->where('s.state IS NULL', null, false)
                    ->where('u.status', 0)
                ->groupEnd()
            ->groupEnd()
            ->countAllResults();

        $expectedAll = $db->table('users')->countAllResults();

        $controller = $this->createController('admin/users');
        $html = (string) $controller->index();

        $this->assertStringContainsString((string) $expectedPending, $html);
        $this->assertStringContainsString((string) $expectedApproved, $html);
        $this->assertStringContainsString((string) $expectedRejected, $html);
        $this->assertStringContainsString((string) $expectedAll, $html);
    }

    public function testStatusFilteringApprovedTab(): void
    {
        $this->authenticateAdmin();

        $controller = $this->createController('admin/users', 'GET', ['tab' => 'approved']);
        $html = (string) $controller->index();

        $this->assertStringContainsString('active fw-bold', $html);
        $this->assertStringContainsString('tab=approved', $html);
    }

    public function testStatusFilteringRejectedTab(): void
    {
        $this->authenticateAdmin();

        $controller = $this->createController('admin/users', 'GET', ['tab' => 'rejected']);
        $html = (string) $controller->index();

        $this->assertStringContainsString('tab=rejected', $html);
    }

    public function testStatusFilteringAllTab(): void
    {
        $this->authenticateAdmin();

        $controller = $this->createController('admin/users', 'GET', ['tab' => 'all']);
        $html = (string) $controller->index();

        $this->assertStringContainsString('tab=all', $html);
    }

    public function testSearchFilterByNameAndEmail(): void
    {
        $this->authenticateAdmin();

        // Search for existing name
        $controller = $this->createController('admin/users', 'GET', ['tab' => 'all', 'q' => 'Krishna']);
        $html = (string) $controller->index();
        $this->assertStringContainsString('Krishna Kumar', $html);

        // Search for non-existent user
        $emptyController = $this->createController('admin/users', 'GET', ['tab' => 'all', 'q' => 'NonExistentXYZ999']);
        $emptyHtml = (string) $emptyController->index();
        $this->assertStringContainsString('No Matching Users Found', $emptyHtml);
    }

    public function testApproveRejectsInvalidUser(): void
    {
        $this->authenticateAdmin();

        $controller = $this->createController('admin/users/approve', 'POST', ['user_id' => 0]);
        $response = $controller->approve();

        $this->assertInstanceOf(RedirectResponse::class, $response);
        $this->assertSame(site_url('admin/users'), $response->getHeaderLine('Location'));
        $this->assertSame('The requested account cannot be updated.', session('error'));
    }

    public function testApproveRejectsNonPendingUser(): void
    {
        $this->authenticateAdmin();

        // User 1853 is already APPROVED
        $controller = $this->createController('admin/users/approve', 'POST', ['user_id' => 1853]);
        $response = $controller->approve();

        $this->assertInstanceOf(RedirectResponse::class, $response);
        $this->assertSame(site_url('admin/users'), $response->getHeaderLine('Location'));
        $this->assertSame('The requested account cannot be updated.', session('error'));
    }

    public function testApprovalAndRejectionWorkflowAndAuditFields(): void
    {
        $this->authenticateAdmin(1, 'super_admin');
        $db = db_connect();

        $testEmail = 'unit_test_partner_' . time() . '@test.com';
        $testUserId = null;
        $testStateId = null;

        try {
            // 1. Create temporary pending verified user
            $db->table('users')->insert([
                'name'        => 'Unit Test Applicant',
                'email'       => $testEmail,
                'phone'       => '9999999999',
                'password'    => password_hash('Secret123!', PASSWORD_BCRYPT),
                'is_verified' => 1,
                'status'      => 0,
                'created_at'  => date('Y-m-d H:i:s'),
            ]);
            $testUserId = (int) $db->insertID();

            $db->table('user_registration_states')->insert([
                'user_id'    => $testUserId,
                'state'      => 'PENDING_ADMIN_APPROVAL',
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
            $testStateId = (int) $db->insertID();

            // 2. Perform approval via controller
            $controller = $this->createController('admin/users/approve', 'POST', ['user_id' => $testUserId]);
            $response = $controller->approve();

            $this->assertInstanceOf(RedirectResponse::class, $response);
            $this->assertSame(site_url('admin/users'), $response->getHeaderLine('Location'));
            $this->assertSame('Registration updated successfully.', session('success'));

            // 3. Verify state transition and audit fields
            $updatedState = $db->table('user_registration_states')->where('id', $testStateId)->get()->getRowArray();
            $this->assertSame('APPROVED', $updatedState['state']);
            $this->assertSame(1, (int) $updatedState['reviewed_by']);
            $this->assertNotEmpty($updatedState['reviewed_at']);

            $updatedUser = $db->table('users')->where('id', $testUserId)->get()->getRowArray();
            $this->assertSame(1, (int) $updatedUser['status']);

        } finally {
            // Always clean up test records to preserve exact database state
            if ($testStateId) {
                $db->table('user_registration_states')->where('id', $testStateId)->delete();
            }
            if ($testUserId) {
                $db->table('users')->where('id', $testUserId)->delete();
            }
        }
    }

    public function testApprovalFailsWhenEmailNotVerified(): void
    {
        $this->authenticateAdmin(1, 'super_admin');
        $db = db_connect();

        $testEmail = 'unit_test_unverified_' . time() . '@test.com';
        $testUserId = null;
        $testStateId = null;

        try {
            // Unverified user (is_verified = 0)
            $db->table('users')->insert([
                'name'        => 'Unverified Applicant',
                'email'       => $testEmail,
                'phone'       => '9999999998',
                'password'    => password_hash('Secret123!', PASSWORD_BCRYPT),
                'is_verified' => 0,
                'status'      => 0,
                'created_at'  => date('Y-m-d H:i:s'),
            ]);
            $testUserId = (int) $db->insertID();

            $db->table('user_registration_states')->insert([
                'user_id'    => $testUserId,
                'state'      => 'PENDING_ADMIN_APPROVAL',
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
            $testStateId = (int) $db->insertID();

            $controller = $this->createController('admin/users/approve', 'POST', ['user_id' => $testUserId]);
            $response = $controller->approve();

            $this->assertInstanceOf(RedirectResponse::class, $response);
            $this->assertSame('The requested account cannot be updated.', session('error'));

            // Verify state was NOT approved
            $stateRow = $db->table('user_registration_states')->where('id', $testStateId)->get()->getRowArray();
            $this->assertSame('PENDING_ADMIN_APPROVAL', $stateRow['state']);
            $this->assertNull($stateRow['reviewed_by']);

        } finally {
            if ($testStateId) {
                $db->table('user_registration_states')->where('id', $testStateId)->delete();
            }
            if ($testUserId) {
                $db->table('users')->where('id', $testUserId)->delete();
            }
        }
    }

    public function testToggleStatusSuspendsAndReactivatesApprovedPartner(): void
    {
        $this->authenticateAdmin();
        $db = db_connect();

        $testUserId = null;
        $testStateId = null;

        try {
            // 1. Create an approved, active partner
            $db->table('users')->insert([
                'name'        => 'Toggle Partner',
                'email'       => 'toggle_partner_' . time() . '@example.com',
                'phone'       => '1234567890',
                'password'    => password_hash('Secret123!', PASSWORD_DEFAULT),
                'is_verified' => 1,
                'status'      => 1, // Active
                'created_at'  => date('Y-m-d H:i:s'),
            ]);
            $testUserId = (int) $db->insertID();

            $db->table('user_registration_states')->insert([
                'user_id'     => $testUserId,
                'state'       => 'APPROVED',
                'reviewed_by' => 1,
                'reviewed_at' => date('Y-m-d H:i:s'),
                'created_at'  => date('Y-m-d H:i:s'),
                'updated_at'  => date('Y-m-d H:i:s'),
            ]);
            $testStateId = (int) $db->insertID();

            // 2. Action: Suspend the active partner
            $controller = $this->createController('admin/users/toggle-status', 'POST', [
                'user_id' => $testUserId,
                'tab'     => 'approved',
            ]);
            $response = $controller->toggleStatus();

            $this->assertInstanceOf(RedirectResponse::class, $response);
            $this->assertStringContainsString('suspended', (string) session('success'));

            $userRow = $db->table('users')->where('id', $testUserId)->get()->getRowArray();
            $this->assertSame(0, (int) $userRow['status'], 'Status should now be 0 (suspended)');

            // 3. Action: Reactivate the suspended partner
            $controller2 = $this->createController('admin/users/toggle-status', 'POST', [
                'user_id' => $testUserId,
                'tab'     => 'approved',
            ]);
            $response2 = $controller2->toggleStatus();

            $this->assertInstanceOf(RedirectResponse::class, $response2);
            $this->assertStringContainsString('reactivated', (string) session('success'));

            $userRow2 = $db->table('users')->where('id', $testUserId)->get()->getRowArray();
            $this->assertSame(1, (int) $userRow2['status'], 'Status should now be 1 (active)');

        } finally {
            if ($testStateId) {
                $db->table('user_registration_states')->where('id', $testStateId)->delete();
            }
            if ($testUserId) {
                $db->table('users')->where('id', $testUserId)->delete();
            }
        }
    }

    public function testToggleStatusRejectsUnapprovedUser(): void
    {
        $this->authenticateAdmin();
        $db = db_connect();

        $testUserId = null;
        $testStateId = null;

        try {
            $db->table('users')->insert([
                'name'        => 'Pending Partner',
                'email'       => 'pending_toggle_' . time() . '@example.com',
                'phone'       => '1234567890',
                'password'    => password_hash('Secret123!', PASSWORD_DEFAULT),
                'is_verified' => 1,
                'status'      => 0,
                'created_at'  => date('Y-m-d H:i:s'),
            ]);
            $testUserId = (int) $db->insertID();

            $db->table('user_registration_states')->insert([
                'user_id'    => $testUserId,
                'state'      => 'PENDING_ADMIN_APPROVAL',
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
            $testStateId = (int) $db->insertID();

            $controller = $this->createController('admin/users/toggle-status', 'POST', [
                'user_id' => $testUserId,
            ]);
            $response = $controller->toggleStatus();

            $this->assertInstanceOf(RedirectResponse::class, $response);
            $this->assertSame('Only approved partner accounts can have their access status changed.', session('error'));

            // Status remains 0
            $userRow = $db->table('users')->where('id', $testUserId)->get()->getRowArray();
            $this->assertSame(0, (int) $userRow['status']);

        } finally {
            if ($testStateId) {
                $db->table('user_registration_states')->where('id', $testStateId)->delete();
            }
            if ($testUserId) {
                $db->table('users')->where('id', $testUserId)->delete();
            }
        }
    }

    public function testToggleStatusRejectsInvalidId(): void
    {
        $this->authenticateAdmin();

        $controller = $this->createController('admin/users/toggle-status', 'POST', [
            'user_id' => 99999999,
        ]);
        $response = $controller->toggleStatus();

        $this->assertInstanceOf(RedirectResponse::class, $response);
        $this->assertSame('The requested account cannot be updated.', session('error'));
    }

    public function testSuspendedPartnerBlockedFromPortalProtectedFeatures(): void
    {
        $this->authenticateAdmin();
        $db = db_connect();

        $testUserId = null;
        $testStateId = null;

        try {
            // 1. Create active approved partner
            $db->table('users')->insert([
                'name'        => 'Portal Active Partner',
                'email'       => 'portal_partner_' . time() . '@example.com',
                'phone'       => '5551234567',
                'password'    => password_hash('Secret123!', PASSWORD_DEFAULT),
                'is_verified' => 1,
                'status'      => 1, // Active
                'created_at'  => date('Y-m-d H:i:s'),
            ]);
            $testUserId = (int) $db->insertID();

            $db->table('user_registration_states')->insert([
                'user_id'     => $testUserId,
                'state'       => 'APPROVED',
                'reviewed_by' => 1,
                'reviewed_at' => date('Y-m-d H:i:s'),
                'created_at'  => date('Y-m-d H:i:s'),
                'updated_at'  => date('Y-m-d H:i:s'),
            ]);
            $testStateId = (int) $db->insertID();

            // 2. Partner signs in (session established)
            session()->set([
                'auth_user_id'            => $testUserId,
                'auth_user_email'         => 'portal_partner_' . time() . '@example.com',
                'auth_user_name'          => 'Portal Active Partner',
                'auth_user_authenticated' => true,
            ]);

            $userAuthFilter = new UserAuthFilter();
            $portalRequest = new IncomingRequest(config('App'), new URI(site_url('documentation/download/1')), null, new UserAgent());

            // Active partner is permitted
            $allowedResult = $userAuthFilter->before($portalRequest);
            $this->assertNull($allowedResult, 'Active partner must be allowed access to protected portal features');

            // 3. Admin suspends the partner account
            $controller = $this->createController('admin/users/toggle-status', 'POST', [
                'user_id' => $testUserId,
            ]);
            $controller->toggleStatus();

            // Verify status is 0
            $userRow = $db->table('users')->where('id', $testUserId)->get()->getRowArray();
            $this->assertSame(0, (int) $userRow['status']);

            // 4. Partner tries to access protected portal feature again
            $blockedResult = $userAuthFilter->before($portalRequest);
            $this->assertInstanceOf(RedirectResponse::class, $blockedResult);
            $this->assertStringContainsString('login', $blockedResult->getHeaderLine('Location'));
            $this->assertNull(session('auth_user_id'), 'Session must be purged when suspended partner attempts access');

        } finally {
            if ($testStateId) {
                $db->table('user_registration_states')->where('id', $testStateId)->delete();
            }
            if ($testUserId) {
                $db->table('users')->where('id', $testUserId)->delete();
            }
        }
    }
}
