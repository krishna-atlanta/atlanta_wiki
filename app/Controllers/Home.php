<?php

namespace App\Controllers;

use App\Models\ProductCategoryModel;
use App\Models\ProductModel;
use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\ResponseInterface;
use Throwable;

class Home extends BaseController
{
    public function index(): string|ResponseInterface
    {
        return $this->products();
    }

    public function products(): string|ResponseInterface
    {
        try {
            $categoryModel = model(ProductCategoryModel::class);
            $dbCategories = $categoryModel->findActiveSummaries();

            $allActiveProducts = model(ProductModel::class)->builder('products p')
                ->select('p.id, p.title, p.pro_name, p.image, p.pro_cat, p.position, p.type')
                ->where('p.status', 1)
                ->where(\App\Models\ProductModel::wikiPublishedCondition('p'), null, false)
                ->orderBy('(CASE WHEN p.position IS NOT NULL AND p.position != "" AND p.position != 0 THEN CAST(p.position AS UNSIGNED) ELSE 999999 END) ASC, p.id ASC')
                ->get()->getResultArray();

            $productsByCat = [];
            foreach ($allActiveProducts as $prod) {
                $cleanTitle = trim(preg_replace('/\b[2-5]G(\s*Band)?\b/i', '', (string)$prod['title']));
                $cleanTitle = preg_replace('/\s+/', ' ', $cleanTitle);
                $cleanName = trim(preg_replace('/\b[2-5]G(\s*Band)?\b/i', '', (string)$prod['pro_name']));
                $cleanName = preg_replace('/\s+/', ' ', $cleanName);
                $prod['title'] = $cleanTitle;
                $prod['pro_name'] = $cleanName;
                $productsByCat[(int)$prod['pro_cat']][] = $prod;
            }

            $categories = [];
            foreach ($dbCategories as $cat) {
                $catId = (int) $cat['id'];
                $catProducts = $productsByCat[$catId] ?? [];
                
                // Strictly use the category's own image (features_img). Do NOT use product images.
                $catImg = '';
                $featuresImg = trim((string)($cat['features_img'] ?? ''));
                if ($featuresImg !== '' && strtolower($featuresImg) !== 'null') {
                    $cleanImg = ltrim($featuresImg, '/\\');
                    $candidates = [];
                    if (str_starts_with($cleanImg, 'assets/')) {
                        $candidates[] = $cleanImg;
                    } else {
                        $candidates[] = 'assets/images/product_category/' . $cleanImg;
                        $candidates[] = 'assets/images/categories/' . $cleanImg;
                        $candidates[] = 'assets/images/products/' . $cleanImg;
                        $candidates[] = 'assets/images/features/' . $cleanImg;
                        $candidates[] = $cleanImg;
                    }

                    $pi = pathinfo($cleanImg);
                    if (!empty($pi['filename'])) {
                        foreach (['webp', 'png', 'jpg', 'jpeg'] as $ext) {
                            $candidates[] = 'assets/images/product_category/' . $pi['filename'] . '.' . $ext;
                        }
                    }

                    // Vehicle Telematics fallback if default features.jpg is not found
                    if ($catId === 2 || strtolower($cat['name'] ?? '') === 'vehicle telematics') {
                        $candidates[] = 'assets/images/product_category/ais140.png';
                        $candidates[] = 'assets/images/product_category/essential.png';
                    }

                    foreach ($candidates as $cand) {
                        if (is_file(FCPATH . $cand)) {
                            $catImg = $cand;
                            break;
                        }
                    }
                }

                $categories[] = [
                    'id'                => $catId,
                    'name'              => $cat['name'],
                    'title'             => $cat['title'],
                    'short_description' => $cat['short_description'],
                    'image'             => $catImg,
                    'features_img'      => $catImg,
                    'url'               => site_url('products/' . $catId),
                    'products'          => $catProducts,
                ];
            }

            $userId = (int) session('auth_user_id');
            $approvedUser = (new \App\Services\UserAuthService())->getApprovedActiveUser($userId);
            $isApprovedPartner = ($approvedUser !== null);

            $db = \Config\Database::connect();

            // Load real active wiki categories for Quick Links & Guides
            $quickLinkCategories = $db->table('wiki_category')
                ->select('id, name, slug, description, sort_order')
                ->whereIn('id', [1, 2, 9, 10])
                ->where('status', 1)
                ->orderBy('sort_order ASC, id ASC')
                ->get()->getResultArray();

            $quickDescriptions = [
                1  => 'Device wiring, SIM installation, and initial mounting instructions',
                2  => 'Technical specifications, commands, and communication protocols',
                9  => 'Hardware diagnostics, LED states, and error troubleshooting',
                10 => 'Frequently asked questions and operational guidance',
            ];

            $quickLinks = [];
            foreach ($quickLinkCategories as $ql) {
                $qlId = (int)$ql['id'];
                $quickLinks[] = [
                    'id'          => $qlId,
                    'name'        => $ql['name'],
                    'slug'        => $ql['slug'],
                    'description' => $quickDescriptions[$qlId] ?? ($ql['description'] ?: 'Documentation and technical guides'),
                    'url'         => site_url('documentation/category/' . $qlId),
                ];
            }

            $recentArticles = $db->table('wiki_content wc')
                ->select('wc.id, wc.title, wc.slug, wc.pid, wc.wiki_category, wc.updated_at, p.pro_name, cat.name AS category_name')
                ->join('products p', 'p.id = wc.pid', 'inner')
                ->join('wiki_category cat', 'cat.id = wc.wiki_category', 'inner')
                ->where('wc.status', 1)
                ->where('p.status', 1)
                ->orderBy('wc.id', 'DESC')
                ->limit(4)
                ->get()->getResultArray();

            foreach ($recentArticles as &$art) {
                $art['title'] = trim(preg_replace('/\b[2-5]G(\s*Band)?\b/i', '', (string)$art['title']));
                $art['title'] = preg_replace('/\s+/', ' ', $art['title']);
            }
            unset($art);

            $popularProducts = model(ProductModel::class)->builder('products p')
                ->select('p.id, p.title, p.pro_name, p.image, p.position, p.type, c.name AS category_name')
                ->join('product_categories c', 'c.id = CAST(p.pro_cat AS UNSIGNED) AND c.status = 1', 'inner', false)
                ->where('p.status', 1)
                ->where(\App\Models\ProductModel::wikiPublishedCondition('p'), null, false)
                ->orderBy('(CASE WHEN p.position IS NOT NULL AND p.position != "" AND p.position != 0 THEN CAST(p.position AS UNSIGNED) ELSE 999999 END) ASC, p.id ASC')
                ->limit(4)
                ->get()->getResultArray();

            foreach ($popularProducts as &$prod) {
                // Strip all 2G/3G/4G/5G and Band text from titles and types
                $prod['title'] = trim(preg_replace('/\b[2-5]G(\s*Band)?\b/i', '', (string)$prod['title']));
                $prod['title'] = preg_replace('/\s+/', ' ', $prod['title']);
                $cleanType = trim(preg_replace('/\b[2-5]G(\s*Band)?\b/i', '', (string)($prod['type'] ?? '')));
                $prod['type'] = !empty($cleanType) ? $cleanType : 'Telematics';
            }
            unset($prod);

            return $this->renderPortal('portal/index', [
                'pageTitle'         => 'Atlanta Systems Technical Documentation Hub',
                'categories'        => $categories,
                'quickLinks'        => $quickLinks,
                'recentArticles'    => $recentArticles,
                'popularProducts'   => $popularProducts,
                'isApprovedPartner' => $isApprovedPartner,
            ]);
        } catch (DatabaseException $exception) {
            return $this->databaseUnavailable($exception);
        }
    }

