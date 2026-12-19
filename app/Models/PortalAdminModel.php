<?php

namespace App\Models;

use CodeIgniter\Model;

class PortalAdminModel extends Model
{
    protected $table = 'portal_admins';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useAutoIncrement = true;
    protected $allowedFields = [
        'username',
        'password_hash',
        'role',
        'is_active',
        'created_at',
        'updated_at',
    ];

    public function active(string $username): ?array
    {
        return $this->where([
            'username'  => strtolower(trim($username)),
            'is_active' => 1,
        ])->first();
    }
}
