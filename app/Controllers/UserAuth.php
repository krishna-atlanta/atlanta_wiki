<?php

namespace App\Controllers;

use App\Models\PasswordResetModel;
use App\Models\RegistrationUserModel;
use App\Models\TrustedDeviceModel;
use App\Services\OtpService;
use App\Services\RegistrationMailer;
use App\Services\UserAuthService;
use CodeIgniter\HTTP\ResponseInterface;
use Throwable;

class UserAuth extends BaseController
{
    private UserAuthService $authService;

    public function initController(
        \CodeIgniter\HTTP\RequestInterface $request,
        \CodeIgniter\HTTP\ResponseInterface $response,
        \Psr\Log\LoggerInterface $logger
    ) {
        parent::initController($request, $response, $logger);
        $this->authService = new UserAuthService();
    }

    /**
     * GET /login
     */
    public function login(): string|ResponseInterface
    {
        if (session('auth_user_id') && session('auth_user_authenticated') === true) {
            $response = redirect()->to(site_url('/'));
            foreach (service('response')->getCookies() as $cookie) {
                $response = $response->setCookie($cookie);
            }

            return $response;
        }

        return $this->renderPortal('auth/login', [
            'pageTitle' => 'Partner Sign In',
        ]);
    }

    /**
     * POST /login
     */
    public function authenticate(): ResponseInterface
    {
        if (session('auth_user_id') && session('auth_user_authenticated') === true) {
            $response = redirect()->to(site_url('/'));
            foreach (service('response')->getCookies() as $cookie) {
                $response = $response->setCookie($cookie);
            }

            return $response;
        }

        // Rate limiting: 10 login attempts per minute per IP
        $throttler = service('throttler');
        $ip = $this->request->getIPAddress();
        if ($throttler->check(md5($ip . 'user_login'), 10, MINUTE) === false) {
            return redirect()->to(site_url('login'))->withInput()->with('error', 'Too many login attempts. Please try again later.');
        }

        $rules = [
            'email'       => 'required|valid_email|max_length[100]',
            'password'    => 'required|max_length[255]',
            'remember_me' => 'permit_empty',
        ];

        if (! $this->validateData($this->request->getPost(), $rules)) {
            return redirect()->to(site_url('login'))->withInput()->with('error', 'Invalid email or password.');
        }

        $email = strtolower(trim((string) $this->request->getPost('email')));
        $password = (string) $this->request->getPost('password');

        // Check credentials against users & user_registration_states (must be APPROVED and active)
        $user = $this->authService->verifyCredentials($email, $password);

        if (! $user) {
            $accountState = $this->authService->getAccountStateWithValidPassword($email, $password);

            if ($accountState === 'PENDING_APPROVAL') {
                return redirect()->to(site_url('login'))->withInput()->with('error', 'Your account is pending administrator approval. You will receive an email once approved.');
            }

            if ($accountState === 'UNVERIFIED') {
                return redirect()->to(site_url('login'))->withInput()->with('error', 'Your email address is not verified yet. Please check your inbox for the verification code.');
            }

            if ($accountState === 'REJECTED') {
                return redirect()->to(site_url('login'))->withInput()->with('error', 'Your registration request was not approved. Please contact support.');
            }

            if ($accountState === 'INACTIVE') {
                return redirect()->to(site_url('login'))->withInput()->with('error', 'Your account has been deactivated. Please contact support.');
            }

            // Anti-enumeration: generic error for nonexistent email or wrong password
            return redirect()->to(site_url('login'))->withInput()->with('error', 'Invalid email or password.');
        }

        // Clear any stale pending login state before proceeding
        session()->remove(['login_pending_user_id', 'login_remember_me']);

        $rememberMe = (bool) $this->request->getPost('remember_me');

        $hasRememberCookie = (isset($_COOKIE[TrustedDeviceModel::COOKIE_NAME]) || $this->request->getCookie(TrustedDeviceModel::COOKIE_NAME)) ? 'YES' : 'NO';
        $hasPrefCookie = (isset($_COOKIE[\App\Services\UserAuthService::REMEMBER_PREF_COOKIE]) || $this->request->getCookie(\App\Services\UserAuthService::REMEMBER_PREF_COOKIE)) ? 'YES' : 'NO';
        $hasLoggedOutCookie = (isset($_COOKIE[\App\Services\UserAuthService::LOGGED_OUT_COOKIE]) || $this->request->getCookie(\App\Services\UserAuthService::LOGGED_OUT_COOKIE)) ? 'YES' : 'NO';

        log_message('error', 'DIAG_AUTH: Request reached authenticate() | User ID: ' . (int) $user['id'] . ' | Remember Me POST: ' . ($rememberMe ? 'YES (1)' : 'NO (0)') . ' | Remember cookie present: ' . $hasRememberCookie . ' | Preference cookie present: ' . $hasPrefCookie . ' | Logged-out cookie present: ' . $hasLoggedOutCookie);

        // Local development OTP bypass (ONLY active in development on localhost when explicitly enabled)
        if ($this->authService->isLocalOtpBypassActive($this->request)) {
            $this->authService->createAuthenticatedSession($user, $rememberMe, $this->request);

            log_message('notice', 'LOCAL_OTP_BYPASS: Authenticated partner user {uid} ({email}) without emailed OTP in development mode on localhost.', [
                'uid'   => (int) $user['id'],
                'email' => $user['email'],
            ]);

            $response = redirect()->to(site_url('/'))->with('success', 'Welcome back, ' . esc($user['name']) . '!');
            foreach (service('response')->getCookies() as $cookie) {
                $response = $response->setCookie($cookie);
            }

            return $response;
        }

        // Check if this browser is recognized as a valid trusted device for this user
        $trustedDevice = $this->authService->getValidTrustedDevice($user, $this->request);

        if ($trustedDevice !== null) {
            log_message('error', 'DIAG_AUTH: Branch -> TRUSTED_DEVICE_BYPASS_OTP | Remember Me POST: ' . ($rememberMe ? 'YES' : 'NO') . ' | User ID: ' . (int) $user['id']);

            // TRUSTED DEVICE RECOGNIZED: Bypass OTP!
            if ($rememberMe) {
                // Keep device trusted: rotate token and extend for 90 days
                $this->authService->loginWithTrustedDevice($user, $trustedDevice, $this->request);
            } else {
                // User logged in without checking Remember Me:
                // Authenticate this session, but revoke the trusted device for future logins
                $this->authService->revokeTrustedDeviceRecord($trustedDevice, $this->request);
                $this->authService->createAuthenticatedSession($user, false, $this->request);
            }

            $response = redirect()->to(site_url('/'))->with('success', 'Welcome back, ' . esc($user['name']) . '!');
            foreach (service('response')->getCookies() as $cookie) {
                $response = $response->setCookie($cookie);
            }

            return $response;
        }

        log_message('error', 'DIAG_AUTH: Branch -> UNTRUSTED_DEVICE_ISSUE_OTP | User ID: ' . (int) $user['id']);

        // Check for an existing active LOGIN challenge before issuance.
        // If an active, unexpired, and unexhausted code already exists, reuse it directly.
        // This prevents duplicate emails, duplicate DB records, and premature rate-limit exhaustion.
        $challengeModel = model(\App\Models\OtpChallengeModel::class);
        $activeChallenge = $challengeModel->active((int) $user['id'], 'LOGIN');

        if ($activeChallenge && strtotime($activeChallenge['expires_at']) > time() && (int) ($activeChallenge['attempts'] ?? 0) < 5) {
            session()->set('login_pending_user_id', (int) $user['id']);
            session()->set('login_remember_me', $rememberMe);

            return redirect()->to(site_url('login/verify'))->with('info', 'A verification code is already active for your account. Please check your email or wait before requesting a new code.');
        }

        // Issue Login OTP (isolated under purpose 'LOGIN')
        try {
            $otpService = new OtpService();
            $otp = $otpService->issue((int) $user['id'], 'LOGIN');

            $mailer = new RegistrationMailer();
            $userName = (string) ($user['name'] ?? 'Partner');
            $userEmail = (string) ($user['email'] ?? $email);

            if (! $mailer->loginOtp($userEmail, $userName, $otp)) {
                log_message('error', 'Login OTP email delivery failed for user ID ' . $user['id']);
                return redirect()->to(site_url('login'))->withInput()->with('error', 'Unable to send verification code. Please try again later.');
            }
        } catch (Throwable $e) {
            $message = $e->getMessage();
            log_message('error', 'Login OTP challenge issue failed: ' . $message);

            if ($message === 'Please wait before requesting another code.') {
                return redirect()->to(site_url('login'))->withInput()->with('error', 'Please wait before requesting another verification code.');
            }

            if ($message === 'Please try again later.') {
                return redirect()->to(site_url('login'))->withInput()->with('error', 'Too many verification requests. Please try again later.');
            }

            return redirect()->to(site_url('login'))->withInput()->with('error', 'Unable to initiate sign-in verification. Please try again later.');
        }

        // Store transient state for OTP step
        session()->set('login_pending_user_id', (int) $user['id']);
        session()->set('login_remember_me', $rememberMe);

        return redirect()->to(site_url('login/verify'));
    }

