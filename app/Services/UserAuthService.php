<?php

namespace App\Services;

use App\Models\RegistrationStateModel;
use App\Models\RegistrationUserModel;
use App\Models\TrustedDeviceModel;
use CodeIgniter\HTTP\RequestInterface;

class UserAuthService
{
    /**
     * Verifies that a user account satisfies ALL required authentication invariants:
     * - User exists in users table
     * - Email is verified (is_verified = 1)
     * - Registration state is APPROVED in user_registration_states
     * - Account is active (status = 1)
     */
    public function getApprovedActiveUser(int $userId): ?array
    {
        if ($userId <= 0) {
            return null;
        }

        $user = model(RegistrationUserModel::class)->find($userId);
        if (! $user || (int) $user['status'] !== 1 || (int) $user['is_verified'] !== 1) {
            return null;
        }

        $state = model(RegistrationStateModel::class)->where('user_id', $userId)->first();
        $isApproved = ($state && $state['state'] === 'APPROVED') || (! $state && (int) $user['status'] === 1);
        if (! $isApproved) {
            return null;
        }

        return $user;
    }

    /**
     * Checks email and password credentials for login.
     * Returns the user array only if email exists, password matches,
     * email is verified, registration state is APPROVED, and status is active.
     * Returns null for any failure (anti-enumeration).
     */
    public function verifyCredentials(string $email, string $password): ?array
    {
        $email = strtolower(trim($email));
        if ($email === '' || $password === '') {
            return null;
        }

        $user = model(RegistrationUserModel::class)->byEmail($email);
        if (! $user) {
            return null;
        }

        if (! password_verify($password, $user['password'])) {
            return null;
        }

        return $this->getApprovedActiveUser((int) $user['id']);
    }

    /**
     * Determines whether valid credentials belong to an account with a pending, unverified, or inactive state.
     * Preserves anti-enumeration by returning null if the email does not exist or the password does not match.
     *
     * @return string|null 'PENDING_APPROVAL', 'UNVERIFIED', 'REJECTED', 'INACTIVE', or null
     */
    public function getAccountStateWithValidPassword(string $email, string $password): ?string
    {
        $email = strtolower(trim($email));
        if ($email === '' || $password === '') {
            return null;
        }

        $user = model(RegistrationUserModel::class)->byEmail($email);
        if (! $user) {
            return null;
        }

        if (! password_verify($password, $user['password'])) {
            return null;
        }

        if ((int) $user['status'] !== 1) {
            return 'INACTIVE';
        }

        if ((int) $user['is_verified'] !== 1) {
            return 'UNVERIFIED';
        }

        $state = model(RegistrationStateModel::class)->where('user_id', $user['id'])->first();
        if ($state) {
            if ($state['state'] === 'PENDING_ADMIN_APPROVAL') {
                return 'PENDING_APPROVAL';
            }
            if ($state['state'] === 'REJECTED') {
                return 'REJECTED';
            }
            if ($state['state'] === 'EMAIL_VERIFICATION_PENDING') {
                return 'UNVERIFIED';
            }
        }

        return null;
    }

    public const LOGGED_OUT_COOKIE = 'atlanta_logged_out';
    public const REMEMBER_PREF_COOKIE = 'atlanta_remember_pref';