    /**
     * Real-time search across products, product categories, and wiki documentation.
     */
    public function search(): string|ResponseInterface
    {
        try {
            $query = trim((string) ($this->request->getGet('q') ?? ''));
            // Keep query safe and clean
            $cleanSearchTerm = preg_replace('/[^\p{L}\p{N}\s\-\_\.]/u', '', $query);
            $cleanSearchTerm = trim((string)$cleanSearchTerm);

            $results = [];
            $counts = ['products' => 0, 'categories' => 0, 'articles' => 0];

            if ($cleanSearchTerm !== '') {
                $db = \Config\Database::connect();

                // 1. Search active products
                $prodRows = $db->table('products p')
                    ->select('p.id, p.pro_name, p.title, p.description, p.image, p.type, c.name AS category_name')
                    ->join('product_categories c', 'c.id = CAST(p.pro_cat AS UNSIGNED) AND c.status = 1', 'inner', false)
                    ->where('p.status', 1)
                    ->where(\App\Models\ProductModel::wikiPublishedCondition('p'), null, false)
                    ->groupStart()
                        ->like('p.pro_name', $cleanSearchTerm)
                        ->orLike('p.title', $cleanSearchTerm)
                        ->orLike('p.description', $cleanSearchTerm)
                        ->orLike('p.type', $cleanSearchTerm)
                    ->groupEnd()
                    ->orderBy('(CASE WHEN p.position IS NOT NULL AND p.position != "" AND p.position != 0 THEN CAST(p.position AS UNSIGNED) ELSE 999999 END) ASC, p.id ASC')
                    ->limit(15)
                    ->get()->getResultArray();

                foreach ($prodRows as $p) {
                    $cleanTitle = trim(preg_replace('/\b[2-5]G(\s*Band)?\b/i', '', (string)$p['title']));
                    $cleanTitle = preg_replace('/\s+/', ' ', $cleanTitle);
                    $cleanDesc = trim(strip_tags((string)($p['description'] ?: $cleanTitle)));
                    if (mb_strlen($cleanDesc) > 150) {
                        $cleanDesc = mb_substr($cleanDesc, 0, 147) . '...';
                    }

                    $results[] = [
                        'type'        => 'product',
                        'badge'       => 'Hardware / Device',
                        'badge_class' => 'bg-primary-subtle text-primary border border-primary-subtle',
                        'title'       => $p['pro_name'] . ($cleanTitle && $cleanTitle !== $p['pro_name'] ? ' — ' . $cleanTitle : ''),
                        'category'    => $p['category_name'] ?: 'Product Directory',
                        'description' => $cleanDesc,
                        'url'         => site_url('product/' . $p['id']),
                    ];
                    $counts['products']++;
                }

                // 2. Search product categories
                $catRows = $db->table('product_categories c')
                    ->select('c.id, c.name, c.title, c.short_description')
                    ->where('c.status', 1)
                    ->groupStart()
                        ->like('c.name', $cleanSearchTerm)
                        ->orLike('c.title', $cleanSearchTerm)
                        ->orLike('c.short_description', $cleanSearchTerm)
                    ->groupEnd()
                    ->limit(6)
                    ->get()->getResultArray();

                foreach ($catRows as $c) {
                    $cleanDesc = trim(strip_tags((string)$c['short_description']));
                    if (mb_strlen($cleanDesc) > 150) {
                        $cleanDesc = mb_substr($cleanDesc, 0, 147) . '...';
                    }

                    $results[] = [
                        'type'        => 'category',
                        'badge'       => 'Product Line',
                        'badge_class' => 'bg-info-subtle text-info border border-info-subtle',
                        'title'       => $c['name'],
                        'category'    => 'Product Category',
                        'description' => $cleanDesc,
                        'url'         => site_url('products/' . $c['id']),
                    ];
                    $counts['categories']++;
                }

                // 3. Search wiki_content
                $wikiRows = $db->table('wiki_content wc')
                    ->select('wc.id, wc.title, wc.slug, wc.short_description, wc.discription, wc.pid, wc.wiki_category, p.pro_name, cat.name AS category_name')
                    ->join('products p', 'p.id = wc.pid', 'inner')
                    ->join('wiki_category cat', 'cat.id = wc.wiki_category', 'inner')
                    ->where('wc.status', 1)
                    ->where('p.status', 1)
                    ->groupStart()
                        ->like('wc.title', $cleanSearchTerm)
                        ->orLike('wc.short_description', $cleanSearchTerm)
                        ->orLike('wc.meta_description', $cleanSearchTerm)
                        ->orLike('wc.discription', $cleanSearchTerm)
                    ->groupEnd()
                    ->orderBy('wc.id', 'DESC')
                    ->limit(25)
                    ->get()->getResultArray();

                foreach ($wikiRows as $w) {
                    $cleanTitle = trim(preg_replace('/\b[2-5]G(\s*Band)?\b/i', '', (string)$w['title']));
                    $cleanTitle = preg_replace('/\s+/', ' ', $cleanTitle);
                    $rawDesc = $w['short_description'] ?: strip_tags((string)$w['discription']);
                    $cleanDesc = trim(preg_replace('/\s+/', ' ', (string)$rawDesc));
                    if (mb_strlen($cleanDesc) > 150) {
                        $cleanDesc = mb_substr($cleanDesc, 0, 147) . '...';
                    }

                    $results[] = [
                        'type'        => 'documentation',
                        'badge'       => 'Documentation Guide',
                        'badge_class' => 'bg-success-subtle text-success border border-success-subtle',
                        'title'       => $cleanTitle,
                        'category'    => $w['pro_name'] . ' • ' . $w['category_name'],
                        'description' => $cleanDesc,
                        'url'         => site_url('product/' . $w['pid'] . '/documentation/' . $w['wiki_category'] . '/' . ($w['slug'] ?: $w['id'])),
                    ];
                    $counts['articles']++;
                }
            }

            return $this->renderPortal('portal/search', [
                'pageTitle'   => ($cleanSearchTerm !== '' ? 'Search: "' . $cleanSearchTerm . '"' : 'Search Documentation') . ' - Atlanta Systems Wiki',
                'searchQuery' => $cleanSearchTerm,
                'results'     => $results,
                'counts'      => $counts,
                'totalCount'  => count($results),
            ]);
        } catch (DatabaseException $exception) {
            return $this->databaseUnavailable($exception);
        }
    }