    /**
     * GET /login/verify
     */
    public function verifyOtp(): string|ResponseInterface
    {
        if (session('auth_user_id') && session('auth_user_authenticated') === true) {
            return redirect()->to(site_url('/'));
        }

        $pendingUserId = session('login_pending_user_id');
        if (! $pendingUserId) {
            return redirect()->to(site_url('login'));
        }

        return $this->renderPortal('auth/login_verify', [
            'pageTitle' => 'Sign In Verification',
        ]);
    }

    /**
     * POST /login/verify
     */
    public function confirmOtp(): ResponseInterface
    {
        // Rate limiting: 10 verification attempts per minute per IP
        $throttler = service('throttler');
        $ip = $this->request->getIPAddress();
        if ($throttler->check(md5($ip . 'login_verify'), 10, MINUTE) === false) {
            return redirect()->to(site_url('login/verify'))->with('error', 'Too many attempts. Please try again later.');
        }

        $pendingUserId = session('login_pending_user_id');
        if (! $pendingUserId) {
            return redirect()->to(site_url('login'));
        }

        $rules = [
            'otp' => 'required|regex_match[/^[0-9]{6}$/]',
        ];

        if (! $this->validateData($this->request->getPost(), $rules)) {
            return redirect()->to(site_url('login/verify'))->with('error', 'The verification code must be a 6-digit number.');
        }

        $otp = trim((string) $this->request->getPost('otp'));
        $otpService = new OtpService();

        if (! $otpService->verify((int) $pendingUserId, $otp, 'LOGIN')) {
            return redirect()->to(site_url('login/verify'))->with('error', 'The verification code is invalid, expired, or has exceeded allowed attempts.');
        }

        // Final invariant check: account must still be approved and active
        $user = $this->authService->getApprovedActiveUser((int) $pendingUserId);
        if (! $user) {
            session()->remove(['login_pending_user_id', 'login_remember_me']);
            return redirect()->to(site_url('login'))->with('error', 'Your account is not eligible to sign in.');
        }

        $rememberMe = (bool) session('login_remember_me');
        $this->authService->createAuthenticatedSession($user, $rememberMe, $this->request);

        $response = redirect()->to(site_url('/'))->with('success', 'Welcome back, ' . esc($user['name']) . '!');
        foreach (service('response')->getCookies() as $cookie) {
            $response = $response->setCookie($cookie);
        }

        return $response;
    }

