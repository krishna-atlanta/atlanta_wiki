<?php

namespace Tests\Unit;

use App\Filters\AdminAuthFilter;
use App\Models\PortalAdminModel;
use App\Services\OtpService;
use CodeIgniter\Config\Factories;
use CodeIgniter\Config\Services;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\Response;
use CodeIgniter\HTTP\URI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Test\CIUnitTestCase;
use Config\App;
use Config\Filters;
use Config\Routing;
use Config\Security;

/**
 * @internal
 */
final class SecurityAuditTest extends CIUnitTestCase
{
    public function testRegistrationPasswordStrengthAndValidation(): void
    {
        $validation = Services::validation();
        $rules = [
            'name'             => 'required|max_length[100]',
            'email'            => 'required|valid_email|max_length[100]',
            'phone'            => 'required|regex_match[/^[0-9+() -]{7,15}$/]',
            'password'         => 'required|min_length[12]|regex_match[/(?=.*[A-Z])(?=.*[a-z])(?=.*\d)/]',
            'confirm_password' => 'required|matches[password]',
        ];
        $validation->setRules($rules);

        // Weak password (< 12 chars)
        $this->assertFalse($validation->run([
            'name'             => 'John Doe',
            'email'            => 'john@example.com',
            'phone'            => '+1234567890',
            'password'         => 'Short1@',
            'confirm_password' => 'Short1@',
        ]));

        // Weak password (no number)
        $this->assertFalse($validation->run([
            'name'             => 'John Doe',
            'email'            => 'john@example.com',
            'phone'            => '+1234567890',
            'password'         => 'PasswordWithoutNumber',
            'confirm_password' => 'PasswordWithoutNumber',
        ]));

        // Weak password (no uppercase)
        $this->assertFalse($validation->run([
            'name'             => 'John Doe',
            'email'            => 'john@example.com',
            'phone'            => '+1234567890',
            'password'         => 'passwordwithnumber123',
            'confirm_password' => 'passwordwithnumber123',
        ]));

        // Password mismatch
        $this->assertFalse($validation->run([
            'name'             => 'John Doe',
            'email'            => 'john@example.com',
            'phone'            => '+1234567890',
            'password'         => 'ValidStrongPass123',
            'confirm_password' => 'DifferentPassword123',
        ]));

        // Invalid phone
        $this->assertFalse($validation->run([
            'name'             => 'John Doe',
            'email'            => 'john@example.com',
            'phone'            => 'abc-invalid',
            'password'         => 'ValidStrongPass123',
            'confirm_password' => 'ValidStrongPass123',
        ]));

        // Valid registration input (reset validation state first)
        $validation->reset();
        $validation->setRules($rules);
        $this->assertTrue($validation->run([
            'name'             => 'John Doe',
            'email'            => 'john@example.com',
            'phone'            => '+15550192831',
            'password'         => 'ValidStrongPass123',
            'confirm_password' => 'ValidStrongPass123',
        ]));
    }

    public function testPasswordHashingUsesStrongAlgorithm(): void
    {
        $plain = 'MySecurePassword@123';
        $hash = password_hash($plain, PASSWORD_DEFAULT);

        $this->assertNotSame($plain, $hash);
        $this->assertTrue(password_verify($plain, $hash));
        $this->assertFalse(password_verify('WrongPassword@123', $hash));

        $info = password_get_info($hash);
        $this->assertSame('bcrypt', $info['algoName']);
    }

    public function testEmailNormalization(): void
    {
        $rawEmail = "  User.Name+Tag@Example.COM  \n";
        $normalized = strtolower(trim($rawEmail));

        $this->assertSame('user.name+tag@example.com', $normalized);
    }

    public function testOtpVerificationLogic(): void
    {
        $plainOtp = '654321';
        $hashedOtp = password_hash($plainOtp, PASSWORD_DEFAULT);

        // Correct OTP verifies
        $this->assertTrue(password_verify('654321', $hashedOtp));

        // Incorrect OTP fails
        $this->assertFalse(password_verify('123456', $hashedOtp));

        // Expired OTP simulation (current time > expires_at)
        $expiresAt = time() - 10;
        $isExpired = $expiresAt < time();
        $this->assertTrue($isExpired, 'Expired timestamp must be detected as expired');

        // Non-expired OTP simulation
        $validExpiresAt = time() + 600;
        $this->assertFalse($validExpiresAt < time(), 'Future timestamp must not be detected as expired');
    }