    /**
     * Dedicated Release Notes Page (Resources -> Release Notes)
     * Displays chronological releases, newest first, with structured changes.
     */
    public function releaseNotes(): string|ResponseInterface
    {
        try {
            $releaseNoteModel = model(\App\Models\ReleaseNoteModel::class);
            $releases = $releaseNoteModel->findPublished();

            $userId = (int) session('auth_user_id');
            $approvedUser = (new \App\Services\UserAuthService())->getApprovedActiveUser($userId);
            $isAdmin = (session('portal_admin_id') && in_array(session('portal_admin_role'), ['admin', 'super_admin'], true));

            return $this->renderPortal('portal/release_notes', [
                'pageTitle'         => 'Release Notes - Atlanta Systems Wiki',
                'releases'          => $releases,
                'isApprovedPartner' => ($approvedUser !== null || $isAdmin),
                'isAdmin'           => $isAdmin,
            ]);
        } catch (DatabaseException $exception) {
            return $this->databaseUnavailable($exception);
        }
    }

    /**
     * Dedicated API Reference Page (Resources -> API Reference)
     * Lists only products with verified, available Protocol Documents.
     */
    public function apiReference(): string|ResponseInterface
    {
        try {
            $docModel = model(\App\Models\ProductDocumentModel::class);
            $verifiedProducts = $docModel->findVerifiedProtocolDocuments();

            $userId = (int) session('auth_user_id');
            $approvedUser = (new \App\Services\UserAuthService())->getApprovedActiveUser($userId);
            $isAdmin = (session('portal_admin_id') && in_array(session('portal_admin_role'), ['admin', 'super_admin'], true));
            $isAuthorized = ($approvedUser !== null || $isAdmin);

            // Also check which products have Category 2 (Technical Manual) articles for reader linking
            $db = \Config\Database::connect();
            $techManualArticles = $db->table('wiki_content')
                ->select('pid, id, slug, title')
                ->where('wiki_category', 2)
                ->where('status', 1)
                ->orderBy('sort_order ASC, id ASC')
                ->get()->getResultArray();
            $techManualMap = [];
            foreach ($techManualArticles as $tma) {
                if (! isset($techManualMap[(int)$tma['pid']])) {
                    $techManualMap[(int)$tma['pid']] = $tma;
                }
            }

            foreach ($verifiedProducts as &$vp) {
                $pid = (int) $vp['id'];
                $vp['reader_article'] = $techManualMap[$pid] ?? null;
            }
            unset($vp);

            return $this->renderPortal('portal/api_reference', [
                'pageTitle'         => 'API Reference & Protocol Documents - Atlanta Systems Wiki',
                'products'          => $verifiedProducts,
                'totalProducts'     => count($verifiedProducts),
                'isAuthorized'      => $isAuthorized,
                'isApprovedPartner' => ($approvedUser !== null),
                'isAdmin'           => $isAdmin,
            ]);
        } catch (DatabaseException $exception) {
            return $this->databaseUnavailable($exception);
        }
    }

    /**
     * Dedicated Public Downloads Page (/downloads)
     * Displays all Wiki-published products with active downloadable documents
     * grouped by document type.
     */
    public function downloads(): string|ResponseInterface
    {
        try {
            $db = \Config\Database::connect();
            $categoryFilter = (int) ($this->request->getGet('category') ?: 0);
            $search = trim((string) ($this->request->getGet('q') ?: ''));
            $docTypeFilter = trim((string) ($this->request->getGet('type') ?: ''));
            $productFilter = (int) ($this->request->getGet('product') ?: 0);

            $userId = (int) session('auth_user_id');
            $approvedUser = (new \App\Services\UserAuthService())->getApprovedActiveUser($userId);
            $isAdmin = (session('portal_admin_id') && in_array(session('portal_admin_role'), ['admin', 'super_admin'], true));
            $isAuthorized = ($approvedUser !== null || $isAdmin);

            // Fetch only Wiki-published active products
            $productModel = model(ProductModel::class);
            $prodBuilder = $productModel->builder('products p')
                ->select('p.id, p.pro_name, p.title, p.pro_cat, p.pro_tech, p.type, p.image, pc.name AS category_name')
                ->join('product_categories pc', 'pc.id = CAST(p.pro_cat AS UNSIGNED)', 'left')
                ->where('p.status', 1)
                ->where(ProductModel::wikiPublishedCondition('p'), null, false);

            if ($categoryFilter > 0) {
                $prodBuilder->where('p.pro_cat', (string) $categoryFilter);
            }
            if ($productFilter > 0) {
                $prodBuilder->where('p.id', $productFilter);
            }
            if ($search !== '') {
                $prodBuilder->groupStart()
                    ->like('p.pro_name', $search)
                    ->orLike('p.title', $search)
                    ->orLike('p.pro_tech', $search)
                ->groupEnd();
            }

            $products = $prodBuilder
                ->orderBy('(CASE WHEN p.position IS NOT NULL AND p.position != "" AND p.position != 0 THEN CAST(p.position AS UNSIGNED) ELSE 999999 END) ASC, p.id ASC')
                ->get()
                ->getResultArray();

            $productIds = array_column($products, 'id');
            $docsByProduct = [];
            $totalDocCount = 0;

            if (! empty($productIds)) {
                $docModel = model(\App\Models\ProductDocumentModel::class);
                $docBuilder = $docModel->builder('product_documents pd')
                    ->select('pd.*')
                    ->where('pd.status', 1)
                    ->whereIn('pd.product_id', $productIds)
                    ->orderBy('pd.sort_order ASC, pd.id ASC');

                if ($docTypeFilter !== '') {
                    $docBuilder->where('pd.doc_type', $docTypeFilter);
                }

                $docs = $docBuilder->get()->getResultArray();
                foreach ($docs as $d) {
                    $d['size_formatted'] = ! empty($d['file_size']) ? number_format($d['file_size'] / 1048576, 2) . ' MB' : '0 MB';
                    $docsByProduct[(int) $d['product_id']][] = $d;
                    $totalDocCount++;
                }
            }

            // Document type definitions and groupings
            $typeGroups = [
                'user_manual' => [
                    'label' => 'User Manuals & Setup Guides',
                    'icon'  => 'book',
                    'types' => ['user_manual', 'installation_guide', 'configuration_guide', 'quick_start'],
                ],
                'datasheet' => [
                    'label' => 'Datasheets & Product Brochures',
                    'icon'  => 'file-text',
                    'types' => ['datasheet', 'brochure'],
                ],
                'wiring_scheme' => [
                    'label' => 'Wiring Schemes & Pinout Diagrams',
                    'icon'  => 'git-branch',
                    'types' => ['wiring_scheme', 'wiring_diagram'],
                ],
                'protocol' => [
                    'label' => 'Protocols & Binary Specifications',
                    'icon'  => 'code',
                    'types' => ['protocol'],
                ],
                'driver' => [
                    'label' => 'Device Drivers & USB Packages',
                    'icon'  => 'hard-drive',
                    'types' => ['driver'],
                ],
                'firmware' => [
                    'label' => 'Firmware Releases & Images',
                    'icon'  => 'cpu',
                    'types' => ['firmware'],
                ],
                'software' => [
                    'label' => 'Configuration Software & Tools',
                    'icon'  => 'terminal',
                    'types' => ['software'],
                ],
                'other' => [
                    'label' => 'Other Reference Files',
                    'icon'  => 'folder',
                    'types' => ['other'],
                ],
            ];

            // Build products with structured document groups
            $productData = [];
            foreach ($products as $prod) {
                $pid = (int) $prod['id'];
                $pDocs = $docsByProduct[$pid] ?? [];

                $groupedSections = [];
                foreach ($typeGroups as $groupKey => $groupInfo) {
                    $matchingDocs = [];
                    foreach ($pDocs as $d) {
                        if (in_array($d['doc_type'], $groupInfo['types'], true)) {
                            $matchingDocs[] = $d;
                        }
                    }
                    if (! empty($matchingDocs)) {
                        $groupedSections[$groupKey] = [
                            'label' => $groupInfo['label'],
                            'icon'  => $groupInfo['icon'],
                            'docs'  => $matchingDocs,
                        ];
                    }
                }

                $prod['total_documents'] = count($pDocs);
                $prod['grouped_documents'] = $groupedSections;
                $productData[] = $prod;
            }

            // Categories for filter dropdown
            $categoryModel = model(ProductCategoryModel::class);
            $categories = $categoryModel->findActiveSummaries();
            $categoryProductCounts = [];
            foreach ($products as $p) {
                $cId = (int) $p['pro_cat'];
                $categoryProductCounts[$cId] = ($categoryProductCounts[$cId] ?? 0) + 1;
            }
            foreach ($categories as &$cat) {
                $cat['product_count'] = $categoryProductCounts[(int)$cat['id']] ?? 0;
            }
            unset($cat);

            return $this->renderPortal('portal/downloads', [
                'pageTitle'         => 'Downloads & Firmware Center - Atlanta Systems Wiki',
                'products'          => $productData,
                'categories'        => $categories,
                'typeGroups'        => $typeGroups,
                'selectedCategory'  => $categoryFilter,
                'selectedDocType'   => $docTypeFilter,
                'selectedProduct'   => $productFilter,
                'searchQuery'       => $search,
                'totalProducts'     => count($productData),
                'totalDocuments'    => $totalDocCount,
                'isAuthorized'      => $isAuthorized,
                'isApprovedPartner' => ($approvedUser !== null),
                'isAdmin'           => $isAdmin,
            ]);
        } catch (DatabaseException $exception) {
            return $this->databaseUnavailable($exception);
        }
    }

