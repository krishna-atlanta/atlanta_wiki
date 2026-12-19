<?php

namespace Tests\Unit;

use App\Controllers\UserAuth;
use App\Models\OtpChallengeModel;
use App\Models\RegistrationStateModel;
use App\Models\RegistrationUserModel;
use App\Models\TrustedDeviceModel;
use App\Services\UserAuthService;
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
final class LocalOtpBypassTest extends CIUnitTestCase
{
    private string $originalLocalBypass = '';
    private string $originalEnv = '';

    protected function setUp(): void
    {
        parent::setUp();
        Services::resetSingle('response');
        session()->destroy();

        $this->originalLocalBypass = (string) (getenv('LOCAL_OTP_BYPASS') ?: '');
        $this->originalEnv = (string) (getenv('CI_ENVIRONMENT') ?: '');
    }

    protected function tearDown(): void
    {
        // Restore environment variables
        if ($this->originalLocalBypass !== '') {
            putenv("LOCAL_OTP_BYPASS={$this->originalLocalBypass}");
            $_ENV['LOCAL_OTP_BYPASS'] = $this->originalLocalBypass;
        } else {
            putenv('LOCAL_OTP_BYPASS');
            unset($_ENV['LOCAL_OTP_BYPASS'], $_ENV['auth.localOtpBypass']);
        }

        if ($this->originalEnv !== '') {
            putenv("CI_ENVIRONMENT={$this->originalEnv}");
            $_ENV['CI_ENVIRONMENT'] = $this->originalEnv;
        } else {
            putenv('CI_ENVIRONMENT');
            unset($_ENV['CI_ENVIRONMENT']);
        }

        session()->destroy();
        Services::resetSingle('response');
        parent::tearDown();
    }

    private function createRequest(string $url = 'http://localhost/atlanta_wiki_ci4/login', string $method = 'GET', array $post = []): IncomingRequest
    {
        $uri = new URI($url);
        $request = new IncomingRequest(config('App'), $uri, null, new UserAgent());
        $request->setMethod($method);
        if ($method === 'POST') {
            $request->setGlobal('post', $post);
        }
        return $request;
    }