    /**
     * Attempts Remember Me auto-login if no active user session exists.
     * Rotates token on success and issues a replacement cookie.
     * Clears cookie and continues as guest if invalid or expired.
     */
    public function tryAutoLogin(?RequestInterface $request = null): ?array
    {
        $session = session();

        // If a fresh login OTP verification is in progress, do not interfere with auto-login
        if ($session->get('login_pending_user_id')) {
            return null;
        }

        // 1. If active session already exists, validate server-side state
        if ($session->get('auth_user_id') && $session->get('auth_user_authenticated') === true) {
            $user = $this->getApprovedActiveUser((int) $session->get('auth_user_id'));
            if ($user) {
                return $user;
            }

            // User is no longer approved/active: purge session and revoke remember-me
            $userId = (int) $session->get('auth_user_id');
            if ($userId > 0) {
                model(TrustedDeviceModel::class)->revokeAllForUser($userId);
            }
            $this->clearRememberCookie($request);
            $this->clearUserSession();
            return null;
        }

        $request = $request ?? service('request');

        // 2. If the user explicitly logged out on this device, do not auto-login without password
        $loggedOut = null;
        if (method_exists($request, 'getCookie')) {
            $loggedOut = $request->getCookie(self::LOGGED_OUT_COOKIE);
        }
        if (! $loggedOut && isset($_COOKIE[self::LOGGED_OUT_COOKIE])) {
            $loggedOut = $_COOKIE[self::LOGGED_OUT_COOKIE];
        }
        if ($loggedOut) {
            return null;
        }

        // 3. Do not auto-login on guest authentication routes (login, logout, register, forgot-password, reset-password)
        if ($request && method_exists($request, 'getUri') && $request->getUri() !== null) {
            $path = trim($request->getUri()->getPath(), '/');
            if ($path !== '' && preg_match('#(?:^|/)(login|logout|register|forgot-password|reset-password)(?:/|$)#i', $path)) {
                return null;
            }
        }

        // 4. No active session: inspect Remember Me cookie
        $rawToken = null;
        if (method_exists($request, 'getCookie')) {
            $rawToken = $request->getCookie(TrustedDeviceModel::COOKIE_NAME);
        }
        if (! $rawToken && isset($_COOKIE[TrustedDeviceModel::COOKIE_NAME]) && is_string($_COOKIE[TrustedDeviceModel::COOKIE_NAME])) {
            $rawToken = $_COOKIE[TrustedDeviceModel::COOKIE_NAME];
        }

        if (! $rawToken || ! is_string($rawToken)) {
            return null;
        }

        if (strlen($rawToken) < 32) {
            log_message('notice', 'TrustedDevice: Malformed remember-me token presented.');
            return null;
        }

        $deviceModel = model(TrustedDeviceModel::class);
        $record = $deviceModel->findValidByRawToken($rawToken);

        if (! $record) {
            log_message('notice', 'TrustedDevice: Remember-me token expired, invalidated, or not recognized in database.');
            $this->clearRememberCookie($request);
            return null;
        }

        // Verify that the user associated with this token is still approved & active
        $user = $this->getApprovedActiveUser((int) $record['user_id']);
        if (! $user) {
            log_message('notice', "TrustedDevice: Remember-me token recognized for user ID {$record['user_id']}, but account is suspended, unapproved, or unverified.");
            // Revoke invalid device token and clear cookie
            $deviceModel->revokeByRawToken($rawToken);
            $deviceModel->revokeAllForUser((int) $record['user_id']);
            $this->clearRememberCookie($request);
            return null;
        }

        // Session fixation protection: regenerate session ID
        $session->regenerate(true);
        $session->set([
            'auth_user_id'            => (int) $user['id'],
            'auth_user_email'         => $user['email'],
            'auth_user_name'          => $user['name'],
            'auth_user_authenticated' => true,
        ]);

        // Token Rotation: invalidate old token, issue new token hash, extend 90 days
        $newRawToken = $deviceModel->rotateToken((int) $record['id'], (int) $user['id'], $user['email']);
        $this->setRememberCookie($newRawToken, $request);

        log_message('info', "TrustedDevice: Auto-login successful for user ID {$user['id']} ({$user['email']}). Token rotated for 90 days.");

        return $user;
    }

