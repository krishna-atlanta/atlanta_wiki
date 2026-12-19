<?php

namespace App\Models;

use CodeIgniter\Model;

class PasswordResetModel extends Model
{
    protected $table = 'password_resets';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useAutoIncrement = true;
    protected $allowedFields = [
        'email',
        'token',
        'created_at',
        'expires_at',
    ];

    public const TOKEN_LIFETIME = 3600; // 1 hour in seconds

    /**
     * Issues a new password reset token for the given email.
     * Cleans up existing tokens for this email, hashes the raw token,
     * stores only the SHA-256 hash at rest, and returns the raw token.
     */
    public function issueToken(string $email): string
    {
        $normalizedEmail = strtolower(trim($email));

        // Purge existing tokens for this email to enforce single-use / latest-only
        $this->where('email', $normalizedEmail)->delete();

        // Generate 32 cryptographically secure random bytes (64-character hex string)
        $rawToken = bin2hex(random_bytes(32));
        $hash = hash('sha256', $rawToken);

        $now = date('Y-m-d H:i:s');
        $expires = date('Y-m-d H:i:s', time() + self::TOKEN_LIFETIME);

        $this->insert([
            'email'      => $normalizedEmail,
            'token'      => $hash,
            'created_at' => $now,
            'expires_at' => $expires,
        ]);

        return $rawToken;
    }

    /**
     * Looks up an unexpired password reset record by hashing the raw token.
     */
    public function findValidByRawToken(string $rawToken): ?array
    {
        if (strlen($rawToken) < 32) {
            return null;
        }

        $hash = hash('sha256', $rawToken);

        return $this->where('token', $hash)
            ->where('expires_at >', date('Y-m-d H:i:s'))
            ->first();
    }

    /**
     * Consumes (invalidates) a reset token by raw token string.
     */
    public function consumeToken(string $rawToken): void
    {
        if (strlen($rawToken) < 32) {
            return;
        }

        $hash = hash('sha256', $rawToken);
        $record = $this->where('token', $hash)->first();

        if ($record) {
            // Invalidate all tokens for this email to prevent reuse
            $this->where('email', $record['email'])->delete();
        }
    }

    /**
     * Purges expired reset tokens from the table.
     */
    public function purgeExpired(): int
    {
        return $this->where('expires_at <=', date('Y-m-d H:i:s'))->delete() ? $this->db->affectedRows() : 0;
    }
}

