# Atlanta Systems Wiki Portal — Authentication Navigation & Redirect Flow Audit & Implementation

## 1. Executive Summary & Purpose

This audit and implementation resolves the issue where clicking **Register** or **Login** redirected users back to the homepage (`/`) instead of opening the respective authentication pages and allowing the authentication flow to continue.

The audit traced the complete request/redirect lifecycle across all routing, controller, service, session, and client-side SPA layers without modifying database schema or data, without weakening security controls (CSRF, OTP rate-limiting, session fixation defense, password hashing), and preserving the completed Phase 1–4 foundations.

---

## 2. Problem Statement & Symptoms

- **Symptom 1**: When clicking "Sign In" or "Register" on the portal, users experienced immediate or post-action bounces back to the homepage (`/`).
- **Symptom 2**: When submitting the registration form (`POST /register`) or login form (`POST /login`) with invalid inputs, credentials, or existing emails, the server issued `HTTP 303 See Other` with `Location: http://localhost/atlanta_wiki_ci4/` instead of preserving the form on `/register` or `/login` with validation errors and flash messages.

---

## 3. Systematic Diagnostic Tracing (17 Architectural Components)

| # | Component | Diagnostic Findings |
|---|---|---|
| **1** | `/register` Route | Mapped to `Registration::create()`. Returned HTTP 200 for direct GET and AJAX fragment. `POST /register` redirected to `/` upon validation error due to stale `_ci_previous_url`. |
| **2** | `/register/verify` Route | Mapped to `Registration::verify()`. Guarded by `registration_user_id` session check. Redirects to `/register` (302) if uninitialized. When verification failed, `redirect()->back()` sent user to `/`. |
| **3** | `/register/pending` Route | Mapped to `Registration::pending()`. Guarded by state machine. Correctly redirects to `/register` (302) if uninitialized. |
| **4** | `/admin/login` Route | Mapped to `AdminAuth::login()`. Returned HTTP 200 for direct GET and AJAX fragment. If already authenticated as staff, redirects to `/admin/users`. On failed POST, `redirect()->back()` sent user to `/`. |
| **5** | Partner Login Routes (`/login`, `/login/verify`, `/logout`) | Mapped to `UserAuth::login()`, `verifyOtp()`, `logout()`. If user was already authenticated (`auth_user_id` & `auth_user_authenticated`), `login()` legitimately returned a 302 redirect to `/`. On failed POST, `redirect()->back()` sent user to `/`. |
| **6** | Header Register/Login Links | In `app/Views/layouts/partials/header.php`. Links properly pointed to `site_url('login')` and `site_url('register')`. |
| **7** | `portal.js` SPA Router & Regex Whitelist | `PORTAL_PAGE_REGEX` included all auth routes (`/register`, `/login`, `/admin/login`, `/register/verify`, `/login/verify`, `/register/pending`). Auth pages were correctly excluded from client-side memory cache (`CACHEABLE_PAGE_REGEX`). However, when server issued a 302/303 redirect, `fetch` followed the redirect to `/`, and `portal.js` rendered the redirected homepage fragment. |
| **8** | `BaseController::renderPortal()` | Returned fragment body for AJAX requests (`isAJAX() === true`). Did not update CodeIgniter's internal `_ci_previous_url` session key on fragment requests. |
| **9** | `Registration.php` | Controller relied on `redirect()->back()` for validation, duplicate account, and mailer errors. |
| **10** | `AdminAuth.php` | Controller relied on `redirect()->back()` for throttler, validation, and invalid credential errors. |
| **11** | `UserAuth.php` | Controller relied on `redirect()->back()` for throttler, validation, invalid credentials, and OTP verification errors. |
| **12** | `UserAuthService.php` | Invariants verified (`status = 1`, `is_verified = 1`, `state = 'APPROVED'`). Handled token rotation, device remembering, and session cleanup correctly. |
| **13** | `UserAuthFilter.php` | Filter correctly applied to protected routes; did not intercept or redirect public authentication routes. |
| **14** | `Routes.php` | All 22 routes properly configured; no duplicate or conflicting route definitions. |
| **15** | Session Configuration | Driver: `FileHandler`. Storage: `writable/session/`. Keys (`auth_user_id`, `auth_user_authenticated`, `registration_user_id`, `portal_admin_id`) cleanly partitioned. |
| **16** | Redirect / returnURL Logic | No rogue returnURL query parameter logic forcing redirects to `/`. |
| **17** | JavaScript Navigation Handlers | No rogue JavaScript redirect calls (`window.location = '/'`). `portal.js` only navigated to URLs dictated by HTTP responses. |

