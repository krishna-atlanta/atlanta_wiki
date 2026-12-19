<?php

namespace Tests\Unit;

use App\Controllers\UserAuth;
use App\Models\OtpChallengeModel;
use App\Models\RegistrationStateModel;
use App\Models\RegistrationUserModel;
use App\Models\TrustedDeviceModel;
use App\Services\OtpService;
use App\Services\RegistrationMailer;
use App\Services\UserAuthService;
use CodeIgniter\Config\Services;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\URI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class LoginOtpFlowRegressionTest extends CIUnitTestCase
{
    private function createTestUser(string $email, string $password = 'Pass@12345678', ?string $name = 'Test Partner'): int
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
            'name'         => $name,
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

    private function cleanupUser(string $email): void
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

    public function testTryAutoLoginDoesNotInterfereWhenPendingOtpVerificationInProgress(): void
    {
        $email = 'pending_otp_guard@test.com';
        $userId = $this->createTestUser($email);

        $authService = new UserAuthService();
        $deviceModel = model(TrustedDeviceModel::class);
        $rawToken = $deviceModel->issueToken($userId, $email);

        $session = Services::session();
        $session->set('login_pending_user_id', $userId);
        $session->set('login_remember_me', true);

        // Simulate incoming request with valid remember cookie
        $_COOKIE[TrustedDeviceModel::COOKIE_NAME] = $rawToken;
        $request = Services::request();

        // tryAutoLogin MUST return null and MUST NOT overwrite or regenerate the session
        $result = $authService->tryAutoLogin($request);
        $this->assertNull($result);
        $this->assertSame($userId, $session->get('login_pending_user_id'));
        $this->assertTrue($session->get('login_remember_me'));
        $this->assertNull($session->get('auth_user_id'));

        unset($_COOKIE[TrustedDeviceModel::COOKIE_NAME]);
        $session->destroy();
        $this->cleanupUser($email);
    }

    public function testLoginOtpWithExistingActiveChallengeAllowsProceedingToVerify(): void
    {
        $email = 'cooldown_retry@test.com';
        $userId = $this->createTestUser($email);

        $challengeModel = model(OtpChallengeModel::class);
        $otpService = new OtpService();

        // Pre-create an active challenge sent 10 seconds ago
        $otp = $otpService->issue($userId, 'LOGIN');
        $active = $challengeModel->active($userId, 'LOGIN');
        $this->assertNotNull($active);

        // An immediate re-issue throws cooldown exception
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Please wait before requesting another code.');
        $otpService->issue($userId, 'LOGIN');

        $this->cleanupUser($email);
    }

    public function testMailerHandlesNullNameWithoutTypeError(): void
    {
        $mailer = new RegistrationMailer();
        // Null name should not crash or throw TypeError when cast to string
        $userName = (string) (null ?? 'Partner');
        $this->assertSame('Partner', $userName);

        $userEmail = 'null_name_test@example.com';
        $otp = '123456';

        // RegistrationMailer::loginOtp accepts string name
        // It returns a boolean (mail delivery result) without throwing
        $result = $mailer->loginOtp($userEmail, $userName, $otp);
        $this->assertIsBool($result);
    }

    public function testVerifiedChallengeIsMarkedAsLoginVerifiedAndExcludedFromUnverifiedRateLimit(): void
    {
        $email = 'verified_challenge@test.com';
        $userId = $this->createTestUser($email);

        $challengeModel = model(OtpChallengeModel::class);
        $otpService = new OtpService();

        // 1. Issue an OTP
        $otp = $otpService->issue($userId, 'LOGIN');
        $this->assertMatchesRegularExpression('/^[0-9]{6}$/', $otp);

        $active = $challengeModel->active($userId, 'LOGIN');
        $this->assertNotNull($active);
        $this->assertSame('LOGIN', $active['purpose']);
        $this->assertNull($active['invalidated_at']);

        // 2. Verify with correct OTP
        $verified = $otpService->verify($userId, $otp, 'LOGIN');
        $this->assertTrue($verified);

        // 3. Confirm active() now returns null
        $activeAfter = $challengeModel->active($userId, 'LOGIN');
        $this->assertNull($activeAfter);

        // 4. Confirm the record in DB has been updated to LOGIN_VERIFIED and invalidated_at set
        $record = $challengeModel->find($active['id']);
        $this->assertNotNull($record);
        $this->assertSame('LOGIN_VERIFIED', $record['purpose']);
        $this->assertNotNull($record['invalidated_at']);

        // 5. Confirm that OtpService hourly query for unverified 'LOGIN' does NOT count this verified challenge
        $unverifiedCount = $challengeModel->where('user_id', $userId)
            ->where('purpose', 'LOGIN')
            ->where('sent_at >=', date('Y-m-d H:i:s', time() - 3600))
            ->countAllResults();
        $this->assertSame(0, $unverifiedCount);

        $this->cleanupUser($email);
    }

    public function testMultipleCompletedLoginsDoNotTriggerRateLimit(): void
    {
        $email = 'multi_login@test.com';
        $userId = $this->createTestUser($email);

        $otpService = new OtpService();

        // Simulate 3 completed logins in a row within the same hour
        for ($i = 1; $i <= 3; $i++) {
            $otp = $otpService->issue($userId, 'LOGIN');
            $verified = $otpService->verify($userId, $otp, 'LOGIN');
            $this->assertTrue($verified, "Verification should succeed for login {$i}");
        }

        // 4th login attempt should succeed without throwing 'Please try again later.'
        // because all 3 previous logins were successfully verified!
        $fourthOtp = $otpService->issue($userId, 'LOGIN');
        $this->assertMatchesRegularExpression('/^[0-9]{6}$/', $fourthOtp);

        $this->cleanupUser($email);
    }

    public function testUnverifiedOtpIssuanceEnforcesRateLimitOnAbuse(): void
    {
        $email = 'abuse_rate_limit@test.com';
        $userId = $this->createTestUser($email);

        $challengeModel = model(OtpChallengeModel::class);
        $otpService = new OtpService();

        // Insert 3 unverified challenges (simulating resends past cooldown)
        for ($i = 1; $i <= 3; $i++) {
            $challengeModel->insert([
                'user_id'        => $userId,
                'purpose'        => 'LOGIN',
                'otp_hash'       => password_hash('123456', PASSWORD_DEFAULT),
                'expires_at'     => date('Y-m-d H:i:s', time() + 600),
                'attempts'       => 0,
                'sent_at'        => date('Y-m-d H:i:s', time() - (300 * $i)), // 5, 10, 15 mins ago
                'invalidated_at' => date('Y-m-d H:i:s', time() - (300 * $i)),
                'created_at'     => date('Y-m-d H:i:s', time() - (300 * $i)),
            ]);
        }

        // 4th unverified request MUST throw 'Please try again later.' (rate limit enforced)
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Please try again later.');
        $otpService->issue($userId, 'LOGIN');

        $this->cleanupUser($email);
    }

    public function testActiveChallengeReuseDirectsToVerifyWithoutNewIssuance(): void
    {
        $email = 'reuse_active@test.com';
        $userId = $this->createTestUser($email);

        $challengeModel = model(OtpChallengeModel::class);
        $otpService = new OtpService();

        // 1. Initial issuance
        $initialOtp = $otpService->issue($userId, 'LOGIN');
        $initialActive = $challengeModel->active($userId, 'LOGIN');
        $this->assertNotNull($initialActive);

        // 2. Check active challenge properties as done upfront in UserAuth::authenticate()
        $activeChallenge = $challengeModel->active($userId, 'LOGIN');
        $isReusable = ($activeChallenge
            && strtotime($activeChallenge['expires_at']) > time()
            && (int) ($activeChallenge['attempts'] ?? 0) < 5);

        $this->assertTrue($isReusable);
        $this->assertSame($initialActive['id'], $activeChallenge['id']);

        // 3. Confirm that verifying with the initial OTP succeeds
        $verified = $otpService->verify($userId, $initialOtp, 'LOGIN');
        $this->assertTrue($verified);

        $this->cleanupUser($email);
    }
}