    /**
     * Dedicated Global Resource Hubs for Quick Links:
     * User Guide, Integration Guides, Troubleshooting
     */
    public function resourceHub(string $type = 'user-guide'): string|ResponseInterface
    {
        try {
            $type = strtolower(trim($type));

            $db = \Config\Database::connect();

            $metaMap = [
                'user-guide' => [
                    'title'       => 'User Guides & Hardware Setup',
                    'subtitle'    => 'Device wiring instructions, power pinouts, SIM installation, and mounting guidelines.',
                    'icon'        => 'book',
                    'catIds'      => [1], // Setup
                    'keywords'    => ['setup', 'install', 'pin', 'mounting', 'safety', 'sim', 'photos'],
                    'docType'     => 'user_manual',
                ],
                'integration-guides' => [
                    'title'       => 'Integration Guides & Protocols',
                    'subtitle'    => 'Server connectivity, packet schemas, TCP/UDP communication formats, and telemetry data parsing.',
                    'icon'        => 'network',
                    'catIds'      => [2, 3], // Technical Manual, Configuration Tool
                    'keywords'    => ['protocol', 'server', 'integration', 'tcp', 'udp', 'packet', 'overview', 'general description'],
                    'docType'     => null,
                ],
                'api-reference' => [
                    'title'       => 'API Reference & SMS/GPRS Commands',
                    'subtitle'    => 'Device command syntax, parameter configuration dictionaries, relay control, and debug commands.',
                    'icon'        => 'code',
                    'catIds'      => [2, 8], // Technical Manual, Parameters ID
                    'keywords'    => ['command', 'parameter', 'sms', 'gprs', 'relay', 'id'],
                    'docType'     => null,
                ],
                'troubleshooting' => [
                    'title'       => 'Hardware Troubleshooting & Diagnostics',
                    'subtitle'    => 'LED indicator tables, GPS/cellular troubleshooting, sleep mode recovery, and diagnostic flowcharts.',
                    'icon'        => 'tool',
                    'catIds'      => [7, 9, 10], // Firmware Troubleshooting, Troubleshooting, FAQ
                    'keywords'    => ['led', 'status', 'troubleshoot', 'diagnostic', 'sleep', 'error', 'faq'],
                    'docType'     => null,
                ],
            ];

            if (! isset($metaMap[$type])) {
                $type = 'user-guide';
            }
            $config = $metaMap[$type];

            // Build query for matching articles
            $builder = $db->table('wiki_content wc')
                ->select('wc.id, wc.title, wc.slug, wc.pid, wc.wiki_category, wc.short_description, wc.discription, p.pro_name, p.image, cat.name AS category_name, sub.subcategory AS subcategory_name')
                ->join('products p', 'p.id = wc.pid', 'inner')
                ->join('wiki_category cat', 'cat.id = wc.wiki_category', 'inner')
                ->join('wiki_subcategory sub', 'sub.id = wc.wiki_subcategory', 'left')
                ->where('wc.status', 1)
                ->where('p.status', 1);

            $builder->groupStart();
            if (!empty($config['catIds'])) {
                $builder->whereIn('wc.wiki_category', $config['catIds']);
            }
            foreach ($config['keywords'] as $kw) {
                $builder->orLike('wc.title', $kw);
                $builder->orLike('sub.subcategory', $kw);
            }
            $builder->groupEnd();

            $articles = $builder->orderBy('p.position ASC, p.id ASC, wc.sort_order ASC, wc.id ASC')->get()->getResultArray();

            // Also check product_documents if docType specified
            $documents = [];
            if (!empty($config['docType'])) {
                $documents = $db->table('product_documents pd')
                    ->select('pd.id, pd.product_id, pd.title, pd.file_size, pd.doc_type, p.pro_name, p.image')
                    ->join('products p', 'p.id = pd.product_id', 'inner')
                    ->where('pd.status', 1)
                    ->where('pd.doc_type', $config['docType'])
                    ->where('p.status', 1)
                    ->where(\App\Models\ProductModel::wikiPublishedCondition('p'), null, false)
                    ->orderBy('p.id ASC')
                    ->get()->getResultArray();
            }

            // Group articles and documents by product
            $groupedByProduct = [];
            foreach ($articles as $art) {
                $pId = (int) $art['pid'];
                if (!isset($groupedByProduct[$pId])) {
                    $groupedByProduct[$pId] = [
                        'product_id'   => $pId,
                        'product_name' => $art['pro_name'],
                        'image'        => $art['image'],
                        'articles'     => [],
                        'documents'    => [],
                    ];
                }
                $cleanTitle = trim(preg_replace('/\b[2-5]G(\s*Band)?\b/i', '', (string)$art['title']));
                $art['title'] = preg_replace('/\s+/', ' ', $cleanTitle);
                $groupedByProduct[$pId]['articles'][] = $art;
            }

            foreach ($documents as $doc) {
                $pId = (int) $doc['product_id'];
                if (!isset($groupedByProduct[$pId])) {
                    $groupedByProduct[$pId] = [
                        'product_id'   => $pId,
                        'product_name' => $doc['pro_name'],
                        'image'        => $doc['image'],
                        'articles'     => [],
                        'documents'    => [],
                    ];
                }
                $groupedByProduct[$pId]['documents'][] = $doc;
            }

            return $this->renderPortal('portal/resource_hub', [
                'pageTitle'        => $config['title'] . ' - Atlanta Systems Wiki',
                'resourceType'     => $type,
                'resourceMeta'     => $config,
                'groupedProducts'  => array_values($groupedByProduct),
                'totalArticles'    => count($articles),
                'totalDocuments'   => count($documents),
            ]);
        } catch (DatabaseException $exception) {
            return $this->databaseUnavailable($exception);
        }
    }

