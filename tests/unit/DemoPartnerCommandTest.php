<?php

namespace Tests\Unit;

use App\Commands\DemoCreatePartner;
use App\Controllers\UserAuth;
use App\Models\OtpChallengeModel;
use App\Models\RegistrationStateModel;
use App\Models\RegistrationUserModel;
use App\Models\TrustedDeviceModel;
use App\Services\UserAuthService;
use CodeIgniter\Config\Services;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\URI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class DemoPartnerCommandTest extends CIUnitTestCase
{
    private string $originalLocalBypass = '';
    private string $originalDemoAccount = '';
    private string $originalEnv = '';
    private array $createdEmails = [];

    protected function setUp(): void
    {
        parent::setUp();
        Services::resetSingle('response');
        session()->destroy();

        $this->originalLocalBypass = (string) (getenv('LOCAL_OTP_BYPASS') ?: '');
        $this->originalDemoAccount = (string) (getenv('LOCAL_DEMO_ACCOUNT') ?: '');
        $this->originalEnv = (string) (getenv('CI_ENVIRONMENT') ?: '');
        $this->createdEmails = [];
    }

    protected function tearDown(): void
    {
        // Clean up any test users created during test cases
        foreach ($this->createdEmails as $email) {
            $this->cleanTestUser($email);
        }
        $this->createdEmails = [];

        // Restore environment variables
        if ($this->originalLocalBypass !== '') {
            putenv("LOCAL_OTP_BYPASS={$this->originalLocalBypass}");
            $_ENV['LOCAL_OTP_BYPASS'] = $this->originalLocalBypass;
        } else {
            putenv('LOCAL_OTP_BYPASS');
            unset($_ENV['LOCAL_OTP_BYPASS'], $_ENV['auth.localOtpBypass']);
        }

        if ($this->originalDemoAccount !== '') {
            putenv("LOCAL_DEMO_ACCOUNT={$this->originalDemoAccount}");
            $_ENV['LOCAL_DEMO_ACCOUNT'] = $this->originalDemoAccount;
        } else {
            putenv('LOCAL_DEMO_ACCOUNT');
            unset($_ENV['LOCAL_DEMO_ACCOUNT']);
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

    private function runCommandSilently(DemoCreatePartner $command, array $params): int
    {
        ob_start();
        try {
            return (int) $command->run($params);
        } finally {
            ob_end_clean();
        }
    }

    public function testRefusesToRunInNonDevelopmentEnvironment(): void
    {
        putenv('CI_ENVIRONMENT=production');
        $_ENV['CI_ENVIRONMENT'] = 'production';
        putenv('LOCAL_DEMO_ACCOUNT=true');
        $_ENV['LOCAL_DEMO_ACCOUNT'] = 'true';

        $command = new DemoCreatePartner(Services::logger(), Services::commands());
        $exitCode = $this->runCommandSilently($command, [
            'name'     => 'Test Demo',
            'email'    => 'test_prod_env@demo.test',
            'password' => 'SecurePass123!',
        ]);

        $this->assertSame(1, $exitCode, 'Command must return EXIT_ERROR when CI_ENVIRONMENT is not development');

        $user = model(RegistrationUserModel::class)->byEmail('test_prod_env@demo.test');
        $this->assertNull($user, 'No user record should be created when environment check fails');
    }

    public function testRefusesToRunWhenLocalDemoAccountFlagIsDisabled(): void
    {
        putenv('CI_ENVIRONMENT=development');
        $_ENV['CI_ENVIRONMENT'] = 'development';
        putenv('LOCAL_DEMO_ACCOUNT=false');
        $_ENV['LOCAL_DEMO_ACCOUNT'] = 'false';

        $command = new DemoCreatePartner(Services::logger(), Services::commands());
        $exitCode = $this->runCommandSilently($command, [
            'name'     => 'Test Demo',
            'email'    => 'test_flag_disabled@demo.test',
            'password' => 'SecurePass123!',
        ]);

        $this->assertSame(1, $exitCode, 'Command must return EXIT_ERROR when LOCAL_DEMO_ACCOUNT is false');

        $user = model(RegistrationUserModel::class)->byEmail('test_flag_disabled@demo.test');
        $this->assertNull($user, 'No user record should be created when LOCAL_DEMO_ACCOUNT is false');
    }

    public function testRefusesDuplicateEmailAndProtectsExistingAccount(): void
    {
        putenv('CI_ENVIRONMENT=development');
        $_ENV['CI_ENVIRONMENT'] = 'development';
        putenv('LOCAL_DEMO_ACCOUNT=true');
        $_ENV['LOCAL_DEMO_ACCOUNT'] = 'true';

        // Pre-create an account
        $testEmail = 'existing_partner@demo.test';
        $this->createdEmails[] = $testEmail;

        $userModel = model(RegistrationUserModel::class);
        $originalUserId = (int) $userModel->insert([
            'name'         => 'Original Partner',
            'email'        => $testEmail,
            'phone'        => '+15551112222',
            'password'     => password_hash('OriginalPassword123!', PASSWORD_DEFAULT),
            'otp'          => '',
            'is_verified'  => 1,
            'status'       => 1,
            'created_at'   => date('Y-m-d H:i:s'),
            'otp_expiry'   => null,
            'otp_attempts' => 0,
        ], true);

        model(RegistrationStateModel::class)->insert([
            'user_id'    => $originalUserId,
            'state'      => 'APPROVED',
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        $originalUser = $userModel->find($originalUserId);

        // Attempt to create a demo user with the identical email
        $command = new DemoCreatePartner(Services::logger(), Services::commands());
        $exitCode = $this->runCommandSilently($command, [
            'name'     => 'Imposter Demo Partner',
            'email'    => $testEmail,
            'password' => 'NewOverwritingPassword123!',
        ]);

        $this->assertSame(1, $exitCode, 'Command must refuse creation when email already exists');

        // Verify the original account was not overwritten or modified
        $currentUser = $userModel->find($originalUserId);
        $this->assertSame('Original Partner', $currentUser['name']);
        $this->assertSame($originalUser['password'], $currentUser['password']);
        $this->assertTrue(password_verify('OriginalPassword123!', $currentUser['password']));
        $this->assertFalse(password_verify('NewOverwritingPassword123!', $currentUser['password']));
    }

    public function testCreatesWorkingDemoPartnerAccountAndAuthenticatesSuccessfully(): void
    {
        putenv('CI_ENVIRONMENT=development');
        $_ENV['CI_ENVIRONMENT'] = 'development';
        putenv('LOCAL_DEMO_ACCOUNT=true');
        $_ENV['LOCAL_DEMO_ACCOUNT'] = 'true';
        putenv('LOCAL_OTP_BYPASS=true');
        $_ENV['LOCAL_OTP_BYPASS'] = 'true';

        $demoEmail = 'created_demo_partner@demo.test';
        $demoPass = 'StrongDemoPass@2026';
        $demoName = 'Atlanta Demo Partner';
        $this->createdEmails[] = $demoEmail;

        $command = new DemoCreatePartner(Services::logger(), Services::commands());
        $exitCode = $this->runCommandSilently($command, [
            'name'     => $demoName,
            'email'    => $demoEmail,
            'password' => $demoPass,
            'phone'    => '+15559998888',
        ]);

        $this->assertSame(0, $exitCode, 'Command must succeed and return EXIT_SUCCESS');

        // 1. Verify database records in users table
        $userModel = model(RegistrationUserModel::class);
        $user = $userModel->byEmail($demoEmail);
        $this->assertNotNull($user, 'Demo user must exist in users table');
        $this->assertSame($demoName, $user['name']);
        $this->assertSame($demoEmail, $user['email']);
        $this->assertSame('+15559998888', $user['phone']);
        $this->assertSame(1, (int) $user['is_verified']);
        $this->assertSame(1, (int) $user['status']);
        $this->assertTrue(password_verify($demoPass, $user['password']), 'Password must be verifiable using password_verify()');

        // 2. Verify record in user_registration_states table
        $stateModel = model(RegistrationStateModel::class);
        $state = $stateModel->where('user_id', $user['id'])->first();
        $this->assertNotNull($state, 'Registration state record must exist');
        $this->assertSame('APPROVED', $state['state']);

        // 3. Verify UserAuthService::verifyCredentials accepts the credentials
        $authService = new UserAuthService();
        $verifiedUser = $authService->verifyCredentials($demoEmail, $demoPass);
        $this->assertNotNull($verifiedUser, 'verifyCredentials must succeed for the created demo account');
        $this->assertSame((int) $user['id'], (int) $verifiedUser['id']);

        // 4. Verify login through UserAuth controller with LOCAL_OTP_BYPASS
        $uri = new URI('http://localhost/atlanta_wiki_ci4/login');
        $request = new IncomingRequest(config('App'), $uri, null, new UserAgent());
        $request->setMethod('POST');
        $request->setGlobal('post', [
            'email'    => $demoEmail,
            'password' => $demoPass,
        ]);

        $controller = new UserAuth();
        $controller->initController($request, new \CodeIgniter\HTTP\Response(config('App')), Services::logger());

        $response = $controller->authenticate();
        $this->assertInstanceOf(\CodeIgniter\HTTP\RedirectResponse::class, $response);
        $this->assertSame(site_url('/'), $response->getHeaderLine('Location'));
        $this->assertSame((int) $user['id'], (int) session('auth_user_id'));
        $this->assertTrue(session('auth_user_authenticated'));
    }
}
