<?php

namespace Tests\Unit;

use App\Controllers\UserAuth;
use App\Models\RegistrationStateModel;
use App\Models\RegistrationUserModel;
use App\Models\TrustedDeviceModel;
use App\Services\UserAuthService;
use CodeIgniter\Config\Services;
use CodeIgniter\HTTP\Response;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class RememberMeTest extends CIUnitTestCase
{
    private function createTestUser(string $email, string $password = 'Pass@12345678'): int
    {
        $userModel = model(RegistrationUserModel::class);
        $existing = $userModel->byEmail($email);
        if ($existing) {
            model(TrustedDeviceModel::class)->where('email', $email)->delete();
            model(RegistrationStateModel::class)->where('user_id', $existing['id'])->delete();
            $userModel->delete($existing['id']);
        }

        $userId = (int) $userModel->insert([
            'name'         => 'Remember Partner',
            'email'        => strtolower(trim($email)),
            'phone'        => '+15551234567',
            'password'     => password_hash($password, PASSWORD_DEFAULT),
            'is_verified'  => 1,
            'status'       => 1,
            'created_at'   => date('Y-m-d H:i:s'),
            'updated_at'   => date('Y-m-d H:i:s'),
        ]);

        model(RegistrationStateModel::class)->insert([
            'user_id'    => $userId,
            'state'      => 'APPROVED',
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        return $userId;
    }

    private function cleanTestUser(string $email): void
    {
        $userModel = model(RegistrationUserModel::class);
        $user = $userModel->byEmail($email);
        if ($user) {
            model(TrustedDeviceModel::class)->where('email', $email)->delete();
            model(RegistrationStateModel::class)->where('user_id', $user['id'])->delete();
            $userModel->delete($user['id']);
        }
    }

    public function testRememberMeFullFlowWithBrowserRestart(): void
    {
        $email = 'remember_flow_test@test.com';
        $userId = $this->createTestUser($email);

        $authService = new UserAuthService();
        $deviceModel = model(TrustedDeviceModel::class);
        $session = Services::session();

        // 1. User signs in with Remember Me checked
        $user = $authService->getApprovedActiveUser($userId);
        $authService->createAuthenticatedSession($user, true);

        // Check response cookies
        $response = service('response');
        $this->assertTrue($response->hasCookie(TrustedDeviceModel::COOKIE_NAME), 'Response must have remember-me cookie');

        $cookie = $response->getCookie(TrustedDeviceModel::COOKIE_NAME);
        $rawToken = $cookie->getValue();
        $this->assertNotEmpty($rawToken);

        // Verify cookie properties: HttpOnly, SameSite Lax, 90-day expiry
        $this->assertTrue($cookie->isHTTPOnly(), 'Cookie must be HTTPOnly');
        $this->assertSame('Lax', $cookie->getSameSite(), 'Cookie SameSite must be Lax');
        $this->assertSame('/', $cookie->getPath(), 'Cookie path must be /');

        // Check DB has hash
        $record = $deviceModel->findValidByRawToken($rawToken);
        $this->assertNotNull($record, 'Token must be valid in database');
        $this->assertSame($userId, (int) $record['user_id']);

        // Expiry must be 90 days (7,776,000 seconds)
        $expectedExpiry = time() + TrustedDeviceModel::TOKEN_LIFETIME;
        $actualExpiry = strtotime($record['expires_at']);
        $this->assertEqualsWithDelta($expectedExpiry, $actualExpiry, 5, 'DB expiry must be ~90 days');

        // 2. Simulate closing browser (session destroyed)
        $session->remove(['auth_user_id', 'auth_user_email', 'auth_user_name', 'auth_user_authenticated']);
        $_SESSION = [];
        $this->assertNull($session->get('auth_user_id'));

        // 3. Reopening browser 2 days later: browser sends cookie
        $_COOKIE[TrustedDeviceModel::COOKIE_NAME] = $rawToken;
        service('superglobals')->setGlobalArray('cookie', $_COOKIE);
        $request = service('request', null, false);

        // Call tryAutoLogin
        $autoUser = $authService->tryAutoLogin($request);
        $this->assertNotNull($autoUser, 'Auto-login must succeed with valid remember cookie');
        $this->assertSame($userId, (int) $autoUser['id']);
        $this->assertSame($userId, (int) $session->get('auth_user_id'));

        // 4. Token rotation check: check if new cookie was issued
        $newCookie = $response->getCookie(TrustedDeviceModel::COOKIE_NAME);
        $this->assertNotNull($newCookie, 'New rotated cookie must be staged in response');
        $newRawToken = $newCookie->getValue();
        $this->assertNotSame($rawToken, $newRawToken, 'Rotated token must be different from original token');

        // New token in DB must be valid
        $newRecord = $deviceModel->findValidByRawToken($newRawToken);
        $this->assertNotNull($newRecord, 'New rotated token must be valid in DB');

        // 5. Simulate subsequent visit with rotated token after closing browser again
        $session->remove(['auth_user_id', 'auth_user_email', 'auth_user_name', 'auth_user_authenticated']);
        $_SESSION = [];
        $_COOKIE[TrustedDeviceModel::COOKIE_NAME] = $newRawToken;
        service('superglobals')->setGlobalArray('cookie', $_COOKIE);
        $request2 = service('request', null, false);

        $autoUser2 = $authService->tryAutoLogin($request2);
        $this->assertNotNull($autoUser2, 'Second auto-login with rotated token must succeed without OTP');
        $this->assertSame($userId, (int) $autoUser2['id']);

        $this->cleanTestUser($email);
    }

    public function testLoginControllerPreservesRotatedCookieOnRedirect(): void
    {
        $email = 'login_redirect_test@test.com';
        $userId = $this->createTestUser($email);

        $authService = new UserAuthService();
        $deviceModel = model(TrustedDeviceModel::class);
        $session = Services::session();

        // User previously logged in with remember me
        $rawToken = $deviceModel->issueToken($userId, $email);

        // Session is closed
        $session->remove(['auth_user_id', 'auth_user_email', 'auth_user_name', 'auth_user_authenticated']);
        $_SESSION = [];

        // User navigates to /login with remember-me cookie
        $_COOKIE[TrustedDeviceModel::COOKIE_NAME] = $rawToken;
        service('superglobals')->setGlobalArray('cookie', $_COOKIE);
        $request = service('request', null, false);
        $response = service('response');

        $controller = new UserAuth();
        $controller->initController($request, $response, service('logger'));
        $loginResult = $controller->login();

        $this->assertInstanceOf(Response::class, $loginResult, 'Login controller should redirect authenticated user');
        $this->assertSame(302, $loginResult->getStatusCode());

        // CRITICAL CHECK: Does $loginResult carry the rotated cookie?
        $hasRememberCookie = $loginResult->hasCookie(TrustedDeviceModel::COOKIE_NAME);
        $this->assertTrue($hasRememberCookie, 'CRITICAL: The 302 redirect from /login must carry the rotated remember cookie to the browser!');

        $this->cleanTestUser($email);
    }
}