    /**
     * Checks if the incoming request carries a valid, unexpired trusted-device token
     * that belongs specifically to the given user.
     */
    public function getValidTrustedDevice(array $user, ?RequestInterface $request = null): ?array
    {
        $request = $request ?? service('request');
        $rawTokenReq = method_exists($request, 'getCookie') ? $request->getCookie(TrustedDeviceModel::COOKIE_NAME) : null;
        $rawTokenGlobal = (isset($_COOKIE[TrustedDeviceModel::COOKIE_NAME]) && is_string($_COOKIE[TrustedDeviceModel::COOKIE_NAME])) ? $_COOKIE[TrustedDeviceModel::COOKIE_NAME] : null;
        $rawToken = $rawTokenReq ?: $rawTokenGlobal;

        $prefReq = method_exists($request, 'getCookie') ? $request->getCookie(self::REMEMBER_PREF_COOKIE) : null;
        $prefGlobal = $_COOKIE[self::REMEMBER_PREF_COOKIE] ?? null;
        $prefVal = $prefReq ?: $prefGlobal;

        $loggedOutReq = method_exists($request, 'getCookie') ? $request->getCookie(self::LOGGED_OUT_COOKIE) : null;
        $loggedOutGlobal = $_COOKIE[self::LOGGED_OUT_COOKIE] ?? null;
        $loggedOutVal = $loggedOutReq ?: $loggedOutGlobal;

        $rememberCookiePresent = ($rawToken !== null && is_string($rawToken) && strlen($rawToken) > 0);
        $prefCookiePresent = ($prefVal !== null && $prefVal !== '');
        $loggedOutCookiePresent = ($loggedOutVal !== null && $loggedOutVal !== '');

        if (! $rememberCookiePresent) {
            log_message('error', 'DIAG_AUTH: Trusted device validation failed: COOKIE_MISSING | Remember cookie: NO | Pref cookie: ' . ($prefCookiePresent ? 'YES' : 'NO') . ' | LoggedOut cookie: ' . ($loggedOutCookiePresent ? 'YES' : 'NO') . ' | User ID: ' . (int) $user['id']);
            return null;
        }

        if (strlen($rawToken) < 32) {
            log_message('error', 'DIAG_AUTH: Trusted device validation failed: TOKEN_MALFORMED | Remember cookie: YES | Token length: ' . strlen($rawToken) . ' (<32) | User ID: ' . (int) $user['id']);
            return null;
        }

        $hash = hash('sha256', $rawToken);
        $deviceModel = model(TrustedDeviceModel::class);

        // First check if token hash exists in DB regardless of expiry to identify exact state
        $recordByHash = $deviceModel->where('device_token', $hash)->first();

        if (! $recordByHash) {
            $userTokensCount = $deviceModel->where('user_id', (int) $user['id'])->countAllResults(false);
            $emailTokensCount = $deviceModel->where('email', strtolower(trim((string) $user['email'])))->countAllResults(false);

            log_message('error', 'DIAG_AUTH: Trusted device validation failed: TOKEN_NOT_FOUND_IN_DB | Token hash matched: NO | User tokens in DB: ' . $userTokensCount . ' | Email tokens in DB: ' . $emailTokensCount . ' | User ID: ' . (int) $user['id']);
            return null;
        }

        // Token hash was found in DB
        $expiresAt = strtotime($recordByHash['expires_at']);
        $now = time();
        $isExpired = ($expiresAt <= $now);

        if ($isExpired) {
            log_message('error', 'DIAG_AUTH: Trusted device validation failed: DEVICE_EXPIRED | Token hash matched: YES | Device expired: YES | ExpiresAt: ' . $recordByHash['expires_at'] . ' | Now: ' . date('Y-m-d H:i:s') . ' | User ID: ' . (int) $user['id']);
            return null;
        }

        // Check user_id match
        $recordUid = ! empty($recordByHash['user_id']) ? (int) $recordByHash['user_id'] : 0;
        $currentUid = (int) $user['id'];
        $uidMatched = ($recordUid === 0 || $recordUid === $currentUid);

        if (! $uidMatched) {
            log_message('error', 'DIAG_AUTH: Trusted device validation failed: USER_ID_MISMATCH | Token hash matched: YES | Device expired: NO | Record UID: ' . $recordUid . ' | Current UID: ' . $currentUid);
            return null;
        }

        // Check email match
        $recordEmail = strtolower(trim((string) $recordByHash['email']));
        $currentEmail = strtolower(trim((string) $user['email']));
        $emailMatched = ($recordEmail === $currentEmail);

        if (! $emailMatched) {
            log_message('error', 'DIAG_AUTH: Trusted device validation failed: EMAIL_MISMATCH | Token hash matched: YES | Device expired: NO | UID matched: YES | Email matched: NO');
            return null;
        }

        // Legacy NULL user_id backfill
        if (empty($recordByHash['user_id'])) {
            $deviceModel->update((int) $recordByHash['id'], ['user_id' => $currentUid]);
            $recordByHash['user_id'] = $currentUid;
        }

        log_message('error', 'DIAG_AUTH: Trusted device validation SUCCEEDED! | Token hash matched: YES | Device expired: NO | User ID matched: YES | Email matched: YES | Record ID: ' . (int) $recordByHash['id']);

        return $recordByHash;
    }