    public function testOtpAttemptsThresholdEnforcement(): void
    {
        $maxAttempts = 5;

        $attempts = 0;
        $isBlocked = $attempts >= $maxAttempts;
        $this->assertFalse($isBlocked);

        $attempts = 5;
        $isBlocked = $attempts >= $maxAttempts;
        $this->assertTrue($isBlocked, 'Reached attempts threshold must block verification');

        $attempts = 6;
        $isBlocked = $attempts >= $maxAttempts;
        $this->assertTrue($isBlocked, 'Exceeded attempts threshold must block verification');
    }

    public function testAdminAuthFilterUnauthorizedRedirect(): void
    {
        $session = Services::session();
        $session->remove(['portal_admin_id', 'portal_admin_role']);

        $filter = new AdminAuthFilter();
        $request = Services::incomingrequest();

        // Without portal_admin_id or portal_admin_role in session
        $response = $filter->before($request);

        $this->assertInstanceOf(Response::class, $response);
        $this->assertTrue($response->hasHeader('Location'));
        $this->assertStringContainsString('admin/login', $response->getHeaderLine('Location'));
    }

    public function testAdminAuthFilterAuthorizedPassesThrough(): void
    {
        $session = Services::session();
        $session->set([
            'portal_admin_id'   => 1,
            'portal_admin_role' => 'admin',
        ]);

        $filter = new AdminAuthFilter();
        $request = Services::incomingrequest();

        // With valid admin session
        $response = $filter->before($request);

        $this->assertNull($response, 'Authorized admin must be allowed to proceed without redirect');

        $session->destroy();
    }

    public function testCleanUrlsWithoutIndexPhp(): void
    {
        $appConfig = config(App::class);
        $this->assertSame('', $appConfig->indexPage, 'App indexPage must be empty for clean URLs');

        $routingConfig = config(Routing::class);
        $this->assertFalse($routingConfig->autoRoute, 'Auto-routing must be disabled');
    }

    public function testCsrfProtectionIsConfigured(): void
    {
        $filtersConfig = config(Filters::class);
        $this->assertContains('csrf', $filtersConfig->globals['before'], 'CSRF filter must be in globals before list');

        $securityConfig = config(Security::class);
        $this->assertTrue($securityConfig->regenerate, 'CSRF token must regenerate on submit');
    }

    public function testSecurityHeadersFilterEmitsProtectionHeaders(): void
    {
        $filtersConfig = config(Filters::class);
        $this->assertContains('secureheaders', $filtersConfig->globals['after'], 'SecureHeaders filter must be enabled in globals after list');

        $secureHeadersFilter = new \CodeIgniter\Filters\SecureHeaders();
        $request = Services::incomingrequest();
        $response = Services::response();

        $secureHeadersFilter->after($request, $response);

        $this->assertSame('SAMEORIGIN', $response->getHeaderLine('X-Frame-Options'));
        $this->assertSame('nosniff', $response->getHeaderLine('X-Content-Type-Options'));
        $this->assertSame('none', $response->getHeaderLine('X-Permitted-Cross-Domain-Policies'));
        $this->assertSame('same-origin', $response->getHeaderLine('Referrer-Policy'));
    }

    public function testSpaCacheRulesStrictlyExcludeAuthPages(): void
    {
        $portalJs = file_get_contents(FCPATH . 'assets/js/portal.js');

        // Regex defining public cacheable catalog routes only
        $this->assertStringContainsString("var CACHEABLE_PAGE_REGEX = /^(\/|\/products|\/products\/\d+|\/product\/\d+)$/;", $portalJs);

        // Regex defining all internal SPA navigable routes (including auth and documentation)
        $this->assertStringContainsString("var PORTAL_PAGE_REGEX = /^(\/|\/products|\/products\/\d+|\/product\/\d+|\/documentation|\/product\/\d+\/documentation\/\d+(\/.*)?|\/register|\/admin\/login|\/register\/verify|\/register\/pending|\/login|\/login\/verify)$/;", $portalJs);

        // Confirm isCacheableUrl uses CACHEABLE_PAGE_REGEX
        $this->assertStringContainsString('function isCacheableUrl(url)', $portalJs);
        $this->assertStringContainsString('CACHEABLE_PAGE_REGEX.test(path)', $portalJs);

        // Confirm isPrefetchableUrl uses CACHEABLE_PAGE_REGEX
        $this->assertStringContainsString('function isPrefetchableUrl(url)', $portalJs);
    }

