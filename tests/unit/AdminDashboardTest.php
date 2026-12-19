<?php

namespace Tests\Unit;

use App\Controllers\AdminDashboard;
use App\Controllers\AdminUsers;
use App\Models\ProductModel;
use App\Models\RegistrationStateModel;
use App\Models\RegistrationUserModel;
use CodeIgniter\Config\Services;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\Response;
use CodeIgniter\HTTP\SiteURI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class AdminDashboardTest extends CIUnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Services::resetSingle('response');
        Services::resetSingle('request');
        $_POST = [];
        $_GET  = [];
        session()->destroy();
    }

    protected function tearDown(): void
    {
        session()->destroy();
        Services::resetSingle('response');
        Services::resetSingle('request');
        $_POST = [];
        $_GET  = [];
        parent::tearDown();
    }

    private function createDashboardController(string $method = 'GET'): AdminDashboard
    {
        $uri = new SiteURI(config('App'), 'admin/dashboard');
        $request = new IncomingRequest(config('App'), $uri, null, new UserAgent());
        $request->setMethod($method);
        Services::injectMock('request', $request);

        $controller = new AdminDashboard();
        $controller->initController($request, new Response(config('App')), Services::logger());

        return $controller;
    }

    private function createUsersController(string $method = 'POST', array $post = [], bool $isAjax = false): AdminUsers
    {
        $uri = new SiteURI(config('App'), 'admin/users/approve');
        $request = new IncomingRequest(config('App'), $uri, null, new UserAgent());
        $request->setMethod($method);
        if ($isAjax) {
            $request->setHeader('X-Requested-With', 'XMLHttpRequest');
        }
        $request->setGlobal('post', $post);
        Services::injectMock('request', $request);

        $controller = new AdminUsers();
        $controller->initController($request, new Response(config('App')), Services::logger());

        return $controller;
    }

    public function testDashboardRedirectsToLoginWhenUnauthenticated(): void
    {
        $controller = $this->createDashboardController();
        $response = $controller->index();

        $this->assertInstanceOf(\CodeIgniter\HTTP\RedirectResponse::class, $response);
        $this->assertSame(site_url('admin/login'), $response->getHeaderLine('Location'));
    }

    public function testDashboardRendersSuccessfullyWhenAuthenticated(): void
    {
        session()->set([
            'portal_admin_id'       => 1,
            'portal_admin_role'     => 'super_admin',
            'portal_admin_username' => 'testadmin',
        ]);

        $controller = $this->createDashboardController();
        $html = (string) $controller->index();

        // 1. Header & Sidebar Structure
        $this->assertStringContainsString('Admin Dashboard', $html);
        $this->assertStringContainsString('Atlanta Wiki', $html);
        $this->assertStringContainsString('testadmin', $html);
        $this->assertStringContainsString('Super Admin', $html);

        // 2. Navigation Items
        $this->assertStringContainsString('Content Management', $html);
        $this->assertStringContainsString('User Management', $html);
        $this->assertStringContainsString('Portal Management', $html);

        // 3. Overview Cards
        $this->assertStringContainsString('Total Products', $html);
        $this->assertStringContainsString('Total Users', $html);
        $this->assertStringContainsString('Pending Approvals', $html);
        $this->assertStringContainsString('Total Documents', $html);

        // 4. Pending User Approvals Section
        $this->assertStringContainsString('Pending User Approvals', $html);

        // 5. Quick Actions
        $this->assertStringContainsString('Quick Actions', $html);
        $this->assertStringContainsString('Add Product', $html);
        $this->assertStringContainsString('Create a product entry', $html);
        $this->assertStringContainsString('Add Wiki Content', $html);
        $this->assertStringContainsString('Create or update Wiki content', $html);
        $this->assertStringContainsString('Upload Document', $html);
        $this->assertStringContainsString('Upload product files', $html);
        $this->assertStringContainsString('Manage Users', $html);
        $this->assertStringContainsString('View and manage users', $html);

        // 6. Product & Wiki Status
        $this->assertStringContainsString('Product & Wiki Status', $html);
        $this->assertStringContainsString('Published Products', $html);
        $this->assertStringNotContainsString('Canonical Visibility Rule', $html);

        // 7. Recent Activity
        $this->assertStringContainsString('Recent Activity', $html);
    }

    public function testDashboardOverviewMetricsMatchDatabase(): void
    {
        session()->set([
            'portal_admin_id'       => 1,
            'portal_admin_role'     => 'admin',
            'portal_admin_username' => 'admin',
        ]);

        $db = db_connect();
        $expectedProducts  = (int) $db->table('products')->countAllResults();
        $expectedUsers     = (int) $db->table('users')->countAllResults();
        $expectedDocuments = (int) $db->table('product_documents')->countAllResults();
        $expectedPending   = (int) $db->table('user_registration_states')
            ->where('state', 'PENDING_ADMIN_APPROVAL')
            ->countAllResults();

        $controller = $this->createDashboardController();
        $html = (string) $controller->index();

        $this->assertStringContainsString(number_format($expectedProducts), $html);
        $this->assertStringContainsString(number_format($expectedUsers), $html);
        $this->assertStringContainsString(number_format($expectedDocuments), $html);
        $this->assertStringContainsString(number_format($expectedPending), $html);
    }

    public function testAdminUsersApproveAjaxReturnsJson(): void
    {
        session()->set([
            'portal_admin_id'   => 1,
            'portal_admin_role' => 'admin',
        ]);

        $db = db_connect();

        // Create temporary test user and pending state
        $userModel = model(RegistrationUserModel::class);
        $userId = $userModel->insert([
            'name'        => 'AJAX Test User',
            'email'       => 'ajax_test_' . bin2hex(random_bytes(4)) . '@example.com',
            'password'    => password_hash('TestPass123!', PASSWORD_BCRYPT),
            'is_verified' => 1,
            'status'      => 0,
        ], true);

        $stateModel = model(RegistrationStateModel::class);
        $stateId = $stateModel->insert([
            'user_id'    => $userId,
            'state'      => 'PENDING_ADMIN_APPROVAL',
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ], true);

        try {
            $controller = $this->createUsersController('POST', ['user_id' => $userId], true);
            $response = $controller->approve();

            $this->assertSame(200, $response->getStatusCode());
            $json = json_decode($response->getBody(), true);

            $this->assertSame('success', $json['status']);
            $this->assertSame($userId, $json['user_id']);
            $this->assertSame('APPROVED', $json['state']);
            $this->assertNotEmpty($json['csrf_token']);

            // Verify in database
            $updatedUser = $userModel->find($userId);
            $this->assertSame(1, (int) $updatedUser['status']);

            $updatedState = $stateModel->find($stateId);
            $this->assertSame('APPROVED', $updatedState['state']);
        } finally {
            $db->table('user_registration_states')->where('id', $stateId)->delete();
            $db->table('users')->where('id', $userId)->delete();
        }
    }
}