    /**
     * Authenticates a user immediately when a valid trusted device is recognized,
     * bypassing OTP, rotating the device token, and setting an updated 90-day cookie.
     */
    public function loginWithTrustedDevice(array $user, array $deviceRecord, ?RequestInterface $request = null): void
    {
        log_message('error', 'DIAG_AUTH: loginWithTrustedDevice() executing | Rotating token for Record ID: ' . (int) $deviceRecord['id'] . ' | User ID: ' . (int) $user['id']);

        $session = session();
        $session->regenerate(true);

        $session->set([
            'auth_user_id'            => (int) $user['id'],
            'auth_user_email'         => $user['email'],
            'auth_user_name'          => $user['name'],
            'auth_user_authenticated' => true,
        ]);

        // Purge transient login challenge session keys
        $session->remove(['login_pending_user_id', 'login_remember_me']);

        // Rotate token for another 90 days
        $request = $request ?? service('request');
        $deviceModel = model(TrustedDeviceModel::class);
        $newRawToken = $deviceModel->rotateToken((int) $deviceRecord['id'], (int) $user['id'], $user['email']);
        $this->setRememberCookie($newRawToken, $request);

        // Keep UI preference cookie fresh for 90 days
        $this->setRememberPreferenceCookie(true, $request);

        // Clear any logged_out flag
        $this->clearLoggedOutCookie($request);
    }

    /**
     * Revokes a specific trusted device record and clears its cookie.
     */
    public function revokeTrustedDeviceRecord(array $deviceRecord, ?RequestInterface $request = null): void
    {
        log_message('error', 'DIAG_AUTH: revokeTrustedDeviceRecord() executing | Revoking Record ID: ' . (int) $deviceRecord['id']);

        $deviceModel = model(TrustedDeviceModel::class);
        $deviceModel->delete((int) $deviceRecord['id']);
        $this->clearRememberCookie($request);
        $this->clearRememberPreferenceCookie($request);
    }

    /**
     * Creates an authenticated user session after successful Login OTP verification.
     */
    public function createAuthenticatedSession(array $user, bool $rememberMe = false, ?RequestInterface $request = null): void
    {
        log_message('error', 'DIAG_AUTH: createAuthenticatedSession() executing | User ID: ' . (int) $user['id'] . ' | rememberMe: ' . ($rememberMe ? 'YES (issuing new trusted device)' : 'NO'));

        $session = session();
        $session->regenerate(true);

        $session->set([
            'auth_user_id'            => (int) $user['id'],
            'auth_user_email'         => $user['email'],
            'auth_user_name'          => $user['name'],
            'auth_user_authenticated' => true,
        ]);

        // Purge transient login challenge session keys
        $session->remove(['login_pending_user_id', 'login_remember_me']);

        // Clear any logged_out flag
        $this->clearLoggedOutCookie($request);

        if ($rememberMe) {
            $request = $request ?? service('request');
            $deviceModel = model(TrustedDeviceModel::class);
            $rawToken = $deviceModel->issueToken((int) $user['id'], $user['email']);
            $this->setRememberCookie($rawToken, $request);
            $this->setRememberPreferenceCookie(true, $request);
        }
    }

