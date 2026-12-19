# Security Policy & Phase 3C Security Audit Report

This document outlines the security architecture, security invariants, verified controls, and security audit results for **Atlanta Systems Wiki Portal** (`atlanta_wiki_ci4`).

---

## 1. Supported Versions

| Version | Supported | Description |
| :--- | :--- | :--- |
| **CodeIgniter 4 (atlanta_wiki_ci4)** | :white_check_mark: Yes | Active primary codebase targeting PHP 8.2+. |
| Legacy CodeIgniter 3 | :x: No | Retired; do not use for new authentication or deployment. |

---

## 2. Security Architecture & Controls

### 2.1 Registration Security
- **Server-Side Validation**: All registration input (`name`, `email`, `phone`, `password`, `confirm_password`) is strictly validated on the server.
- **Password Strength**: Minimum 12 characters, requiring uppercase, lowercase, and numeric digits (`min_length[12]|regex_match[/(?=.*[A-Z])(?=.*[a-z])(?=.*\d)/]`).
- **Password Hashing**: Stored exclusively using standard BCrypt via PHP's `password_hash(..., PASSWORD_DEFAULT)`. No plaintext passwords are ever persisted or logged.
- **Email Normalization**: Emails are normalized via `strtolower(trim($email))` before database lookup and insertion.
- **Account Enumeration Defense**: Duplicate email submissions return a generic message (`Unable to complete registration with these details.`) to avoid revealing existing accounts.

### 2.2 Email OTP Security
- **Generation**: Generated with cryptographically secure pseudo-random integers (`random_int(100000, 999999)`).
- **Hashed Storage**: Plaintext OTP codes are never stored in the database; only a BCrypt hash is persisted in `email_otp_challenges.otp_hash`.
- **Expiry Enforced**: 10-minute validity window (`TTL = 600 seconds`), enforced server-side.
- **Single-Use Invalidation**: Validated challenges are atomically marked with `invalidated_at = date('Y-m-d H:i:s')`. Replay attempts fail immediately.
- **Attempt Threshold & Concurrency**: Maximum 5 attempts (`MAX = 5`). Failed attempts trigger an atomic SQL increment (`attempts = attempts + 1`). Once 5 attempts are reached, verification is permanently blocked.
- **Rate Limiting**: Server-enforced 60-second resend cooldown and a strict cap of 3 verification code requests per hour per user.
- **Leakage Prevention**: OTPs are never exposed in HTML, client JavaScript, URLs, session cookies, logs, or flash messages.

### 2.3 Registration State Machine
The partner registration lifecycle strictly enforces one-way state transitions:

```
[Start Registration]
        ↓
EMAIL_VERIFICATION_PENDING
        ↓ (Verify OTP)
PENDING_ADMIN_APPROVAL
        ↓ (Admin Review)
   ┌────┴────┐
   ↓         ↓
APPROVED  REJECTED
```

- **Enforcement Rules**:
  - `register/verify` and `register/confirmOtp` require the user to be in `EMAIL_VERIFICATION_PENDING`. Verified users are redirected to `register/pending`.
  - `register/pending` requires `PENDING_ADMIN_APPROVAL`. Unverified users are redirected to `register/verify`.
  - Admin approval strictly validates `is_verified === 1` and `state === 'PENDING_ADMIN_APPROVAL'`.
  - State changes in `user_registration_states` are executed atomically with conditional SQL updates.

### 2.4 Administrative Authentication & Authorization
- **Dedicated Admin Table**: Staff authentication operates exclusively on the `portal_admins` table. The legacy CI3 `admin` table is never queried.
- **Password Verification**: Strictly uses `password_verify()`. No plaintext fallback exists.
- **Brute-Force Rate Limiting**: CodeIgniter Throttler limits login attempts to 10 requests per minute per IP on `/admin/login`.
- **Session Fixation Defense**: `session()->regenerate(true)` is executed immediately upon successful authentication.
- **Route Protection**: All `/admin/*` routes (except `/admin/login`) are protected server-side by `AdminAuthFilter`. Unauthorized requests redirect to `admin/login`.

### 2.5 Session & Cookie Security
- **HttpOnly**: `Cookie::$httponly = true` is enforced across all cookies, mitigating client-side script token theft.
- **SameSite Policy**: Configured to `Lax` to safeguard against cross-site request forgery while preserving standard user navigation.
- **Session Expiration**: 2-hour session lifetime (`$expiration = 7200`) with periodic ID rotation (`$timeToUpdate = 300`).
- **No Client-Side Auth Storage**: No authentication tokens or sensitive user state are stored in `localStorage` or `sessionStorage`.

### 2.6 CSRF Protection
- **Global Coverage**: CodeIgniter's `CSRF` filter is enabled globally in `Config/Filters.php` for all incoming requests.
- **Token Regeneration**: Enabled (`$regenerate = true`) upon each form submission.
- **POST Protection**: All mutating endpoints (`/register`, `/register/verify`, `/register/resend-otp`, `/admin/login`, `/admin/logout`, `/admin/users/approve`, `/admin/users/reject`) require valid CSRF tokens.

