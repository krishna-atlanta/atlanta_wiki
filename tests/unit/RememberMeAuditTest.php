<?php

namespace Tests\Unit;

use App\Filters\UserAuthFilter;
use App\Models\OtpChallengeModel;
use App\Models\PasswordResetModel;
use App\Models\RegistrationStateModel;
use App\Models\RegistrationUserModel;
use App\Models\TrustedDeviceModel;
use App\Services\UserAuthService;
use CodeIgniter\Config\Services;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\Response;
use CodeIgniter\HTTP\URI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class RememberMeAuditTest extends CIUnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Services::resetSingle('response');
        Services::resetSingle('request');
        Services::resetSingle('validation');
    }

    private function createTestUser(string $email, string $password, int $isVerified = 1, int $status = 1, string $state = 'APPROVED'): int
    {
        $this->cleanTestUser($email);

        $userModel = model(RegistrationUserModel::class);
        $userId = (int) $userModel->insert([
            'name'         => 'Remember Audit Partner',
            'email'        => strtolower(trim($email)),
            'phone'        => '+15554443333',
            'password'     => password_hash($password, PASSWORD_DEFAULT),
            'otp'          => '',
            'is_verified'  => $isVerified,
            'status'       => $status,
            'created_at'   => date('Y-m-d H:i:s'),
            'otp_expiry'   => null,
            'otp_attempts' => 0,
        ], true);

        model(RegistrationStateModel::class)->insert([
            'user_id'    => $userId,
            'state'      => $state,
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
            model(TrustedDeviceModel::class)->where('user_id', $user['id'])->delete();
            model(OtpChallengeModel::class)->where('user_id', $user['id'])->delete();
            model(RegistrationStateModel::class)->where('user_id', $user['id'])->delete();
            $userModel->delete($user['id']);
        }
        model(PasswordResetModel::class)->where('email', strtolower(trim($email)))->delete();
    }

    public function testRememberMeCheckedIssuesCookieAndStoresHashedToken(): void
    {
        $email = 'remember_checked@test.com';
        $userId = $this->createTestUser($email, 'Pass@12345678');

        $user = [
            'id'    => $userId,
            'name'  => 'Remember Audit Partner',
            'email' => $email,
        ];

        $authService = new UserAuthService();
        $authService->createAuthenticatedSession($user, true);

        // Verify session established
        $this->assertSame($userId, session('auth_user_id'));
        $this->assertTrue(session('auth_user_authenticated'));

        // Verify token in database
        $deviceModel = model(TrustedDeviceModel::class);
        $record = $deviceModel->where('user_id', $userId)->first();
        $this->assertNotNull($record, 'Trusted device token record must exist in DB');
        $this->assertSame(64, strlen($record['device_token']), 'Stored token must be a 64-char hex SHA-256 hash');

        // Check 90 days server-side expiration calculation
        $created = strtotime($record['created_at']);
        $expires = strtotime($record['expires_at']);
        $this->assertSame(7776000, $expires - $created, 'Token expiration must be exactly 90 days (7,776,000 seconds)');

        // Verify cookie is queued in response
        $response = service('response');
        $this->assertTrue($response->hasCookie(TrustedDeviceModel::COOKIE_NAME));
        $cookie = $response->getCookie(TrustedDeviceModel::COOKIE_NAME);
        $this->assertNotNull($cookie);
        $this->assertTrue($cookie->isHTTPOnly(), 'Cookie must be HttpOnly');
        $this->assertSame('Lax', $cookie->getSameSite(), 'Cookie SameSite must be Lax');
        $this->assertSame(TrustedDeviceModel::TOKEN_LIFETIME, $cookie->getExpiresTimestamp() - time(), '', 5);

        // The cookie value must be the raw token, whose hash matches DB
        $this->assertSame(hash('sha256', $cookie->getValue()), $record['device_token']);

        $this->cleanTestUser($email);
    }

    public function testLoginWithoutRememberMeDoesNotIssuePersistentToken(): void
    {
        $email = 'remember_unchecked@test.com';
        $userId = $this->createTestUser($email, 'Pass@12345678');

        $user = [
            'id'    => $userId,
            'name'  => 'Remember Audit Partner',
            'email' => $email,
        ];

        Services::resetSingle('response');
        $authService = new UserAuthService();
        $authService->createAuthenticatedSession($user, false);

        // Session established
        $this->assertSame($userId, session('auth_user_id'));
        $this->assertTrue(session('auth_user_authenticated'));

        // No token created in DB
        $deviceModel = model(TrustedDeviceModel::class);
        $record = $deviceModel->where('user_id', $userId)->first();
        $this->assertNull($record, 'No trusted device record must be created when remember_me is false');

        // No remember cookie queued
        $response = service('response');
        $this->assertFalse($response->hasCookie(TrustedDeviceModel::COOKIE_NAME));

        $this->cleanTestUser($email);
    }

    public function testCloseAndReopenBrowserPersistentLoginWithRotation(): void
    {
        $email = 'remember_reopen@test.com';
        $userId = $this->createTestUser($email, 'Pass@12345678');

        $deviceModel = model(TrustedDeviceModel::class);
        $initialRawToken = $deviceModel->issueToken($userId, $email);

        // Simulate closing the browser: destroy the active session
        session()->destroy();
        $this->assertNull(session('auth_user_id'));

        // Simulate reopening the browser with the Remember Me cookie
        $uri = new URI('http://localhost/atlanta_wiki_ci4/');
        $request = new IncomingRequest(config('App'), $uri, null, new UserAgent());
        $request->setGlobal('cookie', [TrustedDeviceModel::COOKIE_NAME => $initialRawToken]);
        $_COOKIE[TrustedDeviceModel::COOKIE_NAME] = $initialRawToken;

        $authService = new UserAuthService();
        $autoUser = $authService->tryAutoLogin($request);

        $this->assertNotNull($autoUser, 'tryAutoLogin must authenticate user from valid cookie');
        $this->assertSame($userId, (int) $autoUser['id']);
        $this->assertSame($userId, session('auth_user_id'), 'Session must be re-established after browser reopen');
        $this->assertTrue(session('auth_user_authenticated'));

        // Token rotation check: old token must no longer be valid
        $this->assertNull($deviceModel->findValidByRawToken($initialRawToken), 'Initial token must be invalidated upon auto-login rotation');

        // A new replacement cookie must have been queued in response
        $response = service('response');
        $this->assertTrue($response->hasCookie(TrustedDeviceModel::COOKIE_NAME));
        $newRawToken = $response->getCookie(TrustedDeviceModel::COOKIE_NAME)->getValue();
        $this->assertNotSame($initialRawToken, $newRawToken, 'Rotated token must differ from old token');
        $this->assertNotNull($deviceModel->findValidByRawToken($newRawToken), 'New rotated token must be valid in database');

        $this->cleanTestUser($email);
    }

    public function testServerSideNinetyDayExpiryEnforcement(): void
    {
        $email = 'remember_expiry_check@test.com';
        $userId = $this->createTestUser($email, 'Pass@12345678');

        $deviceModel = model(TrustedDeviceModel::class);
        $rawToken = bin2hex(random_bytes(32));

        // Insert token that expired 1 second ago
        $deviceModel->insert([
            'user_id'      => $userId,
            'email'        => $email,
            'device_token' => hash('sha256', $rawToken),
            'created_at'   => date('Y-m-d H:i:s', time() - (90 * 86400) - 10),
            'expires_at'   => date('Y-m-d H:i:s', time() - 1),
        ]);

        // Attempting to validate must return null because expires_at > now() is enforced server-side
        $record = $deviceModel->findValidByRawToken($rawToken);
        $this->assertNull($record, 'Server-side query must reject token past expires_at');

        // Also test tryAutoLogin with expired token
        session()->destroy();
        $uri = new URI('http://localhost/atlanta_wiki_ci4/');
        $request = new IncomingRequest(config('App'), $uri, null, new UserAgent());
        $request->setGlobal('cookie', [TrustedDeviceModel::COOKIE_NAME => $rawToken]);
        $_COOKIE[TrustedDeviceModel::COOKIE_NAME] = $rawToken;

        $authService = new UserAuthService();
        $user = $authService->tryAutoLogin($request);
        $this->assertNull($user, 'Auto login must fail on expired token');
        $this->assertNull(session('auth_user_id'));

        $this->cleanTestUser($email);
    }

    public function testLogoutPreservesTrustedDeviceTokenWhileClearingSession(): void
    {
        $email = 'remember_logout@test.com';
        $userId = $this->createTestUser($email, 'Pass@12345678');

        $deviceModel = model(TrustedDeviceModel::class);
        $rawToken = $deviceModel->issueToken($userId, $email);

        $user = [
            'id'    => $userId,
            'name'  => 'Remember Audit Partner',
            'email' => $email,
        ];
        $authService = new UserAuthService();
        $authService->createAuthenticatedSession($user, false);

        $uri = new URI('http://localhost/atlanta_wiki_ci4/logout');
        $request = new IncomingRequest(config('App'), $uri, null, new UserAgent());
        $request->setGlobal('cookie', [TrustedDeviceModel::COOKIE_NAME => $rawToken]);
        $_COOKIE[TrustedDeviceModel::COOKIE_NAME] = $rawToken;

        // Perform logout
        $authService->logout($request);

        // Verify session cleared
        $this->assertNull(session('auth_user_id'), 'User session must be cleared upon logout');

        // Verify trusted device token remains valid in DB (not revoked during normal logout)
        $this->assertNotNull($deviceModel->findValidByRawToken($rawToken), 'Trusted device token must remain valid in DB upon logout');

        // Verify logged out cookie flag was set
        $this->assertSame('1', $_COOKIE[UserAuthService::LOGGED_OUT_COOKIE] ?? null);

        $this->cleanTestUser($email);
    }

    public function testSuspendedOrUnapprovedUserCannotBypassViaRememberMe(): void
    {
        // 1. Unapproved / pending user with valid token in DB
        $emailPending = 'remember_pending@test.com';
        $userIdPending = $this->createTestUser($emailPending, 'Pass@12345678', 1, 1, 'PENDING_ADMIN_APPROVAL');

        $deviceModel = model(TrustedDeviceModel::class);
        $rawTokenPending = $deviceModel->issueToken($userIdPending, $emailPending);

        session()->destroy();
        $uri = new URI('http://localhost/atlanta_wiki_ci4/product/1/download/manual');
        $requestPending = new IncomingRequest(config('App'), $uri, null, new UserAgent());
        $requestPending->setGlobal('cookie', [TrustedDeviceModel::COOKIE_NAME => $rawTokenPending]);
        $_COOKIE[TrustedDeviceModel::COOKIE_NAME] = $rawTokenPending;

        $filter = new UserAuthFilter();
        $responsePending = $filter->before($requestPending);

        $this->assertInstanceOf(Response::class, $responsePending, 'Unapproved user must be redirected to login');
        $this->assertStringContainsString('login', $responsePending->getHeaderLine('Location'));
        $this->assertNull(session('auth_user_id'));

        $this->cleanTestUser($emailPending);

        // 2. Suspended / status=0 user with valid token in DB
        $emailSuspended = 'remember_suspended@test.com';
        $userIdSuspended = $this->createTestUser($emailSuspended, 'Pass@12345678', 1, 0, 'APPROVED');

        $rawTokenSuspended = $deviceModel->issueToken($userIdSuspended, $emailSuspended);

        session()->destroy();
        $requestSuspended = new IncomingRequest(config('App'), $uri, null, new UserAgent());
        $requestSuspended->setGlobal('cookie', [TrustedDeviceModel::COOKIE_NAME => $rawTokenSuspended]);
        $_COOKIE[TrustedDeviceModel::COOKIE_NAME] = $rawTokenSuspended;

        $responseSuspended = $filter->before($requestSuspended);

        $this->assertInstanceOf(Response::class, $responseSuspended, 'Suspended user must be redirected to login');
        $this->assertStringContainsString('login', $responseSuspended->getHeaderLine('Location'));
        $this->assertNull(session('auth_user_id'));

        // Token must be revoked immediately when unapproved/suspended user attempts auto-login
        $this->assertNull($deviceModel->findValidByRawToken($rawTokenSuspended));

        $this->cleanTestUser($emailSuspended);
    }

    public function testRememberMePreferenceCookieLifecycle(): void
    {
        $email = 'remember_pref_test@test.com';
        $userId = $this->createTestUser($email, 'Pass@12345678');

        $user = [
            'id'    => $userId,
            'name'  => 'Pref Test Partner',
            'email' => $email,
        ];

        Services::resetSingle('response');
        $authService = new UserAuthService();

        // 1. Enabling Remember Me sets the UI preference cookie
        $authService->createAuthenticatedSession($user, true);
        $response = service('response');
        $this->assertTrue($response->hasCookie(UserAuthService::REMEMBER_PREF_COOKIE));
        $prefCookie = $response->getCookie(UserAuthService::REMEMBER_PREF_COOKIE);
        $this->assertSame('1', $prefCookie->getValue());
        $this->assertTrue($prefCookie->isHTTPOnly());
        $this->assertSame('Lax', $prefCookie->getSameSite());

        // 2. Logging in on a trusted device with Remember Me rotates and keeps preference
        $deviceModel = model(TrustedDeviceModel::class);
        $record = $deviceModel->where('user_id', $userId)->first();
        $this->assertNotNull($record);

        Services::resetSingle('response');
        $authService->loginWithTrustedDevice($user, $record);
        $this->assertTrue(service('response')->hasCookie(UserAuthService::REMEMBER_PREF_COOKIE));

        // 3. User unchecks Remember Me (revoking device and preference)
        Services::resetSingle('response');
        $authService->revokeTrustedDeviceRecord($record);
        $cookie = service('response')->getCookie(UserAuthService::REMEMBER_PREF_COOKIE);
        $this->assertSame('', $cookie->getValue());
        $this->assertLessThan(time(), $cookie->getExpiresTimestamp());

        $this->cleanTestUser($email);
    }
}