    public function category(int $categoryId): string|ResponseInterface
    {
        try {
            $category = model(ProductCategoryModel::class)->findActiveSummary($categoryId);
            if ($category === null) {
                throw PageNotFoundException::forPageNotFound();
            }

            $rawProducts = model(ProductModel::class)->findActiveCardSummariesByCategoryId($categoryId);
            $products = [];
            $db = \Config\Database::connect();
            foreach ($rawProducts as $prod) {
                $pid = (int)$prod['id'];
                $cleanTitle = trim(preg_replace('/\b[2-5]G(\s*Band)?\b/i', '', (string)$prod['title']));
                $prod['title'] = preg_replace('/\s+/', ' ', $cleanTitle);
                $cleanName = trim(preg_replace('/\b[2-5]G(\s*Band)?\b/i', '', (string)$prod['pro_name']));
                $prod['pro_name'] = preg_replace('/\s+/', ' ', $cleanName);

                // Resolve real product thumbnail
                $imageFilename = !empty($prod['image']) && strtolower(trim((string)$prod['image'])) !== 'null' ? trim($prod['image']) : null;
                $prodThumb = null;
                $candidates = [];
                if ($imageFilename) {
                    $candidates[] = $imageFilename;
                }
                if (!empty($prod['pro_name'])) {
                    $candidates[] = trim($prod['pro_name']) . '.webp';
                    $candidates[] = trim($prod['pro_name']) . '.png';
                    $candidates[] = trim($prod['pro_name']) . '.jpg';
                }
                foreach (array_unique($candidates) as $cand) {
                    if (is_file(FCPATH . 'assets/images/products/' . $cand)) {
                        $prodThumb = 'assets/images/products/' . rawurlencode($cand);
                        break;
                    }
                }
                if ($prodThumb === null) {
                    $proImgRow = $db->table('pro_image')
                        ->where('pro_id', $pid)
                        ->where("pro_img NOT LIKE '%.glb%'")
                        ->get()->getRowArray();
                    if ($proImgRow && !empty($proImgRow['pro_img']) && is_file(FCPATH . 'assets/images/products/' . $proImgRow['pro_img'])) {
                        $prodThumb = 'assets/images/products/' . rawurlencode($proImgRow['pro_img']);
                    }
                }

                $prod['thumbnail'] = $prodThumb;
                $products[] = $prod;
            }

            return $this->renderPortal('portal/category', [
                'pageTitle' => $category['title'],
                'category'  => $category,
                'products'  => $products,
            ]);
        } catch (DatabaseException $exception) {
            return $this->databaseUnavailable($exception);
        }
    }

    public function product(int $productId): string|ResponseInterface
    {
        try {
            $product = model(ProductModel::class)->findActivePublicProduct($productId);
            if ($product === null) {
                throw PageNotFoundException::forPageNotFound();
            }

            $userId = (int) session('auth_user_id');
            $approvedUser = (new \App\Services\UserAuthService())->getApprovedActiveUser($userId);
            $isApprovedPartner = ($approvedUser !== null);

            $wikiCategories = [];
            $documents = [];
            $specs = [];
            $features = [];
            $usecases = [];

            if ($isApprovedPartner) {
                $wikiCategories = model(\App\Models\WikiCategoryModel::class)->findActiveByProductId($productId);
                $documents = model(\App\Models\ProductDocumentModel::class)->findActiveByProductId($productId);

                // If no database documents exist yet, check legacy directory
                if (empty($documents)) {
                    $legacyDocs = $this->getAvailableDocuments($product);
                    foreach ($legacyDocs as $type => $l) {
                        $documents[] = [
                            'id'            => 0,
                            'product_id'    => $productId,
                            'title'         => $l['label'],
                            'doc_type'      => $type === 'manual' ? 'user_manual' : 'brochure',
                            'file_name'     => $l['filename'],
                            'original_name' => $l['filename'],
                            'file_size'     => $l['size'],
                            'file_ext'      => 'pdf',
                            'url'           => $l['url'],
                        ];
                    }
                }

                $specs = model(\App\Models\ProductSpecificationModel::class)->findActiveByProductId($productId);
                $features = model(\App\Models\ProductFeatureModel::class)->findActiveByProductId($productId);
                $usecases = model(\App\Models\ProductUsecaseModel::class)->findActiveByProductId($productId);

                // Prevent client/proxy caches from caching authenticated documentation pages
                $this->response->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
                $this->response->setHeader('Pragma', 'no-cache');
            }

            return $this->renderPortal('portal/product', [
                'pageTitle'         => $product['title'],
                'product'           => $product,
                'isApprovedPartner' => $isApprovedPartner,
                'wikiCategories'    => $wikiCategories,
                'documents'         => $documents,
                'specs'             => $specs,
                'features'          => $features,
                'usecases'          => $usecases,
            ]);
        } catch (DatabaseException $exception) {
            return $this->databaseUnavailable($exception);
        }
    }