    /**
     * POST /login/resend-otp
     */
    public function resendOtp(): ResponseInterface
    {
        // Rate limiting: 5 resend requests per minute per IP
        $throttler = service('throttler');
        $ip = $this->request->getIPAddress();
        if ($throttler->check(md5($ip . 'login_resend'), 5, MINUTE) === false) {
            return redirect()->to(site_url('login/verify'))->with('error', 'Too many resend attempts. Please wait a moment.');
        }

        $pendingUserId = session('login_pending_user_id');
        if (! $pendingUserId) {
            return redirect()->to(site_url('login'));
        }

        $user = model(RegistrationUserModel::class)->find((int) $pendingUserId);
        if (! $user) {
            return redirect()->to(site_url('login'));
        }

        try {
            $otpService = new OtpService();
            $otp = $otpService->issue((int) $user['id'], 'LOGIN');

            $mailer = new RegistrationMailer();
            $userName = (string) ($user['name'] ?? 'Partner');
            $userEmail = (string) ($user['email'] ?? '');

            if (! $mailer->loginOtp($userEmail, $userName, $otp)) {
                throw new \RuntimeException('Failed to deliver login OTP.');
            }

            return redirect()->to(site_url('login/verify'))->with('success', 'A new verification code has been sent to your email.');
        } catch (Throwable $e) {
            $msg = $e->getMessage();
            if ($msg === 'Please try again later.') {
                return redirect()->to(site_url('login/verify'))->with('error', 'Too many verification requests. Please try again later.');
            }

            return redirect()->to(site_url('login/verify'))->with('error', 'Please wait before requesting another code.');
        }
    }

