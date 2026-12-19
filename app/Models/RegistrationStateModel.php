<?php

namespace App\Models;

use CodeIgniter\Model;

class RegistrationStateModel extends Model
{
    protected $table = 'user_registration_states';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useAutoIncrement = true;
    protected $allowedFields = [
        'user_id',
        'state',
        'reviewed_by',
        'reviewed_at',
        'created_at',
        'updated_at',
    ];
}