    /**
     * Documentation landing hub listing products and recently updated documentation.
     */
    public function documentation(): string|ResponseInterface
    {
        try {
            $userId = (int) session('auth_user_id');
            $approvedUser = (new \App\Services\UserAuthService())->getApprovedActiveUser($userId);
            $isApprovedPartner = ($approvedUser !== null);

            $productModel = model(ProductModel::class);
            $products = $productModel->builder('products p')
                ->select('p.id, p.title, p.pro_name, p.pro_tech, p.image, p.type, c.name AS category_name')
                ->join('product_categories c', 'c.id = CAST(p.pro_cat AS UNSIGNED) AND c.status = 1', 'inner', false)
                ->where('p.status', 1)
                ->where(\App\Models\ProductModel::wikiPublishedCondition('p'), null, false)
                ->orderBy('p.id', 'ASC')
                ->get()->getResultArray();

            $db = \Config\Database::connect();
            $docCounts = $db->query("
                SELECT pid, COUNT(*) AS article_count 
                FROM wiki_content 
                WHERE status = 1 
                GROUP BY pid
            ")->getResultArray();
            $docCountMap = array_column($docCounts, 'article_count', 'pid');

            $fileCounts = $db->query("
                SELECT product_id, COUNT(*) AS doc_count 
                FROM product_documents 
                WHERE status = 1 
                GROUP BY product_id
            ")->getResultArray();
            $fileCountMap = array_column($fileCounts, 'doc_count', 'product_id');

            foreach ($products as &$prod) {
                $prod['article_count'] = (int) ($docCountMap[$prod['id']] ?? 0);
                $prod['document_count'] = (int) ($fileCountMap[$prod['id']] ?? 0);
            }
            unset($prod);

            $recentArticles = $db->table('wiki_content wc')
                ->select('wc.id, wc.title, wc.slug, wc.pid, wc.wiki_category, wc.updated_at, p.pro_name, cat.name AS category_name')
                ->join('products p', 'p.id = wc.pid', 'inner')
                ->join('wiki_category cat', 'cat.id = wc.wiki_category', 'inner')
                ->where('wc.status', 1)
                ->where('p.status', 1)
                ->orderBy('wc.id', 'DESC')
                ->limit(8)
                ->get()->getResultArray();

            $recentDocs = model(\App\Models\ProductDocumentModel::class)
                ->select('product_documents.*, products.pro_name')
                ->join('products', 'products.id = product_documents.product_id', 'inner')
                ->where('products.status', 1)
                ->where(\App\Models\ProductModel::wikiPublishedCondition('products'), null, false)
                ->where('product_documents.status', 1)
                ->orderBy('product_documents.id', 'DESC')
                ->limit(6)
                ->get()->getResultArray();

            return $this->renderPortal('portal/documentation_home', [
                'pageTitle'         => 'Atlanta Systems Documentation Hub',
                'products'          => $products,
                'recentArticles'    => $recentArticles,
                'recentDocs'        => $recentDocs,
                'isApprovedPartner' => $isApprovedPartner,
            ]);
        } catch (DatabaseException $exception) {
            return $this->databaseUnavailable($exception);
        }
    }

    /**
     * Dedicated Category Documentation Platform Reader:
     * Product -> Wiki Category -> Subcategory -> Content
     */
    public function categoryDocumentation(int $productId, int $categoryId, string|int $slugOrId = ''): string|ResponseInterface
    {
        try {
            $product = model(ProductModel::class)->findActivePublicProduct($productId);
            if ($product === null) {
                throw PageNotFoundException::forPageNotFound('Product not found.');
            }

            $userId = (int) session('auth_user_id');
            $approvedUser = (new \App\Services\UserAuthService())->getApprovedActiveUser($userId);
            $isAdmin = (session('portal_admin_id') && in_array(session('portal_admin_role'), ['admin', 'super_admin'], true));
            if ($approvedUser === null && ! $isAdmin) {
                session()->setFlashdata('error', 'Approved partner credentials are required to access technical documentation.');
                return redirect()->to(site_url('login'));
            }

            $category = model(\App\Models\WikiCategoryModel::class)->find($categoryId);
            if ($category === null || (int)$category['status'] !== 1) {
                throw PageNotFoundException::forPageNotFound('Documentation category not found.');
            }

            $subcategories = model(\App\Models\WikiSubcategoryModel::class)->findActiveByProductAndCategory($productId, $categoryId);
            $articles = model(\App\Models\WikiContentModel::class)->findActiveByProductAndCategory($productId, $categoryId);
            $downloads = model(\App\Models\ProductDocumentModel::class)->findActiveByProductId($productId);

            $activeArticle = null;
            if ($slugOrId !== '') {
                $activeArticle = model(\App\Models\WikiContentModel::class)->getArticleBySlugOrId($productId, $categoryId, (string) $slugOrId);
            }

            if ($activeArticle === null && !empty($articles)) {
                $activeArticle = $articles[0];
            }

            $prevArticle = null;
            $nextArticle = null;
            if ($activeArticle !== null && !empty($articles)) {
                $currentIdx = -1;
                foreach ($articles as $idx => $art) {
                    if ((int)$art['id'] === (int)$activeArticle['id']) {
                        $currentIdx = $idx;
                        break;
                    }
                }
                if ($currentIdx > 0) {
                    $prevArticle = $articles[$currentIdx - 1];
                }
                if ($currentIdx >= 0 && $currentIdx < count($articles) - 1) {
                    $nextArticle = $articles[$currentIdx + 1];
                }
            }

            $relatedArticles = [];
            if ($activeArticle !== null) {
                $activeSubcatId = !empty($activeArticle['wiki_subcategory']) ? (int)$activeArticle['wiki_subcategory'] : null;
                $relatedArticles = model(\App\Models\WikiContentModel::class)->findRelatedArticles(
                    $productId,
                    $categoryId,
                    $activeSubcatId,
                    (int)$activeArticle['id'],
                    4
                );

                if (!empty($activeArticle['discription'])) {
                    $activeArticle['discription'] = $this->sanitizeArticleContent($activeArticle['discription']);
                }
            }

            $this->response->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
            $this->response->setHeader('Pragma', 'no-cache');

            $allWikiCategories = model(\App\Models\WikiCategoryModel::class)->findActiveByProductId($productId);

            return $this->renderPortal('portal/documentation_category', [
                'pageTitle'         => ($activeArticle ? $activeArticle['title'] . ' - ' : '') . $category['name'] . ' - ' . $product['pro_name'],
                'product'           => $product,
                'category'          => $category,
                'subcategories'     => $subcategories,
                'articles'          => $articles,
                'activeArticle'     => $activeArticle,
                'prevArticle'       => $prevArticle,
                'nextArticle'       => $nextArticle,
                'relatedArticles'   => $relatedArticles,
                'downloads'         => $downloads,
                'allWikiCategories' => $allWikiCategories,
                'isApprovedPartner' => ($approvedUser !== null || $isAdmin),
            ]);
        } catch (DatabaseException $exception) {
            return $this->databaseUnavailable($exception);
        }
    }

    /**
     * Sanitizes documentation HTML by stripping executable scripts, iframes,
     * inline event handlers, and unsafe URI schemes while strictly preserving
     * legitimate technical documentation tags, tables, diagrams, and formatting.
     */
    private function sanitizeArticleContent(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }

        // 1. Remove dangerous executable tags
        $cleaned = preg_replace('/<\s*(script|iframe|object|embed|applet|form|input|button|textarea|select)\b[^>]*>.*?<\s*\/\s*\1\s*>/is', '', $html);
        $cleaned = preg_replace('/<\s*(script|iframe|object|embed|applet|form|input|button|textarea|select)\b[^>]*\/?>/is', '', $cleaned);

        // 2. Remove inline event handlers (onclick, onerror, onload, onmouseover, etc.)
        $cleaned = preg_replace('/\s+on[a-z0-9_-]+\s*=\s*(["\'][^"\']*["\']|[^\s>]+)/i', '', $cleaned);

        // 3. Remove dangerous URI schemes like javascript:, vbscript:
        $cleaned = preg_replace('/href\s*=\s*["\']\s*(javascript|vbscript):[^"\']*["\']/i', 'href="#"', $cleaned);
        $cleaned = preg_replace('/src\s*=\s*["\']\s*(javascript|vbscript):[^"\']*["\']/i', 'src=""', $cleaned);

        // 4. Protect style attributes from CSS expressions or javascript urls
        $cleaned = preg_replace_callback('/style\s*=\s*(["\'])(.*?)\1/is', static function ($matches) {
            $style = $matches[2];
            if (preg_match('/(expression|javascript|behavior|vbscript)/i', $style)) {
                return '';
            }
            return 'style="' . htmlspecialchars($style, ENT_QUOTES, 'UTF-8') . '"';
        }, $cleaned);

        return $cleaned;
    }

    /**
     * Serves protected product documents for inline viewing in browser reader to authenticated partners or admins.
     */
    public function viewDocumentAsset(int $documentId): ResponseInterface
    {
        $userId = (int) session('auth_user_id');
        $approvedUser = (new \App\Services\UserAuthService())->getApprovedActiveUser($userId);
        $isAdmin = (session('portal_admin_id') && in_array(session('portal_admin_role'), ['admin', 'super_admin'], true));
        if ($approvedUser === null && ! $isAdmin) {
            session()->setFlashdata('error', 'Approved partner credentials are required to view documentation.');
            return redirect()->to(site_url('login'));
        }

        $doc = model(\App\Models\ProductDocumentModel::class)->findAccessible($documentId);
        if ($doc === null && $isAdmin) {
            $doc = model(\App\Models\ProductDocumentModel::class)->find($documentId);
        }
        if ($doc === null) {
            throw PageNotFoundException::forPageNotFound('Requested document was not found.');
        }

        $baseWritable = realpath(WRITEPATH);
        $filePath = realpath(WRITEPATH . $doc['file_path']);

        // Prevent path traversal and verify existence
        if ($filePath === false || $baseWritable === false || ! str_starts_with($filePath, $baseWritable) || ! is_file($filePath)) {
            throw PageNotFoundException::forPageNotFound('Physical document file not found.');
        }

        $safeName = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $doc['original_name'] ?: ($doc['title'] . '.' . ($doc['file_ext'] ?: 'pdf')));
        $mime = !empty($doc['mime_type']) ? $doc['mime_type'] : 'application/pdf';

        return $this->response
            ->setContentType($mime)
            ->setHeader('Content-Disposition', 'inline; filename="' . $safeName . '"')
            ->setBody((string) file_get_contents($filePath));
    }

