<?php

namespace App\Models;

use CodeIgniter\Model;

class ProductImageModel extends Model
{
    protected $table = 'pro_image';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [];

    public function findByProductId(int $productId): array
    {
        return $this->builder()->select('id, pro_img')->where('pro_id', $productId)->orderBy('id', 'ASC')->get()->getResultArray();
    }
}
