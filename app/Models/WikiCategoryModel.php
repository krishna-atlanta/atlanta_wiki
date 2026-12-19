<?php

namespace App\Models;

use CodeIgniter\Model;

class WikiCategoryModel extends Model
{
    protected $table = 'wiki_category';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'product_id',
        'name',
        'slug',
        'description',
        'icon',
        'status',
        'created_on',
        'sort_order',
        'updated_at',
    ];

    public function findActive(): array
    {
        return $this->builder()
            ->select('id, product_id, name, slug, description, icon, sort_order, status')
            ->where('status', 1)
            ->orderBy('sort_order', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();
    }

    /**
     * Finds active categories that belong to or contain documentation for a specific product.
     * Also counts the active articles available under each category for this product.
     *
     * @return list<array<string, mixed>>
     */
    public function findActiveByProductId(int $productId): array
    {
        $db = $this->db;

        $sql = "
            SELECT 
                wc.id,
                wc.name,
                wc.slug,
                wc.description,
                wc.icon,
                wc.sort_order,
                wc.status,
                COALESCE(article_counts.article_count, 0) AS article_count,
                COALESCE(subcat_counts.subcat_count, 0) AS subcat_count
            FROM wiki_category wc
            LEFT JOIN (
                SELECT wiki_category, COUNT(*) AS article_count
                FROM wiki_content
                WHERE pid = ? AND status = 1
                GROUP BY wiki_category
            ) AS article_counts ON article_counts.wiki_category = wc.id
            LEFT JOIN (
                SELECT wiki_category, COUNT(*) AS subcat_count
                FROM wiki_subcategory
                WHERE pid = ? AND status = 1
                GROUP BY wiki_category
            ) AS subcat_counts ON subcat_counts.wiki_category = wc.id
            WHERE wc.status = 1
              AND (
                  wc.product_id = ?
                  OR article_counts.article_count > 0
                  OR subcat_counts.subcat_count > 0
              )
            ORDER BY wc.sort_order ASC, wc.id ASC
        ";

        return $db->query($sql, [$productId, $productId, $productId])->getResultArray();
    }

    /**
     * Finds active categories formatted for admin select dropdowns.
     *
     * @return list<array<string, mixed>>
     */
    public function findForProductSelection(?int $productId = null): array
    {
        $builder = $this->builder()->select('id, product_id, name, slug, sort_order, status');
        if ($productId !== null && $productId > 0) {
            $builder->groupStart()
                ->where('product_id', $productId)
                ->orWhere('product_id IS NULL')
                ->orWhere('product_id', 0)
                ->orWhereIn('id', static function ($subQuery) use ($productId) {
                    $subQuery->select('wiki_category')
                        ->from('wiki_subcategory')
                        ->where('pid', $productId);
                })
                ->groupEnd();
        }

        return $builder->orderBy('sort_order', 'ASC')->orderBy('name', 'ASC')->get()->getResultArray();
    }

    public function getByProductAndSlug(int $productId, string $slug): ?array
    {
        $categories = $this->findActiveByProductId($productId);
        foreach ($categories as $cat) {
            if ($cat['slug'] === $slug || (string) $cat['id'] === $slug) {
                return $cat;
            }
        }

        return null;
    }

    /**
     * Metric statistics for Category management.
     *
     * @return array{total: int, active: int, inactive: int}
     */
    public function getStats(): array
    {
        $total = (int) $this->countAllResults();
        $active = (int) $this->where('status', 1)->countAllResults();
        $inactive = max(0, $total - $active);

        return [
            'total'    => $total,
            'active'   => $active,
            'inactive' => $inactive,
        ];
    }

    /**
     * Finds categories with joined subcategory count and article count.
     *
     * @return list<array<string, mixed>>
     */
    public function findForManagement(?string $search = null, ?int $status = null): array
    {
        $sql = "
            SELECT 
                wc.*,
                COALESCE(sc.subcat_count, 0) AS subcat_count,
                COALESCE(ac.article_count, 0) AS article_count
            FROM wiki_category wc
            LEFT JOIN (
                SELECT wiki_category, COUNT(*) AS subcat_count
                FROM wiki_subcategory
                GROUP BY wiki_category
            ) sc ON sc.wiki_category = wc.id
            LEFT JOIN (
                SELECT wiki_category, COUNT(*) AS article_count
                FROM wiki_content
                GROUP BY wiki_category
            ) ac ON ac.wiki_category = wc.id
            WHERE 1=1
        ";
        $params = [];

        if ($status !== null) {
            $sql .= " AND wc.status = ?";
            $params[] = $status;
        }

        if ($search !== null && trim($search) !== '') {
            $sql .= " AND (wc.name LIKE ? OR wc.description LIKE ? OR wc.slug LIKE ?)";
            $term = '%' . trim($search) . '%';
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
        }

        $sql .= " ORDER BY wc.sort_order ASC, wc.id ASC";

        return $this->db->query($sql, $params)->getResultArray();
    }

    /**
     * Finds single category by ID with joined counts.
     */
    public function findWithCounts(int $id): ?array
    {
        $sql = "
            SELECT 
                wc.*,
                COALESCE(sc.subcat_count, 0) AS subcat_count,
                COALESCE(ac.article_count, 0) AS article_count
            FROM wiki_category wc
            LEFT JOIN (
                SELECT wiki_category, COUNT(*) AS subcat_count
                FROM wiki_subcategory
                WHERE wiki_category = ?
            ) sc ON 1=1
            LEFT JOIN (
                SELECT wiki_category, COUNT(*) AS article_count
                FROM wiki_content
                WHERE wiki_category = ?
            ) ac ON 1=1
            WHERE wc.id = ?
            LIMIT 1
        ";

        $res = $this->db->query($sql, [$id, $id, $id])->getResultArray();
        return !empty($res) ? $res[0] : null;
    }
}