    /**
     * Serves protected product documents by database ID to authenticated approved partners or admins.
     */
    public function downloadDocumentAsset(int $documentId): ResponseInterface
    {
        $userId = (int) session('auth_user_id');
        $approvedUser = (new \App\Services\UserAuthService())->getApprovedActiveUser($userId);
        $isAdmin = (session('portal_admin_id') && in_array(session('portal_admin_role'), ['admin', 'super_admin'], true));
        if ($approvedUser === null && ! $isAdmin) {
            session()->setFlashdata('error', 'You must be logged in as an approved partner to download documentation.');
            return redirect()->to(site_url('login'));
        }

        $doc = model(\App\Models\ProductDocumentModel::class)->findAccessible($documentId);
        if ($doc === null && $isAdmin) {
            $doc = model(\App\Models\ProductDocumentModel::class)->find($documentId);
        }
        if ($doc === null) {
            throw PageNotFoundException::forPageNotFound('Requested document was not found.');
        }

        $baseWritable = realpath(WRITEPATH);
        $filePath = realpath(WRITEPATH . $doc['file_path']);

        // Prevent path traversal and verify existence
        if ($filePath === false || $baseWritable === false || ! str_starts_with($filePath, $baseWritable) || ! is_file($filePath)) {
            throw PageNotFoundException::forPageNotFound('Physical document file not found.');
        }

        $safeName = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $doc['original_name'] ?: ($doc['title'] . '.' . ($doc['file_ext'] ?: 'pdf')));

        $downloadResponse = $this->response->download($filePath, null)->setFileName($safeName);
        if (!empty($doc['mime_type'])) {
            $downloadResponse->setContentType($doc['mime_type']);
        }