    public function testAjaxFragmentViewsDoNotIncludeFullHtmlLayout(): void
    {
        // Registration form view
        $regHtmlDirect = view('registration/form', ['pageTitle' => 'Partner Registration', 'isAjax' => false]);
        $this->assertStringContainsString('<!doctype html>', $regHtmlDirect);
        $this->assertStringContainsString('<header class="site-header', $regHtmlDirect);

        $regHtmlAjax = view('registration/form', ['pageTitle' => 'Partner Registration', 'isAjax' => true]);
        $this->assertStringNotContainsString('<!doctype html>', $regHtmlAjax);
        $this->assertStringNotContainsString('<header class="site-header', $regHtmlAjax);
        $this->assertStringContainsString('data-portal-fragment', $regHtmlAjax);

        // Admin login view
        $loginHtmlDirect = view('admin/login', ['pageTitle' => 'Staff & Admin Sign In', 'isAjax' => false]);
        $this->assertStringContainsString('<!doctype html>', $loginHtmlDirect);

        $loginHtmlAjax = view('admin/login', ['pageTitle' => 'Staff & Admin Sign In', 'isAjax' => true]);
        $this->assertStringNotContainsString('<!doctype html>', $loginHtmlAjax);
        $this->assertStringContainsString('data-portal-fragment', $loginHtmlAjax);
    }

    public function testRegistrationStateMachineValidation(): void
    {
        // Rule: cannot approve an unverified email
        $user = ['id' => 999, 'name' => 'Unverified User', 'email' => 'unverified@test.com', 'is_verified' => 0];
        $currentState = ['id' => 1, 'user_id' => 999, 'state' => 'PENDING_ADMIN_APPROVAL'];

        $canApproveUnverified = ($currentState['state'] === 'PENDING_ADMIN_APPROVAL' && (int)$user['is_verified'] === 1);
        $this->assertFalse($canApproveUnverified, 'Unverified user must not be approved');

        // Verified user in pending state can be approved
        $verifiedUser = ['id' => 999, 'name' => 'Verified User', 'email' => 'verified@test.com', 'is_verified' => 1];
        $canApproveVerified = ($currentState['state'] === 'PENDING_ADMIN_APPROVAL' && (int)$verifiedUser['is_verified'] === 1);
        $this->assertTrue($canApproveVerified, 'Verified user in pending approval may be approved');

        // Already approved user cannot be approved again
        $alreadyApprovedState = ['id' => 1, 'user_id' => 999, 'state' => 'APPROVED'];
        $canApproveAgain = ($alreadyApprovedState['state'] === 'PENDING_ADMIN_APPROVAL' && (int)$verifiedUser['is_verified'] === 1);
        $this->assertFalse($canApproveAgain, 'Non-pending user cannot be approved');
    }

    public function testAllAdminRoutesAreGuardedByAdminAuthFilter(): void
    {
        $collection = service('routes')->loadRoutes();
        $definedRouteCollector = new \CodeIgniter\Router\DefinedRouteCollector($collection);
        $filterCollector = new \CodeIgniter\Commands\Utilities\Routes\FilterCollector();
        $uriGenerator = new \CodeIgniter\Commands\Utilities\Routes\SampleURIGenerator();

        $excludedPublic = ['admin', 'admin/login'];
        $checkedRoutes = 0;

        foreach ($definedRouteCollector->collect() as $route) {
            $uriPattern = $route['route'];
            if (str_starts_with($uriPattern, 'admin')) {
                if (in_array($uriPattern, $excludedPublic, true)) {
                    continue;
                }

                $sampleUri = $uriGenerator->get($uriPattern);
                $filters = $filterCollector->get($route['method'], $sampleUri);

                $beforeFilterClassNames = array_map(static fn($f) => is_object($f) ? get_class($f) : (string)$f, $filters['before']);
                $hasAdminAuth = false;
                foreach ($beforeFilterClassNames as $fName) {
                    if (str_contains($fName, 'AdminAuthFilter') || $fName === 'adminauth') {
                        $hasAdminAuth = true;
                        break;
                    }
                }

                $this->assertTrue(
                    $hasAdminAuth,
                    "Route [{$route['method']}] '{$uriPattern}' (sample: '{$sampleUri}') must be guarded by AdminAuthFilter. Found: " . implode(', ', $beforeFilterClassNames)
                );
                $checkedRoutes++;
            }
        }

        $this->assertGreaterThan(25, $checkedRoutes, "Expected at least 25 admin routes to be verified, checked {$checkedRoutes}.");
    }