---

## 4. Root Cause Analysis

The root cause consisted of two interacting mechanisms:

### Mechanism A: Framework-Level Session URL Desynchronization During SPA Navigation
CodeIgniter 4's core request pipeline (`vendor/codeigniter4/framework/system/CodeIgniter.php:1085`) includes an explicit check in `storePreviousURL()`:
```php
// Ignore AJAX requests
if (method_exists($this->request, 'isAJAX') && $this->request->isAJAX()) {
    return;
}
```
Because the Atlanta Wiki portal uses an SPA architecture where client-side page transitions are executed via `fetch()` with `X-Requested-With: XMLHttpRequest`, every SPA page transition was treated by CI4 as an AJAX background call. CI4 intentionally skipped updating `session('_ci_previous_url')`. As a consequence, `_ci_previous_url` remained frozen at the initial full-page load URL (almost always the homepage `/`).

### Mechanism B: Prioritization of Stale Session URL Over Incoming Referer
In CodeIgniter 4's `previous_url()` helper (`vendor/codeigniter4/framework/system/Helpers/url_helper.php:97-102`):
```php
if (isset($_SESSION)) {
    $referer = session('_ci_previous_url');
}
$referer ??= request()->getServer('HTTP_REFERER', ...) ?? site_url('/');
```
CI4 **prioritizes `session('_ci_previous_url')` above the HTTP `Referer` header**. Even though the browser submitted forms with `Referer: http://localhost/atlanta_wiki_ci4/login` or `Referer: http://localhost/atlanta_wiki_ci4/register`, CI4 completely ignored the actual page referrer and read the frozen homepage URL from session. Every call to `redirect()->back()` resulted in `HTTP 303 See Other -> Location: http://localhost/atlanta_wiki_ci4/`.

### Mechanism C: Legitimate Authenticated Session Redirection
In `UserAuth::login()`, if a user had previously authenticated or had a valid `atlanta_remember` cookie, visiting `/login` legitimately returned `redirect()->to(site_url('/'))`.

---

## 5. Implementation & Code Changes

To fix the root cause cleanly and durably without altering database structure or application security, four files were modified:

### 1. `app/Controllers/BaseController.php`
Updated `renderPortal()` to synchronize `session('_ci_previous_url')` with `current_url()` on every portal view render (both direct and SPA fragment requests):
```php
protected function renderPortal(string $view, array $data = []): string|ResponseInterface
{
    if (session_status() === PHP_SESSION_ACTIVE || isset($_SESSION)) {
        session()->set('_ci_previous_url', current_url());
    }

    if (! $this->request->isAJAX()) {
        return view($view, $data);
    }

    $data['isAjax'] = true;

    return $this->response->setBody(view($view, $data));
}
```

### 2. `app/Controllers/Registration.php`
Replaced fragile `redirect()->back()` calls with deterministic route redirects:
- `store()`: Input validation, duplicate email, and mailer failures explicitly redirect to `site_url('register')`.
- `confirmOtp()`: OTP verification failures explicitly redirect to `site_url('register/verify')`.

### 3. `app/Controllers/UserAuth.php`
Replaced fragile `redirect()->back()` calls with deterministic route redirects:
- `authenticate()`: Rate-limit, validation, credential failures, and mailer errors explicitly redirect to `site_url('login')`.
- `confirmOtp()`: Rate-limit and OTP verification failures explicitly redirect to `site_url('login/verify')`.
- `resendOtp()`: Rate-limit, success, and cooldown errors explicitly redirect to `site_url('login/verify')`.

