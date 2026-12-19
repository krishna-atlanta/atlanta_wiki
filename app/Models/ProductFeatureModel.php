<?php

namespace App\Models;

use CodeIgniter\Model;

class ProductFeatureModel extends Model
{
    protected $table = 'product_feature';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [];

    public function findActiveByProductId(int $productId): array
    {
        return $this->builder()->select('id, feature_name, feature_description, image')
            ->where(['pro_id' => $productId, 'status' => 1])->orderBy('id', 'ASC')->get()->getResultArray();
    }
}