    /**
     * POST /logout
     */
    public function logout(): ResponseInterface
    {
        log_message('error', 'DIAG_AUTH: User logout initiated | Active UID: ' . (int) session('auth_user_id'));
        $this->authService->logout($this->request);

        $response = redirect()->to(site_url('login'))->with('success', 'You have been signed out successfully.');
        foreach (service('response')->getCookies() as $cookie) {
            $response = $response->setCookie($cookie);
        }

        return $response;
    }

    /**
     * GET /forgot-password
     */
    public function forgotPassword(): string|ResponseInterface
    {
        if (session('auth_user_id') && session('auth_user_authenticated') === true) {
            $response = redirect()->to(site_url('/'));
            foreach (service('response')->getCookies() as $cookie) {
                $response = $response->setCookie($cookie);
            }

            return $response;
        }

        return $this->renderPortal('auth/forgot_password', [
            'pageTitle' => 'Forgot Password',
        ]);
    }

    /**
     * POST /forgot-password
     */
    public function sendResetLink(): ResponseInterface
    {
        // Rate limiting: 5 password reset requests per minute per IP
        $throttler = service('throttler');
        $ip = $this->request->getIPAddress();
        if ($throttler->check(md5($ip . 'forgot_password'), 5, MINUTE) === false) {
            return redirect()->to(site_url('forgot-password'))->withInput()->with('error', 'Too many password reset requests. Please wait a moment before trying again.');
        }

        $rules = [
            'email' => 'required|valid_email|max_length[100]',
        ];

        if (! $this->validateData($this->request->getPost(), $rules)) {
            return redirect()->to(site_url('forgot-password'))->withInput()->with('error', 'Please enter a valid email address.');
        }

        $email = strtolower(trim((string) $this->request->getPost('email')));
        $user = model(RegistrationUserModel::class)->byEmail($email);

        // Anti-enumeration: strictly check approval and active state server-side
        $approvedUser = $user ? $this->authService->getApprovedActiveUser((int) $user['id']) : null;
        if ($approvedUser) {
            try {
                $resetModel = model(PasswordResetModel::class);
                $rawToken = $resetModel->issueToken($approvedUser['email']);
                $resetUrl = site_url('reset-password?token=' . urlencode($rawToken));

                $mailer = new RegistrationMailer();
                $sent = $mailer->passwordReset($approvedUser['email'], $approvedUser['name'], $resetUrl);
                if (! $sent) {
                    log_message('error', "UserAuth: Forgot password email dispatch failed for user ID {$approvedUser['id']} ({$approvedUser['email']}). Check RegistrationMailer diagnostic in writable/logs/ for exact SMTP error.");
                } else {
                    log_message('info', "UserAuth: Forgot password email dispatched successfully for user ID {$approvedUser['id']}.");
                }

                if ($this->authService->isLocalOtpBypassActive($this->request)) {
                    log_message('notice', 'LOCAL_RESET_LINK: Generated password reset link for {email}: {url}', [
                        'email' => $approvedUser['email'],
                        'url'   => $resetUrl,
                    ]);
                }
            } catch (Throwable $e) {
                log_message('error', 'Password reset issue failed: ' . $e->getMessage());
            }
        } else {
            $domain = substr(strrchr($email, '@') ?: '', 1);
            log_message('notice', "UserAuth: Password reset requested for domain [{$domain}], but account is either non-existent, unverified, or pending approval.");
        }

        // Always show the identical success message to prevent user enumeration
        return redirect()->to(site_url('forgot-password'))->with('success', 'If your email address is registered with an approved partner account, you will receive password reset instructions shortly.');
    }