    private function createTestUser(string $email, string $password): int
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
            'is_verified'  => 1,
            'status'       => 1,
            'created_at'   => date('Y-m-d H:i:s'),
            'otp_expiry'   => null,
            'otp_attempts' => 0,
        ], true);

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
            model(OtpChallengeModel::class)->where('user_id', $user['id'])->delete();
            model(RegistrationStateModel::class)->where('user_id', $user['id'])->delete();
            $userModel->delete($user['id']);
        }
    }

    public function testBypassDisabledByDefault(): void
    {
        putenv('LOCAL_OTP_BYPASS');
        putenv('auth.localOtpBypass');
        unset($_ENV['LOCAL_OTP_BYPASS'], $_ENV['auth.localOtpBypass'], $_SERVER['LOCAL_OTP_BYPASS'], $_SERVER['auth.localOtpBypass']);

        $service = new UserAuthService();
        $request = $this->createRequest('http://localhost/atlanta_wiki_ci4/login');

        $this->assertFalse(
            $service->isLocalOtpBypassActive($request, 'development'),
            'Bypass must be strictly disabled by default when flag is not set'
        );
    }

    public function testBypassActiveOnlyWhenDevelopmentLocalhostAndExplicitFlag(): void
    {
        putenv('LOCAL_OTP_BYPASS=true');
        $_ENV['LOCAL_OTP_BYPASS'] = 'true';

        $service = new UserAuthService();

        // 1. localhost in development -> TRUE
        $localhostReq = $this->createRequest('http://localhost/atlanta_wiki_ci4/login');
        $this->assertTrue(
            $service->isLocalOtpBypassActive($localhostReq, 'development'),
            'Bypass must be active on localhost in development when flag is true'
        );

        // 2. 127.0.0.1 in development -> TRUE
        $ipReq = $this->createRequest('http://127.0.0.1/atlanta_wiki_ci4/login');
        $this->assertTrue(
            $service->isLocalOtpBypassActive($ipReq, 'development'),
            'Bypass must be active on 127.0.0.1 in development when flag is true'
        );
    }

    public function testProductionCannotBypassOtpEvenIfFlagEnabled(): void
    {
        putenv('LOCAL_OTP_BYPASS=true');
        $_ENV['LOCAL_OTP_BYPASS'] = 'true';

        $service = new UserAuthService();
        $request = $this->createRequest('http://localhost/atlanta_wiki_ci4/login');

        // Production environment MUST return false
        $this->assertFalse(
            $service->isLocalOtpBypassActive($request, 'production'),
            'Production environment must NEVER bypass OTP even if flag is enabled'
        );

        // Staging environment MUST return false
        $this->assertFalse(
            $service->isLocalOtpBypassActive($request, 'staging'),
            'Staging environment must NEVER bypass OTP even if flag is enabled'
        );
    }

    public function testNonLocalhostRequestsCannotBypassOtp(): void
    {
        putenv('LOCAL_OTP_BYPASS=true');
        $_ENV['LOCAL_OTP_BYPASS'] = 'true';

        $service = new UserAuthService();

        // Remote domain
        $remoteDomainReq = $this->createRequest('https://wiki.atlantasys.com/login');
        $this->assertFalse(
            $service->isLocalOtpBypassActive($remoteDomainReq, 'development'),
            'Remote domain must never bypass OTP even if flag is true'
        );

        // LAN IP
        $lanIpReq = $this->createRequest('http://192.168.1.100/atlanta_wiki_ci4/login');
        $this->assertFalse(
            $service->isLocalOtpBypassActive($lanIpReq, 'development'),
            'LAN IP must never bypass OTP even if flag is true'
        );
    }

    public function testMissingOrFalseFlagDoesNotBypassOtp(): void
    {
        $service = new UserAuthService();
        $request = $this->createRequest('http://localhost/atlanta_wiki_ci4/login');

        putenv('LOCAL_OTP_BYPASS=false');
        putenv('auth.localOtpBypass=false');
        $_ENV['LOCAL_OTP_BYPASS'] = 'false';
        $_ENV['auth.localOtpBypass'] = 'false';
        $_SERVER['LOCAL_OTP_BYPASS'] = 'false';
        $_SERVER['auth.localOtpBypass'] = 'false';

        $this->assertFalse(
            $service->isLocalOtpBypassActive($request, 'development'),
            'Flag=false must not bypass OTP'
        );
    }

    public function testAuthenticateFlowLogsInDirectlyWhenBypassActive(): void
    {
        putenv('LOCAL_OTP_BYPASS=true');
        $_ENV['LOCAL_OTP_BYPASS'] = 'true';
        putenv('CI_ENVIRONMENT=development');
        $_ENV['CI_ENVIRONMENT'] = 'development';

        $email = 'bypass_flow_partner@test.com';
        $password = 'SecretPass@123';
        $userId = $this->createTestUser($email, $password);

        try {
            $request = $this->createRequest('http://localhost/atlanta_wiki_ci4/login', 'POST', [
                'email'    => $email,
                'password' => $password,
            ]);

            $controller = new UserAuth();
            $controller->initController($request, new Response(config('App')), Services::logger());

            $response = $controller->authenticate();

            $this->assertInstanceOf(RedirectResponse::class, $response);
            $this->assertSame(site_url('/'), $response->getHeaderLine('Location'));
            $this->assertSame($userId, (int) session('auth_user_id'));
            $this->assertSame($email, session('auth_user_email'));
            $this->assertTrue(session('auth_user_authenticated'));
            $this->assertNull(session('login_pending_user_id'));

            // Verify NO unverified challenge was created for login
            $challengeCount = model(OtpChallengeModel::class)
                ->where('user_id', $userId)
                ->where('purpose', 'LOGIN')
                ->where('invalidated_at', null)
                ->countAllResults();
            $this->assertSame(0, $challengeCount, 'No active OTP challenge should be issued when bypassed');

        } finally {
            $this->cleanTestUser($email);
        }
    }

    public function testInvalidCredentialsNeverBypassAuthentication(): void
    {
        putenv('LOCAL_OTP_BYPASS=true');
        $_ENV['LOCAL_OTP_BYPASS'] = 'true';
        putenv('CI_ENVIRONMENT=development');
        $_ENV['CI_ENVIRONMENT'] = 'development';

        $email = 'bypass_invalid_cred@test.com';
        $password = 'RealPassword@123';
        $this->createTestUser($email, $password);

        try {
            $request = $this->createRequest('http://localhost/atlanta_wiki_ci4/login', 'POST', [
                'email'    => $email,
                'password' => 'WrongPassword@999',
            ]);

            $controller = new UserAuth();
            $controller->initController($request, new Response(config('App')), Services::logger());

            $response = $controller->authenticate();

            $this->assertInstanceOf(RedirectResponse::class, $response);
            $this->assertSame(site_url('login'), $response->getHeaderLine('Location'));
            $this->assertNull(session('auth_user_id'));
            $this->assertFalse((bool) session('auth_user_authenticated'));
            $this->assertSame('Invalid email or password.', session('error'));

        } finally {
            $this->cleanTestUser($email);
        }
    }
}
