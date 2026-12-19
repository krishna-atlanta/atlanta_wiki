<?php

namespace App\Models;

use CodeIgniter\Model;

class RegistrationUserModel extends Model
{
    protected $table = 'users';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useAutoIncrement = true;
    protected $allowedFields = [
        'name',
        'email',
        'phone',
        'password',
        'otp',
        'is_verified',
        'status',
        'created_at',
        'otp_expiry',
        'otp_attempts',
    ];

    public function byEmail(string $email): ?array
    {
        return $this->where('email', strtolower(trim($email)))->first();
    }
}
