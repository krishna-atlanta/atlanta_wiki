<?php

namespace Tests\Unit;

use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class PasswordEyeToggleTest extends CIUnitTestCase
{
    public function testLoginPageRendersPasswordToggleAndForgotPasswordLink(): void
    {
        $html = view('auth/login', [
            'pageTitle' => 'Partner Sign In',
            'isAjax'    => false,
        ]);

        // Forgot password link
        $this->assertStringContainsString('href="' . site_url('forgot-password') . '"', $html);
        $this->assertStringContainsString('Forgot Password?', $html);

        // Password toggle wrapper and button
        $this->assertStringContainsString('password-input-wrapper', $html);
        $this->assertStringContainsString('password-toggle-btn', $html);
        $this->assertStringContainsString('type="button"', $html);
        $this->assertStringContainsString('eye-icon', $html);
        $this->assertStringContainsString('eye-off-icon d-none', $html);
        $this->assertStringContainsString('id="userPassword"', $html);
        $this->assertStringContainsString('type="password"', $html);
    }

    public function testRegistrationPageRendersPasswordTogglesForBothFields(): void
    {
        $html = view('registration/form', [
            'pageTitle' => 'Partner Registration',
            'isAjax'    => false,
        ]);

        // Both password fields have wrapper and toggle buttons
        $this->assertSame(2, substr_count($html, 'password-input-wrapper'));
        $this->assertSame(2, substr_count($html, 'password-toggle-btn'));
        $this->assertStringContainsString('id="regPassword"', $html);
        $this->assertStringContainsString('id="regConfirmPassword"', $html);
    }

    public function testResetPasswordPageRendersPasswordTogglesForBothFields(): void
    {
        $html = view('auth/reset_password', [
            'pageTitle' => 'Reset Password',
            'token'     => 'test_sample_token_value_123',
            'email'     => 'partner@example.com',
            'isAjax'    => false,
        ]);

        $this->assertSame(2, substr_count($html, 'password-input-wrapper'));
        $this->assertSame(2, substr_count($html, 'password-toggle-btn'));
        $this->assertStringContainsString('id="newPassword"', $html);
        $this->assertStringContainsString('id="confirmPassword"', $html);
        $this->assertStringContainsString('value="test_sample_token_value_123"', $html);
        $this->assertStringContainsString('partner@example.com', $html);
    }

    public function testAdminLoginPageRendersPasswordToggle(): void
    {
        $html = view('admin/login', [
            'pageTitle' => 'Staff & Admin Sign In',
            'isAjax'    => false,
        ]);

        $this->assertStringContainsString('password-input-wrapper', $html);
        $this->assertStringContainsString('password-toggle-btn', $html);
        $this->assertStringContainsString('id="adminPassword"', $html);
    }

    public function testForgotPasswordPageRendersResponsivePortalCard(): void
    {
        $html = view('auth/forgot_password', [
            'pageTitle' => 'Forgot Password',
            'isAjax'    => false,
        ]);

        $this->assertStringContainsString('Forgot Password', $html);
        $this->assertStringContainsString('auth-card', $html);
        $this->assertStringContainsString('action="' . site_url('forgot-password') . '"', $html);
        $this->assertStringContainsString('id="resetEmail"', $html);
        $this->assertStringContainsString('type="email"', $html);
        $this->assertStringContainsString(site_url('login'), $html);
    }

    public function testCssContainsPasswordToggleStyles(): void
    {
        $css = file_get_contents(FCPATH . 'assets/css/portal.css');
        $this->assertStringContainsString('.password-input-wrapper', $css);
        $this->assertStringContainsString('.password-toggle-btn', $css);
        $this->assertStringContainsString('padding-right: 2.75rem', $css);
    }

    public function testJavascriptContainsDelegatedToggleHandler(): void
    {
        $js = file_get_contents(FCPATH . 'assets/js/portal.js');
        $this->assertStringContainsString('.password-toggle-btn', $js);
        $this->assertStringContainsString("getAttribute('type') === 'password'", $js);
        $this->assertStringContainsString("setAttribute('type', isPassword ? 'text' : 'password')", $js);
    }
}

