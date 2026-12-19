<?php

namespace App\Models;

use CodeIgniter\Model;

class OtpChallengeModel extends Model
{
    protected $table = 'email_otp_challenges';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useAutoIncrement = true;
    protected $allowedFields = [
        'user_id',
        'purpose',
        'otp_hash',
        'expires_at',
        'attempts',
        'sent_at',
        'invalidated_at',
        'created_at',
    ];

    public function active(int $id, string $purpose = 'EMAIL_VERIFICATION'): ?array
    {
        return $this->where('user_id', $id)
            ->where('purpose', $purpose)
            ->where('invalidated_at', null)
            ->orderBy('id', 'DESC')
            ->first();
    }
}