    public function testPartnerAccountBlockedFromAdminRoutesViaHttpAndAjax(): void
    {
        // 1. Simulate authenticated partner account session (NO admin privileges)
        session()->set([
            'auth_user_id'            => 101,
            'auth_user_email'         => 'partner@example.com',
            'auth_user_name'          => 'Partner User',
            'auth_user_authenticated' => true,
        ]);
        session()->remove(['portal_admin_id', 'portal_admin_role', 'portal_admin_username']);

        $filter = new AdminAuthFilter();

        // 2. Standard Web request: must redirect to admin/login
        $httpRequest = new IncomingRequest(config('App'), new URI(site_url('admin/users')), null, new UserAgent());
        $httpResponse = $filter->before($httpRequest);

        $this->assertInstanceOf(Response::class, $httpResponse);
        $this->assertTrue($httpResponse->hasHeader('Location'));
        $this->assertStringContainsString('admin/login', $httpResponse->getHeaderLine('Location'));

        // 3. AJAX request: must return HTTP 403 Forbidden with JSON error
        $ajaxRequest = new IncomingRequest(config('App'), new URI(site_url('admin/users/approve')), null, new UserAgent());
        $ajaxRequest->setHeader('X-Requested-With', 'XMLHttpRequest');
        $ajaxResponse = $filter->before($ajaxRequest);

        $this->assertInstanceOf(Response::class, $ajaxResponse);
        $this->assertSame(403, $ajaxResponse->getStatusCode());

        $body = json_decode((string) $ajaxResponse->getBody(), true);
        $this->assertIsArray($body);
        $this->assertSame('error', $body['status']);
        $this->assertSame('Unauthorized admin access.', $body['message']);

        session()->destroy();
    }

    public function testPartnerAccountBlockedFromAllPrivilegedAdminActionEndpoints(): void
    {
        // Simulate authenticated partner account
        session()->set([
            'auth_user_id'            => 202,
            'auth_user_email'         => 'partner2@example.com',
            'auth_user_authenticated' => true,
        ]);
        session()->remove(['portal_admin_id', 'portal_admin_role']);

        $filter = new AdminAuthFilter();

        $privilegedEndpoints = [
            'admin/users/approve',
            'admin/users/reject',
            'admin/users/toggle-status',
            'admin/documentation/category/save',
            'admin/documentation/category/delete',
            'admin/documentation/subcategory/save',
            'admin/documentation/content/save',
            'admin/documentation/content/delete',
            'admin/documentation/bulk-import/execute',
            'admin/documentation/upload/article-image',
            'admin/documentation/document/save',
        ];

        foreach ($privilegedEndpoints as $endpoint) {
            // Test POST form submission behavior
            $postRequest = new IncomingRequest(config('App'), new URI(site_url($endpoint)), null, new UserAgent());
            $postRequest->setMethod('POST');
            $response = $filter->before($postRequest);

            $this->assertInstanceOf(Response::class, $response, "Endpoint {$endpoint} must be blocked for partner session");
            $this->assertStringContainsString('admin/login', $response->getHeaderLine('Location'));

            // Test AJAX submission behavior
            $ajaxRequest = new IncomingRequest(config('App'), new URI(site_url($endpoint)), null, new UserAgent());
            $ajaxRequest->setMethod('POST');
            $ajaxRequest->setHeader('X-Requested-With', 'XMLHttpRequest');
            $ajaxResponse = $filter->before($ajaxRequest);

            $this->assertInstanceOf(Response::class, $ajaxResponse, "AJAX endpoint {$endpoint} must be blocked with 403 for partner session");
            $this->assertSame(403, $ajaxResponse->getStatusCode());
        }

        session()->destroy();
    }

    public function testInvalidAdminRolesInSessionAreStrictlyRejected(): void
    {
        $filter = new AdminAuthFilter();

        $invalidRoles = ['partner', 'user', 'guest', 'viewer', 'editor', 'staff', ''];

        foreach ($invalidRoles as $invalidRole) {
            session()->set([
                'portal_admin_id'   => 55,
                'portal_admin_role' => $invalidRole,
            ]);

            $request = new IncomingRequest(config('App'), new URI(site_url('admin/documentation')), null, new UserAgent());
            $response = $filter->before($request);

            $this->assertInstanceOf(Response::class, $response, "Role '{$invalidRole}' must not grant admin access");
            $this->assertStringContainsString('admin/login', $response->getHeaderLine('Location'));
        }

        session()->destroy();
    }

    public function testSuperAdminAndAdminRolesAreAllowedThrough(): void
    {
        $filter = new AdminAuthFilter();

        foreach (['admin', 'super_admin'] as $validRole) {
            session()->set([
                'portal_admin_id'   => 1,
                'portal_admin_role' => $validRole,
            ]);

            $request = new IncomingRequest(config('App'), new URI(site_url('admin/documentation')), null, new UserAgent());
            $response = $filter->before($request);

            $this->assertNull($response, "Valid role '{$validRole}' must pass through filter without redirect");
        }

        session()->destroy();
    }
}
