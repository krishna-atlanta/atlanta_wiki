<?php

namespace App\Models;

use CodeIgniter\Model;

class ProductSpecificationModel extends Model
{
    protected $table = 'product_specification';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [];

    public function findActiveByProductId(int $productId): array
    {
        return $this->builder()->select('id, name, value, ordering')
            ->where(['product_id' => $productId, 'status' => 1])->orderBy('spec_id', 'ASC')->orderBy('id', 'ASC')->get()->getResultArray();
    }
}
