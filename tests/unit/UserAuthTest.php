<?php

namespace Tests\Unit;

use App\Filters\AdminAuthFilter;
use App\Filters\UserAuthFilter;
use App\Models\OtpChallengeModel;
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
 * @internal
 */
final class UserAuthTest extends CIUnitTestCase
{
    private function createTestUser(string $email, string $password, int $isVerified = 1, int $status = 1, string $state = 'APPROVED'): int
    {
        $userModel = model(RegistrationUserModel::class);
        $existing = $userModel->byEmail($email);
        if ($existing) {
            model(TrustedDeviceModel::class)->where('email', $email)->delete();
            model(OtpChallengeModel::class)->where('user_id', $existing['id'])->delete();
            model(RegistrationStateModel::class)->where('user_id', $existing['id'])->delete();
            $userModel->delete($existing['id']);
        }

        $userId = (int) $userModel->insert([
            'name'         => 'Test Partner',
            'email'        => strtolower(trim($email)),
            'phone'        => '+15559876543',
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
            model(TrustedDeviceModel::class)->where('email', $email)->delete();
            model(OtpChallengeModel::class)->where('user_id', $user['id'])->delete();
            model(RegistrationStateModel::class)->where('user_id', $user['id'])->delete();
            $userModel->delete($user['id']);
        }
    }

    public function testApprovedUserCredentialVerificationSuccess(): void
    {
        $email = 'valid_approved_user@test.com';
        $password = 'PartnerPass@12345';
        $userId = $this->createTestUser($email, $password, 1, 1, 'APPROVED');

        $authService = new UserAuthService();
        $user = $authService->verifyCredentials($email, $password);

        $this->assertNotNull($user);
        $this->assertSame($userId, (int) $user['id']);
        $this->assertSame($email, $user['email']);

        $this->cleanTestUser($email);
    }

    public function testWrongPasswordFailsGeneric(): void
    {
        $email = 'wrong_pass_user@test.com';
        $password = 'CorrectPass@123';
        $this->createTestUser($email, $password, 1, 1, 'APPROVED');

        $authService = new UserAuthService();
        $user = $authService->verifyCredentials($email, 'IncorrectPassword@999');

        $this->assertNull($user, 'Wrong password must return null (generic error)');

        $this->cleanTestUser($email);
    }

    public function testNonexistentEmailReturnsNull(): void
    {
        $authService = new UserAuthService();
        $user = $authService->verifyCredentials('nonexistent_user_9999@test.com', 'SomePassword@123');

        $this->assertNull($user, 'Nonexistent email must return null');
    }

    public function testUnverifiedUserCannotLogin(): void
    {
        $email = 'unverified_login_user@test.com';
        $password = 'SecretPass@12345';
        $this->createTestUser($email, $password, 0, 1, 'APPROVED'); // is_verified = 0

        $authService = new UserAuthService();
        $user = $authService->verifyCredentials($email, $password);

        $this->assertNull($user, 'Unverified user must not be authenticated');

        $this->cleanTestUser($email);
    }

    public function testPendingApprovalUserCannotLogin(): void
    {
        $email = 'pending_login_user@test.com';
        $password = 'SecretPass@12345';
        $this->createTestUser($email, $password, 1, 1, 'PENDING_ADMIN_APPROVAL');

        $authService = new UserAuthService();
        $user = $authService->verifyCredentials($email, $password);

        $this->assertNull($user, 'User with PENDING_ADMIN_APPROVAL must not be authenticated');

        $state = $authService->getAccountStateWithValidPassword($email, $password);
        $this->assertSame('PENDING_APPROVAL', $state, 'Pending user must return PENDING_APPROVAL state');

        $wrongPassState = $authService->getAccountStateWithValidPassword($email, 'WrongPass999!');
        $this->assertNull($wrongPassState, 'Wrong password must return null (anti-enumeration)');

        $this->cleanTestUser($email);
    }

    public function testUnverifiedAccountStateDetection(): void
    {
        $email = 'unverified_state_user@test.com';
        $password = 'SecretPass@12345';
        $this->createTestUser($email, $password, 0, 1, 'EMAIL_VERIFICATION_PENDING');

        $authService = new UserAuthService();
        $this->assertNull($authService->verifyCredentials($email, $password));
        $this->assertSame('UNVERIFIED', $authService->getAccountStateWithValidPassword($email, $password));
        $this->assertNull($authService->getAccountStateWithValidPassword($email, 'WrongPass999!'));

        $this->cleanTestUser($email);
    }

    public function testRejectedUserCannotLogin(): void
    {
        $email = 'rejected_login_user@test.com';
        $password = 'SecretPass@12345';
        $this->createTestUser($email, $password, 1, 1, 'REJECTED');

        $authService = new UserAuthService();
        $user = $authService->verifyCredentials($email, $password);

        $this->assertNull($user, 'Rejected user must not be authenticated');

        $this->cleanTestUser($email);
    }

    public function testInactiveUserCannotLogin(): void
    {
        $email = 'inactive_login_user@test.com';
        $password = 'SecretPass@12345';
        $this->createTestUser($email, $password, 1, 0, 'APPROVED'); // status = 0

        $authService = new UserAuthService();
        $user = $authService->verifyCredentials($email, $password);

        $this->assertNull($user, 'Inactive user (status=0) must not be authenticated');

        $this->cleanTestUser($email);
    }

    public function testLoginOtpGenerationAndHashingAtRest(): void
    {
        $email = 'otp_gen_test@test.com';
        $userId = $this->createTestUser($email, 'Pass@12345678');

        $otpService = new OtpService();
        $rawOtp = $otpService->issue($userId, 'LOGIN');

        $this->assertMatchesRegularExpression('/^[0-9]{6}$/', $rawOtp, 'OTP must be a 6-digit numeric string');

        // Check stored challenge in DB
        $challenge = model(OtpChallengeModel::class)->active($userId, 'LOGIN');
        $this->assertNotNull($challenge);
        $this->assertSame('LOGIN', $challenge['purpose']);
        $this->assertNotSame($rawOtp, $challenge['otp_hash'], 'Plaintext OTP must not be stored in the database');
        $this->assertTrue(password_verify($rawOtp, $challenge['otp_hash']));

        // Challenge expiry must be 10 minutes in the future
        $expiryDelta = strtotime($challenge['expires_at']) - strtotime($challenge['sent_at']);
        $this->assertSame(600, $expiryDelta, 'OTP must expire in 600 seconds (10 minutes)');

        $this->cleanTestUser($email);
    }

    public function testLoginOtpIsolationFromRegistrationOtp(): void
    {
        $email = 'otp_isolation_test@test.com';
        $userId = $this->createTestUser($email, 'Pass@12345678');

        $otpService = new OtpService();

        // Issue EMAIL_VERIFICATION OTP
        $regOtp = $otpService->issue($userId, 'EMAIL_VERIFICATION');

        // Verify that LOGIN challenge lookup returns null
        $loginChallenge = model(OtpChallengeModel::class)->active($userId, 'LOGIN');
        $this->assertNull($loginChallenge, 'Registration OTP must not be returned for LOGIN purpose');

        // Attempting to verify registration OTP as LOGIN must fail
        $verifiedAsLogin = $otpService->verify($userId, $regOtp, 'LOGIN');
        $this->assertFalse($verifiedAsLogin, 'EMAIL_VERIFICATION OTP must not verify a LOGIN challenge');

        // Issue LOGIN OTP
        $loginOtp = $otpService->issue($userId, 'LOGIN');

        // Verifying with correct LOGIN OTP for LOGIN purpose succeeds
        $verified = $otpService->verify($userId, $loginOtp, 'LOGIN');
        $this->assertTrue($verified, 'Valid LOGIN OTP must verify for LOGIN purpose');

        $this->cleanTestUser($email);
    }

    public function testLoginOtpSingleUseInvalidation(): void
    {
        $email = 'otp_single_use@test.com';
        $userId = $this->createTestUser($email, 'Pass@12345678');

        $otpService = new OtpService();
        $otp = $otpService->issue($userId, 'LOGIN');

        // First verification succeeds
        $firstVerify = $otpService->verify($userId, $otp, 'LOGIN');
        $this->assertTrue($firstVerify);

        // Second verification with same OTP must fail
        $secondVerify = $otpService->verify($userId, $otp, 'LOGIN');
        $this->assertFalse($secondVerify, 'OTP must be single-use and fail on second attempt');

        $this->cleanTestUser($email);
    }

    public function testLoginOtpAttemptThresholdBlocksAfterFiveAttempts(): void
    {
        $email = 'otp_attempts_test@test.com';
        $userId = $this->createTestUser($email, 'Pass@12345678');

        $otpService = new OtpService();
        $otp = $otpService->issue($userId, 'LOGIN');

        // 5 wrong attempts
        for ($i = 0; $i < 5; $i++) {
            $result = $otpService->verify($userId, '000000', 'LOGIN');
            $this->assertFalse($result);
        }

        // Even with correct OTP, it must now be blocked
        $blocked = $otpService->verify($userId, $otp, 'LOGIN');
        $this->assertFalse($blocked, 'OTP must be blocked after 5 failed attempts');

        $this->cleanTestUser($email);
    }

    public function testLoginOtpResendCooldown(): void
    {
        $email = 'otp_cooldown_test@test.com';
        $userId = $this->createTestUser($email, 'Pass@12345678');

        $otpService = new OtpService();
        $otpService->issue($userId, 'LOGIN');

        // Immediate second issue must throw RuntimeException
        try {
            $this->expectException(\RuntimeException::class);
            $this->expectExceptionMessage('Please wait before requesting another code.');
            $otpService->issue($userId, 'LOGIN');
        } finally {
            $this->cleanTestUser($email);
        }
    }

    public function testRememberMeTokenGenerationAndHashing(): void
    {
        $email = 'remember_token_test@test.com';
        $userId = $this->createTestUser($email, 'Pass@12345678');

        $deviceModel = model(TrustedDeviceModel::class);
        $rawToken = $deviceModel->issueToken($userId, $email);

        $this->assertSame(64, strlen($rawToken), 'Raw token must be a 64-char hex string (32 random bytes)');

        // Look up by raw token
        $record = $deviceModel->findValidByRawToken($rawToken);
        $this->assertNotNull($record);
        $this->assertSame($userId, (int) $record['user_id']);
        $this->assertNotSame($rawToken, $record['device_token'], 'Raw token must never be stored in plaintext');
        $this->assertSame(hash('sha256', $rawToken), $record['device_token']);

        // Check 90 days expiry
        $created = strtotime($record['created_at']);
        $expires = strtotime($record['expires_at']);
        $lifetime = $expires - $created;
        $this->assertSame(TrustedDeviceModel::TOKEN_LIFETIME, $lifetime, 'Token expiry must be exactly 90 days (7,776,000 seconds)');

        $this->cleanTestUser($email);
    }

    public function testRememberMeTokenRotationOnAutoLogin(): void
    {
        $email = 'remember_rotation_test@test.com';
        $userId = $this->createTestUser($email, 'Pass@12345678');

        $deviceModel = model(TrustedDeviceModel::class);
        $oldRawToken = $deviceModel->issueToken($userId, $email);
        $record = $deviceModel->findValidByRawToken($oldRawToken);

        // Rotate token
        $newRawToken = $deviceModel->rotateToken((int) $record['id'], $userId, $email);

        $this->assertNotSame($oldRawToken, $newRawToken, 'Rotated token must be different from old token');

        // Old token must no longer be valid
        $oldLookup = $deviceModel->findValidByRawToken($oldRawToken);
        $this->assertNull($oldLookup, 'Old token must be invalidated after rotation');

        // New token must be valid
        $newLookup = $deviceModel->findValidByRawToken($newRawToken);
        $this->assertNotNull($newLookup, 'New token must be valid');
        $this->assertSame($userId, (int) $newLookup['user_id']);

        $this->cleanTestUser($email);
    }

    public function testRememberMeTokenRevocationOnLogout(): void
    {
        $email = 'remember_revoke_test@test.com';
        $userId = $this->createTestUser($email, 'Pass@12345678');

        $deviceModel = model(TrustedDeviceModel::class);
        $rawToken = $deviceModel->issueToken($userId, $email);

        $this->assertNotNull($deviceModel->findValidByRawToken($rawToken));

        // Revoke token
        $deviceModel->revokeByRawToken($rawToken);

        $this->assertNull($deviceModel->findValidByRawToken($rawToken), 'Revoked token must not be found');

        $this->cleanTestUser($email);
    }

    public function testUserAuthFilterBlocksUnauthenticatedRequest(): void
    {
        $session = Services::session();
        $session->remove(['auth_user_id', 'auth_user_authenticated']);

        $filter = new UserAuthFilter();
        $request = Services::incomingrequest();

        $response = $filter->before($request);

        $this->assertInstanceOf(Response::class, $response);
        $this->assertTrue($response->hasHeader('Location'));
        $this->assertStringContainsString('login', $response->getHeaderLine('Location'));
    }

    public function testUserAuthFilterAllowsApprovedActiveUser(): void
    {
        $email = 'filter_allowed_user@test.com';
        $userId = $this->createTestUser($email, 'Pass@12345678', 1, 1, 'APPROVED');

        $session = Services::session();
        $session->set([
            'auth_user_id'            => $userId,
            'auth_user_email'         => $email,
            'auth_user_name'          => 'Filter Allowed User',
            'auth_user_authenticated' => true,
        ]);

        $filter = new UserAuthFilter();
        $request = Services::incomingrequest();

        $response = $filter->before($request);
        $this->assertNull($response, 'Approved active user with valid session must pass through');

        $session->destroy();
        $this->cleanTestUser($email);
    }

    public function testUserAuthFilterBlocksDeactivatedUserEvenWithSession(): void
    {
        $email = 'filter_deactivated_user@test.com';
        $userId = $this->createTestUser($email, 'Pass@12345678', 1, 0, 'APPROVED'); // Deactivated: status = 0

        $session = Services::session();
        $session->set([
            'auth_user_id'            => $userId,
            'auth_user_email'         => $email,
            'auth_user_name'          => 'Deactivated User',
            'auth_user_authenticated' => true,
        ]);

        $filter = new UserAuthFilter();
        $request = Services::incomingrequest();

        $response = $filter->before($request);
        $this->assertInstanceOf(Response::class, $response, 'Deactivated user must be blocked despite having session');
        $this->assertStringContainsString('login', $response->getHeaderLine('Location'));

        $this->cleanTestUser($email);
    }

    public function testUserAndAdminSessionSeparation(): void
    {
        $session = Services::session();
        $session->destroy();

        // 1. User session does NOT grant Admin access
        $session->set([
            'auth_user_id'            => 10,
            'auth_user_email'         => 'user@example.com',
            'auth_user_name'          => 'Normal User',
            'auth_user_authenticated' => true,
        ]);

        $adminFilter = new AdminAuthFilter();
        $request = Services::incomingrequest();
        $adminResponse = $adminFilter->before($request);

        $this->assertInstanceOf(Response::class, $adminResponse, 'User session must not grant admin access');
        $this->assertStringContainsString('admin/login', $adminResponse->getHeaderLine('Location'));

        // 2. Admin session does NOT grant User access
        $session->destroy();
        $_SESSION = [];
        $session->set([
            'portal_admin_id'   => 1,
            'portal_admin_role' => 'admin',
        ]);

        $userFilter = new UserAuthFilter();
        $userResponse = $userFilter->before($request);

        $this->assertInstanceOf(Response::class, $userResponse, 'Admin session must not grant user access');
        $this->assertStringContainsString('login', $userResponse->getHeaderLine('Location'));

        $session->destroy();
    }

    public function testLoginOtpHourlyLimitEnforced(): void
    {
        $email = 'otp_limit_test@test.com';
        $userId = $this->createTestUser($email, 'Pass@12345678');

        $challengeModel = model(OtpChallengeModel::class);
        // Insert 3 challenges in the past hour
        for ($i = 0; $i < 3; $i++) {
            $challengeModel->insert([
                'user_id'        => $userId,
                'purpose'        => 'LOGIN',
                'otp_hash'       => password_hash('123456', PASSWORD_DEFAULT),
                'expires_at'     => date('Y-m-d H:i:s', time() + 600),
                'attempts'       => 0,
                'sent_at'        => date('Y-m-d H:i:s', time() - (100 * ($i + 1))),
                'invalidated_at' => date('Y-m-d H:i:s'),
                'created_at'     => date('Y-m-d H:i:s'),
            ]);
        }

        $otpService = new OtpService();
        try {
            $this->expectException(\RuntimeException::class);
            $this->expectExceptionMessage('Please try again later.');
            $otpService->issue($userId, 'LOGIN');
        } finally {
            $this->cleanTestUser($email);
        }
    }

    public function testRememberMeExpiredTokenReturnsNull(): void
    {
        $email = 'expired_remember@test.com';
        $userId = $this->createTestUser($email, 'Pass@12345678');

        $deviceModel = model(TrustedDeviceModel::class);
        $rawToken = bin2hex(random_bytes(32));
        $hash = hash('sha256', $rawToken);

        // Insert expired record
        $deviceModel->insert([
            'user_id'      => $userId,
            'email'        => $email,
            'device_token' => $hash,
            'created_at'   => date('Y-m-d H:i:s', time() - 86400 * 95),
            'expires_at'   => date('Y-m-d H:i:s', time() - 86400 * 5), // Expired 5 days ago
        ]);

        $record = $deviceModel->findValidByRawToken($rawToken);
        $this->assertNull($record, 'Expired device token must not be found');

        $this->cleanTestUser($email);
    }

    public function testRememberMeInvalidTokenReturnsNull(): void
    {
        $deviceModel = model(TrustedDeviceModel::class);
        $record = $deviceModel->findValidByRawToken('invalid_nonexistent_token_string_1234567890');
        $this->assertNull($record, 'Invalid token must return null');

        // Short token
        $short = $deviceModel->findValidByRawToken('short');
        $this->assertNull($short, 'Short token must return null');
    }

    public function testUserAuthServiceCreateAuthenticatedSessionSetsNamespace(): void
    {
        $session = Services::session();
        $session->destroy();

        $user = [
            'id'    => 42,
            'name'  => 'Test Engineer',
            'email' => 'engineer@test.com',
        ];

        $authService = new UserAuthService();
        $authService->createAuthenticatedSession($user, false);

        $this->assertSame(42, $session->get('auth_user_id'));
        $this->assertSame('engineer@test.com', $session->get('auth_user_email'));
        $this->assertSame('Test Engineer', $session->get('auth_user_name'));
        $this->assertTrue($session->get('auth_user_authenticated'));

        // Admin namespace must not be affected
        $this->assertNull($session->get('portal_admin_id'));
        $this->assertNull($session->get('portal_admin_role'));

        $authService->clearUserSession();
        $this->assertNull($session->get('auth_user_id'));
        $this->assertNull($session->get('auth_user_authenticated'));
    }

    public function testLoginViewsDirectAndAjaxFragments(): void
    {
        // Login view: direct full layout vs AJAX fragment
        $directLogin = view('auth/login', ['pageTitle' => 'Partner Sign In', 'isAjax' => false]);
        $this->assertStringContainsString('<!doctype html>', $directLogin);
        $this->assertStringContainsString('Remember this device for 90 days', $directLogin);

        $ajaxLogin = view('auth/login', ['pageTitle' => 'Partner Sign In', 'isAjax' => true]);
        $this->assertStringNotContainsString('<!doctype html>', $ajaxLogin);
        $this->assertStringContainsString('data-portal-fragment', $ajaxLogin);

        // Login verify view: direct full layout vs AJAX fragment
        $directVerify = view('auth/login_verify', ['pageTitle' => 'Sign In Verification', 'isAjax' => false]);
        $this->assertStringContainsString('<!doctype html>', $directVerify);
        $this->assertStringContainsString('6-Digit Sign-In Code', $directVerify);

        $ajaxVerify = view('auth/login_verify', ['pageTitle' => 'Sign In Verification', 'isAjax' => true]);
        $this->assertStringNotContainsString('<!doctype html>', $ajaxVerify);
        $this->assertStringContainsString('data-portal-fragment', $ajaxVerify);
    }
}
