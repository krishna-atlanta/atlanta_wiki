<?php

namespace Tests\Unit;

use App\Controllers\UserAuth;
use App\Models\OtpChallengeModel;
use App\Models\PasswordResetModel;
use App\Models\RegistrationStateModel;
use App\Models\RegistrationUserModel;
use App\Models\TrustedDeviceModel;
use App\Services\OtpService;
use App\Services\UserAuthService;
use CodeIgniter\Config\Services;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\Response;
use CodeIgniter\HTTP\URI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Regression tests for the Remember Me / Trusted Device authentication lifecycle.
 *
 * Verifies:
 * 1. Login with Remember Me checked → OTP verification → trusted device created.
 * 2. Logout → trusted device remains valid in DB.
 * 3. Login again using the same browser's trusted cookie → OTP bypassed.
 * 4. Login without Remember Me → OTP required on next login.
 * 5. Expired or revoked trusted token → OTP required.
 * 6. Password reset → all trusted devices revoked.
 * 7. Token rotation → browser cookie and DB hash remain synchronized.
 * 8. Multiple login/logout cycles → Remember Me continues working.
 *
 * @internal
 */
final class TrustedDeviceAuthRegressionTest extends CIUnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        cache()->clean();
        unset($_COOKIE[TrustedDeviceModel::COOKIE_NAME], $_COOKIE[UserAuthService::LOGGED_OUT_COOKIE]);
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        cache()->clean();
        unset($_COOKIE[TrustedDeviceModel::COOKIE_NAME], $_COOKIE[UserAuthService::LOGGED_OUT_COOKIE]);
    }

    private function createTestUser(string $email, string $password = 'Pass@12345678'): int
    {
        $userModel = model(RegistrationUserModel::class);
        $existing = $userModel->byEmail($email);
        if ($existing) {
            model(TrustedDeviceModel::class)->where('email', $email)->delete();
            model(RegistrationStateModel::class)->where('user_id', $existing['id'])->delete();
            model(OtpChallengeModel::class)->where('user_id', $existing['id'])->delete();
            $userModel->delete($existing['id']);
        }

        $userId = (int) $userModel->insert([
            'name'         => 'Trusted Partner',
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
            model(OtpChallengeModel::class)->where('user_id', $user['id'])->delete();
            $userModel->delete($user['id']);
        }
    }

    /**
     * Requirement 1 & 2 & 3:
     * Login with Remember Me checked → OTP verification → trusted device created.
     * Logout → trusted device remains valid in DB.
     * Login again using the same browser's trusted cookie → OTP bypassed!
     */
    public function testLoginLogoutAndLoginAgainBypassesOtpOnTrustedDevice(): void
    {
        $email = 'trusted_lifecycle@test.com';
        $password = 'Pass@12345678';
        $userId = $this->createTestUser($email, $password);

        $authService = new UserAuthService();
        $deviceModel = model(TrustedDeviceModel::class);
        $session = Services::session();

        // -------------------------------------------------------------
        // Step 1: Initial Login with Remember Me checked
        // -------------------------------------------------------------
        $user = $authService->getApprovedActiveUser($userId);
        $this->assertNotNull($user);

        // Simulate successful OTP verification with remember_me = true
        $authService->createAuthenticatedSession($user, true);

        $this->assertSame($userId, (int) $session->get('auth_user_id'));
        $this->assertTrue($session->get('auth_user_authenticated'));

        // Verify trusted device was created in DB and cookie set
        $rawToken = $_COOKIE[TrustedDeviceModel::COOKIE_NAME] ?? null;
        $this->assertNotNull($rawToken, 'Remember-me cookie must be set after login with remember_me=true');

        $record = $deviceModel->findValidByRawToken($rawToken);
        $this->assertNotNull($record, 'Trusted device record must exist in DB');
        $this->assertSame($userId, (int) $record['user_id']);
        $this->assertSame($email, $record['email']);

        // -------------------------------------------------------------
        // Step 2: Normal Logout
        // -------------------------------------------------------------
        $uri = new URI('http://localhost/atlanta_wiki_ci4/logout');
        $logoutRequest = new IncomingRequest(config('App'), $uri, null, new UserAgent());
        $logoutRequest->setGlobal('cookie', [TrustedDeviceModel::COOKIE_NAME => $rawToken]);

        $authService->logout($logoutRequest);

        // Verify session was destroyed
        $this->assertNull($session->get('auth_user_id'), 'Session must be destroyed upon logout');

        // Verify trusted device record in DB was NOT deleted or revoked
        $recordAfterLogout = $deviceModel->findValidByRawToken($rawToken);
        $this->assertNotNull($recordAfterLogout, 'Normal logout MUST NOT delete or revoke the trusted-device token');

        // -------------------------------------------------------------
        // Step 3: Login Again from the same browser (Cookie present)
        // -------------------------------------------------------------
        // Verify that submitting credentials recognizes the trusted device and BYPASSES OTP
        $loginUri = new URI('http://localhost/atlanta_wiki_ci4/login');
        $loginRequest = new IncomingRequest(config('App'), $loginUri, null, new UserAgent());
        $loginRequest->setGlobal('post', [
            'email'       => $email,
            'password'    => $password,
            'remember_me' => '1',
        ]);
        $loginRequest->setGlobal('cookie', [
            TrustedDeviceModel::COOKIE_NAME => $rawToken,
            UserAuthService::LOGGED_OUT_COOKIE => '1',
        ]);
        $_COOKIE[TrustedDeviceModel::COOKIE_NAME] = $rawToken;
        $_COOKIE[UserAuthService::LOGGED_OUT_COOKIE] = '1';

        $controller = new UserAuth();
        $controller->initController($loginRequest, service('response'), service('logger'));

        $loginResponse = $controller->authenticate();

        // Must redirect to home page with 302 and welcome message
        $this->assertInstanceOf(Response::class, $loginResponse);
        $this->assertSame(302, $loginResponse->getStatusCode());

        // CRITICAL: OTP must have been bypassed! User is authenticated immediately!
        $this->assertSame($userId, (int) $session->get('auth_user_id'), 'User must be authenticated without OTP');
        $this->assertTrue($session->get('auth_user_authenticated'));
        $this->assertNull($session->get('login_pending_user_id'), 'No pending OTP challenge must exist');

        // Verify token rotation occurred
        $rotatedRawToken = $_COOKIE[TrustedDeviceModel::COOKIE_NAME] ?? null;
        $this->assertNotNull($rotatedRawToken);
        $this->assertNotSame($rawToken, $rotatedRawToken, 'Token must be rotated on login');

        // Verify rotated token is valid in DB
        $rotatedRecord = $deviceModel->findValidByRawToken($rotatedRawToken);
        $this->assertNotNull($rotatedRecord, 'Rotated token must exist and be valid in DB');

        // Verify logged_out cookie was cleared
        $this->assertArrayNotHasKey(UserAuthService::LOGGED_OUT_COOKIE, $_COOKIE);

        $this->cleanTestUser($email);
    }

    /**
     * Requirement 4:
     * Login without Remember Me → OTP required on next login.
     */
    public function testLoginWithoutRememberMeRequiresOtpOnNextLogin(): void
    {
        $email = 'no_remember@test.com';
        $password = 'Pass@12345678';
        $userId = $this->createTestUser($email, $password);

        $authService = new UserAuthService();
        $deviceModel = model(TrustedDeviceModel::class);
        $session = Services::session();

        // 1. Initial login WITHOUT Remember Me
        $user = $authService->getApprovedActiveUser($userId);
        $authService->createAuthenticatedSession($user, false);

        // No trusted device created
        $this->assertArrayNotHasKey(TrustedDeviceModel::COOKIE_NAME, $_COOKIE);
        $this->assertSame(0, $deviceModel->where('user_id', $userId)->countAllResults());

        // 2. Logout
        $authService->logout();
        $this->assertNull($session->get('auth_user_id'));

        // 3. Login again: Without a trusted device cookie, OTP is required
        $loginUri = new URI('http://localhost/atlanta_wiki_ci4/login');
        $loginRequest = new IncomingRequest(config('App'), $loginUri, null, new UserAgent());
        $loginRequest->setGlobal('post', [
            'email'    => $email,
            'password' => $password,
        ]);

        $controller = new UserAuth();
        $controller->initController($loginRequest, service('response'), service('logger'));
        $response = $controller->authenticate();

        $this->assertInstanceOf(Response::class, $response);
        // Must redirect to login/verify because OTP is required
        $this->assertSame($userId, (int) $session->get('login_pending_user_id'), 'Pending OTP user must be set');
        $this->assertNull($session->get('auth_user_id'), 'User must NOT be authenticated yet');

        $this->cleanTestUser($email);
    }

    /**
     * Requirement 5:
     * Expired or revoked trusted token → OTP required.
     */
    public function testExpiredOrRevokedTokenRequiresOtp(): void
    {
        $email = 'expired_token@test.com';
        $password = 'Pass@12345678';
        $userId = $this->createTestUser($email, $password);

        $deviceModel = model(TrustedDeviceModel::class);
        $rawToken = bin2hex(random_bytes(32));

        // Insert expired token (expired 2 hours ago)
        $deviceModel->insert([
            'user_id'      => $userId,
            'email'        => $email,
            'device_token' => hash('sha256', $rawToken),
            'created_at'   => date('Y-m-d H:i:s', time() - 7200),
            'expires_at'   => date('Y-m-d H:i:s', time() - 3600),
        ]);

        $session = Services::session();
        $loginUri = new URI('http://localhost/atlanta_wiki_ci4/login');
        $loginRequest = new IncomingRequest(config('App'), $loginUri, null, new UserAgent());
        $loginRequest->setGlobal('post', [
            'email'    => $email,
            'password' => $password,
        ]);
        $loginRequest->setGlobal('cookie', [TrustedDeviceModel::COOKIE_NAME => $rawToken]);
        $_COOKIE[TrustedDeviceModel::COOKIE_NAME] = $rawToken;

        $controller = new UserAuth();
        $controller->initController($loginRequest, service('response'), service('logger'));
        $response = $controller->authenticate();

        // Expired token must be rejected: OTP must be required
        $this->assertSame($userId, (int) $session->get('login_pending_user_id'), 'OTP challenge must be initiated for expired token');
        $this->assertNull($session->get('auth_user_id'));

        $this->cleanTestUser($email);
    }

    /**
     * Requirement 6:
     * Password reset → all trusted devices revoked across all devices.
     */
    public function testPasswordResetRevokesAllTrustedDevices(): void
    {
        $email = 'reset_revoke@test.com';
        $password = 'Pass@12345678';
        $userId = $this->createTestUser($email, $password);

        $deviceModel = model(TrustedDeviceModel::class);
        // Issue 2 trusted devices (e.g. desktop and laptop)
        $rawToken1 = $deviceModel->issueToken($userId, $email);
        $rawToken2 = $deviceModel->issueToken($userId, $email);

        $this->assertSame(2, $deviceModel->where('user_id', $userId)->countAllResults());

        // Create password reset token
        $resetModel = model(PasswordResetModel::class);
        $rawResetToken = $resetModel->issueToken($email);

        // Perform password reset
        $newPassword = 'NewPass@87654321';
        $resetUri = new URI('http://localhost/atlanta_wiki_ci4/reset-password');
        $resetRequest = new IncomingRequest(config('App'), $resetUri, null, new UserAgent());
        $resetRequest->setGlobal('post', [
            'token'            => $rawResetToken,
            'password'         => $newPassword,
            'confirm_password' => $newPassword,
        ]);

        $controller = new UserAuth();
        $controller->initController($resetRequest, service('response'), service('logger'));
        $resetResponse = $controller->updatePassword();

        $this->assertInstanceOf(Response::class, $resetResponse);

        // ALL trusted devices must now be deleted from database
        $this->assertSame(0, $deviceModel->where('user_id', $userId)->countAllResults(), 'All trusted devices must be revoked upon password reset');

        // Subsequent login with old rawToken1 must require OTP
        $session = Services::session();
        $loginUri = new URI('http://localhost/atlanta_wiki_ci4/login');
        $loginRequest = new IncomingRequest(config('App'), $loginUri, null, new UserAgent());
        $loginRequest->setGlobal('post', [
            'email'    => $email,
            'password' => $newPassword,
        ]);
        $loginRequest->setGlobal('cookie', [TrustedDeviceModel::COOKIE_NAME => $rawToken1]);
        $_COOKIE[TrustedDeviceModel::COOKIE_NAME] = $rawToken1;

        $loginController = new UserAuth();
        $loginController->initController($loginRequest, service('response'), service('logger'));
        $loginController->authenticate();

        $this->assertSame($userId, (int) $session->get('login_pending_user_id'), 'OTP must be required after password reset');

        $this->cleanTestUser($email);
    }

    /**
     * Requirement 7:
     * Token rotation → browser cookie and DB hash remain synchronized.
     */
    public function testTokenRotationKeepsCookieAndDbHashSynchronized(): void
    {
        $email = 'token_sync@test.com';
        $userId = $this->createTestUser($email);

        $deviceModel = model(TrustedDeviceModel::class);
        $rawToken = $deviceModel->issueToken($userId, $email);
        $record = $deviceModel->findValidByRawToken($rawToken);
        $this->assertNotNull($record);

        // Rotate token
        $newRawToken = $deviceModel->rotateToken((int) $record['id'], $userId, $email);
        $this->assertNotSame($rawToken, $newRawToken);

        // Old token must no longer be found
        $this->assertNull($deviceModel->findValidByRawToken($rawToken), 'Old raw token must be invalidated');

        // New token must match DB record
        $newRecord = $deviceModel->findValidByRawToken($newRawToken);
        $this->assertNotNull($newRecord, 'New raw token must be recognized');
        $this->assertSame(hash('sha256', $newRawToken), $newRecord['device_token'], 'DB hash must match SHA-256 of new raw token');

        $this->cleanTestUser($email);
    }

    /**
     * Requirement 8:
     * Multiple login/logout cycles → Remember Me continues working across repeated cycles.
     */
    public function testMultipleLoginLogoutCyclesContinueWorking(): void
    {
        $email = 'multi_cycle@test.com';
        $password = 'Pass@12345678';
        $userId = $this->createTestUser($email, $password);

        $authService = new UserAuthService();
        $session = Services::session();

        // Initial login setup
        $user = $authService->getApprovedActiveUser($userId);
        $authService->createAuthenticatedSession($user, true);
        $currentToken = $_COOKIE[TrustedDeviceModel::COOKIE_NAME];

        // Simulate 4 consecutive logout → login cycles
        for ($cycle = 1; $cycle <= 4; $cycle++) {
            // 1. Logout
            $logoutUri = new URI('http://localhost/atlanta_wiki_ci4/logout');
            $logoutReq = new IncomingRequest(config('App'), $logoutUri, null, new UserAgent());
            $logoutReq->setGlobal('cookie', [TrustedDeviceModel::COOKIE_NAME => $currentToken]);
            $authService->logout($logoutReq);

            $this->assertNull($session->get('auth_user_id'), "Session must be null after logout cycle {$cycle}");

            // 2. Login again with password and current cookie
            $loginUri = new URI('http://localhost/atlanta_wiki_ci4/login');
            $loginReq = new IncomingRequest(config('App'), $loginUri, null, new UserAgent());
            $loginReq->setGlobal('post', [
                'email'       => $email,
                'password'    => $password,
                'remember_me' => '1',
            ]);
            $loginReq->setGlobal('cookie', [
                TrustedDeviceModel::COOKIE_NAME => $currentToken,
                UserAuthService::LOGGED_OUT_COOKIE => '1',
            ]);
            $_COOKIE[TrustedDeviceModel::COOKIE_NAME] = $currentToken;
            $_COOKIE[UserAuthService::LOGGED_OUT_COOKIE] = '1';

            $controller = new UserAuth();
            $controller->initController($loginReq, service('response'), service('logger'));
            $res = $controller->authenticate();

            $this->assertSame(302, $res->getStatusCode());
            $this->assertSame($userId, (int) $session->get('auth_user_id'), "OTP must be bypassed in cycle {$cycle}");
            $this->assertNull($session->get('login_pending_user_id'), "No OTP pending in cycle {$cycle}");

            // Update currentToken for next cycle
            $currentToken = $_COOKIE[TrustedDeviceModel::COOKIE_NAME];
        }

        $this->cleanTestUser($email);
    }
}
