<?php

namespace App\Models;

use CodeIgniter\Model;

class WikiSubcategoryModel extends Model
{
    protected $table = 'wiki_subcategory';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'pid',
        'wiki_category',
        'subcategory',
        'slug',
        'description',
        'status',
        'created_on',
        'sort_order',
        'updated_at',
    ];

    /**
     * Finds active subcategories for a given product and category,
     * including article count.
     *
     * @return list<array<string, mixed>>
     */
    public function findActiveByProductAndCategory(int $productId, int $categoryId): array
    {
        $sql = "
            SELECT 
                ws.id,
                ws.pid,
                ws.wiki_category,
                ws.subcategory,
                ws.slug,
                ws.description,
                ws.sort_order,
                ws.status,
                COALESCE(ac.article_count, 0) AS article_count
            FROM wiki_subcategory ws
            LEFT JOIN (
                SELECT CAST(wiki_subcategory AS UNSIGNED) AS sub_id, COUNT(*) AS article_count
                FROM wiki_content
                WHERE pid = ? AND wiki_category = ? AND status = 1
                GROUP BY wiki_subcategory
            ) AS ac ON ac.sub_id = ws.id
            WHERE ws.pid = ? AND ws.wiki_category = ? AND ws.status = 1
            ORDER BY ws.sort_order ASC, ws.id ASC
        ";

        return $this->db->query($sql, [$productId, $categoryId, $productId, $categoryId])->getResultArray();
    }

    public function getByProductCategoryAndSlug(int $productId, int $categoryId, string $slug): ?array
    {
        $subcategories = $this->findActiveByProductAndCategory($productId, $categoryId);
        foreach ($subcategories as $sub) {
            if ($sub['slug'] === $slug || (string) $sub['id'] === $slug) {
                return $sub;
            }
        }

        return null;
    }

    /**
     * Finds subcategories with Product and Category names joined for admin console.
     *
     * @return list<array<string, mixed>>
     */
    public function findForAdmin(?int $productId = null, ?int $categoryId = null, ?string $search = null): array
    {
        $builder = $this->builder('wiki_subcategory ws')
            ->select('ws.*, p.pro_name AS product_name, wc.name AS category_name')
            ->join('products p', 'p.id = ws.pid', 'left')
            ->join('wiki_category wc', 'wc.id = ws.wiki_category', 'left');

        if ($productId !== null && $productId > 0) {
            $builder->where('ws.pid', $productId);
        }
        if ($categoryId !== null && $categoryId > 0) {
            $builder->where('ws.wiki_category', $categoryId);
        }
        if ($search !== null && trim($search) !== '') {
            $search = trim($search);
            $builder->groupStart()
                ->like('ws.subcategory', $search)
                ->orLike('ws.description', $search)
                ->groupEnd();
        }

        return $builder->orderBy('ws.sort_order', 'ASC')->orderBy('ws.id', 'ASC')->get()->getResultArray();
    }

    /**
     * Statistics for Subcategory management.
     *
     * @return array{total: int, active: int, inactive: int}
     */
    public function getStats(?int $productId = null, ?int $categoryId = null): array
    {
        $builder = $this->builder();
        if ($productId !== null && $productId > 0) {
            $builder->where('pid', $productId);
        }
        if ($categoryId !== null && $categoryId > 0) {
            $builder->where('wiki_category', $categoryId);
        }

        $total = (int) $builder->countAllResults(false);
        $active = (int) $builder->where('status', 1)->countAllResults(false);
        $inactive = max(0, $total - $active);

        return [
            'total'    => $total,
            'active'   => $active,
            'inactive' => $inactive,
        ];
    }

    /**
     * Finds subcategories for dedicated management interface with Product, Category and Article counts.
     *
     * @return list<array<string, mixed>>
     */
    public function findForManagement(?int $productId = null, ?int $categoryId = null, ?string $search = null, ?int $status = null): array
    {
        $builder = $this->builder('wiki_subcategory ws')
            ->select('ws.*, p.pro_name AS product_name, p.title AS product_title, wc.name AS category_name, COALESCE(ac.article_count, 0) AS article_count')
            ->join('products p', 'p.id = ws.pid', 'left')
            ->join('wiki_category wc', 'wc.id = ws.wiki_category', 'left')
            ->join('(SELECT CAST(wiki_subcategory AS UNSIGNED) AS sub_id, COUNT(*) AS article_count FROM wiki_content GROUP BY wiki_subcategory) ac', 'ac.sub_id = ws.id', 'left');

        if ($productId !== null && $productId > 0) {
            $builder->where('ws.pid', $productId);
        }
        if ($categoryId !== null && $categoryId > 0) {
            $builder->where('ws.wiki_category', $categoryId);
        }
        if ($status !== null) {
            $builder->where('ws.status', $status);
        }
        if ($search !== null && trim($search) !== '') {
            $search = trim($search);
            $builder->groupStart()
                ->like('ws.subcategory', $search)
                ->orLike('ws.description', $search)
                ->orLike('p.pro_name', $search)
                ->orLike('wc.name', $search)
                ->groupEnd();
        }

        return $builder->orderBy('ws.sort_order', 'ASC')->orderBy('ws.id', 'ASC')->get()->getResultArray();
    }

    /**
     * Finds single subcategory with product and category details by ID.
     */
    public function findWithDetails(int $id): ?array
    {
        $builder = $this->builder('wiki_subcategory ws')
            ->select('ws.*, p.pro_name AS product_name, p.title AS product_title, wc.name AS category_name, COALESCE(ac.article_count, 0) AS article_count')
            ->join('products p', 'p.id = ws.pid', 'left')
            ->join('wiki_category wc', 'wc.id = ws.wiki_category', 'left')
            ->join('(SELECT CAST(wiki_subcategory AS UNSIGNED) AS sub_id, COUNT(*) AS article_count FROM wiki_content WHERE CAST(wiki_subcategory AS UNSIGNED) = ' . (int) $id . ') ac', 'ac.sub_id = ws.id', 'left')
            ->where('ws.id', $id);

        $row = $builder->get()->getRowArray();
        return $row ?: null;
    }
}