### 2.7 SPA Client Cache Isolation
- In `public/assets/js/portal.js`, client-side in-memory caching (`fragmentCache`) and prefetching are strictly whitelisted to public read-only catalog routes:
  - Cacheable / Prefetchable: `/`, `/products`, `/products/\d+`, `/product/\d+`
  - **Never Cached / Never Prefetched**: `/register`, `/admin/login`, `/register/verify`, `/register/pending`, `/admin/*`, and all POST endpoints.
- Each auth page navigation fetches fresh HTML fragments directly from the server, ensuring fresh CSRF tokens and preventing cross-user data leakage.

### 2.8 Security Headers
The following HTTP security headers are actively emitted on responses via `Config/Filters.php`:
- `X-Frame-Options: SAMEORIGIN` (Clickjacking mitigation)
- `X-Content-Type-Options: nosniff` (MIME sniffing prevention)
- `X-Permitted-Cross-Domain-Policies: none`
- `Referrer-Policy: same-origin`

---

## 3. Phase 3C Final Security Audit Results

| Section | Audit Domain | Status | Key Verification / Evidence |
| :--- | :--- | :---: | :--- |
| **A** | Registration Security | **PASS** | Server-side validation, BCrypt hashing, normalized email, enumeration-safe errors. |
| **B** | OTP Security | **PASS** | CSPRNG `random_int`, hashed storage, 10m TTL, atomic attempts increment, single-use invalidation, cooldowns. |
| **C** | Registration State Machine | **PASS** | Strict state progression; unverified users cannot reach approved status. |
| **D** | Admin Authentication | **PASS** | Dedicated `portal_admins` table, `password_verify` only, brute-force rate limiting, session regeneration. |
| **E** | Admin Approval | **PASS** | Protected by `AdminAuthFilter`, POST & CSRF enforced, atomic state update, no secrets rendered in admin UI. |
| **F** | Session & Cookies | **PASS** | `HttpOnly=true`, `SameSite=Lax`, session regeneration on login, session destruction on logout. |
| **G** | CSRF | **PASS** | Global CSRF filter enabled; all state-changing endpoints verified and protected. |
| **H** | XSS / Output Escaping | **PASS** | 100% of user and session variables in views escaped via `esc()`. |
| **I** | SQL / Data Access | **PASS** | Parameterized queries via Query Builder; no dynamic SQL string concatenation. |
| **J** | Secrets Management | **PASS** | No hardcoded credentials; database and mail credentials loaded via `.env` (gitignored). |
| **K** | Error Handling | **PASS** | Production-safe error views without stack traces or internal server paths. |
| **L** | SPA / Cache Security | **PASS** | Strict regex whitelist isolates cache to public catalog; auth pages are never cached. |
| **M** | Routing & Clean URLs | **PASS** | Clean URLs without `index.php`; auto-routing disabled; HTTP method restrictions enforced. |
| **N** | Security Headers | **PASS** | `SecureHeaders` filter enabled; OWASP recommended headers active on HTTP responses. |
| **O** | File / Storage Security | **PASS** | No user-controlled file uploads, downloads, or inclusions in Phase 3. |
| **P** | Automated Tests | **PASS** | **19 Tests / 75 Assertions / 0 Failures** passing in PHPUnit test suite. |

---

## 4. Verification & Testing Evidence

### Automated Test Suite
```powershell
g:\xampp\php\php.exe vendor/phpunit/phpunit/phpunit --no-coverage tests/unit
```
**Output**: `OK (19 tests, 75 assertions)`

### Route Matrix
```powershell
g:\xampp\php\php.exe spark routes
```
All 16 routes compiled and mapped without auto-routing vulnerabilities.

### HTTP Status & Filter Validation
- `GET /` $\rightarrow$ `200 OK` (Emits security headers)
- `GET /products` $\rightarrow$ `200 OK`
- `GET /register` $\rightarrow$ `200 OK` (Fresh CSRF token)
- `GET /admin/login` $\rightarrow$ `200 OK`
- `GET /admin/users` (unauthenticated) $\rightarrow$ `302 Found` (Redirects to `/admin/login`)
- `POST /admin/users/approve` (unauthenticated) $\rightarrow `303 See Other` (Blocked by `AdminAuthFilter`)
- `POST /register` (invalid payload) $\rightarrow `303 See Other` (Rejected by server validation)

---

## 5. Deployment Guidelines & Production Checklist

Before deploying `atlanta_wiki_ci4` to production, verify:
1. **HTTPS & Secure Cookies**: Set `cookie.secure = true` in `.env` once SSL/TLS certificate is bound.
2. **Environment Mode**: Ensure `CI_ENVIRONMENT = production` in `.env`.
3. **Database Credentials**: Ensure dedicated, least-privilege database user credentials in `.env`.
4. **SMTP Configuration**: Configure real outbound SMTP host, username, and password in `.env`.
5. **Admin Seeding**: Change default admin credentials seeded in `portal_admins` via secure password update.
