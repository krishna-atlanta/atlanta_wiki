<?php

namespace App\Models;

use CodeIgniter\Model;

class ProductDocumentModel extends Model
{
    protected $table = 'product_documents';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'product_id',
        'category_id',
        'subcategory_id',
        'title',
        'doc_type',
        'file_name',
        'original_name',
        'file_path',
        'file_size',
        'file_ext',
        'mime_type',
        'version',
        'sort_order',
        'status',
        'created_at',
        'updated_at',
    ];

    public const DOC_TYPES = [
        'brochure'            => 'Brochure',
        'datasheet'           => 'Datasheet',
        'user_manual'         => 'User Manual',
        'wiring_scheme'       => 'Wiring Scheme',
        'wiring_diagram'      => 'Wiring Diagram',
        'driver'              => 'Driver',
        'protocol'            => 'Protocol Document',
        'firmware'            => 'Firmware & Binaries',
        'software'            => 'Software & Utilities',
        'installation_guide'  => 'Installation Guide',
        'configuration_guide' => 'Configuration Guide',
        'quick_start'         => 'Quick Start Guide',
        'other'               => 'Other Document',
    ];

    /**
     * Resolves products with verified, available Protocol Documents.
     * Strictly verifies that the physical file exists on disk within WRITEPATH
     * and that the product has an active, published Wiki article.
     *
     * @return list<array<string, mixed>>
     */
    public function findVerifiedProtocolDocuments(): array
    {
        $docs = $this->builder('product_documents d')
            ->select('d.*, p.pro_name, p.title AS product_title, p.pro_tech, p.type AS product_type, p.image AS product_image, p.position, c.name AS category_name')
            ->join('products p', 'p.id = d.product_id', 'inner')
            ->join('product_categories c', 'c.id = CAST(p.pro_cat AS UNSIGNED) AND c.status = 1', 'left', false)
            ->where('d.status', 1)
            ->where('p.status', 1)
            ->where(\App\Models\ProductModel::wikiPublishedCondition('p'), null, false)
            ->groupStart()
                ->where('d.doc_type', 'protocol')
                ->orWhere('d.doc_type', 'protocol_document')
                ->orLike('d.title', 'protocol')
            ->groupEnd()
            ->orderBy('(CASE WHEN p.position IS NOT NULL AND p.position != "" AND p.position != 0 THEN CAST(p.position AS UNSIGNED) ELSE 999999 END) ASC, p.id ASC, d.sort_order ASC, d.id ASC')
            ->get()
            ->getResultArray();

        $baseWritable = realpath(WRITEPATH);
        $productsMap = [];

        foreach ($docs as $doc) {
            $filePath = realpath(WRITEPATH . $doc['file_path']);
            // Physical file existence and path traversal safety check
            if ($filePath === false || $baseWritable === false || ! str_starts_with($filePath, $baseWritable) || ! is_file($filePath)) {
                // Physical file is missing: do not show!
                continue;
            }

            $pid = (int) $doc['product_id'];
            if (! isset($productsMap[$pid])) {
                $cleanTitle = trim(preg_replace('/\b[2-5]G(\s*Band)?\b/i', '', (string)$doc['product_title']));
                $cleanName  = trim(preg_replace('/\b[2-5]G(\s*Band)?\b/i', '', (string)$doc['pro_name']));

                // Resolve product image
                $prodThumb = null;
                $img = trim((string)($doc['product_image'] ?? ''));
                if ($img !== '' && strtolower($img) !== 'null' && is_file(FCPATH . 'assets/images/products/' . $img)) {
                    $prodThumb = 'assets/images/products/' . rawurlencode($img);
                } elseif (is_file(FCPATH . 'assets/images/products/' . $cleanName . '.webp')) {
                    $prodThumb = 'assets/images/products/' . rawurlencode($cleanName . '.webp');
                }

                $productsMap[$pid] = [
                    'id'            => $pid,
                    'pro_name'      => $doc['pro_name'],
                    'clean_name'    => $cleanName,
                    'title'         => $cleanTitle,
                    'category_name' => $doc['category_name'] ?: 'Telematics Hardware',
                    'pro_tech'      => $doc['pro_tech'],
                    'type'          => $doc['product_type'] ?: 'Device',
                    'thumbnail'     => $prodThumb,
                    'documents'     => [],
                ];
            }

            $doc['size_formatted'] = $this->formatFileSize((int) ($doc['file_size'] ?: filesize($filePath)));
            $productsMap[$pid]['documents'][] = $doc;
        }

        return array_values($productsMap);
    }

    /**
     * Formats bytes into a human-readable size string.
     */
    public function formatFileSize(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return round($bytes / 1048576, 1) . ' MB';
        }
        if ($bytes >= 1024) {
            return round($bytes / 1024, 1) . ' KB';
        }
        return $bytes . ' B';
    }

    /**
     * Finds active documents for a given product.
     * Enforces that the product is active and has a published Wiki.
     *
     * @return list<array<string, mixed>>
     */
    public function findActiveByProductId(int $productId): array
    {
        return $this->builder('product_documents d')
            ->select('d.*, p.pro_name AS product_name')
            ->join('products p', 'p.id = d.product_id', 'inner')
            ->where(['d.product_id' => $productId, 'd.status' => 1, 'p.status' => 1])
            ->where(\App\Models\ProductModel::wikiPublishedCondition('p'), null, false)
            ->orderBy('d.sort_order', 'ASC')
            ->orderBy('d.id', 'ASC')
            ->get()
            ->getResultArray();
    }

    /**
     * Finds an active document by ID with verification that its product is active and wiki-published.
     *
     * @return array<string, mixed>|null
     */
    public function findAccessible(int $documentId, ?int $productId = null): ?array
    {
        $builder = $this->builder('product_documents d')
            ->select('d.*, p.pro_name AS product_name')
            ->join('products p', 'p.id = d.product_id', 'inner')
            ->where(['d.id' => $documentId, 'd.status' => 1, 'p.status' => 1])
            ->where(\App\Models\ProductModel::wikiPublishedCondition('p'), null, false);

        if ($productId !== null && $productId > 0) {
            $builder->where('d.product_id', $productId);
        }

        return $builder->get()->getRowArray();
    }

    /**
     * Finds documents for admin management with joins and filtering.
     * Admins can view all documents regardless of wiki status.
     *
     * @return list<array<string, mixed>>
     */
    public function findForAdmin(?int $productId = null, ?string $docType = null, ?string $search = null, ?int $status = null): array
    {
        $builder = $this->builder('product_documents d')
            ->select('d.*, p.pro_name AS product_name, p.title AS product_title')
            ->join('products p', 'p.id = d.product_id', 'left');

        if ($productId !== null && $productId > 0) {
            $builder->where('d.product_id', $productId);
        }
        if ($docType !== null && trim($docType) !== '') {
            $builder->where('d.doc_type', trim($docType));
        }
        if ($status !== null) {
            $builder->where('d.status', $status);
        }
        if ($search !== null && trim($search) !== '') {
            $search = trim($search);
            $builder->groupStart()
                ->like('d.title', $search)
                ->orLike('d.file_name', $search)
                ->orLike('d.original_name', $search)
                ->orLike('p.pro_name', $search)
                ->orLike('p.title', $search)
                ->groupEnd();
        }

        return $builder->orderBy('d.product_id', 'ASC')
            ->orderBy('d.sort_order', 'ASC')
            ->orderBy('d.id', 'DESC')
            ->get()
            ->getResultArray();
    }

    /**
     * Returns dynamic statistics for centralized documents management.
     *
     * @return array{total: int, active: int, inactive: int, products_with_docs: int}
     */
    public function getDocumentStats(): array
    {
        $row = $this->builder('product_documents')
            ->select('COUNT(*) AS total, SUM(CASE WHEN status = 1 THEN 1 ELSE 0 END) AS active, SUM(CASE WHEN status = 0 THEN 1 ELSE 0 END) AS inactive, COUNT(DISTINCT product_id) AS products_with_docs')
            ->get()
            ->getRow();

        return [
            'total'              => (int) ($row->total ?? 0),
            'active'             => (int) ($row->active ?? 0),
            'inactive'           => (int) ($row->inactive ?? 0),
            'products_with_docs' => (int) ($row->products_with_docs ?? 0),
        ];
    }
}
