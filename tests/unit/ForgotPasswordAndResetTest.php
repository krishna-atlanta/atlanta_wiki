<?php

namespace Tests\Unit;

use App\Controllers\UserAuth;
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
final class ForgotPasswordAndResetTest extends CIUnitTestCase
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
            'name'         => 'Reset Test Partner',
            'email'        => strtolower(trim($email)),
            'phone'        => '+15551112222',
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

    public function testForgotPasswordGeneratesHashedTokenForValidUser(): void
    {
        $email = 'reset_valid@test.com';
        $userId = $this->createTestUser($email, 'InitialPass@12345');

        $resetModel = model(PasswordResetModel::class);
        $rawToken = $resetModel->issueToken($email);

        $this->assertSame(64, strlen($rawToken), 'Raw token should be 64-char hex string (32 bytes)');

        // Validate hash stored at rest
        $record = $resetModel->where('email', $email)->first();
        $this->assertNotNull($record);
        $this->assertSame(hash('sha256', $rawToken), $record['token'], 'Token must be stored as SHA-256 hash');
        $this->assertNotSame($rawToken, $record['token'], 'Plaintext token must never be stored in database');

        // Expiry check (1 hour)
        $created = strtotime($record['created_at']);
        $expires = strtotime($record['expires_at']);
        $this->assertSame(PasswordResetModel::TOKEN_LIFETIME, $expires - $created, 'Reset token lifetime must be 3600 seconds');

        $this->cleanTestUser($email);
    }

    public function testForgotPasswordAntiEnumerationForUnregisteredEmail(): void
    {
        $email = 'unregistered_nobody_' . bin2hex(random_bytes(4)) . '@test.com';
        $this->cleanTestUser($email);

        $controller = new UserAuth();
        $uri = new URI('http://localhost/atlanta_wiki_ci4/forgot-password');
        $request = new IncomingRequest(config('App'), $uri, 'email=' . urlencode($email), new UserAgent());
        $request->setMethod('POST');
        $request->setGlobal('post', ['email' => $email]);
        $response = new Response(config('App'));

        $controller->initController($request, $response, Services::logger());
        $result = $controller->sendResetLink();

        $this->assertInstanceOf(Response::class, $result);
        $this->assertTrue(session()->has('success'));
        $this->assertStringContainsString('If your email address is registered', session('success'));

        // Verify NO token was created in DB
        $resetRecord = model(PasswordResetModel::class)->where('email', $email)->first();
        $this->assertNull($resetRecord, 'Unregistered email must not generate a reset token');

        $this->cleanTestUser($email);
    }

    public function testForgotPasswordAntiEnumerationForUnapprovedOrInactiveUser(): void
    {
        // 1. Pending approval user
        $emailPending = 'reset_pending@test.com';
        $this->createTestUser($emailPending, 'Pass@12345678', 1, 1, 'PENDING_ADMIN_APPROVAL');

        $controller = new UserAuth();
        $uri = new URI('http://localhost/atlanta_wiki_ci4/forgot-password');
        $request = new IncomingRequest(config('App'), $uri, 'email=' . urlencode($emailPending), new UserAgent());
        $request->setMethod('POST');
        $request->setGlobal('post', ['email' => $emailPending]);
        $response = new Response(config('App'));

        $controller->initController($request, $response, Services::logger());
        $controller->sendResetLink();

        $this->assertTrue(session()->has('success'));
        $this->assertNull(model(PasswordResetModel::class)->where('email', $emailPending)->first(), 'Pending user must not receive reset token');
        $this->cleanTestUser($emailPending);

        // 2. Suspended / inactive user
        $emailInactive = 'reset_inactive@test.com';
        $this->createTestUser($emailInactive, 'Pass@12345678', 1, 0, 'APPROVED');

        $controller = new UserAuth();
        $request = new IncomingRequest(config('App'), $uri, 'email=' . urlencode($emailInactive), new UserAgent());
        $request->setMethod('POST');
        $request->setGlobal('post', ['email' => $emailInactive]);
        $controller->initController($request, $response, Services::logger());
        $controller->sendResetLink();

        $this->assertTrue(session()->has('success'));
        $this->assertNull(model(PasswordResetModel::class)->where('email', $emailInactive)->first(), 'Inactive user must not receive reset token');
        $this->cleanTestUser($emailInactive);
    }

    public function testResetPasswordPageWithValidToken(): void
    {
        $email = 'reset_page_valid@test.com';
        $this->createTestUser($email, 'Pass@12345678');

        $rawToken = model(PasswordResetModel::class)->issueToken($email);

        $controller = new UserAuth();
        $uri = new URI('http://localhost/atlanta_wiki_ci4/reset-password?token=' . urlencode($rawToken));
        $request = new IncomingRequest(config('App'), $uri, null, new UserAgent());
        $request->setMethod('GET');
        $request->setGlobal('get', ['token' => $rawToken]);
        $response = new Response(config('App'));

        $controller->initController($request, $response, Services::logger());
        $output = $controller->resetPassword($rawToken);

        $this->assertIsString($output);
        $this->assertStringContainsString('Reset Password', $output);
        $this->assertStringContainsString($rawToken, $output);
        $this->assertStringContainsString($email, $output);

        $this->cleanTestUser($email);
    }

    public function testResetPasswordWithInvalidOrExpiredTokenFails(): void
    {
        $controller = new UserAuth();
        $response = new Response(config('App'));

        // 1. Invalid random string
        $uri = new URI('http://localhost/atlanta_wiki_ci4/reset-password?token=invalid_nonexistent_token_1234567890');
        $request = new IncomingRequest(config('App'), $uri, null, new UserAgent());
        $request->setMethod('GET');
        $request->setGlobal('get', ['token' => 'invalid_nonexistent_token_1234567890']);
        $controller->initController($request, $response, Services::logger());
        $result = $controller->resetPassword('invalid_nonexistent_token_1234567890');

        $this->assertInstanceOf(Response::class, $result);
        $this->assertTrue(session()->has('error'));
        $this->assertStringContainsString('invalid, expired, or has already been used', session('error'));

        // 2. Expired token
        $email = 'reset_expired@test.com';
        $this->createTestUser($email, 'Pass@12345678');
        $resetModel = model(PasswordResetModel::class);
        $rawToken = bin2hex(random_bytes(32));
        $resetModel->insert([
            'email'      => $email,
            'token'      => hash('sha256', $rawToken),
            'created_at' => date('Y-m-d H:i:s', time() - 7200),
            'expires_at' => date('Y-m-d H:i:s', time() - 3600), // Expired 1 hour ago
        ]);

        $resultExpired = $controller->resetPassword($rawToken);
        $this->assertInstanceOf(Response::class, $resultExpired);
        $this->assertTrue(session()->has('error'));
        $this->assertStringContainsString('invalid, expired, or has already been used', session('error'));

        $this->cleanTestUser($email);
    }

    public function testPasswordResetValidationFailsOnShortOrWeakPassword(): void
    {
        $email = 'reset_weak@test.com';
        $this->createTestUser($email, 'InitialStrongPass@123');
        $rawToken = model(PasswordResetModel::class)->issueToken($email);

        $controller = new UserAuth();
        $uri = new URI('http://localhost/atlanta_wiki_ci4/reset-password');
        $response = new Response(config('App'));

        // Too short (<12 chars)
        $requestShort = new IncomingRequest(config('App'), $uri, null, new UserAgent());
        $requestShort->setMethod('POST');
        $requestShort->setGlobal('post', [
            'token'            => $rawToken,
            'password'         => 'Short1!',
            'confirm_password' => 'Short1!',
        ]);
        $controller->initController($requestShort, $response, Services::logger());
        $resultShort = $controller->updatePassword();

        $this->assertInstanceOf(Response::class, $resultShort);
        $this->assertTrue(session()->has('errors'));

        // Missing number or uppercase
        $requestWeak = new IncomingRequest(config('App'), $uri, null, new UserAgent());
        $requestWeak->setMethod('POST');
        $requestWeak->setGlobal('post', [
            'token'            => $rawToken,
            'password'         => 'alllowercasepasswordhere',
            'confirm_password' => 'alllowercasepasswordhere',
        ]);
        $controller->initController($requestWeak, $response, Services::logger());
        $resultWeak = $controller->updatePassword();

        $this->assertInstanceOf(Response::class, $resultWeak);
        $this->assertTrue(session()->has('errors'));

        $this->cleanTestUser($email);
    }

    public function testPasswordResetValidationFailsOnPasswordMismatch(): void
    {
        $email = 'reset_mismatch@test.com';
        $this->createTestUser($email, 'InitialStrongPass@123');
        $rawToken = model(PasswordResetModel::class)->issueToken($email);

        $controller = new UserAuth();
        $uri = new URI('http://localhost/atlanta_wiki_ci4/reset-password');
        $response = new Response(config('App'));

        $request = new IncomingRequest(config('App'), $uri, null, new UserAgent());
        $request->setMethod('POST');
        $request->setGlobal('post', [
            'token'            => $rawToken,
            'password'         => 'NewStrongPassword@2026',
            'confirm_password' => 'DifferentPassword@2026',
        ]);
        $controller->initController($request, $response, Services::logger());
        $result = $controller->updatePassword();

        $this->assertInstanceOf(Response::class, $result);
        $this->assertTrue(session()->has('errors'));
        $errors = session('errors');
        $this->assertArrayHasKey('confirm_password', $errors);

        $this->cleanTestUser($email);
    }

    public function testSuccessfulPasswordResetConsumesTokenAndRevokesPersistentSessions(): void
    {
        $email = 'reset_success_full@test.com';
        $oldPassword = 'OldInitialPassword@123';
        $newPassword = 'BrandNewStrongPassword@2026';

        $userId = $this->createTestUser($email, $oldPassword);

        // Create an existing Remember Me persistent token for this user
        $deviceModel = model(TrustedDeviceModel::class);
        $oldRememberToken = $deviceModel->issueToken($userId, $email);
        $this->assertNotNull($deviceModel->findValidByRawToken($oldRememberToken), 'Persistent token must exist before reset');

        // Issue password reset token
        $resetModel = model(PasswordResetModel::class);
        $rawToken = $resetModel->issueToken($email);

        // Execute password reset
        $controller = new UserAuth();
        $uri = new URI('http://localhost/atlanta_wiki_ci4/reset-password');
        $response = new Response(config('App'));
        $request = new IncomingRequest(config('App'), $uri, null, new UserAgent());
        $request->setMethod('POST');
        $request->setGlobal('post', [
            'token'            => $rawToken,
            'password'         => $newPassword,
            'confirm_password' => $newPassword,
        ]);
        $controller->initController($request, $response, Services::logger());
        $result = $controller->updatePassword();

        $this->assertInstanceOf(Response::class, $result);
        $this->assertTrue(session()->has('success'));

        // 1. Reset token must be consumed (single-use)
        $this->assertNull($resetModel->findValidByRawToken($rawToken), 'Reset token must be consumed and deleted');

        // 2. Old Remember Me persistent session must be revoked
        $this->assertNull($deviceModel->findValidByRawToken($oldRememberToken), 'All remember tokens must be revoked on password reset');

        // 3. New password must authenticate successfully
        $authService = new UserAuthService();
        $userWithNewPass = $authService->verifyCredentials($email, $newPassword);
        $this->assertNotNull($userWithNewPass, 'Authentication with new password must succeed');
        $this->assertSame($userId, (int) $userWithNewPass['id']);

        // 4. Old password must NO LONGER work
        $userWithOldPass = $authService->verifyCredentials($email, $oldPassword);
        $this->assertNull($userWithOldPass, 'Authentication with old password must fail');

        // 5. Reusing the same reset token must be blocked
        $reuseResult = $controller->updatePassword();
        $this->assertInstanceOf(Response::class, $reuseResult);
        $errorMessage = session('error') ?? session()->getFlashdata('error');
        $this->assertNotNull($errorMessage, 'Reusing a token must produce an error flash message');
        $this->assertStringContainsString('invalid, expired, or has already been used', $errorMessage);

        $this->cleanTestUser($email);
    }
}
