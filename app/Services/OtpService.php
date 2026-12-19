<?php

namespace App\Services;

use App\Models\OtpChallengeModel;
use RuntimeException;

class OtpService
{
    private const TTL = 600;      // 10 minutes expiry
    private const MAX = 5;        // Maximum 5 verification attempts
    private const COOLDOWN = 60;  // 60 seconds resend cooldown
    private const LIMIT = 3;      // Maximum 3 OTP issuances per hour

    public function issue(int $userId, string $purpose = 'EMAIL_VERIFICATION'): string
    {
        $challengeModel = model(OtpChallengeModel::class);
        $last = $challengeModel->active($userId, $purpose);

        if ($last && strtotime($last['sent_at']) > time() - self::COOLDOWN) {
            throw new RuntimeException('Please wait before requesting another code.');
        }

        $recent = $challengeModel->where('user_id', $userId)
            ->where('purpose', $purpose)
            ->where('sent_at >=', date('Y-m-d H:i:s', time() - 3600))
            ->countAllResults();

        if ($recent >= self::LIMIT) {
            throw new RuntimeException('Please try again later.');
        }

        $db = db_connect();

        // Invalidate any previously unverified active challenges for this user and purpose
        $db->table('email_otp_challenges')
            ->where('user_id', $userId)
            ->where('purpose', $purpose)
            ->where('invalidated_at', null)
            ->set(['invalidated_at' => date('Y-m-d H:i:s')])
            ->update();

        // Cryptographically secure 6-digit OTP
        $otp = (string) random_int(100000, 999999);

        $challengeModel->insert([
            'user_id'        => $userId,
            'purpose'        => $purpose,
            'otp_hash'       => password_hash($otp, PASSWORD_DEFAULT),
            'expires_at'     => date('Y-m-d H:i:s', time() + self::TTL),
            'attempts'       => 0,
            'sent_at'        => date('Y-m-d H:i:s'),
            'invalidated_at' => null,
            'created_at'     => date('Y-m-d H:i:s'),
        ]);

        return $otp;
    }

    public function verify(int $id, string $otp, string $purpose = 'EMAIL_VERIFICATION'): bool
    {
        $challengeModel = model(OtpChallengeModel::class);
        $c = $challengeModel->active($id, $purpose);

        if (! $c || strtotime($c['expires_at']) < time() || $c['attempts'] >= self::MAX) {
            return false;
        }

        $db = db_connect();

        if (! password_verify($otp, $c['otp_hash'])) {
            // Atomically increment attempts to prevent concurrency bypass
            $db->table('email_otp_challenges')
                ->where('id', $c['id'])
                ->set('attempts', 'attempts + 1', false)
                ->update();

            return false;
        }

        // Atomically invalidate challenge and mark as verified: only succeeds if it wasn't already invalidated
        $affected = $db->table('email_otp_challenges')
            ->where('id', $c['id'])
            ->where('invalidated_at', null)
            ->set([
                'invalidated_at' => date('Y-m-d H:i:s'),
                'purpose'        => $purpose . '_VERIFIED',
            ])
            ->update();

        return (bool) $affected;
    }
}