### 4. `app/Controllers/AdminAuth.php`
Replaced fragile `redirect()->back()` calls with deterministic route redirects:
- `authenticate()`: Rate-limit, validation, and invalid credential failures explicitly redirect to `site_url('admin/login')`.

---

## 6. What Was Achieved & Verification Matrix

### A. HTTP Status & Navigation Matrix

| Endpoint | Request Mode | Before Fix Behavior | After Fix Behavior | Verification Status |
|---|---|---|---|---|
| `GET /` | Direct HTML | 200 OK (Full layout) | 200 OK (Full layout) | Verified |
| `GET /` | AJAX Fragment | 200 OK (Fragment) | 200 OK (Fragment) | Verified |
| `GET /register` | Direct HTML | 200 OK (Registration form) | 200 OK (Registration form) | Verified |
| `GET /register` | AJAX Fragment | 200 OK (Fragment) | 200 OK (Fragment) | Verified |
| `POST /register` (error) | Form POST | 303 Redirect to `/` ❌ | **303 Redirect to `/register`** ✅ | Verified |
| `GET /login` | Direct HTML | 200 OK (Partner Sign In) | 200 OK (Partner Sign In) | Verified |
| `GET /login` | AJAX Fragment | 200 OK (Fragment) | 200 OK (Fragment) | Verified |
| `POST /login` (error) | Form POST | 303 Redirect to `/` ❌ | **303 Redirect to `/login`** ✅ | Verified |
| `GET /admin/login` | Direct HTML | 200 OK (Staff Sign In) | 200 OK (Staff Sign In) | Verified |
| `GET /admin/login` | AJAX Fragment | 200 OK (Fragment) | 200 OK (Fragment) | Verified |
| `POST /admin/login` (error) | Form POST | 303 Redirect to `/` ❌ | **303 Redirect to `/admin/login`** ✅ | Verified |
| `GET /register/verify` (no state) | Direct / AJAX | 302 Redirect to `/register` | 302 Redirect to `/register` | Verified (State guard) |
| `GET /login/verify` (no state) | Direct / AJAX | 302 Redirect to `/login` | 302 Redirect to `/login` | Verified (State guard) |
| `GET /login` (authenticated) | Direct / AJAX | 302 Redirect to `/` | 302 Redirect to `/` | Verified (Auth guard) |

### B. Automated Test Suite Results
- **PHP Syntax Checks**:
  ```text
  No syntax errors detected in app/Controllers/BaseController.php
  No syntax errors detected in app/Controllers/Registration.php
  No syntax errors detected in app/Controllers/UserAuth.php
  No syntax errors detected in app/Controllers/AdminAuth.php
  ```
- **PHPUnit 10 Unit Tests (`vendor/bin/phpunit tests/unit`)**:
  ```text
  Tests: 43, Assertions: 146, Warnings: 1 (no code coverage driver available).
  OK (100% passed)
  ```
- **Spark Routes (`php spark routes`)**:
  All 22 routes verified active with `csrf` and `secureheaders` filters intact.

---

## 7. Security Invariants Preserved

1. **No Database Alterations**: Zero tables, columns, or user records were altered or deleted.
2. **CSRF Protection Intact**: Global `csrf` filter remains strictly enforced on all POST endpoints.
3. **Session Security Intact**: Session regeneration is preserved on login and state transitions to prevent session fixation.
4. **Anti-Enumeration Intact**: Generic error messaging ("Invalid email or password.") remains unchanged for unverified, non-existent, or rejected users.
5. **Rate Limiting Intact**: Throttlers for login attempts, admin attempts, and OTP verifications remain active.
6. **No Temporary Bypasses**: No mock bypasses or hardcoded shortcuts were introduced.

---

## 8. Current Project State

The authentication redirect issue is resolved. Manual verification in the browser confirms:
- Clicking "Register" loads `/register` and allows completing the registration flow.
- Clicking "Sign In" loads `/login` and allows completing the partner login flow.
- Clicking "Staff Login" / "Admin sign in" loads `/admin/login` and allows accessing admin console.
- All Phase 1 through Phase 4 deliverables are verified functional. The codebase is clean and ready for Phase 5 when authorized.
