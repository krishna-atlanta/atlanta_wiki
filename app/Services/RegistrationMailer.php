<?php

namespace App\Services;

class RegistrationMailer
{
    private function send(string $email, string $subject, string $message): bool
    {
        $config = config('Email');

        // Check if SMTP is configured when SMTP protocol is requested
        if ($config->protocol === 'smtp' && (! $config->SMTPHost || ! $config->SMTPUser || ! $config->SMTPPass)) {
            log_message('error', 'RegistrationMailer: Incomplete SMTP configuration in environment (SMTPHost, SMTPUser, or SMTPPass is missing).');
            return false;
        }

        $fromEmail = $config->fromEmail ?: 'noreply@atlantasys.com';
        $fromName  = $config->fromName ?: 'Atlanta Systems';

        // Use unshared email service instance to ensure clean state per message
        $mailer = service('email', null, false);
        $mailer->setFrom($fromEmail, $fromName)
            ->setTo($email)
            ->setSubject($subject)
            ->setMessage($message);

        $sent = @$mailer->send(false);

        if (! $sent) {
            // Safe diagnostic extraction: omit headers, subject, and body (which contains plaintext OTP / tokens)
            $recipientDomain = substr(strrchr($email, '@') ?: '', 1);
            $rawDebugger     = (string) $mailer->printDebugger([]);

            // Explicitly scrub configured credentials and base64 hashes from debug output
            $toRedact = array_filter([
                $config->SMTPPass,
                str_replace(' ', '', $config->SMTPPass),
                ! empty($config->SMTPPass) ? base64_encode($config->SMTPPass) : '',
                ! empty($config->SMTPPass) ? base64_encode(str_replace(' ', '', $config->SMTPPass)) : '',
            ]);
            $sanitized = str_replace($toRedact, '[REDACTED_SECRET]', $rawDebugger);
            $cleaned   = preg_replace('/(password|pass|auth|secret)[^\r\n]*/i', '[REDACTED]', strip_tags($sanitized));
            $safeDiag  = trim(preg_replace('/\s+/', ' ', $cleaned));

            // Classify failure category for root cause diagnosis
            $category = 'UNKNOWN_SMTP_FAILURE';
            if (preg_match('/(10060|timed?\s*out|Connection\s*refused|Unable\s*to\s*connect|failed\s*to\s*connect|network\s*is\s*unreachable)/i', $safeDiag)) {
                $category = 'HOSTING_SERVER_PORT_BLOCKED_OR_TIMEOUT';
            } elseif (preg_match('/(535|534|BadCredentials|Username\s*and\s*Password\s*not\s*accepted|noSMTPAuth)/i', $safeDiag)) {
                $category = 'GMAIL_AUTHENTICATION_CREDENTIALS_REJECTED';
            } elseif (preg_match('/(stream_socket_enable_crypto|certificate|STARTTLS|SSL)/i', $safeDiag)) {
                $category = 'TLS_SSL_NEGOTIATION_OR_CERTIFICATE_ERROR';
            }

            log_message(
                'error',
                "RegistrationMailer [DIAGNOSTIC]: Email dispatch failed to recipient domain [{$recipientDomain}]. "
                . "Target: {$config->protocol}://{$config->SMTPHost}:{$config->SMTPPort} (Crypto: {$config->SMTPCrypto}). "
                . "Category: [{$category}]. Safe diagnostic: "
                . ($safeDiag !== '' ? $safeDiag : 'Transport returned failure without debug messages.')
            );

            return false;
        }

        $recipientDomain = substr(strrchr($email, '@') ?: '', 1);
        log_message('info', "RegistrationMailer: Email dispatched successfully to recipient domain [{$recipientDomain}].");

        return true;
    }

    public function otp(string $email, string $name, string $otp): bool
    {
        return $this->send(
            $email,
            'Verify your Atlanta Systems account',
            "Hello {$name},\n\nYour verification code is {$otp}. It expires in 10 minutes. Do not share this code with anyone."
        );
    }

    public function loginOtp(string $email, string $name, string $otp): bool
    {
        return $this->send(
            $email,
            'Atlanta Systems Login Verification Code',
            "Hello {$name},\n\nYour login verification code is {$otp}. It expires in 10 minutes. If you did not attempt to sign in, please secure your account immediately."
        );
    }

    public function approval(string $email, string $name): bool
    {
        return $this->send(
            $email,
            'Your Atlanta Systems account is approved',
            "Hello {$name},\n\nYour partner documentation access request has been approved. You may now access technical manuals and hardware resources."
        );
    }

    public function rejection(string $email, string $name): bool
    {
        return $this->send(
            $email,
            'Atlanta Systems registration update',
            "Hello {$name},\n\nThank you for your interest in Atlanta Systems. Unfortunately, your documentation access request was not approved at this time."
        );
    }

    public function passwordReset(string $email, string $name, string $resetUrl): bool
    {
        return $this->send(
            $email,
            'Reset your Atlanta Systems password',
            "Hello {$name},\n\nWe received a request to reset your password for the Atlanta Systems partner portal.\n\nPlease click the link below to set a new password:\n{$resetUrl}\n\nThis link is valid for 1 hour and can only be used once.\n\nIf you did not request a password reset, you can safely ignore this email; your account remains secure."
        );
    }
}
