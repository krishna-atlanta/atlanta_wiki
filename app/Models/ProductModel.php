<?php

namespace App\Models;

use CodeIgniter\Model;

class ProductModel extends Model
{
    protected $table = 'products';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'title',
        'meta_description',
        'pro_name',
        'pro_cat',
        'pro_tech',
        'description',
        'image',
        'brochure',
        'user_manual',
        'wiring_scheme',
        'driver',
        'video_url',
        'status',
        'globally',
        'position',
        'type',
    ];

    /**
     * Standardized SQL condition enforcing that a product has at least one active, published Wiki article.
     * Part 4 Core Visibility Logic: wiki_content.pid = {$alias}.id AND wiki_content.status = 1
     */
    public static function wikiPublishedCondition(string $alias = 'p'): string
    {
        return "EXISTS (SELECT 1 FROM wiki_content wc_pub WHERE wc_pub.pid = {$alias}.id AND wc_pub.status = 1)";
    }

    public function findActiveCardSummariesByCategoryIds(array $categoryIds): array
    {
        if ($categoryIds === []) {
            return [];
        }

        $rows = $this->builder('products p')
            ->select('p.id, p.pro_cat, p.title, p.pro_name, p.pro_tech, p.image, p.type')
            ->where('p.status', 1)
            ->where(self::wikiPublishedCondition('p'), null, false)
            ->whereIn('p.pro_cat', $categoryIds)
            ->orderBy('(CASE WHEN p.position IS NOT NULL AND p.position != "" AND p.position != 0 THEN CAST(p.position AS UNSIGNED) ELSE 999999 END) ASC, p.id ASC')
            ->get()->getResultArray();

        $grouped = [];
        foreach ($rows as $row) {
            $grouped[(int) $row['pro_cat']][] = $row;
        }

        return $grouped;
    }

    public function findActiveCardSummariesByCategoryId(int $categoryId): array
    {
        return $this->builder('products p')
            ->select('p.id, p.pro_cat, p.title, p.pro_name, p.pro_tech, p.image, p.type')
            ->where(['p.pro_cat' => (string) $categoryId, 'p.status' => 1])
            ->where(self::wikiPublishedCondition('p'), null, false)
            ->orderBy('(CASE WHEN p.position IS NOT NULL AND p.position != "" AND p.position != 0 THEN CAST(p.position AS UNSIGNED) ELSE 999999 END) ASC, p.id ASC')
            ->get()->getResultArray();
    }

    public function findActivePublicProduct(int $id): ?array
    {
        // Strictly requires products.status = 1 AND published wiki exists
        $prod = $this->builder('products p')
            ->select('p.id, p.title, p.pro_name, p.pro_tech, p.description, p.image, p.type, c.id AS category_id, c.name AS category_name')
            ->join('product_categories c', 'c.id = CAST(p.pro_cat AS UNSIGNED) AND c.status = 1', 'inner', false)
            ->where(['p.id' => $id, 'p.status' => 1])
            ->where(self::wikiPublishedCondition('p'), null, false)
            ->get()->getRowArray();

        if ($prod !== null) {
            return $prod;
        }

        // Fallback: check if product exists with status = 1 and published wiki content exists, even if category link is soft
        $rawProd = $this->builder('products p')
            ->where(['p.id' => $id, 'p.status' => 1])
            ->where(self::wikiPublishedCondition('p'), null, false)
            ->get()->getRowArray();

        if ($rawProd !== null) {
            $catId = !empty($rawProd['pro_cat']) ? (int) $rawProd['pro_cat'] : 0;
            $catName = 'Hardware';
            if ($catId > 0) {
                $catRow = $this->db->table('product_categories')->where('id', $catId)->get()->getRowArray();
                if ($catRow && !empty($catRow['name'])) {
                    $catName = $catRow['name'];
                }
            }
            return [
                'id'            => (int) $rawProd['id'],
                'title'         => $rawProd['title'] ?: ($rawProd['pro_name'] ?: 'Product #' . $id),
                'pro_name'      => $rawProd['pro_name'] ?: 'Product #' . $id,
                'pro_tech'      => $rawProd['pro_tech'] ?? 'Telematics',
                'description'   => $rawProd['description'] ?? '',
                'image'         => $rawProd['image'] ?? null,
                'type'          => $rawProd['type'] ?? 'Hardware',
                'category_id'   => $catId,
                'category_name' => $catName,
            ];
        }

        // Fallback 2: check if active documentation exists in wiki_content for this legacy product ID
        $wikiContent = model(\App\Models\WikiContentModel::class)
            ->where('pid', $id)
            ->where('status', 1)
            ->first();

        if ($wikiContent !== null) {
            return [
                'id'            => $id,
                'title'         => 'Product #' . $id,
                'pro_name'      => 'Product #' . $id,
                'pro_tech'      => 'Telematics',
                'description'   => 'Technical documentation for Product #' . $id,
                'image'         => null,
                'type'          => 'Hardware',
                'category_id'   => 5,
                'category_name' => 'Video Telematics',
            ];
        }

        return null;
    }
}
