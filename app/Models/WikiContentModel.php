<?php

namespace App\Models;

use CodeIgniter\Model;

class WikiContentModel extends Model
{
    protected $table = 'wiki_content';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'title',
        'slug',
        'short_description',
        'meta_description',
        'pid',
        'wiki_category',
        'wiki_subcategory',
        'discription',
        'featured_image',
        'status',
        'created_on',
        'sort_order',
        'updated_at',
    ];

    public function findActiveTitlesByProductId(int $productId): array
    {
        return $this->builder()->select('id, title, slug, wiki_category, wiki_subcategory, sort_order')
            ->where(['pid' => $productId, 'status' => 1])
            ->orderBy('wiki_category', 'ASC')->orderBy('sort_order', 'ASC')->get()->getResultArray();
    }

    public function findActiveDocumentationByProductId(int $productId): array
    {
        return $this->builder('wiki_content w')
            ->select('w.id, w.title, w.slug, w.short_description, w.discription, w.sort_order, w.wiki_category, w.wiki_subcategory, wc.name AS category_name, wc.slug AS category_slug, ws.subcategory AS subcategory_name, ws.slug AS subcategory_slug')
            ->join('wiki_category wc', 'wc.id = w.wiki_category AND wc.status = 1', 'inner')
            ->join('wiki_subcategory ws', 'ws.id = CAST(w.wiki_subcategory AS UNSIGNED) AND ws.status = 1', 'left')
            ->where(['w.pid' => $productId, 'w.status' => 1])
            ->orderBy('wc.sort_order', 'ASC')
            ->orderBy('ws.sort_order', 'ASC')
            ->orderBy('w.sort_order', 'ASC')
            ->get()->getResultArray();
    }

    /**
     * Finds active articles under a specific product and category,
     * organized by subcategory sort_order and article sort_order.
     *
     * @return list<array<string, mixed>>
     */
    public function findActiveByProductAndCategory(int $productId, int $categoryId): array
    {
        return $this->builder('wiki_content w')
            ->select('w.id, w.pid, w.title, w.slug, w.short_description, w.discription, w.sort_order, w.wiki_category, w.wiki_subcategory, wc.name AS category_name, wc.slug AS category_slug, ws.subcategory AS subcategory_name, ws.slug AS subcategory_slug')
            ->join('wiki_category wc', 'wc.id = w.wiki_category AND wc.status = 1', 'inner')
            ->join('wiki_subcategory ws', 'ws.id = CAST(w.wiki_subcategory AS UNSIGNED) AND ws.status = 1', 'left')
            ->where(['w.pid' => $productId, 'w.wiki_category' => $categoryId, 'w.status' => 1])
            ->orderBy('ws.sort_order', 'ASC')
            ->orderBy('w.sort_order', 'ASC')
            ->orderBy('w.id', 'ASC')
            ->get()->getResultArray();
    }

    public function getArticleBySlugOrId(int $productId, int $categoryId, string|int $slugOrId): ?array
    {
        $builder = $this->builder('wiki_content w')
            ->select('w.*, wc.name AS category_name, wc.slug AS category_slug, ws.subcategory AS subcategory_name, ws.slug AS subcategory_slug')
            ->join('wiki_category wc', 'wc.id = w.wiki_category', 'left')
            ->join('wiki_subcategory ws', 'ws.id = CAST(w.wiki_subcategory AS UNSIGNED)', 'left')
            ->where(['w.pid' => $productId, 'w.wiki_category' => $categoryId, 'w.status' => 1]);

        if (is_numeric($slugOrId)) {
            $builder->where('w.id', (int) $slugOrId);
        } else {
            $builder->where('w.slug', (string) $slugOrId);
        }

        return $builder->get()->getRowArray();
    }

    /**
     * Finds articles for admin console with filtering and search.
     *
     * @return list<array<string, mixed>>
     */
    public function findForAdmin(
        ?int $productId = null,
        ?int $categoryId = null,
        ?int $subcategoryId = null,
        ?string $search = null,
        ?int $status = null,
        string $sortBy = 'default',
        string $sortDir = 'ASC'
    ): array {
        $builder = $this->builder('wiki_content w')
            ->select('w.id, w.title, w.slug, w.pid, w.wiki_category, w.wiki_subcategory, w.short_description, w.discription, w.status, w.sort_order, w.updated_at, w.created_on, p.pro_name AS product_name, wc.name AS category_name, ws.subcategory AS subcategory_name')
            ->join('products p', 'p.id = w.pid', 'left')
            ->join('wiki_category wc', 'wc.id = w.wiki_category', 'left')
            ->join('wiki_subcategory ws', 'ws.id = CAST(w.wiki_subcategory AS UNSIGNED)', 'left');

        if ($productId !== null && $productId > 0) {
            $builder->where('w.pid', $productId);
        }
        if ($categoryId !== null && $categoryId > 0) {
            $builder->where('w.wiki_category', $categoryId);
        }
        if ($subcategoryId !== null && $subcategoryId > 0) {
            $builder->where('w.wiki_subcategory', (string) $subcategoryId);
        }
        if ($status !== null && in_array($status, [0, 1], true)) {
            $builder->where('w.status', $status);
        }
        if ($search !== null && trim($search) !== '') {
            $search = trim($search);
            $builder->groupStart()
                ->like('w.title', $search)
                ->orLike('w.slug', $search)
                ->orLike('w.discription', $search)
                ->groupEnd();
        }

        $dir = strtoupper($sortDir) === 'DESC' ? 'DESC' : 'ASC';

        switch (strtolower(trim($sortBy))) {
            case 'title':
                $builder->orderBy('w.title', $dir)->orderBy('w.id', 'ASC');
                break;
            case 'sort_order':
            case 'order':
                $builder->orderBy('w.sort_order', $dir)->orderBy('w.id', 'ASC');
                break;
            case 'id':
                $builder->orderBy('w.id', $dir);
                break;
            case 'status':
                $builder->orderBy('w.status', $dir)->orderBy('w.sort_order', 'ASC');
                break;
            case 'product':
                $builder->orderBy('p.pro_name', $dir)->orderBy('w.sort_order', 'ASC');
                break;
            case 'category':
                $builder->orderBy('wc.name', $dir)->orderBy('w.sort_order', 'ASC');
                break;
            case 'date':
            case 'updated_at':
            case 'recent':
                $builder->orderBy('w.id', $dir);
                break;
            case 'default':
            default:
                $builder->orderBy('w.pid', 'ASC')
                    ->orderBy('wc.sort_order', 'ASC')
                    ->orderBy('w.sort_order', 'ASC')
                    ->orderBy('w.id', 'ASC');
                break;
        }

        return $builder->get()->getResultArray();
    }

    /**
     * Finds documentation grouped by unique Product + Main Category combinations.
     *
     * @return list<array<string, mixed>>
     */
    public function findGroupedForAdmin(
        ?int $productId = null,
        ?int $categoryId = null,
        ?int $subcategoryId = null,
        ?string $search = null,
        ?int $status = null,
        string $sortBy = 'default',
        string $sortDir = 'ASC'
    ): array {
        $builder = $this->builder('wiki_content w')
            ->select('
                w.pid,
                COALESCE(NULLIF(p.pro_name, ""), CONCAT("Product #", w.pid)) AS product_name,
                p.title AS product_title,
                p.image AS product_image,
                w.wiki_category,
                COALESCE(NULLIF(wc.name, ""), CONCAT("Category #", w.wiki_category)) AS category_name,
                wc.slug AS category_slug,
                wc.sort_order AS category_sort_order,
                COUNT(w.id) AS total_sections,
                COUNT(DISTINCT w.wiki_subcategory) AS total_subcategories,
                SUM(CASE WHEN w.status = 1 THEN 1 ELSE 0 END) AS published_count,
                SUM(CASE WHEN w.status = 0 THEN 1 ELSE 0 END) AS draft_count,
                MAX(COALESCE(w.updated_at, w.created_on)) AS last_updated
            ')
            ->join('products p', 'p.id = w.pid', 'left')
            ->join('wiki_category wc', 'wc.id = w.wiki_category', 'left')
            ->join('wiki_subcategory ws', 'ws.id = CAST(w.wiki_subcategory AS UNSIGNED)', 'left');

        if ($productId !== null && $productId > 0) {
            $builder->where('w.pid', $productId);
        }
        if ($categoryId !== null && $categoryId > 0) {
            $builder->where('w.wiki_category', $categoryId);
        }
        if ($subcategoryId !== null && $subcategoryId > 0) {
            $builder->where('w.wiki_subcategory', (string) $subcategoryId);
        }
        if ($status !== null && in_array($status, [0, 1], true)) {
            $builder->where('w.status', $status);
        }
        if ($search !== null && trim($search) !== '') {
            $search = trim($search);
            $builder->groupStart()
                ->like('w.title', $search)
                ->orLike('w.slug', $search)
                ->orLike('w.discription', $search)
                ->orLike('w.short_description', $search)
                ->orLike('p.pro_name', $search)
                ->orLike('p.title', $search)
                ->orLike('wc.name', $search)
                ->orLike('ws.subcategory', $search)
                ->groupEnd();
        }

        $builder->groupBy('w.pid, w.wiki_category');

        $dir = strtoupper($sortDir) === 'DESC' ? 'DESC' : 'ASC';

        switch (strtolower(trim($sortBy))) {
            case 'product':
                $builder->orderBy('p.pro_name', $dir)->orderBy('wc.sort_order', 'ASC');
                break;
            case 'category':
                $builder->orderBy('wc.name', $dir)->orderBy('p.pro_name', 'ASC');
                break;
            case 'sections':
            case 'order':
                $builder->orderBy('total_sections', $dir)->orderBy('p.pro_name', 'ASC');
                break;
            case 'status':
                $builder->orderBy('published_count', $dir)->orderBy('draft_count', $dir);
                break;
            case 'date':
            case 'updated_at':
            case 'recent':
                $builder->orderBy('last_updated', $dir);
                break;
            case 'default':
            default:
                $builder->orderBy('p.pro_name', 'ASC')
                    ->orderBy('wc.sort_order', 'ASC')
                    ->orderBy('w.pid', 'ASC');
                break;
        }

        return $builder->get()->getResultArray();
    }

    /**
     * Finds all individual articles under a specific Product and Main Category.
     *
     * @return list<array<string, mixed>>
     */
    public function findArticlesInGroup(
        int $productId,
        int $categoryId,
        ?int $status = null,
        ?string $search = null
    ): array {
        $builder = $this->builder('wiki_content w')
            ->select('
                w.id,
                w.title,
                w.slug,
                w.pid,
                w.wiki_category,
                w.wiki_subcategory,
                w.short_description,
                w.discription,
                w.status,
                w.sort_order,
                w.updated_at,
                w.created_on,
                COALESCE(NULLIF(p.pro_name, ""), CONCAT("Product #", w.pid)) AS product_name,
                p.title AS product_title,
                COALESCE(NULLIF(wc.name, ""), CONCAT("Category #", w.wiki_category)) AS category_name,
                COALESCE(NULLIF(ws.subcategory, ""), "General") AS subcategory_name,
                ws.slug AS subcategory_slug
            ')
            ->join('products p', 'p.id = w.pid', 'left')
            ->join('wiki_category wc', 'wc.id = w.wiki_category', 'left')
            ->join('wiki_subcategory ws', 'ws.id = CAST(w.wiki_subcategory AS UNSIGNED)', 'left')
            ->where('w.pid', $productId)
            ->where('w.wiki_category', $categoryId);

        if ($status !== null && in_array($status, [0, 1], true)) {
            $builder->where('w.status', $status);
        }

        if ($search !== null && trim($search) !== '') {
            $search = trim($search);
            $builder->groupStart()
                ->like('w.title', $search)
                ->orLike('w.slug', $search)
                ->orLike('w.short_description', $search)
                ->orLike('ws.subcategory', $search)
                ->groupEnd();
        }

        $builder->orderBy('ws.sort_order', 'ASC')
            ->orderBy('w.sort_order', 'ASC')
            ->orderBy('w.id', 'ASC');

        return $builder->get()->getResultArray();
    }

    /**
     * Finds prioritized related articles:
     * Priority 1: Same product + same category + same subcategory
     * Priority 2: Same product + same category + other subcategories
     * Priority 3: Same product + other categories
     * Excludes current article, limits to $limit.
     *
     * @return list<array<string, mixed>>
     */
    public function findRelatedArticles(int $productId, int $categoryId, ?int $subcategoryId, int $currentArticleId, int $limit = 4): array
    {
        if ($productId <= 0) {
            return [];
        }

        $collected = [];
        $collectedIds = [$currentArticleId];

        // Priority 1: Same Product + Same Wiki Category + Same Wiki Subcategory
        if ($subcategoryId !== null && $subcategoryId > 0) {
            $p1 = $this->builder('wiki_content w')
                ->select('w.id, w.pid, w.title, w.slug, w.short_description, w.sort_order, w.wiki_category, w.wiki_subcategory, wc.name AS category_name, wc.slug AS category_slug, ws.subcategory AS subcategory_name, ws.slug AS subcategory_slug')
                ->join('wiki_category wc', 'wc.id = w.wiki_category AND wc.status = 1', 'inner')
                ->join('wiki_subcategory ws', 'ws.id = CAST(w.wiki_subcategory AS UNSIGNED) AND ws.status = 1', 'left')
                ->where('w.pid', $productId)
                ->where('w.wiki_category', $categoryId)
                ->where('w.wiki_subcategory', (string) $subcategoryId)
                ->where('w.status', 1)
                ->whereNotIn('w.id', $collectedIds)
                ->orderBy('w.sort_order', 'ASC')
                ->orderBy('w.id', 'ASC')
                ->limit($limit)
                ->get()->getResultArray();

            foreach ($p1 as $item) {
                $collected[] = $item;
                $collectedIds[] = (int) $item['id'];
                if (count($collected) >= $limit) {
                    return $collected;
                }
            }
        }

        // Priority 2: Same Product + Same Wiki Category (other subcategories)
        if (count($collected) < $limit) {
            $remaining = $limit - count($collected);
            $p2 = $this->builder('wiki_content w')
                ->select('w.id, w.pid, w.title, w.slug, w.short_description, w.sort_order, w.wiki_category, w.wiki_subcategory, wc.name AS category_name, wc.slug AS category_slug, ws.subcategory AS subcategory_name, ws.slug AS subcategory_slug')
                ->join('wiki_category wc', 'wc.id = w.wiki_category AND wc.status = 1', 'inner')
                ->join('wiki_subcategory ws', 'ws.id = CAST(w.wiki_subcategory AS UNSIGNED) AND ws.status = 1', 'left')
                ->where('w.pid', $productId)
                ->where('w.wiki_category', $categoryId)
                ->where('w.status', 1)
                ->whereNotIn('w.id', $collectedIds)
                ->orderBy('ws.sort_order', 'ASC')
                ->orderBy('w.sort_order', 'ASC')
                ->orderBy('w.id', 'ASC')
                ->limit($remaining)
                ->get()->getResultArray();

            foreach ($p2 as $item) {
                $collected[] = $item;
                $collectedIds[] = (int) $item['id'];
                if (count($collected) >= $limit) {
                    return $collected;
                }
            }
        }

        // Priority 3: Same Product (other categories)
        if (count($collected) < $limit) {
            $remaining = $limit - count($collected);
            $p3 = $this->builder('wiki_content w')
                ->select('w.id, w.pid, w.title, w.slug, w.short_description, w.sort_order, w.wiki_category, w.wiki_subcategory, wc.name AS category_name, wc.slug AS category_slug, ws.subcategory AS subcategory_name, ws.slug AS subcategory_slug')
                ->join('wiki_category wc', 'wc.id = w.wiki_category AND wc.status = 1', 'inner')
                ->join('wiki_subcategory ws', 'ws.id = CAST(w.wiki_subcategory AS UNSIGNED) AND ws.status = 1', 'left')
                ->where('w.pid', $productId)
                ->where('w.status', 1)
                ->whereNotIn('w.id', $collectedIds)
                ->orderBy('wc.sort_order', 'ASC')
                ->orderBy('ws.sort_order', 'ASC')
                ->orderBy('w.sort_order', 'ASC')
                ->orderBy('w.id', 'ASC')
                ->limit($remaining)
                ->get()->getResultArray();

            foreach ($p3 as $item) {
                $collected[] = $item;
                $collectedIds[] = (int) $item['id'];
                if (count($collected) >= $limit) {
                    return $collected;
                }
            }
        }

        return $collected;
    }
}
