<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class EmailDiagnose extends BaseCommand
{
    protected $group       = 'Email';
    protected $name        = 'email:diagnose';
    protected $description = 'Safely probe Gmail SMTP connectivity, environment credentials, and server network status.';
    protected $usage       = 'email:diagnose [--to=<email>]';
    protected $arguments   = [];
    protected $options     = [
        '--to' => 'Optional recipient email address for diagnostic probe (defaults to configured SMTP user).',
    ];

    public function run(array $params)
    {
        CLI::write('=====================================================', 'yellow');
        CLI::write(' Atlanta Wiki CI4 - Gmail SMTP Live Server Diagnostic', 'yellow');
        CLI::write('=====================================================' . PHP_EOL);

        $config = config('Email');

        // 1. Configuration & .env loading check
        CLI::write('[1/3] Checking Email Configuration & Environment Variables...', 'white');

        $hasHost = ! empty($config->SMTPHost);
        $hasUser = ! empty($config->SMTPUser);
        $hasPass = ! empty($config->SMTPPass);
        $passLength = strlen((string) $config->SMTPPass);

        CLI::table([
            ['Setting', 'Current Value', 'Status'],
            ['Protocol', $config->protocol, $config->protocol === 'smtp' ? 'OK' : 'WARNING (expected smtp)'],
            ['SMTP Host', $config->SMTPHost ?: '[EMPTY]', $hasHost ? 'OK' : 'MISSING'],
            ['SMTP Port', (string) $config->SMTPPort, in_array($config->SMTPPort, [587, 465], true) ? 'OK' : 'UNUSUAL'],
            ['SMTP Crypto', $config->SMTPCrypto ?: '[NONE]', ($config->SMTPPort === 587 && $config->SMTPCrypto === 'tls') || ($config->SMTPPort === 465 && $config->SMTPCrypto === 'ssl') ? 'OK' : 'CHECK (587->tls, 465->ssl)'],
            ['SMTP User', $config->SMTPUser ?: '[EMPTY]', $hasUser ? 'OK' : 'MISSING'],
            ['SMTP Pass', $hasPass ? '[CONFIGURED: ' . $passLength . ' chars]' : '[EMPTY]', $hasPass ? 'OK' : 'MISSING'],
            ['From Email', $config->fromEmail ?: '[EMPTY]', ! empty($config->fromEmail) ? 'OK' : 'MISSING'],
            ['From Name', $config->fromName ?: '[EMPTY]', ! empty($config->fromName) ? 'OK' : 'MISSING'],
        ]);

        if (! $hasHost || ! $hasUser || ! $hasPass) {
            CLI::error('CRITICAL CONFIGURATION ERROR: One or more required SMTP settings are missing from .env.');
            CLI::write('Ensure your .env file in the project root contains:');
            CLI::write('  email.protocol = \'smtp\'');
            CLI::write('  email.SMTPHost = \'smtp.gmail.com\'');
            CLI::write('  email.SMTPPort = 587');
            CLI::write('  email.SMTPUser = \'your-gmail-account@gmail.com\'');
            CLI::write('  email.SMTPPass = \'your-16-char-app-password\'');
            CLI::write('  email.SMTPCrypto = \'tls\'');
            return 1;
        }

        // 2. Hosting Server Outbound Socket Connectivity Check
        CLI::write(PHP_EOL . '[2/3] Checking Live Server Outbound Network Ports to Google...', 'white');

        $probes = [
            ['host' => 'smtp.gmail.com', 'port' => 587, 'desc' => 'Port 587 (Submission / STARTTLS)'],
            ['host' => 'smtp.gmail.com', 'port' => 465, 'desc' => 'Port 465 (SMTPS / SSL)'],
        ];

        $portsOpen = 0;
        foreach ($probes as $probe) {
            $errno  = 0;
            $errstr = '';
            $t0     = microtime(true);
            $fp     = @fsockopen($probe['host'], $probe['port'], $errno, $errstr, 5);
            $dt     = round((microtime(true) - $t0) * 1000, 2);

            if ($fp) {
                $greeting = trim((string) fgets($fp, 512));
                fclose($fp);
                $portsOpen++;
                CLI::write(sprintf('  [OK] %s - Connected in %sms. Greeting: %s', $probe['desc'], $dt, $greeting), 'green');
            } else {
                CLI::write(sprintf('  [BLOCKED] %s in %sms. Error #%d: %s', $probe['desc'], $dt, $errno, $errstr), 'red');
            }
        }

        if ($portsOpen === 0) {
            CLI::error(PHP_EOL . 'ROOT CAUSE DETECTED: HOSTING SERVER FIREWALL IS BLOCKING ALL OUTBOUND SMTP PORTS!');
            CLI::write('Your hosting server cannot establish an outgoing TCP connection to smtp.gmail.com on ports 587 or 465.');
            CLI::write('Common causes on live servers:');
            CLI::write('  1. cPanel / WHM: "SMTP Restrictions" is enabled. (WHM -> Tweak Settings -> Restrict outgoing SMTP to root/exim).');
            CLI::write('  2. Cloud Firewall (AWS EC2 / DigitalOcean / Linode / Vultr): Outbound port 587 or 465 egress rule is blocked.');
            CLI::write('  3. Server iptables / ufw firewall is blocking outbound connections.');
            CLI::write('Contact your hosting provider or open an outbound firewall rule for TCP port 587/465.');
            return 1;
        }

        // 3. CI4 Email Transport Dispatch Probe
        CLI::write(PHP_EOL . '[3/3] Sending Diagnostic Probe Email through CodeIgniter 4...', 'white');

        $toEmail = $params['to'] ?? CLI::getOption('to') ?? $config->SMTPUser;
        $toEmail = trim((string) $toEmail);

        $mailer = service('email', $config, false);
        $mailer->setFrom($config->fromEmail, $config->fromName);
        $mailer->setTo($toEmail);
        $mailer->setSubject('Atlanta Wiki SMTP Live Probe - ' . date('Y-m-d H:i:s'));
        $mailer->setMessage("Atlanta Systems Wiki Portal\nSMTP connectivity probe successfully verified at " . date('Y-m-d H:i:s') . ".\nHost: {$config->SMTPHost}:{$config->SMTPPort}\nProtocol: {$config->SMTPCrypto}");

        $sent = $mailer->send(false);
        $rawDebugger = (string) $mailer->printDebugger(['headers']);

        // Thoroughly scrub credentials from output
        $toRedact = array_filter([
            $config->SMTPPass,
            str_replace(' ', '', $config->SMTPPass),
            ! empty($config->SMTPPass) ? base64_encode($config->SMTPPass) : '',
            ! empty($config->SMTPPass) ? base64_encode(str_replace(' ', '', $config->SMTPPass)) : '',
        ]);
        $sanitized = str_replace($toRedact, '[REDACTED_SECRET]', $rawDebugger);
        $sanitized = preg_replace('/(password|pass|auth|secret)[^\r\n]*/i', '[REDACTED]', strip_tags($sanitized));
        $cleanDiag = trim(preg_replace('/\s+/', ' ', $sanitized));

        if ($sent) {
            CLI::write('  [SUCCESS] Email dispatched and accepted by Google SMTP server (250 OK)!', 'green');
            CLI::write("  Recipient: {$toEmail}");
            log_message('info', "EmailDiagnose: Successful SMTP probe sent to [{$toEmail}].");
            return 0;
        }

        CLI::error('  [FAILED] CodeIgniter 4 Email dispatch returned failure.');
        CLI::write('  Sanitized Diagnostic Output:', 'yellow');
        CLI::write('  ' . $cleanDiag);

        // Classify root cause
        if (str_contains($cleanDiag, '535') || str_contains($cleanDiag, 'BadCredentials') || str_contains($cleanDiag, '5.7.8')) {
            CLI::error(PHP_EOL . 'ROOT CAUSE: GMAIL AUTHENTICATION FAILURE (BadCredentials)');
            CLI::write('Google rejected the email address or password.');
            CLI::write('Steps to resolve:');
            CLI::write('  1. You must use a 16-character Google Account App Password, NOT your regular Google account password.');
            CLI::write('  2. Enable 2-Step Verification on the Google account.');
            CLI::write('  3. Visit: https://myaccount.google.com/apppasswords and generate an App Password.');
            CLI::write('  4. Set `email.SMTPPass = \'xxxx xxxx xxxx xxxx\'` in your .env file.');
        } elseif (str_contains($cleanDiag, '10060') || str_contains($cleanDiag, 'timed out') || str_contains($cleanDiag, 'Connection refused')) {
            CLI::error(PHP_EOL . 'ROOT CAUSE: CONNECTION TIMEOUT / HOSTING NETWORK BLOCK');
            CLI::write('The server timed out trying to reach smtp.gmail.com. Check your live server firewall/hosting restrictions.');
        } else {
            CLI::error(PHP_EOL . 'ROOT CAUSE: SMTP PROTOCOL / NEGOTIATION ERROR');
            CLI::write('Review the sanitized diagnostic above for exact SMTP code.');
        }

        log_message('error', "EmailDiagnose: SMTP probe failed. Diagnostic: {$cleanDiag}");
        return 1;
    }
}

