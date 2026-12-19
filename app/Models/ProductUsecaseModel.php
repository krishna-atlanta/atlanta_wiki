<?php

namespace App\Models;

use CodeIgniter\Model;

class ProductUsecaseModel extends Model
{
    protected $table = 'product_usecase';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [];

    public function findActiveByProductId(int $productId): array
    {
        return $this->builder()->select('id, title, name, category, introduction, img')
            ->where(['product_id' => $productId, 'status' => 1])->orderBy('id', 'ASC')->get()->getResultArray();
    }
}