    /**
     * GET /reset-password
     * GET /reset-password/(:segment)
     */
    public function resetPassword(?string $token = null): string|ResponseInterface
    {
        if (session('auth_user_id') && session('auth_user_authenticated') === true) {
            $response = redirect()->to(site_url('/'));
            foreach (service('response')->getCookies() as $cookie) {
                $response = $response->setCookie($cookie);
            }

            return $response;
        }

        $rawToken = $token ?: (string) ($this->request->getGet('token') ?? '');
        $rawToken = trim($rawToken);

        if ($rawToken === '') {
            return redirect()->to(site_url('forgot-password'))->with('error', 'Password reset token is missing. Please request a new reset link.');
        }

        $resetModel = model(PasswordResetModel::class);
        $resetRecord = $resetModel->findValidByRawToken($rawToken);

        if (! $resetRecord) {
            return redirect()->to(site_url('forgot-password'))->with('error', 'This password reset link is invalid, expired, or has already been used. Please request a new one.');
        }

        // Invariant check: user account must still be approved and active
        $user = model(RegistrationUserModel::class)->byEmail($resetRecord['email']);
        if (! $user || ! $this->authService->getApprovedActiveUser((int) $user['id'])) {
            return redirect()->to(site_url('forgot-password'))->with('error', 'This account is not eligible for password reset. Please contact support.');
        }

        return $this->renderPortal('auth/reset_password', [
            'pageTitle' => 'Reset Password',
            'token'     => $rawToken,
            'email'     => $resetRecord['email'],
        ]);
    }

    /**
     * POST /reset-password
     */
    public function updatePassword(): ResponseInterface
    {
        // Rate limiting: 5 password reset submission attempts per minute per IP
        $throttler = service('throttler');
        $ip = $this->request->getIPAddress();
        if ($throttler->check(md5($ip . 'reset_password_post'), 5, MINUTE) === false) {
            return redirect()->to(site_url('login'))->with('error', 'Too many attempts. Please try again later.');
        }

        $rawToken = trim((string) $this->request->getPost('token'));
        if ($rawToken === '') {
            return redirect()->to(site_url('forgot-password'))->with('error', 'Password reset token is missing. Please request a new reset link.');
        }

        $resetModel = model(PasswordResetModel::class);
        $resetRecord = $resetModel->findValidByRawToken($rawToken);

        if (! $resetRecord) {
            return redirect()->to(site_url('forgot-password'))->with('error', 'This password reset link is invalid, expired, or has already been used. Please request a new one.');
        }

        $rules = [
            'token'            => 'required',
            'password'         => 'required|min_length[12]|regex_match[/(?=.*[A-Z])(?=.*[a-z])(?=.*\d)/]',
            'confirm_password' => 'required|matches[password]',
        ];

        $messages = [
            'password' => [
                'required'    => 'Password is required.',
                'min_length'  => 'Password must contain at least 12 characters.',
                'regex_match' => 'Password must include uppercase, lowercase, and a number.',
            ],
            'confirm_password' => [
                'required' => 'Please confirm your new password.',
                'matches'  => 'The password confirmation does not match.',
            ],
        ];

        if (! $this->validateData($this->request->getPost(), $rules, $messages)) {
            return redirect()->to(site_url('reset-password?token=' . urlencode($rawToken)))
                ->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        $userModel = model(RegistrationUserModel::class);
        $user = $userModel->byEmail($resetRecord['email']);

        if (! $user || ! $this->authService->getApprovedActiveUser((int) $user['id'])) {
            $resetModel->consumeToken($rawToken);
            return redirect()->to(site_url('forgot-password'))->with('error', 'This account is not eligible for password reset. Please contact support.');
        }

        $newPassword = (string) $this->request->getPost('password');
        $newHash = password_hash($newPassword, PASSWORD_DEFAULT);

        // Update password hash
        $userModel->update((int) $user['id'], [
            'password' => $newHash,
        ]);

        // Consume reset token (single-use)
        $resetModel->consumeToken($rawToken);

        // Security event: invalidate all existing Remember Me persistent sessions across all devices
        model(TrustedDeviceModel::class)->revokeAllForUser((int) $user['id']);

        // Invalidate active session and clear remember cookie
        $this->authService->clearRememberCookie($this->request);
        $this->authService->clearRememberPreferenceCookie($this->request);
        $this->authService->clearLoggedOutCookie($this->request);
        $this->authService->clearUserSession();

        log_message('notice', 'User {uid} ({email}) reset their password successfully.', [
            'uid'   => (int) $user['id'],
            'email' => $user['email'],
        ]);

        $response = redirect()->to(site_url('login'))->with('success', 'Your password has been reset successfully. Please sign in with your new password.');
        foreach (service('response')->getCookies() as $cookie) {
            $response = $response->setCookie($cookie);
        }

        return $response;
    }
}
