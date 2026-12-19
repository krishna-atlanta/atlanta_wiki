<?php

namespace Tests\Unit;

use App\Controllers\AdminAuth;
use App\Models\PortalAdminModel;
use CodeIgniter\Config\Services;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\Response;
use CodeIgniter\HTTP\URI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class AdminAuthTest extends CIUnitTestCase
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

    private function createController(string $uri = 'admin', string $method = 'GET'): AdminAuth
    {
        $request = new IncomingRequest(config('App'), new URI(site_url($uri)), null, new UserAgent());
        $request->setMethod($method);

        $controller = new AdminAuth();
        $controller->initController($request, new Response(config('App')), Services::logger());

        return $controller;
    }

    public function testAdminEntryPointRedirectsToLoginWhenUnauthenticated(): void
    {
        $controller = $this->createController('admin');
        $response   = $controller->index();

        $this->assertInstanceOf(\CodeIgniter\HTTP\RedirectResponse::class, $response);
        $this->assertSame(site_url('admin/login'), $response->getHeaderLine('Location'));
    }

    public function testAdminEntryPointRedirectsToDashboardWhenAuthenticated(): void
    {
        session()->set([
            'portal_admin_id'   => 1,
            'portal_admin_role' => 'admin',
        ]);

        $controller = $this->createController('admin');
        $response   = $controller->index();

        $this->assertInstanceOf(\CodeIgniter\HTTP\RedirectResponse::class, $response);
        $this->assertSame(site_url('admin/dashboard'), $response->getHeaderLine('Location'));
    }

    public function testAdminLoginRedirectsToDashboardWhenAlreadyAuthenticated(): void
    {
        session()->set([
            'portal_admin_id'   => 1,
            'portal_admin_role' => 'super_admin',
        ]);

        $controller = $this->createController('admin/login');
        $response   = $controller->login();

        $this->assertInstanceOf(\CodeIgniter\HTTP\RedirectResponse::class, $response);
        $this->assertSame(site_url('admin/dashboard'), $response->getHeaderLine('Location'));
    }

    public function testAdminLoginRendersLoginFormWhenUnauthenticated(): void
    {
        $controller = $this->createController('admin/login');
        $html       = (string) $controller->login();

        $this->assertStringContainsString('Staff & Admin Sign In', $html);
        $this->assertStringContainsString('name="username"', $html);
        $this->assertStringContainsString('name="password"', $html);
    }

    public function testAdminLogoutDestroysSessionAndRedirectsToLogin(): void
    {
        session()->set([
            'portal_admin_id'   => 1,
            'portal_admin_role' => 'super_admin',
        ]);

        $controller = $this->createController('admin/logout', 'POST');
        $response   = $controller->logout();

        $this->assertInstanceOf(\CodeIgniter\HTTP\RedirectResponse::class, $response);
        $this->assertSame(site_url('admin/login'), $response->getHeaderLine('Location'));
        $this->assertNull(session('portal_admin_id'));
        $this->assertNull(session('portal_admin_role'));
    }

    public function testHeaderRendersAdminMenuWhenAdminSessionActive(): void
    {
        session()->set([
            'portal_admin_id'       => 1,
            'portal_admin_role'     => 'super_admin',
            'portal_admin_username' => 'sysadmin',
        ]);

        $html = view('layouts/partials/header');

        $this->assertStringContainsString('Admin Console', $html);
        $this->assertStringContainsString(site_url('admin/documentation'), $html);
        $this->assertStringContainsString(site_url('admin/users'), $html);
        $this->assertStringContainsString(site_url('admin/logout'), $html);
        $this->assertStringContainsString('sysadmin', $html);
        $this->assertStringNotContainsString('btn btn-sm btn-outline-secondary py-1 px-3 rounded-pill">Sign In</a>', $html);
    }

    public function testHeaderRendersGuestButtonsWhenNoSession(): void
    {
        $html = view('layouts/partials/header');

        $this->assertStringContainsString(site_url('login'), $html);
        $this->assertStringContainsString(site_url('register'), $html);
        $this->assertStringNotContainsString('Admin Console', $html);
        $this->assertStringNotContainsString('portalAdminDropdown', $html);
    }

    public function testSidebarRendersAdminNavigationWhenAdminSessionActive(): void
    {
        session()->set([
            'portal_admin_id'   => 1,
            'portal_admin_role' => 'admin',
        ]);

        $html = view('layouts/partials/sidebar');

        $this->assertStringContainsString('Admin Console', $html);
        $this->assertStringContainsString(site_url('admin/documentation'), $html);
        $this->assertStringContainsString(site_url('admin/users'), $html);
    }

    public function testSidebarOmitsAdminNavigationWhenUnauthenticated(): void
    {
        $html = view('layouts/partials/sidebar');

        $this->assertStringNotContainsString('Admin Console', $html);
        $this->assertStringNotContainsString(site_url('admin/documentation'), $html);
        $this->assertStringNotContainsString(site_url('admin/users'), $html);
    }
}
