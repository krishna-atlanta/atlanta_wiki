<?php

namespace App\Models;

use CodeIgniter\Model;

class TrustedDeviceModel extends Model
{
    protected $table = 'trusted_devices';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useAutoIncrement = true;
    protected $allowedFields = [
        'user_id',
        'email',
        'device_token',
        'created_at',
        'expires_at',
    ];

    public const TOKEN_LIFETIME = 7776000; // 90 days in seconds (90 * 24 * 60 * 60)
    public const COOKIE_NAME = 'atlanta_remember';

    /**
     * Issues a new 90-day remember-me token, stores only its SHA-256 hash at rest,
     * and returns the raw token to be set in the HttpOnly cookie.
     */
    public function issueToken(int $userId, string $email): string
    {
        $rawToken = bin2hex(random_bytes(32));
        $hash = hash('sha256', $rawToken);

        $this->insert([
            'user_id'      => $userId,
            'email'        => strtolower(trim($email)),
            'device_token' => $hash,
            'created_at'   => date('Y-m-d H:i:s'),
            'expires_at'   => date('Y-m-d H:i:s', time() + self::TOKEN_LIFETIME),
        ]);

        return $rawToken;
    }

    /**
     * Finds an unexpired trusted device record by hashing the presented raw cookie token.
     */
    public function findValidByRawToken(string $rawToken): ?array
    {
        if (strlen($rawToken) < 32) {
            return null;
        }

        $hash = hash('sha256', $rawToken);

        return $this->where('device_token', $hash)
            ->where('expires_at >', date('Y-m-d H:i:s'))
            ->first();
    }

    /**
     * Rotates an existing trusted device token: invalidates old token hash,
     * issues a fresh raw token, stores its hash, and extends expiry to 90 days.
     */
    public function rotateToken(int $recordId, int $userId, string $email): string
    {
        $newRawToken = bin2hex(random_bytes(32));
        $newHash = hash('sha256', $newRawToken);

        $this->update($recordId, [
            'user_id'      => $userId,
            'email'        => strtolower(trim($email)),
            'device_token' => $newHash,
            'expires_at'   => date('Y-m-d H:i:s', time() + self::TOKEN_LIFETIME),
        ]);

        return $newRawToken;
    }

    /**
     * Revokes a specific remember-me token upon logout.
     */
    public function revokeByRawToken(string $rawToken): void
    {
        if (strlen($rawToken) < 32) {
            return;
        }

        $hash = hash('sha256', $rawToken);
        $this->where('device_token', $hash)->delete();
    }

    /**
     * Revokes all active remember-me sessions for a user (e.g. on account deactivation).
     */
    public function revokeAllForUser(int $userId): void
    {
        $this->where('user_id', $userId)->delete();
    }
}
