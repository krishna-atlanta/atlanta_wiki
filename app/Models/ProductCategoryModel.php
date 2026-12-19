<?php

namespace App\Models;

use CodeIgniter\Model;

class ProductCategoryModel extends Model
{
    protected $table = 'product_categories';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'title',
        'meta_description',
        'name',
        'short_description',
        'features_img',
        'status',
        'row_created',
    ];

    public function findActiveSummaries(): array
    {
        return $this->builder()
            ->select('id, name, title, short_description, features_img, status')
            ->where('status', 1)
            ->orderBy('id', 'ASC')
            ->get()->getResultArray();
    }

    public function findActiveSummary(int $id): ?array
    {
        return $this->builder()
            ->select('id, name, title, short_description, features_img, status')
            ->where(['id' => $id, 'status' => 1])
            ->get()->getRowArray();
    }
}