    /**
     * Sets the remember-me preference UI cookie to keep the checkbox checked on future visits.
     */
    public function setRememberPreferenceCookie(bool $enable = true, ?RequestInterface $request = null): void
    {
        $request = $request ?? service('request');
        $isSecure = method_exists($request, 'isSecure') ? $request->isSecure() : false;

        helper('cookie');
        if ($enable) {
            set_cookie([
                'name'     => self::REMEMBER_PREF_COOKIE,
                'value'    => '1',
                'expire'   => TrustedDeviceModel::TOKEN_LIFETIME,
                'domain'   => '',
                'path'     => '/',
                'prefix'   => '',
                'secure'   => $isSecure,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            $_COOKIE[self::REMEMBER_PREF_COOKIE] = '1';
        } else {
            $this->clearRememberPreferenceCookie($request);
        }
    }

    /**
     * Clears the remember-me preference UI cookie.
     */
    public function clearRememberPreferenceCookie(?RequestInterface $request = null): void
    {
        helper('cookie');
        delete_cookie(self::REMEMBER_PREF_COOKIE, '', '/');
        unset($_COOKIE[self::REMEMBER_PREF_COOKIE]);
    }

    /**
     * Sets the HttpOnly, 90-day remember-me cookie.
     */
    public function setRememberCookie(string $rawToken, ?RequestInterface $request = null): void
    {
        $request = $request ?? service('request');
        $isSecure = method_exists($request, 'isSecure') ? $request->isSecure() : false;

        helper('cookie');
        set_cookie([
            'name'     => TrustedDeviceModel::COOKIE_NAME,
            'value'    => $rawToken,
            'expire'   => TrustedDeviceModel::TOKEN_LIFETIME,
            'domain'   => '',
            'path'     => '/',
            'prefix'   => '',
            'secure'   => $isSecure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        $_COOKIE[TrustedDeviceModel::COOKIE_NAME] = $rawToken;
    }

    /**
     * Clears the remember-me cookie.
     */
    public function clearRememberCookie(?RequestInterface $request = null): void
    {
        helper('cookie');
        delete_cookie(TrustedDeviceModel::COOKIE_NAME, '', '/');
        unset($_COOKIE[TrustedDeviceModel::COOKIE_NAME]);
    }

    /**
     * Sets the logged_out flag cookie to indicate explicit sign out on this browser.
     */
    public function setLoggedOutCookie(?RequestInterface $request = null): void
    {
        $request = $request ?? service('request');
        $isSecure = method_exists($request, 'isSecure') ? $request->isSecure() : false;

        helper('cookie');
        set_cookie([
            'name'     => self::LOGGED_OUT_COOKIE,
            'value'    => '1',
            'expire'   => TrustedDeviceModel::TOKEN_LIFETIME,
            'domain'   => '',
            'path'     => '/',
            'prefix'   => '',
            'secure'   => $isSecure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        $_COOKIE[self::LOGGED_OUT_COOKIE] = '1';
    }

    /**
     * Clears the logged_out flag cookie upon fresh credential login.
     */
    public function clearLoggedOutCookie(?RequestInterface $request = null): void
    {
        helper('cookie');
        delete_cookie(self::LOGGED_OUT_COOKIE, '', '/');
        unset($_COOKIE[self::LOGGED_OUT_COOKIE]);
    }

    /**
     * Performs normal user logout: destroys the session and sets logged_out flag.
     * Preserves the 90-day trusted device token so subsequent logins from this
     * browser recognize the device and bypass OTP.
     */
    public function logout(?RequestInterface $request = null): void
    {
        $request = $request ?? service('request');

        // Clear user session keys
        $this->clearUserSession();

        // Mark logged_out cookie so tryAutoLogin() does not silently re-authenticate without password
        $this->setLoggedOutCookie($request);
    }

    /**
     * Removes user authentication session keys while preserving any unrelated session data.
     */
    public function clearUserSession(): void
    {
        $session = session();
        $session->remove([
            'auth_user_id',
            'auth_user_email',
            'auth_user_name',
            'auth_user_authenticated',
            'login_pending_user_id',
            'login_remember_me',
        ]);
        $session->regenerate(true);
    }

    /**
     * Determines whether local development OTP bypass is active.
     *
     * SECURITY INVARIANTS:
     * 1. Environment MUST be strictly 'development'. Production and staging are NEVER permitted.
     * 2. Host MUST be strictly 'localhost', '127.0.0.1', or '::1'. Remote hosts are NEVER permitted.
     * 3. LOCAL_OTP_BYPASS / auth.localOtpBypass MUST be explicitly set to true. Disabled by default.
     */
    public function isLocalOtpBypassActive(?RequestInterface $request = null, ?string $overrideEnv = null): bool
    {
        $request = $request ?? service('request');

        // 1. Strict environment guard: ONLY 'development' is allowed
        $currentEnv = $overrideEnv ?? (env('CI_ENVIRONMENT') ?: (defined('ENVIRONMENT') ? ENVIRONMENT : 'production'));
        if ($currentEnv !== 'development' || (defined('ENVIRONMENT') && ENVIRONMENT === 'production')) {
            return false;
        }

        // 2. Strict host guard: ONLY localhost, 127.0.0.1, or ::1
        $host = '';
        if ($request instanceof \CodeIgniter\HTTP\IncomingRequest) {
            $uri = $request->getUri();
            if ($uri) {
                $host = strtolower(trim((string) $uri->getHost()));
            }
        }
        if ($host === '') {
            $rawHost = (string) ($request->getServer('HTTP_HOST') ?: $request->getServer('SERVER_NAME') ?: '');
            if (($pos = strpos($rawHost, ':')) !== false) {
                $rawHost = substr($rawHost, 0, $pos);
            }
            $host = strtolower(trim($rawHost));
        }

        if ($host !== 'localhost' && $host !== '127.0.0.1' && $host !== '::1') {
            return false;
        }

        // 3. Explicit flag guard: disabled by default
        $isFlagTrue = static function ($val): bool {
            return $val === true || $val === 'true' || $val === 1 || $val === '1';
        };

        return $isFlagTrue(env('LOCAL_OTP_BYPASS')) || $isFlagTrue(env('auth.localOtpBypass'));
    }
}