        return $downloadResponse;
    }

    /**
     * Serves legacy protected product documentation downloads (manual, brochure)
     * exclusively to authenticated and approved partners.
     */
    public function downloadDocument(int $productId, string $type): ResponseInterface
    {
        $userId = (int) session('auth_user_id');
        $approvedUser = (new \App\Services\UserAuthService())->getApprovedActiveUser($userId);
        if ($approvedUser === null) {
            return redirect()->to(site_url('login'));
        }

        $product = model(ProductModel::class)->findActivePublicProduct($productId);
        if ($product === null) {
            throw PageNotFoundException::forPageNotFound('Product not found.');
        }

        if (! in_array($type, ['manual', 'brochure'], true)) {
            throw PageNotFoundException::forPageNotFound('Invalid document type requested.');
        }

        $availableDocs = $this->getAvailableDocuments($product);
        if (! isset($availableDocs[$type])) {
            throw PageNotFoundException::forPageNotFound('Document is not available for this product.');
        }

        $doc = $availableDocs[$type];
        $baseDir = realpath(WRITEPATH . 'documents/' . $type);
        $filePath = realpath(WRITEPATH . 'documents/' . $type . '/' . $doc['filename']);

        // Prevent path traversal and verify existence
        if ($filePath === false || $baseDir === false || ! str_starts_with($filePath, $baseDir) || ! is_file($filePath)) {
            throw PageNotFoundException::forPageNotFound('Requested file was not found.');
        }

        $safeName = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', ($product['pro_name'] ?: 'Product') . '_' . ucfirst($type) . '.pdf');

        $downloadResponse = $this->response->download($filePath, null)->setFileName($safeName);
        $downloadResponse->setContentType('application/pdf');

        return $downloadResponse;
    }

    /**
     * Resolves available manuals and brochures for a given product.
     * Checks database metadata as well as files stored in WRITEPATH documents.
     *
     * @param array<string, mixed> $product
     * @return array<string, array{type: string, label: string, desc: string, filename: string, size: int, url: string}>
     */
    private function getAvailableDocuments(array $product): array
    {
        $documents = [];
        $types = [
            'manual' => [
                'label' => 'Technical User Manual',
                'desc'  => 'Hardware wiring, LED status, pinout and parameter reference manual',
                'dir'   => WRITEPATH . 'documents/manual/',
                'field' => $product['user_manual'] ?? null,
            ],
            'brochure' => [
                'label' => 'Product Datasheet / Brochure',
                'desc'  => 'Official technical specifications and features summary sheet',
                'dir'   => WRITEPATH . 'documents/brochure/',
                'field' => $product['brochure'] ?? null,
            ],
        ];

        foreach ($types as $type => $info) {
            $candidateFiles = [];
            if (!empty($info['field']) && strtolower(trim((string)$info['field'])) !== 'null') {
                $candidateFiles[] = trim((string)$info['field']);
            }
            if (!empty($product['pro_name'])) {
                $candidateFiles[] = trim($product['pro_name']) . '.pdf';
                $candidateFiles[] = str_replace(' ', '_', trim($product['pro_name'])) . '.pdf';
            }

            foreach ($candidateFiles as $filename) {
                $filename = basename($filename);
                $fullPath = $info['dir'] . $filename;
                if (is_file($fullPath)) {
                    $documents[$type] = [
                        'type'     => $type,
                        'label'    => $info['label'],
                        'desc'     => $info['desc'],
                        'filename' => $filename,
                        'size'     => filesize($fullPath),
                        'url'      => site_url("product/{$product['id']}/download/{$type}"),
                    ];
                    break;
                }
            }
        }

        return $documents;
    }

    /**
     * Wiki Category Resource Listing:
     * Lists all products and their mapped subcategories for a selected Wiki Category.
     */
    public function wikiCategory(int|string $categoryId): string|ResponseInterface
    {
        try {
            $db = \Config\Database::connect();
            
            if (is_numeric($categoryId)) {
                $category = $db->table('wiki_category')
                    ->where('id', (int)$categoryId)
                    ->where('status', 1)
                    ->get()->getRowArray();
            } else {
                $category = $db->table('wiki_category')
                    ->where('slug', (string)$categoryId)
                    ->where('status', 1)
                    ->get()->getRowArray();
            }

            if ($category === null) {
                throw PageNotFoundException::forPageNotFound('Documentation category not found.');
            }

            $catId = (int)$category['id'];

            // Query active products mapped to this wiki category via subcategory or content
            $productsQuery = $db->table('products p')
                ->select('p.id, p.pro_name, p.title, p.image, p.position, p.status, p.row_created, p.globally, pc.name AS category_name')
                ->join('product_categories pc', 'pc.id = CAST(p.pro_cat AS UNSIGNED)', 'left')
                ->where('p.status', 1)
                ->where(\App\Models\ProductModel::wikiPublishedCondition('p'), null, false)
                ->where("(p.id IN (SELECT DISTINCT pid FROM wiki_subcategory WHERE wiki_category = {$catId} AND status = 1) OR p.id IN (SELECT DISTINCT pid FROM wiki_content WHERE wiki_category = {$catId} AND status = 1))", null, false)
                ->orderBy('(CASE WHEN p.position IS NOT NULL AND p.position != "" AND p.position != 0 THEN CAST(p.position AS UNSIGNED) ELSE 999999 END) ASC, p.id ASC')
                ->get()->getResultArray();

            $products = [];
            foreach ($productsQuery as $prod) {
                $pid = (int)$prod['id'];

                // Query ONLY subcategories belonging to this wiki category and product
                $subcats = $db->table('wiki_subcategory ws')
                    ->select('ws.id, ws.subcategory, ws.slug, ws.sort_order')
                    ->where('ws.pid', $pid)
                    ->where('ws.wiki_category', $catId)
                    ->where('ws.status', 1)
                    ->orderBy('ws.sort_order ASC, ws.id ASC')
                    ->get()->getResultArray();

                $mappedSubcats = [];
                foreach ($subcats as $s) {
                    // Check if an article exists to route directly to reader
                    $art = $db->table('wiki_content')
                        ->select('id, slug, title')
                        ->where('pid', $pid)
                        ->where('wiki_category', $catId)
                        ->where('wiki_subcategory', (int)$s['id'])
                        ->where('status', 1)
                        ->orderBy('sort_order ASC, id ASC')
                        ->limit(1)
                        ->get()->getRowArray();

                    $s['has_content']  = ($art !== null);
                    $s['article_slug'] = $art['slug'] ?? '';
                    $s['article_id']   = $art['id'] ?? 0;
                    if ($art !== null) {
                        $slugOrId = !empty($art['slug']) ? $art['slug'] : $art['id'];
                        $s['url'] = site_url("product/{$pid}/documentation/{$catId}/{$slugOrId}");
                    } else {
                        $s['url'] = site_url("product/{$pid}/documentation/{$catId}");
                    }
                    $mappedSubcats[] = $s;
                }

                // Clean product titles of 2G/3G/4G/5G/LTE/Band tokens
                $prod['pro_name'] = trim(preg_replace('/\b[2-5]G(\s*Band)?\b/i', '', (string)$prod['pro_name']));
                $prod['title'] = trim(preg_replace('/\b[2-5]G(\s*Band)?\b/i', '', (string)$prod['title']));

                // Resolve real product image thumbnail
                $imageFilename = !empty($prod['image']) && strtolower(trim((string)$prod['image'])) !== 'null' ? trim($prod['image']) : null;
                $prodThumb = null;
                $candidates = [];
                if ($imageFilename) $candidates[] = $imageFilename;
                if (!empty($prod['pro_name'])) {
                    $candidates[] = trim($prod['pro_name']) . '.webp';
                    $candidates[] = trim($prod['pro_name']) . '.png';
                    $candidates[] = trim($prod['pro_name']) . '.jpg';
                }
                foreach (array_unique($candidates) as $cand) {
                    if (is_file(FCPATH . 'assets/images/products/' . $cand)) {
                        $prodThumb = 'assets/images/products/' . rawurlencode($cand);
                        break;
                    }
                }
                if ($prodThumb === null) {
                    $proImgRow = $db->table('pro_image')
                        ->where('pro_id', $pid)
                        ->where("pro_img NOT LIKE '%.glb%'")
                        ->get()->getRowArray();
                    if ($proImgRow && !empty($proImgRow['pro_img']) && is_file(FCPATH . 'assets/images/products/' . $proImgRow['pro_img'])) {
                        $prodThumb = 'assets/images/products/' . rawurlencode($proImgRow['pro_img']);
                    }
                }

                $prod['globally']      = (int) ($prod['globally'] ?? 0);
                $prod['thumbnail']     = $prodThumb;
                $prod['subcategories'] = $mappedSubcats;
                $prod['doc_url']       = site_url("product/{$pid}/documentation/{$catId}");

                $products[] = $prod;
            }

            // Real active wiki categories for category switcher tabs
            $allCategories = $db->table('wiki_category')
                ->where('status', 1)
                ->whereIn('id', [1, 2, 9, 10])
                ->orderBy('sort_order ASC, id ASC')
                ->get()->getResultArray();

            $categoryDescriptions = [
                1  => 'Hardware installation, power pinouts, SIM card setup, mounting guidelines, and initial activation steps.',
                2  => 'Technical manuals, communication protocols, parameter dictionaries, SMS/GPRS command directories, and LED indicators.',
                9  => 'Hardware diagnostics, LED fault decoding, cellular and GPS issue resolution, and sleep mode recovery.',
                10 => 'Frequently asked questions, operation troubleshooting, and technical guidance.',
            ];

            if (empty($category['description']) && isset($categoryDescriptions[$catId])) {
                $category['description'] = $categoryDescriptions[$catId];
            }

            return $this->renderPortal('portal/wiki_category', [
                'pageTitle'     => $category['name'] . ' - Technical Documentation',
                'category'      => $category,
                'products'      => $products,
                'allCategories' => $allCategories,
            ]);
        } catch (DatabaseException $exception) {
            return $this->databaseUnavailable($exception);
        }
    }

    private function databaseUnavailable(Throwable $exception): string
    {
        log_message('error', 'Public product catalogue database query failed: {message}', [
            'message' => $exception->getMessage(),
        ]);

        return view('errors/html/production');
    }
}
