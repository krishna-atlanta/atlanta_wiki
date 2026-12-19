<?php

namespace App\Controllers;

use App\Models\ProductCategoryModel;
use App\Models\ProductDocumentModel;
use App\Models\ProductModel;
use App\Models\WikiCategoryModel;
use App\Models\WikiContentModel;
use App\Models\WikiSubcategoryModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\Files\UploadedFile;
use CodeIgniter\HTTP\ResponseInterface;

class AdminDocumentation extends BaseController
{
    private ProductModel $productModel;
    private WikiCategoryModel $categoryModel;
    private WikiSubcategoryModel $subcategoryModel;
    private WikiContentModel $contentModel;
    private ProductDocumentModel $documentModel;

    private function isFileUploadedValid(?UploadedFile $file): bool
    {
        if (! $file) {
            return false;
        }
        if ($file->isValid()) {
            return true;
        }

        // Allow test environments to process mocked test files
        return ((defined('ENVIRONMENT') && ENVIRONMENT === 'testing') || PHP_SAPI === 'cli')
            && $file->getError() === UPLOAD_ERR_OK
            && is_file($file->getTempName());
    }

    private function moveUploadedFile(UploadedFile $file, string $targetDir, string $safeFileName): string
    {
        $tmpPath = $file->getTempName();
        $targetDir = rtrim($targetDir, '/\\') . DIRECTORY_SEPARATOR;
        if (! is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }
        $destPath = $targetDir . $safeFileName;

        if (PHP_SAPI === 'cli' && ! is_uploaded_file($tmpPath)) {
            copy($tmpPath, $destPath);
        } else {
            $file->move($targetDir, $safeFileName, true);
        }

        return $destPath;
    }

    public function initController(\CodeIgniter\HTTP\RequestInterface $request, ResponseInterface $response, \Psr\Log\LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        $this->productModel = model(ProductModel::class);
        $this->categoryModel = model(WikiCategoryModel::class);
        $this->subcategoryModel = model(WikiSubcategoryModel::class);
        $this->contentModel = model(WikiContentModel::class);
        $this->documentModel = model(ProductDocumentModel::class);
    }

    /**
     * Main documentation management dashboard.
     */
    public function index(): string|ResponseInterface
    {
        $tab = (string) ($this->request->getGet('tab') ?: '');
        if ($tab === '') {
            $path = trim($this->request->getUri()->getPath(), '/');
            if (str_ends_with($path, 'admin/products') || str_ends_with($path, '/products') || $path === 'products') {
                $tab = 'products';
            } elseif (str_ends_with($path, 'admin/documents') || str_ends_with($path, '/documents') || $path === 'documents') {
                $tab = 'documents';
            } elseif (str_ends_with($path, 'admin/categories') || str_ends_with($path, '/categories') || $path === 'categories') {
                $tab = 'categories';
            } elseif (str_ends_with($path, 'admin/subcategories') || str_ends_with($path, '/subcategories') || $path === 'subcategories') {
                $tab = 'subcategories';
            } elseif (str_ends_with($path, 'admin/wiki') || str_ends_with($path, 'admin/content') || str_ends_with($path, '/wiki') || $path === 'wiki' || $path === 'content') {
                $tab = 'content';
            } else {
                $segments = $this->request->getUri()->getSegments();
                if (in_array('products', $segments, true)) {
                    $tab = 'products';
                } elseif (in_array('documents', $segments, true) || in_array('downloads', $segments, true)) {
                    $tab = 'documents';
                } elseif (in_array('categories', $segments, true)) {
                    $tab = 'categories';
                } elseif (in_array('subcategories', $segments, true)) {
                    $tab = 'subcategories';
                } else {
                    $tab = 'content';
                }
            }
        }
        $validTabs = ['content', 'products', 'documents', 'downloads', 'hierarchy', 'categories', 'subcategories', 'media', 'bulk-import', 'release-notes'];
        if (! in_array($tab, $validTabs, true)) {
            $tab = 'content';
        }
        if ($tab === 'downloads') {
            $tab = 'documents';
        }

        $selectedProductId = (int) ($this->request->getGet('product_id') ?: 0);
        $selectedCategoryId = (int) ($this->request->getGet('category_id') ?: 0);
        $selectedSubcategoryId = (int) ($this->request->getGet('subcategory_id') ?: 0);
        $selectedStatus = $this->request->getGet('status');
        $statusFilter = ($selectedStatus !== null && $selectedStatus !== '' && in_array((string)$selectedStatus, ['0', '1'], true)) ? (int) $selectedStatus : null;
        $selectedDocType = (string) ($this->request->getGet('doc_type') ?: '');
        $search = trim((string) ($this->request->getGet('search') ?: ($this->request->getGet('q') ?: '')));
        $selectedSortBy = (string) ($this->request->getGet('sort_by') ?: 'default');
        $selectedSortDir = (string) ($this->request->getGet('sort_dir') ?: 'ASC');

        // All active products for dropdown filter
        $products = $this->productModel->select('id, pro_name, title, image')
            ->where('status', 1)
            ->orderBy('pro_name', 'ASC')
            ->get()
            ->getResultArray();

        $productCategories = model(\App\Models\ProductCategoryModel::class)->findAll();

        $db = \Config\Database::connect();
        $hasDocsTable = $db->tableExists('product_documents');

        // Data for current tab
        $tabData = [];
        switch ($tab) {
            case 'content':
                $tabData['groups'] = $this->contentModel->findGroupedForAdmin(
                    $selectedProductId ?: null,
                    $selectedCategoryId ?: null,
                    $selectedSubcategoryId ?: null,
                    $search ?: null,
                    $statusFilter,
                    $selectedSortBy,
                    $selectedSortDir
                );
                $tabData['contents'] = $this->contentModel->findForAdmin(
                    $selectedProductId ?: null,
                    $selectedCategoryId ?: null,
                    $selectedSubcategoryId ?: null,
                    $search ?: null,
                    $statusFilter,
                    $selectedSortBy,
                    $selectedSortDir
                );
                $tabData['filterCategories'] = $this->categoryModel->findForProductSelection($selectedProductId ?: null);
                $tabData['filterSubcategories'] = ($selectedProductId > 0 && $selectedCategoryId > 0)
                    ? $this->subcategoryModel->findActiveByProductAndCategory($selectedProductId, $selectedCategoryId)
                    : [];
                break;

            case 'products':
                $prodBuilder = $this->productModel->builder('products p')
                    ->select('p.id, p.pro_name, p.title, p.pro_cat, p.pro_tech, p.type, p.status, p.position, p.image, pc.name AS category_name,
                        (SELECT COUNT(*) FROM wiki_content wc WHERE wc.pid = p.id AND wc.status = 1) AS published_wiki_count,
                        (SELECT COUNT(*) FROM wiki_content wc WHERE wc.pid = p.id AND wc.status = 0) AS draft_wiki_count,
                        (SELECT COUNT(*) FROM product_documents pd WHERE pd.product_id = p.id AND pd.status = 1) AS doc_count')
                    ->join('product_categories pc', 'pc.id = CAST(p.pro_cat AS UNSIGNED)', 'left');

                if ($selectedCategoryId > 0) {
                    $prodBuilder->where('p.pro_cat', (string) $selectedCategoryId);
                }
                if ($statusFilter !== null) {
                    $prodBuilder->where('p.status', $statusFilter);
                }
                if ($search !== '') {
                    $prodBuilder->groupStart()
                        ->like('p.pro_name', $search)
                        ->orLike('p.title', $search)
                        ->orLike('p.pro_tech', $search)
                    ->groupEnd();
                }

                $tabData['productsList'] = $prodBuilder
                    ->orderBy('(CASE WHEN p.position IS NOT NULL AND p.position != "" AND p.position != 0 THEN CAST(p.position AS UNSIGNED) ELSE 999999 END) ASC, p.id ASC')
                    ->get()
                    ->getResultArray();
                $tabData['productCategories'] = $productCategories;
                break;

            case 'hierarchy':
                $tabData['categories'] = $this->categoryModel->findAll();
                $tabData['selectedProduct'] = $selectedProductId > 0 ? $this->productModel->find($selectedProductId) : null;
                break;

            case 'categories':
                if ($selectedProductId > 0) {
                    $tabData['categories'] = $this->categoryModel->findActiveByProductId($selectedProductId);
                } else {
                    $tabData['categories'] = $this->categoryModel->findAll();
                }
                break;

            case 'subcategories':
                $tabData['subcategories'] = $this->subcategoryModel->findForAdmin(
                    $selectedProductId ?: null,
                    $selectedCategoryId ?: null,
                    $search ?: null
                );
                $tabData['filterCategories'] = $this->categoryModel->findForProductSelection($selectedProductId ?: null);
                break;

            case 'media':
                $tabData['products'] = $products;
                $tabData['productCategories'] = $productCategories;
                break;

            case 'documents':
            case 'downloads':
                $tabData['documents'] = $hasDocsTable
                    ? $this->documentModel->findForAdmin(
                        $selectedProductId ?: null,
                        $selectedDocType ?: null,
                        $search ?: null,
                        $statusFilter
                    )
                    : [];
                break;

            case 'bulk-import':
                $tabData['previewData'] = session('bulk_import_preview') ?: null;
                break;

            case 'release-notes':
                $releaseNoteModel = model(\App\Models\ReleaseNoteModel::class);
                $tabData['releaseNotes'] = $releaseNoteModel->findAllForAdmin();
                break;
        }

        // Build product hierarchy tree for Quick Create
        $treeProdIds = $selectedProductId > 0 ? [$selectedProductId] : array_slice(array_column($products, 'id'), 0, 20);
        $subsByProdCat = [];
        if (! empty($treeProdIds)) {
            $subRows = $this->subcategoryModel->whereIn('pid', $treeProdIds)->where('status', 1)->orderBy('sort_order', 'ASC')->findAll();
            foreach ($subRows as $sr) {
                $subsByProdCat[$sr['pid']][$sr['wiki_category']][] = $sr;
            }
        }

        // Dashboard overview metrics
        $metrics = [
            'total_products'      => count($products),
            'total_categories'    => $this->categoryModel->countAllResults(),
            'total_subcategories' => $this->subcategoryModel->countAllResults(),
            'published_articles'  => $this->contentModel->where('status', 1)->countAllResults(),
            'draft_articles'      => $this->contentModel->where('status', 0)->countAllResults(),
            'total_articles'      => $this->contentModel->countAllResults(),
            'total_documents'     => $hasDocsTable ? $this->documentModel->countAllResults() : 0,
            'total_releases'      => model(\App\Models\ReleaseNoteModel::class)->countAllResults(),
        ];

        if ($tab === 'products') {
            $totalProductsCount = (int) $this->productModel->countAllResults();
            $liveProductsCount = (int) $db->table('products p')
                ->where('p.status', 1)
                ->where(\App\Models\ProductModel::wikiPublishedCondition('p'), null, false)
                ->countAllResults();
            $draftOrHiddenCount = max(0, $totalProductsCount - $liveProductsCount);
            $totalDocCount = $hasDocsTable ? (int) $db->table('product_documents')->where('status', 1)->countAllResults() : 0;

            return view('admin/products', [
                'pageTitle'              => 'Products Management - Atlanta Systems',
                'currentNav'             => 'products',
                'headerTitle'            => 'Products Management',
                'headerSubtitle'         => 'Catalog models, documentation status, and linked hardware assets',
                'tab'                    => 'products',
                'productsList'           => $tabData['productsList'] ?? [],
                'productCategories'      => $productCategories,
                'selectedCategoryId'     => $selectedCategoryId,
                'selectedStatus'         => $selectedStatus,
                'search'                 => $search,
                'metrics'                => $metrics,
                'productStats'           => [
                    'total'        => $totalProductsCount,
                    'live'         => $liveProductsCount,
                    'draft_hidden' => $draftOrHiddenCount,
                    'documents'    => $totalDocCount,
                ],
                'docTypes'               => ProductDocumentModel::DOC_TYPES,
                'adminUsername'          => session('portal_admin_username') ?: 'Administrator',
                'adminRole'              => session('portal_admin_role') ?: 'admin',
            ]);
        }

        if ($tab === 'documents') {
            $docStats = $hasDocsTable ? $this->documentModel->getDocumentStats() : [
                'total'              => 0,
                'active'             => 0,
                'inactive'           => 0,
                'products_with_docs' => 0,
            ];

            $documentsList = $tabData['documents'] ?? [];
            foreach ($documentsList as &$d) {
                $d['doc_type_label'] = ProductDocumentModel::DOC_TYPES[$d['doc_type']] ?? ucwords(str_replace('_', ' ', $d['doc_type']));
                $d['file_size_formatted'] = $this->documentModel->formatFileSize((int) $d['file_size']);
                $d['view_url'] = site_url('documentation/view/' . $d['id']);
                $d['download_url'] = site_url('documentation/download/' . $d['id']);
            }
            unset($d);

            return view('admin/documents', [
                'pageTitle'          => 'Documents Management - Atlanta Systems',
                'currentNav'         => 'documents',
                'headerTitle'        => 'Documents Management',
                'headerSubtitle'     => 'Centralized repository for product manuals, datasheets, protocols, and technical files',
                'tab'                => 'documents',
                'documentsList'      => $documentsList,
                'products'           => $products,
                'docTypes'           => ProductDocumentModel::DOC_TYPES,
                'docStats'           => $docStats,
                'selectedProductId'  => $selectedProductId,
                'selectedDocType'    => $selectedDocType,
                'selectedStatus'     => $selectedStatus,
                'search'             => $search,
                'metrics'            => $metrics,
                'adminUsername'      => session('portal_admin_username') ?: 'Administrator',
                'adminRole'          => session('portal_admin_role') ?: 'admin',
            ]);
        }

        if ($tab === 'content') {
            $totalArticles = (int) $this->contentModel->countAllResults();
            $publishedArticles = (int) $this->contentModel->where('status', 1)->countAllResults();
            $draftArticles = max(0, $totalArticles - $publishedArticles);
            $coveredProductsRow = $db->table('wiki_content')
                ->select('COUNT(DISTINCT pid) as cnt')
                ->where('status', 1)
                ->get()
                ->getRow();
            $coveredProducts = $coveredProductsRow ? (int) $coveredProductsRow->cnt : 0;

            $productsById = array_column($products, null, 'id');
            $allCategories = $this->categoryModel->orderBy('sort_order', 'ASC')->findAll();
            $allSubcategories = $this->subcategoryModel->where('status', 1)->orderBy('sort_order', 'ASC')->findAll();

            return view('admin/wiki', [
                'pageTitle'              => 'Wiki Content Management - Atlanta Systems',
                'currentNav'             => 'content',
                'headerTitle'            => 'Wiki Content Management',
                'headerSubtitle'         => 'Article editor, hierarchy mappings, publication status, and public visibility',
                'tab'                    => 'content',
                'contents'               => $tabData['contents'] ?? [],
                'groups'                 => $tabData['groups'] ?? [],
                'products'               => $products,
                'productsById'           => $productsById,
                'allCategories'          => $allCategories,
                'allSubcategories'       => $allSubcategories,
                'filterCategories'       => $tabData['filterCategories'] ?? $allCategories,
                'filterSubcategories'    => $tabData['filterSubcategories'] ?? [],
                'selectedProductId'      => $selectedProductId,
                'selectedCategoryId'     => $selectedCategoryId,
                'selectedSubcategoryId'  => $selectedSubcategoryId,
                'selectedStatus'         => $selectedStatus,
                'search'                 => $search,
                'selectedSortBy'         => $selectedSortBy,
                'selectedSortDir'        => $selectedSortDir,
                'metrics'                => $metrics,
                'wikiStats'              => [
                    'total'            => $totalArticles,
                    'published'        => $publishedArticles,
                    'draft'            => $draftArticles,
                    'covered_products' => $coveredProducts,
                ],
                'adminUsername'          => session('portal_admin_username') ?: 'Administrator',
                'adminRole'              => session('portal_admin_role') ?: 'admin',
            ]);
        }

        if ($tab === 'categories' || $tab === 'subcategories') {
            $catStats = $this->categoryModel->getStats();
            $subcatStats = $this->subcategoryModel->getStats($selectedProductId ?: null, $selectedCategoryId ?: null);
            $categoriesList = $this->categoryModel->findForManagement($search ?: null, $statusFilter);
            $subcategoriesList = $this->subcategoryModel->findForManagement(
                $selectedProductId ?: null,
                $selectedCategoryId ?: null,
                $search ?: null,
                $statusFilter
            );

            $productsWithSubsRow = $db->table('wiki_subcategory')->select('COUNT(DISTINCT pid) as cnt')->get()->getRow();
            $productsWithSubs = $productsWithSubsRow ? (int) $productsWithSubsRow->cnt : 0;
            $allCategories = $this->categoryModel->orderBy('sort_order', 'ASC')->findAll();

            return view('admin/categories', [
                'pageTitle'              => 'Categories & Subcategories Management - Atlanta Systems',
                'currentNav'             => 'categories',
                'headerTitle'            => 'Categories & Subcategories Management',
                'headerSubtitle'         => 'Manage documentation categories, subcategory structures, and hardware product mappings',
                'tab'                    => $tab,
                'categoriesList'         => $categoriesList,
                'subcategoriesList'      => $subcategoriesList,
                'categoryStats'          => $catStats,
                'subcategoryStats'       => $subcatStats,
                'products'               => $products,
                'allCategories'          => $allCategories,
                'selectedProductId'      => $selectedProductId,
                'selectedCategoryId'     => $selectedCategoryId,
                'selectedStatus'         => $selectedStatus,
                'search'                 => $search,
                'metrics'                => $metrics,
                'extraStats'             => [
                    'products_with_subs' => $productsWithSubs,
                    'total_articles'     => (int) $this->contentModel->countAllResults(),
                ],
                'adminUsername'          => session('portal_admin_username') ?: 'Administrator',
                'adminRole'              => session('portal_admin_role') ?: 'admin',
            ]);
        }

        return view('admin/documentation', [
            'pageTitle'              => 'Documentation Management',
            'tab'                    => $tab,
            'products'               => $products,
            'productCategories'      => $productCategories,
            'selectedProductId'      => $selectedProductId,
            'selectedCategoryId'     => $selectedCategoryId,
            'selectedSubcategoryId'  => $selectedSubcategoryId,
            'selectedStatus'         => $selectedStatus,
            'selectedDocType'        => $selectedDocType,
            'search'                 => $search,
            'tabData'                => $tabData,
            'metrics'                => $metrics,
            'subsByProdCat'          => $subsByProdCat,
            'docTypes'               => ProductDocumentModel::DOC_TYPES,
        ]);
    }

    /* -------------------------------------------------------------
     * CATEGORY CRUD
     * ------------------------------------------------------------- */
    public function saveCategory(): ResponseInterface
    {
        $isAjax = $this->request->isAJAX() || $this->request->getHeaderLine('X-Requested-With') === 'XMLHttpRequest';
        $id = (int) $this->request->getPost('id');
        $productId = (int) $this->request->getPost('product_id');
        $name = trim((string) $this->request->getPost('name'));
        $slug = trim((string) $this->request->getPost('slug'));
        $description = trim((string) $this->request->getPost('description'));
        $icon = trim((string) $this->request->getPost('icon'));
        $sortOrder = (int) ($this->request->getPost('sort_order') ?: 0);
        $status = (int) ($this->request->getPost('status') !== null ? $this->request->getPost('status') : 1);

        if ($name === '') {
            $err = 'Category name is required.';
            return $isAjax ? $this->response->setStatusCode(400)->setJSON(['status' => 'error', 'message' => $err, 'csrf_token' => csrf_hash()]) : redirect()->back()->with('error', $err);
        }

        // Duplicate category check
        $dupQuery = $this->categoryModel->where('name', $name);
        if ($id > 0) {
            $dupQuery->where('id !=', $id);
        }
        if ($dupQuery->first()) {
            $err = "Category '{$name}' already exists.";
            return $isAjax ? $this->response->setStatusCode(400)->setJSON(['status' => 'error', 'message' => $err, 'csrf_token' => csrf_hash()]) : redirect()->back()->with('error', $err);
        }

        if ($slug === '') {
            $slug = mb_url_title($name, '-', true);
        }

        $data = [
            'product_id'  => $productId > 0 ? $productId : null,
            'name'        => $name,
            'slug'        => $slug,
            'description' => $description ?: null,
            'icon'        => $icon ?: null,
            'sort_order'  => $sortOrder,
            'status'      => $status,
            'updated_at'  => date('Y-m-d H:i:s'),
        ];

        if ($id > 0) {
            $this->categoryModel->update($id, $data);
            $catId = $id;
            $msg = "Category '{$name}' updated successfully.";
        } else {
            $data['created_on'] = date('d F Y');
            $catId = (int) $this->categoryModel->insert($data, true);
            $msg = "Category '{$name}' created successfully.";
        }

        if ($isAjax) {
            return $this->response->setStatusCode(200)->setJSON([
                'status'     => 'success',
                'message'    => $msg,
                'data'       => [
                    'id'   => $catId,
                    'name' => $name,
                    'slug' => $slug,
                ],
                'csrf_token' => csrf_hash(),
            ]);
        }

        return redirect()->to(site_url('admin/documentation?tab=categories' . ($productId ? '&product_id=' . $productId : '')))
            ->with('success', $msg);
    }

    public function deleteCategory(): ResponseInterface
    {
        $id = (int) $this->request->getPost('id');
        $isAjax = $this->request->isAJAX() || $this->request->getHeaderLine('X-Requested-With') === 'XMLHttpRequest';

        if ($id > 0) {
            $cat = $this->categoryModel->find($id);
            if ($cat) {
                // Check if subcategories or content exist
                $subCount = $this->subcategoryModel->where('wiki_category', $id)->countAllResults();
                $conCount = $this->contentModel->where('wiki_category', $id)->countAllResults();
                if ($subCount > 0 || $conCount > 0) {
                    $err = "Cannot delete category '{$cat['name']}': contains {$subCount} subcategories and {$conCount} articles. Please reassign or delete them first.";
                    return $isAjax ? $this->response->setJSON(['status' => 'error', 'message' => $err, 'csrf_token' => csrf_hash()]) : redirect()->back()->with('error', $err);
                }

                $this->categoryModel->delete($id);
                $msg = "Category '{$cat['name']}' deleted.";
                return $isAjax ? $this->response->setJSON(['status' => 'success', 'message' => $msg, 'id' => $id, 'csrf_token' => csrf_hash()]) : redirect()->back()->with('success', $msg);
            }
        }

        $err = 'Invalid category requested.';
        return $isAjax ? $this->response->setJSON(['status' => 'error', 'message' => $err, 'csrf_token' => csrf_hash()]) : redirect()->back()->with('error', $err);
    }

    public function apiCategory(int $id): ResponseInterface
    {
        $cat = $this->categoryModel->findWithCounts($id);
        if (!$cat) {
            return $this->response->setStatusCode(404)->setJSON([
                'status'     => 'error',
                'message'    => 'Category not found.',
                'csrf_token' => csrf_hash(),
            ]);
        }

        return $this->response->setJSON([
            'status'     => 'success',
            'data'       => $cat,
            'csrf_token' => csrf_hash(),
        ]);
    }

    public function toggleCategoryStatus(): ResponseInterface
    {
        $id = (int) $this->request->getPost('id');
        $cat = $this->categoryModel->find($id);

        if (!$cat) {
            return $this->response->setStatusCode(404)->setJSON([
                'status'     => 'error',
                'message'    => 'Category not found.',
                'csrf_token' => csrf_hash(),
            ]);
        }

        $newStatus = (int) $cat['status'] === 1 ? 0 : 1;
        $this->categoryModel->update($id, [
            'status'     => $newStatus,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        return $this->response->setJSON([
            'status'     => 'success',
            'message'    => "Category '{$cat['name']}' status set to " . ($newStatus ? 'Active' : 'Inactive') . '.',
            'new_status' => $newStatus,
            'csrf_token' => csrf_hash(),
        ]);
    }

    public function apiCategorySubcategories(int $id): ResponseInterface
    {
        $subcategories = $this->subcategoryModel->builder('wiki_subcategory ws')
            ->select('ws.*, p.pro_name AS product_name, COALESCE(ac.article_count, 0) AS article_count')
            ->join('products p', 'p.id = ws.pid', 'left')
            ->join('(SELECT CAST(wiki_subcategory AS UNSIGNED) AS sub_id, COUNT(*) AS article_count FROM wiki_content GROUP BY wiki_subcategory) ac', 'ac.sub_id = ws.id', 'left')
            ->where('ws.wiki_category', $id)
            ->orderBy('ws.sort_order', 'ASC')
            ->orderBy('ws.id', 'ASC')
            ->get()
            ->getResultArray();

        return $this->response->setJSON([
            'status'     => 'success',
            'data'       => $subcategories,
            'csrf_token' => csrf_hash(),
        ]);
    }

    public function reassignCategory(): ResponseInterface
    {
        $sourceId = (int) $this->request->getPost('source_id');
        $targetId = (int) $this->request->getPost('target_id');

        if ($sourceId <= 0 || $targetId <= 0 || $sourceId === $targetId) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'     => 'error',
                'message'    => 'Please select a valid source and target category.',
                'csrf_token' => csrf_hash(),
            ]);
        }

        $sourceCat = $this->categoryModel->find($sourceId);
        $targetCat = $this->categoryModel->find($targetId);

        if (!$sourceCat || !$targetCat) {
            return $this->response->setStatusCode(404)->setJSON([
                'status'     => 'error',
                'message'    => 'Source or target category does not exist.',
                'csrf_token' => csrf_hash(),
            ]);
        }

        $db = \Config\Database::connect();
        $db->transStart();

        // Move subcategories
        $db->table('wiki_subcategory')->where('wiki_category', $sourceId)->update(['wiki_category' => $targetId, 'updated_at' => date('Y-m-d H:i:s')]);
        // Move content
        $db->table('wiki_content')->where('wiki_category', $sourceId)->update(['wiki_category' => $targetId, 'updated_at' => date('Y-m-d H:i:s')]);
        // Delete source category
        $this->categoryModel->delete($sourceId);

        $db->transComplete();

        if ($db->transStatus() === false) {
            return $this->response->setStatusCode(500)->setJSON([
                'status'     => 'error',
                'message'    => 'Failed to reassign category dependencies.',
                'csrf_token' => csrf_hash(),
            ]);
        }

        return $this->response->setJSON([
            'status'     => 'success',
            'message'    => "Dependencies reassigned from '{$sourceCat['name']}' to '{$targetCat['name']}' and source category deleted.",
            'csrf_token' => csrf_hash(),
        ]);
    }

    /* -------------------------------------------------------------
     * SUBCATEGORY CRUD
     * ------------------------------------------------------------- */
    public function saveSubcategory(): ResponseInterface
    {
        $isAjax = $this->request->isAJAX() || $this->request->getHeaderLine('X-Requested-With') === 'XMLHttpRequest';
        $id = (int) $this->request->getPost('id');
        $productId = (int) $this->request->getPost('pid');
        $categoryId = (int) $this->request->getPost('wiki_category');
        $name = trim((string) $this->request->getPost('subcategory'));
        $slug = trim((string) $this->request->getPost('slug'));
        $description = trim((string) $this->request->getPost('description'));
        $sortOrder = (int) ($this->request->getPost('sort_order') ?: 0);
        $status = (int) ($this->request->getPost('status') !== null ? $this->request->getPost('status') : 1);

        if ($productId <= 0 || $categoryId <= 0 || $name === '') {
            $err = 'Please select a Product, Category, and provide a Subcategory name.';
            return $isAjax ? $this->response->setStatusCode(400)->setJSON(['status' => 'error', 'message' => $err, 'csrf_token' => csrf_hash()]) : redirect()->back()->with('error', $err);
        }

        // Validate product exists
        if (! $this->productModel->find($productId)) {
            $err = 'Selected product does not exist.';
            return $isAjax ? $this->response->setStatusCode(400)->setJSON(['status' => 'error', 'message' => $err, 'csrf_token' => csrf_hash()]) : redirect()->back()->with('error', $err);
        }

        // Validate category exists
        if (! $this->categoryModel->find($categoryId)) {
            $err = 'Selected category does not exist.';
            return $isAjax ? $this->response->setStatusCode(400)->setJSON(['status' => 'error', 'message' => $err, 'csrf_token' => csrf_hash()]) : redirect()->back()->with('error', $err);
        }

        // Duplicate subcategory check
        $dupQuery = $this->subcategoryModel->where(['pid' => $productId, 'wiki_category' => $categoryId, 'subcategory' => $name]);
        if ($id > 0) {
            $dupQuery->where('id !=', $id);
        }
        if ($dupQuery->first()) {
            $err = "Subcategory '{$name}' already exists for this product and category.";
            return $isAjax ? $this->response->setStatusCode(400)->setJSON(['status' => 'error', 'message' => $err, 'csrf_token' => csrf_hash()]) : redirect()->back()->with('error', $err);
        }

        if ($slug === '') {
            $slug = mb_url_title($name, '-', true);
        }

        $data = [
            'pid'           => $productId,
            'wiki_category' => $categoryId,
            'subcategory'   => $name,
            'slug'          => $slug,
            'description'   => $description ?: null,
            'sort_order'    => $sortOrder,
            'status'        => $status,
            'updated_at'    => date('Y-m-d H:i:s'),
        ];

        if ($id > 0) {
            $this->subcategoryModel->update($id, $data);
            $subId = $id;
            $msg = "Subcategory '{$name}' updated successfully.";
        } else {
            $data['created_on'] = date('d F Y');
            $subId = (int) $this->subcategoryModel->insert($data, true);
            $msg = "Subcategory '{$name}' created successfully.";
        }

        if ($isAjax) {
            return $this->response->setStatusCode(200)->setJSON([
                'status'     => 'success',
                'message'    => $msg,
                'data'       => [
                    'id'            => $subId,
                    'subcategory'   => $name,
                    'pid'           => $productId,
                    'wiki_category' => $categoryId,
                    'slug'          => $slug,
                ],
                'csrf_token' => csrf_hash(),
            ]);
        }

        return redirect()->to(site_url('admin/documentation?tab=subcategories&product_id=' . $productId . '&category_id=' . $categoryId))
            ->with('success', $msg);
    }

    public function deleteSubcategory(): ResponseInterface
    {
        $id = (int) $this->request->getPost('id');
        $isAjax = $this->request->isAJAX() || $this->request->getHeaderLine('X-Requested-With') === 'XMLHttpRequest';

        if ($id > 0) {
            $sub = $this->subcategoryModel->find($id);
            if ($sub) {
                $conCount = $this->contentModel->where('wiki_subcategory', (string) $id)->countAllResults();
                if ($conCount > 0) {
                    $err = "Cannot delete subcategory '{$sub['subcategory']}': contains {$conCount} articles. Please delete or reassign them first.";
                    return $isAjax ? $this->response->setJSON(['status' => 'error', 'message' => $err, 'csrf_token' => csrf_hash()]) : redirect()->back()->with('error', $err);
                }

                $this->subcategoryModel->delete($id);
                $msg = "Subcategory '{$sub['subcategory']}' deleted.";
                return $isAjax ? $this->response->setJSON(['status' => 'success', 'message' => $msg, 'id' => $id, 'csrf_token' => csrf_hash()]) : redirect()->back()->with('success', $msg);
            }
        }

        $err = 'Invalid subcategory requested.';
        return $isAjax ? $this->response->setJSON(['status' => 'error', 'message' => $err, 'csrf_token' => csrf_hash()]) : redirect()->back()->with('error', $err);
    }

    public function apiSubcategory(int $id): ResponseInterface
    {
        $sub = $this->subcategoryModel->findWithDetails($id);
        if (!$sub) {
            return $this->response->setStatusCode(404)->setJSON([
                'status'     => 'error',
                'message'    => 'Subcategory not found.',
                'csrf_token' => csrf_hash(),
            ]);
        }

        return $this->response->setJSON([
            'status'     => 'success',
            'data'       => $sub,
            'csrf_token' => csrf_hash(),
        ]);
    }

    public function toggleSubcategoryStatus(): ResponseInterface
    {
        $id = (int) $this->request->getPost('id');
        $sub = $this->subcategoryModel->find($id);

        if (!$sub) {
            return $this->response->setStatusCode(404)->setJSON([
                'status'     => 'error',
                'message'    => 'Subcategory not found.',
                'csrf_token' => csrf_hash(),
            ]);
        }

        $newStatus = (int) $sub['status'] === 1 ? 0 : 1;
        $this->subcategoryModel->update($id, [
            'status'     => $newStatus,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        return $this->response->setJSON([
            'status'     => 'success',
            'message'    => "Subcategory '{$sub['subcategory']}' status set to " . ($newStatus ? 'Active' : 'Inactive') . '.',
            'new_status' => $newStatus,
            'csrf_token' => csrf_hash(),
        ]);
    }

    public function apiSubcategoryArticles(int $id): ResponseInterface
    {
        $articles = $this->contentModel->builder()
            ->select('id, title, slug, short_description, sort_order, status, created_on, updated_at')
            ->where('wiki_subcategory', (string) $id)
            ->orderBy('sort_order', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        return $this->response->setJSON([
            'status'     => 'success',
            'data'       => $articles,
            'csrf_token' => csrf_hash(),
        ]);
    }

    public function reassignSubcategory(): ResponseInterface
    {
        $sourceId = (int) $this->request->getPost('source_id');
        $targetId = (int) $this->request->getPost('target_id');

        if ($sourceId <= 0 || $targetId <= 0 || $sourceId === $targetId) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'     => 'error',
                'message'    => 'Please select a valid source and target subcategory.',
                'csrf_token' => csrf_hash(),
            ]);
        }

        $sourceSub = $this->subcategoryModel->find($sourceId);
        $targetSub = $this->subcategoryModel->find($targetId);

        if (!$sourceSub || !$targetSub) {
            return $this->response->setStatusCode(404)->setJSON([
                'status'     => 'error',
                'message'    => 'Source or target subcategory does not exist.',
                'csrf_token' => csrf_hash(),
            ]);
        }

        $db = \Config\Database::connect();
        $db->transStart();

        // Move articles
        $db->table('wiki_content')
            ->where('wiki_subcategory', (string) $sourceId)
            ->update([
                'wiki_subcategory' => (string) $targetId,
                'pid'              => $targetSub['pid'],
                'wiki_category'    => $targetSub['wiki_category'],
                'updated_at'       => date('Y-m-d H:i:s')
            ]);
        // Delete source subcategory
        $this->subcategoryModel->delete($sourceId);

        $db->transComplete();

        if ($db->transStatus() === false) {
            return $this->response->setStatusCode(500)->setJSON([
                'status'     => 'error',
                'message'    => 'Failed to reassign subcategory articles.',
                'csrf_token' => csrf_hash(),
            ]);
        }

        return $this->response->setJSON([
            'status'     => 'success',
            'message'    => "Articles reassigned from '{$sourceSub['subcategory']}' to '{$targetSub['subcategory']}' and source subcategory deleted.",
            'csrf_token' => csrf_hash(),
        ]);
    }

    /* -------------------------------------------------------------
     * CONTENT / ARTICLE CRUD & WORKFLOW
     * ------------------------------------------------------------- */
    public function saveContent(): ResponseInterface
    {
        $isAjax = $this->request->isAJAX() || $this->request->getHeaderLine('X-Requested-With') === 'XMLHttpRequest';
        $id = (int) $this->request->getPost('id');
        $productId = (int) $this->request->getPost('pid');
        $categoryId = (int) $this->request->getPost('wiki_category');
        $subcategoryId = (string) $this->request->getPost('wiki_subcategory');
        $title = trim((string) $this->request->getPost('title'));
        $slug = trim((string) $this->request->getPost('slug'));
        $shortDesc = trim((string) $this->request->getPost('short_description'));
        $discription = trim((string) $this->request->getPost('discription'));
        $sortOrder = (int) ($this->request->getPost('sort_order') ?: 0);
        $status = (int) ($this->request->getPost('status') !== null ? $this->request->getPost('status') : 1);

        if ($productId <= 0 || $categoryId <= 0 || $title === '') {
            $err = 'Product, Category, and Article Title are required.';
            return $isAjax ? $this->response->setJSON(['status' => 'error', 'message' => $err]) : redirect()->back()->with('error', $err);
        }

        // Validate product exists
        $product = $this->productModel->find($productId);
        if (! $product) {
            $err = 'The specified product does not exist.';
            return $isAjax ? $this->response->setJSON(['status' => 'error', 'message' => $err]) : redirect()->back()->with('error', $err);
        }

        // Validate category exists
        $cat = $this->categoryModel->find($categoryId);
        if (! $cat) {
            $err = 'The specified category does not exist.';
            return $isAjax ? $this->response->setJSON(['status' => 'error', 'message' => $err]) : redirect()->back()->with('error', $err);
        }

        // Validate subcategory relationship if specified
        if (is_numeric($subcategoryId) && (int) $subcategoryId > 0) {
            $sub = $this->subcategoryModel->where(['id' => (int) $subcategoryId, 'pid' => $productId, 'wiki_category' => $categoryId])->first();
            if (! $sub) {
                $err = 'The selected subcategory does not belong to the selected product and category.';
                return $isAjax ? $this->response->setJSON(['status' => 'error', 'message' => $err]) : redirect()->back()->with('error', $err);
            }
        }

        if ($slug === '') {
            $slug = mb_url_title($title, '-', true);
        }

        // Security content sanitization
        $discription = $this->sanitizeArticleContent($discription);

        $data = [
            'pid'               => $productId,
            'wiki_category'     => $categoryId,
            'wiki_subcategory'  => $subcategoryId ?: null,
            'title'             => $title,
            'slug'              => $slug,
            'short_description' => $shortDesc ?: null,
            'meta_description'  => $shortDesc ?: substr(strip_tags($discription), 0, 160),
            'discription'       => $discription,
            'sort_order'        => $sortOrder,
            'status'            => $status,
            'updated_at'        => date('Y-m-d H:i:s'),
        ];

        if ($id > 0) {
            $this->contentModel->update($id, $data);
            $articleId = $id;
            $msg = "Article '{$title}' updated successfully.";
        } else {
            $data['created_on'] = date('d F Y');
            $articleId = (int) $this->contentModel->insert($data, true);
            $msg = "Article '{$title}' created successfully.";
        }

        if ($isAjax) {
            return $this->response->setJSON([
                'status'     => 'success',
                'message'    => $msg,
                'article_id' => $articleId,
                'title'      => $title,
                'csrf_token' => csrf_hash(),
            ]);
        }

        return redirect()->to(site_url('admin/documentation?tab=content&product_id=' . $productId . '&category_id=' . $categoryId . '&subcategory_id=' . $subcategoryId))
            ->with('success', $msg);
    }

    /**
     * Multi-section documentation creator.
     * Transactionally saves multiple content sections under a single Product + Main Category.
     */
    public function saveMultiContent(): ResponseInterface
    {
        $isAjax = $this->request->isAJAX() || $this->request->getHeaderLine('X-Requested-With') === 'XMLHttpRequest';

        if (! session('portal_admin_id') || ! in_array(session('portal_admin_role'), ['admin', 'super_admin'], true)) {
            $err = 'Unauthorized admin access.';
            return $isAjax ? $this->response->setStatusCode(403)->setJSON(['status' => 'error', 'message' => $err, 'csrf_token' => csrf_hash()]) : redirect()->to(site_url('admin/login'))->with('error', $err);
        }

        $productId = (int) $this->request->getPost('pid');
        $categoryId = (int) $this->request->getPost('wiki_category');
        $globalStatus = (int) ($this->request->getPost('status') !== null ? $this->request->getPost('status') : 1);

        $sectionsRaw = $this->request->getPost('sections');
        $sections = [];
        if (is_string($sectionsRaw)) {
            $decoded = json_decode($sectionsRaw, true);
            if (is_array($decoded)) {
                $sections = $decoded;
            }
        } elseif (is_array($sectionsRaw)) {
            $sections = $sectionsRaw;
        }

        if ($productId <= 0 || $categoryId <= 0) {
            $err = 'Hardware Product and Documentation Category are required.';
            return $isAjax ? $this->response->setStatusCode(400)->setJSON(['status' => 'error', 'message' => $err, 'csrf_token' => csrf_hash()]) : redirect()->back()->with('error', $err);
        }

        if (! $this->productModel->find($productId)) {
            $err = 'The specified product does not exist.';
            return $isAjax ? $this->response->setStatusCode(400)->setJSON(['status' => 'error', 'message' => $err, 'csrf_token' => csrf_hash()]) : redirect()->back()->with('error', $err);
        }

        if (! $this->categoryModel->find($categoryId)) {
            $err = 'The specified category does not exist.';
            return $isAjax ? $this->response->setStatusCode(400)->setJSON(['status' => 'error', 'message' => $err, 'csrf_token' => csrf_hash()]) : redirect()->back()->with('error', $err);
        }

        if (empty($sections)) {
            $err = 'Please provide at least one documentation section.';
            return $isAjax ? $this->response->setStatusCode(400)->setJSON(['status' => 'error', 'message' => $err, 'csrf_token' => csrf_hash()]) : redirect()->back()->with('error', $err);
        }

        $errors = [];
        foreach ($sections as $index => $sec) {
            $secNum = $index + 1;
            $title = trim((string) ($sec['title'] ?? ''));
            $subId = trim((string) ($sec['wiki_subcategory'] ?? ''));

            if ($title === '') {
                $errors[] = "Section {$secNum}: Article title is required.";
            }

            if ($subId === '' || ! is_numeric($subId) || (int) $subId <= 0) {
                $errors[] = "Section {$secNum}: A valid subcategory / topic must be selected.";
            } else {
                $sub = $this->subcategoryModel->where([
                    'id'            => (int) $subId,
                    'pid'           => $productId,
                    'wiki_category' => $categoryId,
                ])->first();
                if (! $sub) {
                    $errors[] = "Section {$secNum}: The selected subcategory does not belong to the selected product and category.";
                }
            }
        }

        if (! empty($errors)) {
            $combinedMsg = implode(' ', $errors);
            return $isAjax ? $this->response->setStatusCode(400)->setJSON([
                'status'     => 'error',
                'message'    => $combinedMsg,
                'errors'     => $errors,
                'csrf_token' => csrf_hash(),
            ]) : redirect()->back()->with('error', $combinedMsg);
        }

        $db = \Config\Database::connect();
        $db->transBegin();
        $savedArticles = [];

        try {
            foreach ($sections as $index => $sec) {
                $title = trim((string) ($sec['title'] ?? ''));
                $slug = trim((string) ($sec['slug'] ?? ''));
                if ($slug === '') {
                    $slug = mb_url_title($title, '-', true);
                }
                $discription = $this->sanitizeArticleContent((string) ($sec['discription'] ?? ''));
                $shortDesc = trim((string) ($sec['short_description'] ?? ''));
                $subId = (string) ($sec['wiki_subcategory'] ?? '');
                $sortOrder = isset($sec['sort_order']) && is_numeric($sec['sort_order']) ? (int) $sec['sort_order'] : ($index + 1);
                $status = isset($sec['status']) ? (int) $sec['status'] : $globalStatus;
                $secId = isset($sec['id']) ? (int) $sec['id'] : 0;

                $data = [
                    'pid'               => $productId,
                    'wiki_category'     => $categoryId,
                    'wiki_subcategory'  => $subId,
                    'title'             => $title,
                    'slug'              => $slug,
                    'short_description' => $shortDesc ?: null,
                    'meta_description'  => $shortDesc ?: substr(strip_tags($discription), 0, 160),
                    'discription'       => $discription,
                    'sort_order'        => $sortOrder,
                    'status'            => $status,
                    'updated_at'        => date('Y-m-d H:i:s'),
                ];

                if ($secId > 0 && $this->contentModel->find($secId)) {
                    $this->contentModel->update($secId, $data);
                    $savedId = $secId;
                } else {
                    $data['created_on'] = date('d F Y');
                    $savedId = (int) $this->contentModel->insert($data, true);
                }

                $savedArticles[] = [
                    'id'          => $savedId,
                    'title'       => $title,
                    'subcategory' => $subId,
                ];
            }

            if ($db->transStatus() === false) {
                $db->transRollback();
                return $isAjax ? $this->response->setStatusCode(500)->setJSON([
                    'status'     => 'error',
                    'message'    => 'Database transaction failed while saving sections.',
                    'csrf_token' => csrf_hash(),
                ]) : redirect()->back()->with('error', 'Database transaction failed while saving sections.');
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            return $isAjax ? $this->response->setStatusCode(500)->setJSON([
                'status'     => 'error',
                'message'    => 'Error during section save: ' . $e->getMessage(),
                'csrf_token' => csrf_hash(),
            ]) : redirect()->back()->with('error', 'Error during section save: ' . $e->getMessage());
        }

        $msg = count($savedArticles) . " documentation sections saved successfully.";

        if ($isAjax) {
            return $this->response->setStatusCode(200)->setJSON([
                'status'         => 'success',
                'message'        => $msg,
                'count'          => count($savedArticles),
                'saved_articles' => $savedArticles,
                'csrf_token'     => csrf_hash(),
            ]);
        }

        return redirect()->to(site_url('admin/documentation?tab=content&product_id=' . $productId . '&category_id=' . $categoryId))
            ->with('success', $msg);
    }

    /**
     * Retrieves a curated list of existing permitted article images for the inline editor.
     */
    public function apiArticleImages(): ResponseInterface
    {
        $dir = FCPATH . 'assets/images/wiki/';
        $images = [];

        if (is_dir($dir)) {
            $files = scandir($dir);
            if ($files) {
                foreach ($files as $f) {
                    if ($f === '.' || $f === '..' || is_dir($dir . $f)) continue;
                    $ext = strtolower(pathinfo($f, PATHINFO_EXTENSION));
                    if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                        $images[] = [
                            'filename' => $f,
                            'url'      => base_url('assets/images/wiki/' . $f),
                            'size'     => filesize($dir . $f),
                            'updated'  => filemtime($dir . $f),
                        ];
                    }
                }
            }
        }

        usort($images, static function($a, $b) {
            return $b['updated'] <=> $a['updated'];
        });

        return $this->response->setStatusCode(200)->setJSON([
            'status'     => 'success',
            'data'       => array_slice($images, 0, 30),
            'csrf_token' => csrf_hash(),
        ]);
    }

    public function deleteContent(): ResponseInterface
    {
        $id = (int) $this->request->getPost('id');
        $soft = (bool) $this->request->getPost('soft');
        $isAjax = $this->request->isAJAX() || $this->request->getHeaderLine('X-Requested-With') === 'XMLHttpRequest';

        if ($id > 0) {
            $con = $this->contentModel->find($id);
            if ($con) {
                if ($soft) {
                    $this->contentModel->update($id, ['status' => 0, 'updated_at' => date('Y-m-d H:i:s')]);
                    $msg = "Article '{$con['title']}' moved to Draft / Inactive.";
                } else {
                    $this->contentModel->delete($id);
                    $msg = "Article '{$con['title']}' deleted.";
                }

                if ($isAjax) {
                    return $this->response->setJSON([
                        'status'     => 'success',
                        'message'    => $msg,
                        'id'         => $id,
                        'csrf_token' => csrf_hash(),
                    ]);
                }

                return redirect()->back()->with('success', $msg);
            }
        }

        $err = 'Invalid article requested.';
        return $isAjax ? $this->response->setJSON(['status' => 'error', 'message' => $err, 'csrf_token' => csrf_hash()]) : redirect()->back()->with('error', $err);
    }

    /* -------------------------------------------------------------
     * DOCUMENT DOWNLOADS CRUD & BULK UPLOAD
     * ------------------------------------------------------------- */
    public function saveDocument(): ResponseInterface
    {
        $id = (int) $this->request->getPost('id');
        $isAjax = $this->request->isAJAX() || $this->request->getHeaderLine('X-Requested-With') === 'XMLHttpRequest';

        $productId = (int) $this->request->getPost('product_id');
        $title = trim((string) $this->request->getPost('title'));
        $docType = trim((string) $this->request->getPost('doc_type'));
        $version = trim((string) $this->request->getPost('version')) ?: '1.0';
        $sortOrder = (int) ($this->request->getPost('sort_order') ?: 1);
        $statusInput = $this->request->getPost('status');
        $status = ($statusInput !== null && in_array((string) $statusInput, ['0', '1'], true)) ? (int) $statusInput : 1;

        $errors = [];
        if ($productId <= 0) {
            $errors['product_id'] = 'Please select a product.';
        } else {
            $product = $this->productModel->find($productId);
            if (! $product) {
                $errors['product_id'] = 'Selected product does not exist.';
            }
        }

        if ($title === '') {
            $errors['title'] = 'Document title is required.';
        }

        $now = date('Y-m-d H:i:s');
        $file = $this->request->getFile('document_file');
        $hasNewFile = $file && $this->isFileUploadedValid($file);

        if ($id <= 0 && ! $hasNewFile) {
            $errors['document_file'] = 'Please provide a valid document file to upload.';
        }

        if (! empty($errors)) {
            $err = reset($errors);
            return $isAjax ? $this->response->setStatusCode(400)->setJSON([
                'status'     => 'error',
                'message'    => $err,
                'errors'     => $errors,
                'csrf_token' => csrf_hash(),
            ]) : redirect()->back()->with('error', $err);
        }

        if (! array_key_exists($docType, ProductDocumentModel::DOC_TYPES)) {
            $docType = 'other';
        }

        if ($hasNewFile) {
            $allowedExts = ['pdf', 'bin', 'zip', 'doc', 'docx', 'txt', 'hex', 'tar', 'gz', 'csv', 'xlsx'];
            $ext = strtolower($file->getClientExtension());
            if (! in_array($ext, $allowedExts, true)) {
                $err = "Invalid file format (.{$ext}). Allowed: " . implode(', ', $allowedExts);
                return $isAjax ? $this->response->setStatusCode(400)->setJSON([
                    'status'     => 'error',
                    'message'    => $err,
                    'errors'     => ['document_file' => $err],
                    'csrf_token' => csrf_hash(),
                ]) : redirect()->back()->with('error', $err);
            }

            if ($file->getSize() > 52428800) { // 50MB
                $err = 'File size exceeds maximum limit of 50MB.';
                return $isAjax ? $this->response->setStatusCode(400)->setJSON([
                    'status'     => 'error',
                    'message'    => $err,
                    'errors'     => ['document_file' => $err],
                    'csrf_token' => csrf_hash(),
                ]) : redirect()->back()->with('error', $err);
            }
        }

        if ($id > 0) {
            // EDIT MODE
            $existing = $this->documentModel->find($id);
            if (! $existing) {
                $err = 'Document not found.';
                return $isAjax ? $this->response->setStatusCode(404)->setJSON(['status' => 'error', 'message' => $err, 'csrf_token' => csrf_hash()]) : redirect()->back()->with('error', $err);
            }

            $updateData = [
                'product_id' => $productId,
                'title'      => $title,
                'doc_type'   => $docType,
                'version'    => $version,
                'sort_order' => $sortOrder,
                'updated_at' => $now,
            ];
            if ($statusInput !== null) {
                $updateData['status'] = $status;
            }

            if ($hasNewFile) {
                $subfolder = match ($docType) {
                    'user_manual', 'installation_guide', 'wiring_scheme', 'wiring_diagram' => 'manual',
                    'brochure', 'datasheet' => 'brochure',
                    default => 'assets',
                };
                $targetDir = WRITEPATH . 'documents/' . $subfolder . '/';
                if (! is_dir($targetDir)) {
                    mkdir($targetDir, 0755, true);
                }

                $origName = $file->getClientName();
                $safeFileName = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $origName);
                $newFullPath = $this->moveUploadedFile($file, $targetDir, $safeFileName);

                // Safe cleanup of old physical file if not shared by other documents
                if (! empty($existing['file_path'])) {
                    $otherUses = $this->documentModel->where('file_path', $existing['file_path'])->where('id !=', $id)->countAllResults();
                    if ($otherUses === 0) {
                        $baseWritable = realpath(WRITEPATH . 'documents');
                        $oldFull = realpath(WRITEPATH . $existing['file_path']);
                        if ($oldFull !== false && $baseWritable !== false && str_starts_with($oldFull, $baseWritable) && is_file($oldFull) && $oldFull !== realpath($newFullPath)) {
                            @unlink($oldFull);
                        }
                    }
                }

                $updateData['file_name']     = $safeFileName;
                $updateData['original_name'] = $origName;
                $updateData['file_path']     = 'documents/' . $subfolder . '/' . $safeFileName;
                $updateData['file_size']     = filesize($newFullPath);
                $updateData['file_ext']      = $ext;
                $updateData['mime_type']     = $file->getClientMimeType() ?: 'application/octet-stream';
            }

            $this->documentModel->update($id, $updateData);
            $msg = "Document '{$title}' updated successfully.";

            $savedDoc = $this->documentModel->find($id);
            if ($savedDoc) {
                $savedDoc['file_size_formatted'] = $this->documentModel->formatFileSize((int) $savedDoc['file_size']);
                $savedDoc['doc_type_label'] = ProductDocumentModel::DOC_TYPES[$savedDoc['doc_type']] ?? ucwords(str_replace('_', ' ', $savedDoc['doc_type']));
                $savedDoc['view_url'] = site_url('documentation/view/' . $savedDoc['id']);
                $savedDoc['download_url'] = site_url('documentation/download/' . $savedDoc['id']);
                $prod = $this->productModel->find($savedDoc['product_id']);
                $savedDoc['product_name'] = $prod ? $prod['pro_name'] : ('ID ' . $savedDoc['product_id']);
                $savedDoc['product_title'] = $prod ? $prod['title'] : '';
            }

            return $isAjax ? $this->response->setJSON([
                'status'     => 'success',
                'message'    => $msg,
                'id'         => $id,
                'document'   => $savedDoc,
                'stats'      => $this->documentModel->getDocumentStats(),
                'csrf_token' => csrf_hash(),
            ]) : redirect()->to(site_url('admin/documents'))->with('success', $msg);
        }

        // CREATE MODE
        $subfolder = match ($docType) {
            'user_manual', 'installation_guide', 'wiring_scheme', 'wiring_diagram' => 'manual',
            'brochure', 'datasheet' => 'brochure',
            default => 'assets',
        };
        $targetDir = WRITEPATH . 'documents/' . $subfolder . '/';
        if (! is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }

        $origName = $file->getClientName();
        $safeFileName = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $origName);
        $fullPath = $this->moveUploadedFile($file, $targetDir, $safeFileName);

        $newId = $this->documentModel->insert([
            'product_id'    => $productId,
            'title'         => $title,
            'doc_type'      => $docType,
            'file_name'     => $safeFileName,
            'original_name' => $origName,
            'file_path'     => 'documents/' . $subfolder . '/' . $safeFileName,
            'file_size'     => filesize($fullPath),
            'file_ext'      => $ext,
            'mime_type'     => $file->getClientMimeType() ?: 'application/octet-stream',
            'version'       => $version,
            'sort_order'    => $sortOrder,
            'status'        => $status,
            'created_at'    => $now,
            'updated_at'    => $now,
        ]);

        $msg = "Document '{$title}' uploaded and added successfully.";

        $savedDoc = $this->documentModel->find($newId);
        if ($savedDoc) {
            $savedDoc['file_size_formatted'] = $this->documentModel->formatFileSize((int) $savedDoc['file_size']);
            $savedDoc['doc_type_label'] = ProductDocumentModel::DOC_TYPES[$savedDoc['doc_type']] ?? ucwords(str_replace('_', ' ', $savedDoc['doc_type']));
            $savedDoc['view_url'] = site_url('documentation/view/' . $savedDoc['id']);
            $savedDoc['download_url'] = site_url('documentation/download/' . $savedDoc['id']);
            $prod = $this->productModel->find($savedDoc['product_id']);
            $savedDoc['product_name'] = $prod ? $prod['pro_name'] : ('ID ' . $savedDoc['product_id']);
            $savedDoc['product_title'] = $prod ? $prod['title'] : '';
        }

        return $isAjax ? $this->response->setJSON([
            'status'     => 'success',
            'message'    => $msg,
            'id'         => $newId,
            'document'   => $savedDoc,
            'stats'      => $this->documentModel->getDocumentStats(),
            'csrf_token' => csrf_hash(),
        ]) : redirect()->to(site_url('admin/documents'))->with('success', $msg);
    }

    public function bulkUploadDocuments(): ResponseInterface
    {
        $productId = (int) $this->request->getPost('product_id');
        $categoryId = (int) $this->request->getPost('category_id');
        $subcategoryId = (int) $this->request->getPost('subcategory_id');
        $defaultType = trim((string) $this->request->getPost('default_doc_type'));

        if ($productId <= 0) {
            return redirect()->back()->with('error', 'Please select a product for bulk document upload.');
        }

        $files = $this->request->getFileMultiple('documents');
        if (! $files || count($files) === 0) {
            return redirect()->back()->with('error', 'No files were uploaded.');
        }

        $uploadedCount = 0;
        $now = date('Y-m-d H:i:s');
        $product = $this->productModel->find($productId);
        $proName = $product ? $product['pro_name'] : 'Product';

        foreach ($files as $file) {
            if (! $file || ! $this->isFileUploadedValid($file)) {
                continue;
            }

            $origName = $file->getClientName();
            $ext = strtolower($file->getClientExtension());
            $lowerName = strtolower($origName);

            // Infer document type if not specified
            $docType = $defaultType ?: 'other';
            if (! $defaultType) {
                if (str_contains($lowerName, 'manual')) {
                    $docType = 'user_manual';
                } elseif (str_contains($lowerName, 'brochure') || str_contains($lowerName, 'datasheet')) {
                    $docType = 'brochure';
                } elseif (str_contains($lowerName, 'wiring') || str_contains($lowerName, 'pin')) {
                    $docType = 'wiring_diagram';
                } elseif (str_contains($lowerName, 'install')) {
                    $docType = 'installation_guide';
                } elseif (str_contains($lowerName, 'firmware') || $ext === 'bin' || $ext === 'hex') {
                    $docType = 'firmware';
                }
            }

            $subfolder = in_array($docType, ['user_manual', 'installation_guide'], true) ? 'manual' : ($docType === 'brochure' ? 'brochure' : 'assets');
            $targetDir = WRITEPATH . 'documents/' . $subfolder . '/';
            if (! is_dir($targetDir)) {
                mkdir($targetDir, 0755, true);
            }

            $safeFileName = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $origName);
            $this->moveUploadedFile($file, $targetDir, $safeFileName);

            $title = ucwords(str_replace(['_', '-'], ' ', pathinfo($origName, PATHINFO_FILENAME)));
            if (! str_contains($title, $proName)) {
                $title = $proName . ' ' . $title;
            }

            $this->documentModel->insert([
                'product_id'     => $productId,
                'category_id'    => $categoryId > 0 ? $categoryId : null,
                'subcategory_id' => $subcategoryId > 0 ? $subcategoryId : null,
                'title'          => $title,
                'doc_type'       => $docType,
                'file_name'      => $safeFileName,
                'original_name'  => $origName,
                'file_path'      => 'documents/' . $subfolder . '/' . $safeFileName,
                'file_size'     => filesize($targetDir . $safeFileName),
                'file_ext'      => $ext,
                'mime_type'     => $file->getClientMimeType() ?: 'application/octet-stream',
                'version'       => '1.0',
                'sort_order'    => 1,
                'status'        => 1,
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);

            $uploadedCount++;
        }

        return redirect()->to(site_url('admin/documentation?tab=downloads&product_id=' . $productId))
            ->with('success', "Batch upload completed: {$uploadedCount} documents processed and linked to {$proName}.");
    }

    public function deleteDocument(): ResponseInterface
    {
        $id = (int) $this->request->getPost('id');
        $isAjax = $this->request->isAJAX() || $this->request->getHeaderLine('X-Requested-With') === 'XMLHttpRequest';

        if ($id > 0) {
            $doc = $this->documentModel->find($id);
            if ($doc) {
                // Safe check: Only unlink file if no other document record references it
                if (! empty($doc['file_path'])) {
                    $otherUses = $this->documentModel->where('file_path', $doc['file_path'])->where('id !=', $id)->countAllResults();
                    if ($otherUses === 0) {
                        $baseWritable = realpath(WRITEPATH . 'documents');
                        $fullPath = realpath(WRITEPATH . $doc['file_path']);
                        if ($fullPath !== false && $baseWritable !== false && str_starts_with($fullPath, $baseWritable) && is_file($fullPath)) {
                            @unlink($fullPath);
                        }
                    }
                }
                $this->documentModel->delete($id);
                $msg = "Document '{$doc['title']}' deleted.";
                return $isAjax ? $this->response->setJSON([
                    'status'     => 'success',
                    'message'    => $msg,
                    'id'         => $id,
                    'stats'      => $this->documentModel->getDocumentStats(),
                    'csrf_token' => csrf_hash(),
                ]) : redirect()->back()->with('success', $msg);
            }
        }

        $err = 'Invalid document requested.';
        return $isAjax ? $this->response->setStatusCode(400)->setJSON(['status' => 'error', 'message' => $err, 'csrf_token' => csrf_hash()]) : redirect()->back()->with('error', $err);
    }

    public function toggleDocumentStatus(): ResponseInterface
    {
        $id = (int) $this->request->getPost('id');
        $isAjax = $this->request->isAJAX() || $this->request->getHeaderLine('X-Requested-With') === 'XMLHttpRequest';

        if ($id <= 0) {
            $err = 'Invalid document ID.';
            return $isAjax ? $this->response->setStatusCode(400)->setJSON(['status' => 'error', 'message' => $err, 'csrf_token' => csrf_hash()]) : redirect()->back()->with('error', $err);
        }

        $doc = $this->documentModel->find($id);
        if (! $doc) {
            $err = 'Document not found.';
            return $isAjax ? $this->response->setStatusCode(404)->setJSON(['status' => 'error', 'message' => $err, 'csrf_token' => csrf_hash()]) : redirect()->back()->with('error', $err);
        }

        $newStatus = ((int)$doc['status'] === 1) ? 0 : 1;
        $this->documentModel->update($id, ['status' => $newStatus, 'updated_at' => date('Y-m-d H:i:s')]);

        $statusLabel = $newStatus === 1 ? 'Active' : 'Disabled';
        $msg = "Document '{$doc['title']}' status updated to {$statusLabel}.";

        return $isAjax ? $this->response->setJSON([
            'status'     => 'success',
            'message'    => $msg,
            'id'         => $id,
            'doc_status' => $newStatus,
            'stats'      => $this->documentModel->getDocumentStats(),
            'csrf_token' => csrf_hash(),
        ]) : redirect()->back()->with('success', $msg);
    }

    public function apiDocument(int $id): ResponseInterface
    {
        $doc = $this->documentModel->find($id);
        if (! $doc) {
            return $this->response->setStatusCode(404)->setJSON(['status' => 'error', 'message' => 'Document not found.', 'csrf_token' => csrf_hash()]);
        }

        $doc['file_size_formatted'] = $this->documentModel->formatFileSize((int) $doc['file_size']);
        $doc['doc_type_label'] = ProductDocumentModel::DOC_TYPES[$doc['doc_type']] ?? ucwords(str_replace('_', ' ', $doc['doc_type']));
        $doc['view_url'] = site_url('documentation/view/' . $doc['id']);
        $doc['download_url'] = site_url('documentation/download/' . $doc['id']);
        $product = $this->productModel->find($doc['product_id']);
        $doc['product_name'] = $product ? $product['pro_name'] : ('ID ' . $doc['product_id']);
        $doc['product_title'] = $product ? $product['title'] : '';

        return $this->response->setJSON([
            'status'     => 'success',
            'document'   => $doc,
            'csrf_token' => csrf_hash(),
        ]);
    }

    public function apiDocuments(): ResponseInterface
    {
        $selectedProductId = (int) ($this->request->getGet('product_id') ?: 0);
        $selectedDocType = (string) ($this->request->getGet('doc_type') ?: '');
        $selectedStatus = $this->request->getGet('status');
        $statusFilter = ($selectedStatus !== null && $selectedStatus !== '' && in_array((string) $selectedStatus, ['0', '1'], true)) ? (int) $selectedStatus : null;
        $search = trim((string) ($this->request->getGet('search') ?: ($this->request->getGet('q') ?: '')));

        $docs = $this->documentModel->findForAdmin(
            $selectedProductId ?: null,
            $selectedDocType ?: null,
            $search ?: null,
            $statusFilter
        );

        foreach ($docs as &$doc) {
            $doc['doc_type_label'] = ProductDocumentModel::DOC_TYPES[$doc['doc_type']] ?? ucwords(str_replace('_', ' ', $doc['doc_type']));
            $doc['file_size_formatted'] = $this->documentModel->formatFileSize((int) $doc['file_size']);
            $doc['view_url'] = site_url('documentation/view/' . $doc['id']);
            $doc['download_url'] = site_url('documentation/download/' . $doc['id']);
        }
        unset($doc);

        $stats = $this->documentModel->getDocumentStats();

        return $this->response->setJSON([
            'status'     => 'success',
            'documents'  => $docs,
            'stats'      => $stats,
            'csrf_token' => csrf_hash(),
        ]);
    }

    /* -------------------------------------------------------------
     * BULK CSV CONTENT IMPORT
     * ------------------------------------------------------------- */
    public function previewCsv(): ResponseInterface
    {
        $file = $this->request->getFile('csv_file');
        if (! $file || ! $this->isFileUploadedValid($file)) {
            return redirect()->to(site_url('admin/documentation?tab=bulk-import'))
                ->with('error', 'Please upload a valid CSV file.');
        }

        $filePath = $file->getTempName();
        $handle = fopen($filePath, 'r');
        if (! $handle) {
            return redirect()->to(site_url('admin/documentation?tab=bulk-import'))
                ->with('error', 'Unable to open the uploaded CSV file.');
        }

        // Expected header format:
        // product, category, subcategory, content_title, content_slug, short_description, content, sort_order, status
        $header = fgetcsv($handle);
        if (! $header) {
            fclose($handle);
            return redirect()->to(site_url('admin/documentation?tab=bulk-import'))
                ->with('error', 'CSV file appears to be empty.');
        }

        $headerNormalized = array_map(static fn($h) => strtolower(trim((string) $h)), $header);
        $reqColumns = ['product', 'category', 'subcategory', 'content_title', 'content'];
        foreach ($reqColumns as $req) {
            if (! in_array($req, $headerNormalized, true)) {
                fclose($handle);
                return redirect()->to(site_url('admin/documentation?tab=bulk-import'))
                    ->with('error', "CSV header is missing required column '{$req}'. Required columns: " . implode(', ', $reqColumns));
            }
        }

        $colMap = array_flip($headerNormalized);

        // Preload products for fast lookup by pro_name or title
        $allProducts = $this->productModel->select('id, pro_name, title')->get()->getResultArray();
        $productLookup = [];
        foreach ($allProducts as $p) {
            $productLookup[strtolower(trim($p['pro_name']))] = $p['id'];
            $productLookup[strtolower(trim($p['title']))] = $p['id'];
        }

        $validRows = [];
        $invalidRows = [];
        $duplicateRows = [];
        $seenInCsv = [];
        $rowNumber = 1;

        while (($row = fgetcsv($handle)) !== false) {
            $rowNumber++;
            if (empty(array_filter($row))) {
                continue; // Skip empty row
            }

            $prodName = trim($row[$colMap['product']] ?? '');
            $catName = trim($row[$colMap['category']] ?? '');
            $subcatName = trim($row[$colMap['subcategory']] ?? '');
            $title = trim($row[$colMap['content_title']] ?? '');
            $slug = trim($row[$colMap['content_slug'] ?? -1] ?? '');
            $shortDesc = trim($row[$colMap['short_description'] ?? -1] ?? '');
            $content = trim($row[$colMap['content']] ?? '');
            $sortOrder = (int) ($row[$colMap['sort_order'] ?? -1] ?? 0);
            $status = strtolower(trim($row[$colMap['status'] ?? -1] ?? '1')) === '0' ? 0 : 1;

            if ($slug === '' && $title !== '') {
                $slug = mb_url_title($title, '-', true);
            }

            // Check product
            $matchedProdId = $productLookup[strtolower($prodName)] ?? null;
            if (! $matchedProdId) {
                $invalidRows[] = [
                    'row'    => $rowNumber,
                    'error'  => "Product '{$prodName}' not found in database.",
                    'data'   => ['product' => $prodName, 'category' => $catName, 'subcategory' => $subcatName, 'title' => $title],
                ];
                continue;
            }

            if ($catName === '' || $subcatName === '' || $title === '' || $content === '') {
                $invalidRows[] = [
                    'row'    => $rowNumber,
                    'error'  => 'Missing required fields (category, subcategory, content_title, or content).',
                    'data'   => ['product' => $prodName, 'category' => $catName, 'subcategory' => $subcatName, 'title' => $title],
                ];
                continue;
            }

            // Check duplicate in database
            $dupCount = $this->contentModel->where(['pid' => $matchedProdId, 'title' => $title])->countAllResults();
            if ($dupCount > 0) {
                $duplicateRows[] = [
                    'row'    => $rowNumber,
                    'notice' => "Article '{$title}' already exists for product ID {$matchedProdId}.",
                    'data'   => ['product' => $prodName, 'category' => $catName, 'subcategory' => $subcatName, 'title' => $title],
                ];
                continue;
            }

            // Check duplicate within the uploaded CSV file itself
            $seenKey = $matchedProdId . '::' . strtolower($title);
            if (isset($seenInCsv[$seenKey])) {
                $duplicateRows[] = [
                    'row'    => $rowNumber,
                    'notice' => "Article '{$title}' is duplicated within the CSV file (first seen at row {$seenInCsv[$seenKey]}).",
                    'data'   => ['product' => $prodName, 'category' => $catName, 'subcategory' => $subcatName, 'title' => $title],
                ];
                continue;
            }
            $seenInCsv[$seenKey] = $rowNumber;

            $validRows[] = [
                'row'               => $rowNumber,
                'product_id'        => $matchedProdId,
                'product_name'      => $prodName,
                'category_name'     => $catName,
                'subcategory_name'  => $subcatName,
                'title'             => $title,
                'slug'              => $slug,
                'short_description' => $shortDesc,
                'content'           => $content,
                'sort_order'        => $sortOrder,
                'status'            => $status,
            ];
        }

        fclose($handle);

        // Store valid rows in session for execution
        session()->set('bulk_import_valid_rows', $validRows);
        session()->set('bulk_import_preview', [
            'valid_count'     => count($validRows),
            'invalid_count'   => count($invalidRows),
            'duplicate_count' => count($duplicateRows),
            'valid_rows'      => array_slice($validRows, 0, 25), // preview top 25
            'invalid_rows'    => $invalidRows,
            'duplicate_rows'  => $duplicateRows,
        ]);

        return redirect()->to(site_url('admin/documentation?tab=bulk-import'))
            ->with('success', 'CSV analyzed: ' . count($validRows) . ' valid rows, ' . count($invalidRows) . ' invalid rows, ' . count($duplicateRows) . ' duplicates.');
    }

    public function executeImport(): ResponseInterface
    {
        $validRows = session('bulk_import_valid_rows');
        if (! $validRows || count($validRows) === 0) {
            return redirect()->to(site_url('admin/documentation?tab=bulk-import'))
                ->with('error', 'No valid rows found in session. Please upload a CSV first.');
        }

        $db = db_connect();
        $db->transStart();

        $importedCount = 0;
        $now = date('Y-m-d H:i:s');
        $createdOn = date('d F Y');

        foreach ($validRows as $item) {
            $prodId = $item['product_id'];
            $catName = $item['category_name'];
            $subcatName = $item['subcategory_name'];

            // Find or create Category
            $cat = $this->categoryModel->where(['name' => $catName])->first();
            if (! $cat) {
                $catId = (int) $this->categoryModel->insert([
                    'product_id'  => $prodId,
                    'name'        => $catName,
                    'slug'        => mb_url_title($catName, '-', true),
                    'status'      => 1,
                    'created_on'  => $createdOn,
                    'sort_order'  => 10,
                ], true);
            } else {
                $catId = (int) $cat['id'];
            }

            // Find or create Subcategory
            $sub = $this->subcategoryModel->where(['pid' => $prodId, 'wiki_category' => $catId, 'subcategory' => $subcatName])->first();
            if (! $sub) {
                $subId = (int) $this->subcategoryModel->insert([
                    'pid'           => $prodId,
                    'wiki_category' => $catId,
                    'subcategory'   => $subcatName,
                    'slug'          => mb_url_title($subcatName, '-', true),
                    'status'        => 1,
                    'created_on'    => $createdOn,
                    'sort_order'    => 10,
                ], true);
            } else {
                $subId = (int) $sub['id'];
            }

            // Check if article already exists for this product (idempotent guard)
            $existing = $this->contentModel->where(['pid' => $prodId, 'title' => $item['title']])->first();
            if ($existing) {
                continue;
            }

            // Insert Content
            $this->contentModel->insert([
                'pid'               => $prodId,
                'wiki_category'     => $catId,
                'wiki_subcategory'  => (string) $subId,
                'title'             => $item['title'],
                'slug'              => $item['slug'],
                'short_description' => $item['short_description'] ?: null,
                'meta_description'  => $item['short_description'] ?: substr(strip_tags($item['content']), 0, 160),
                'discription'       => $item['content'],
                'sort_order'        => $item['sort_order'],
                'status'            => $item['status'],
                'created_on'        => $createdOn,
                'updated_at'        => $now,
            ]);

            $importedCount++;
        }

        $db->transComplete();

        // Clear preview session data
        session()->remove('bulk_import_valid_rows');
        session()->remove('bulk_import_preview');

        if ($db->transStatus() === false) {
            return redirect()->to(site_url('admin/documentation?tab=bulk-import'))
                ->with('error', 'Database error occurred during bulk import transaction. No rows were saved.');
        }

        return redirect()->to(site_url('admin/documentation?tab=content'))
            ->with('success', "Bulk Import Complete: Successfully imported {$importedCount} articles into the documentation library.");
    }

    public function executeCsvImport(): ResponseInterface
    {
        return $this->executeImport();
    }

    public function clearCsvPreview(): ResponseInterface
    {
        session()->remove('bulk_import_valid_rows');
        session()->remove('bulk_import_preview');

        return redirect()->to(site_url('admin/documentation?tab=bulk-import'))
            ->with('info', 'Bulk import preview cleared.');
    }

    public function downloadTemplate(): ResponseInterface
    {
        $csvContent = "product,category,subcategory,content_title,content_slug,short_description,content,sort_order,status\n";
        $csvContent .= "E-101,Setup,Pin Configuration,Pin Configuration,pin-configuration,Standard harness wiring definitions,\"<table><tr><td>Pin 1</td><td>VCC</td></tr></table>\",1,1\n";
        $csvContent .= "E-101,Technical Manual,Overview,Hardware Overview,hardware-overview,General telematics module overview,\"<p>High sensitivity GPS module.</p>\",2,1\n";

        return $this->response
            ->setHeader('Content-Type', 'text/csv')
            ->setHeader('Content-Disposition', 'attachment; filename="documentation_import_template.csv"')
            ->setBody($csvContent);
    }

    public function downloadCsvTemplate(): ResponseInterface
    {
        return $this->downloadTemplate();
    }

    /* -------------------------------------------------------------
     * DEPENDENT DROPDOWN APIS
     * ------------------------------------------------------------- */
    public function apiCategories(): ResponseInterface
    {
        $productId = (int) $this->request->getGet('product_id');
        $categories = $this->categoryModel->findForProductSelection($productId > 0 ? $productId : null);

        return $this->response->setJSON(['status' => 'success', 'data' => $categories]);
    }

    public function apiSubcategories(): ResponseInterface
    {
        $productId = (int) $this->request->getGet('product_id');
        $categoryId = (int) $this->request->getGet('category_id');

        if ($productId <= 0 || $categoryId <= 0) {
            return $this->response->setJSON(['status' => 'success', 'data' => []]);
        }

        $subcategories = $this->subcategoryModel->findActiveByProductAndCategory($productId, $categoryId);

        return $this->response->setJSON(['status' => 'success', 'data' => $subcategories]);
    }

    /* -------------------------------------------------------------
     * ARTICLE CMS WORKFLOW: DUPLICATE, STATUS TOGGLE, LIVE APIS
     * ------------------------------------------------------------- */
    public function duplicateContent(): ResponseInterface
    {
        $isAjax = $this->request->isAJAX() || $this->request->getHeaderLine('X-Requested-With') === 'XMLHttpRequest';
        $sourceId = (int) $this->request->getPost('source_id');
        $targetProductId = (int) ($this->request->getPost('target_pid') ?: $this->request->getPost('target_product_id'));
        $targetCategoryId = (int) ($this->request->getPost('target_category') ?: $this->request->getPost('target_wiki_category'));
        $targetSubcategoryId = (string) ($this->request->getPost('target_subcategory') ?: $this->request->getPost('target_wiki_subcategory'));
        $newTitle = trim((string) $this->request->getPost('new_title'));

        if ($sourceId <= 0 || $targetProductId <= 0 || $targetCategoryId <= 0) {
            $err = 'Source article, target product, and target category are required for duplication.';
            return $isAjax ? $this->response->setJSON(['status' => 'error', 'message' => $err]) : redirect()->back()->with('error', $err);
        }

        $source = $this->contentModel->find($sourceId);
        if (! $source) {
            $err = 'Source article not found.';
            return $isAjax ? $this->response->setJSON(['status' => 'error', 'message' => $err]) : redirect()->back()->with('error', $err);
        }

        // Validate target relationships
        $product = $this->productModel->find($targetProductId);
        if (! $product) {
            $err = 'The target product does not exist.';
            return $isAjax ? $this->response->setJSON(['status' => 'error', 'message' => $err]) : redirect()->back()->with('error', $err);
        }

        $cat = $this->categoryModel->find($targetCategoryId);
        if (! $cat) {
            $err = 'The target category does not exist.';
            return $isAjax ? $this->response->setJSON(['status' => 'error', 'message' => $err]) : redirect()->back()->with('error', $err);
        }

        if (is_numeric($targetSubcategoryId) && (int) $targetSubcategoryId > 0) {
            $sub = $this->subcategoryModel->where(['id' => (int) $targetSubcategoryId, 'pid' => $targetProductId, 'wiki_category' => $targetCategoryId])->first();
            if (! $sub) {
                $err = 'The selected subcategory does not belong to the target product and category.';
                return $isAjax ? $this->response->setJSON(['status' => 'error', 'message' => $err]) : redirect()->back()->with('error', $err);
            }
        }

        if ($newTitle === '') {
            $newTitle = $source['title'];
        }

        $baseSlug = mb_url_title($newTitle, '-', true);
        if ($baseSlug === '') {
            $baseSlug = !empty($source['slug']) ? $source['slug'] . '-copy' : 'article-copy';
        }

        $newSlug = $baseSlug;
        $counter = 1;
        while ($this->contentModel->where(['pid' => $targetProductId, 'wiki_category' => $targetCategoryId, 'slug' => $newSlug])->first()) {
            $suffix = ($counter === 1) ? '-copy' : '-copy-' . $counter;
            $newSlug = $baseSlug . $suffix;
            $counter++;
        }

        $maxOrderRow = $this->contentModel->builder()
            ->selectMax('sort_order', 'max_order')
            ->where(['pid' => $targetProductId, 'wiki_category' => $targetCategoryId])
            ->get()->getRowArray();
        $maxOrder = (int) ($maxOrderRow['max_order'] ?? 0);

        $status = (int) ($this->request->getPost('status') !== null ? $this->request->getPost('status') : 1);

        $now = date('Y-m-d H:i:s');
        $newData = [
            'pid'               => $targetProductId,
            'wiki_category'     => $targetCategoryId,
            'wiki_subcategory'  => $targetSubcategoryId ?: null,
            'title'             => $newTitle,
            'slug'              => $newSlug,
            'short_description' => $source['short_description'],
            'meta_description'  => $source['meta_description'],
            'discription'       => $source['discription'],
            'sort_order'        => $maxOrder + 1,
            'status'            => $status,
            'created_on'        => date('d F Y'),
            'updated_at'        => $now,
        ];

        $newId = (int) $this->contentModel->insert($newData, true);
        $msg = "Article successfully duplicated as '{$newTitle}' under {$product['pro_name']}.";

        if ($isAjax) {
            return $this->response->setJSON([
                'status'          => 'success',
                'message'         => $msg,
                'new_id'          => $newId,
                'target_pid'      => $targetProductId,
                'target_category' => $targetCategoryId,
                'csrf_token'      => csrf_hash(),
            ]);
        }

        return redirect()->to(site_url('admin/documentation?tab=content&product_id=' . $targetProductId . '&category_id=' . $targetCategoryId))
            ->with('success', $msg);
    }

    public function toggleContentStatus(): ResponseInterface
    {
        $id = (int) $this->request->getPost('id');
        $article = $this->contentModel->find($id);
        if (! $article) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Article not found.'], 404);
        }

        $newStatus = ((int) $article['status'] === 1) ? 0 : 1;
        $this->contentModel->update($id, [
            'status'     => $newStatus,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        return $this->response->setJSON([
            'status'     => 'success',
            'id'         => $id,
            'new_status' => $newStatus,
            'label'      => $newStatus === 1 ? 'Published' : 'Draft',
            'badge_class'=> $newStatus === 1 ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-secondary-subtle text-secondary',
            'csrf_token' => csrf_hash(),
        ]);
    }

    public function apiArticles(): ResponseInterface
    {
        $search = (string) ($this->request->getGet('q') ?: '');
        $productId = (int) ($this->request->getGet('product_id') ?: 0);
        $categoryId = (int) ($this->request->getGet('category_id') ?: 0);
        $subcategoryId = (int) ($this->request->getGet('subcategory_id') ?: 0);
        $statusStr = $this->request->getGet('status');
        $status = ($statusStr !== null && $statusStr !== '' && in_array((string) $statusStr, ['0', '1'], true)) ? (int) $statusStr : null;
        $sortBy = (string) ($this->request->getGet('sort_by') ?: 'default');
        $sortDir = (string) ($this->request->getGet('sort_dir') ?: 'ASC');

        $articles = $this->contentModel->findForAdmin(
            $productId ?: null,
            $categoryId ?: null,
            $subcategoryId ?: null,
            $search ?: null,
            $status,
            $sortBy,
            $sortDir
        );

        return $this->response->setJSON([
            'status'     => 'success',
            'data'       => $articles,
            'count'      => count($articles),
            'sort_by'    => $sortBy,
            'sort_dir'   => strtoupper($sortDir) === 'DESC' ? 'DESC' : 'ASC',
            'csrf_token' => csrf_hash(),
        ]);
    }

    /**
     * API endpoint returning grouped documentation (Product + Main Category).
     * Used for dynamic AJAX filtering, sorting, and table updates.
     */
    public function apiGroupedArticles(): ResponseInterface
    {
        $search = (string) ($this->request->getGet('q') ?: '');
        $productId = (int) ($this->request->getGet('product_id') ?: 0);
        $categoryId = (int) ($this->request->getGet('category_id') ?: 0);
        $subcategoryId = (int) ($this->request->getGet('subcategory_id') ?: 0);
        $statusStr = $this->request->getGet('status');
        $status = ($statusStr !== null && $statusStr !== '' && in_array((string) $statusStr, ['0', '1'], true)) ? (int) $statusStr : null;
        $sortBy = (string) ($this->request->getGet('sort_by') ?: 'default');
        $sortDir = (string) ($this->request->getGet('sort_dir') ?: 'ASC');

        $groups = $this->contentModel->findGroupedForAdmin(
            $productId ?: null,
            $categoryId ?: null,
            $subcategoryId ?: null,
            $search ?: null,
            $status,
            $sortBy,
            $sortDir
        );

        $totalSections = (int) array_sum(array_column($groups, 'total_sections'));

        return $this->response->setJSON([
            'status'         => 'success',
            'data'           => $groups,
            'count'          => count($groups),
            'total_groups'   => count($groups),
            'total_articles' => $totalSections,
            'sort_by'        => $sortBy,
            'sort_dir'       => strtoupper($sortDir) === 'DESC' ? 'DESC' : 'ASC',
            'csrf_token'     => csrf_hash(),
        ]);
    }

    /**
     * API endpoint returning all sections/articles belonging to a specific Product + Category group.
     * Used for the Section Count interactive modal.
     */
    public function apiGroupDetails(): ResponseInterface
    {
        $productId = (int) ($this->request->getGet('product_id') ?: 0);
        $categoryId = (int) ($this->request->getGet('category_id') ?: 0);
        $statusStr = $this->request->getGet('status');
        $status = ($statusStr !== null && $statusStr !== '' && in_array((string) $statusStr, ['0', '1'], true)) ? (int) $statusStr : null;
        $search = (string) ($this->request->getGet('q') ?: '');

        if ($productId <= 0 || $categoryId <= 0) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'     => 'error',
                'message'    => 'Valid Product ID and Category ID are required.',
                'csrf_token' => csrf_hash(),
            ]);
        }

        $product = $this->productModel->find($productId);
        $category = $this->categoryModel->find($categoryId);

        $productName = $product ? ($product['pro_name'] ?: 'Product #' . $productId) : 'Product #' . $productId;
        $productTitle = $product ? ($product['title'] ?: '') : '';
        $categoryName = $category ? ($category['name'] ?: 'Category #' . $categoryId) : 'Category #' . $categoryId;

        $articles = $this->contentModel->findArticlesInGroup(
            $productId,
            $categoryId,
            $status,
            $search ?: null
        );

        $publishedCount = 0;
        $draftCount = 0;
        foreach ($articles as $a) {
            if ((int) $a['status'] === 1) {
                $publishedCount++;
            } else {
                $draftCount++;
            }
        }

        return $this->response->setJSON([
            'status'     => 'success',
            'group'      => [
                'product_id'       => $productId,
                'product_name'     => $productName,
                'product_title'    => $productTitle,
                'category_id'      => $categoryId,
                'category_name'    => $categoryName,
                'total_sections'   => count($articles),
                'published_count'  => $publishedCount,
                'draft_count'      => $draftCount,
            ],
            'articles'   => $articles,
            'count'      => count($articles),
            'csrf_token' => csrf_hash(),
        ]);
    }

    public function updateSortOrder(): ResponseInterface
    {
        $isAjax = $this->request->isAJAX() || $this->request->getHeaderLine('X-Requested-With') === 'XMLHttpRequest';

        if (! session('portal_admin_id') || ! in_array(session('portal_admin_role'), ['admin', 'super_admin'], true)) {
            $err = 'Unauthorized admin access.';
            return $isAjax ? $this->response->setStatusCode(403)->setJSON(['status' => 'error', 'message' => $err]) : redirect()->to(site_url('admin/login'))->with('error', $err);
        }

        $id = (int) $this->request->getPost('id');
        $sortOrder = (int) $this->request->getPost('sort_order');

        if ($id <= 0) {
            $err = 'Invalid article ID.';
            return $isAjax ? $this->response->setJSON(['status' => 'error', 'message' => $err], 400) : redirect()->back()->with('error', $err);
        }

        $article = $this->contentModel->find($id);
        if (! $article) {
            $err = 'Article not found.';
            return $isAjax ? $this->response->setJSON(['status' => 'error', 'message' => $err], 404) : redirect()->back()->with('error', $err);
        }

        $this->contentModel->update($id, [
            'sort_order' => $sortOrder,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        $msg = "Sort order for '{$article['title']}' updated to {$sortOrder}.";

        if ($isAjax) {
            return $this->response->setJSON([
                'status'     => 'success',
                'message'    => $msg,
                'id'         => $id,
                'sort_order' => $sortOrder,
                'csrf_token' => csrf_hash(),
            ]);
        }

        return redirect()->back()->with('success', $msg);
    }

    public function apiArticle(int $id): ResponseInterface
    {
        $article = $this->contentModel->find($id);
        if (! $article) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Article not found.'], 404);
        }

        $pid = (int) ($article['pid'] ?? 0);
        $catId = (int) ($article['wiki_category'] ?? 0);

        $categories = $pid > 0 ? $this->categoryModel->findForProductSelection($pid) : [];
        $subcategories = ($pid > 0 && $catId > 0)
            ? $this->subcategoryModel->findActiveByProductAndCategory($pid, $catId)
            : [];

        return $this->response->setJSON([
            'status'        => 'success',
            'data'          => $article,
            'categories'    => $categories,
            'subcategories' => $subcategories,
            'csrf_token'    => csrf_hash(),
        ]);
    }

    public function previewArticle(int $id): ResponseInterface
    {
        $article = $this->contentModel->find($id);
        if (! $article) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Article not found.'], 404);
        }

        $product = $this->productModel->find($article['pid']);
        $cat = $this->categoryModel->find($article['wiki_category']);
        $sub = is_numeric($article['wiki_subcategory']) ? $this->subcategoryModel->find((int) $article['wiki_subcategory']) : null;

        $safeHtml = $this->sanitizeArticleContent((string) $article['discription']);

        return $this->response->setJSON([
            'status'           => 'success',
            'title'            => $article['title'],
            'product_name'     => $product ? $product['pro_name'] : 'Product',
            'category_name'    => $cat ? $cat['name'] : 'Category',
            'subcategory_name' => $sub ? $sub['subcategory'] : '',
            'short_desc'       => $article['short_description'],
            'html'             => $safeHtml,
            'updated_at'       => $article['updated_at'] ?: $article['created_on'],
            'csrf_token'       => csrf_hash(),
        ]);
    }

    public function previewDraft(): ResponseInterface
    {
        $title = trim((string) $this->request->getPost('title'));
        $content = (string) $this->request->getPost('discription');
        $shortDesc = trim((string) $this->request->getPost('short_description'));
        $productId = (int) $this->request->getPost('pid');
        $catId = (int) $this->request->getPost('wiki_category');
        $subId = (string) $this->request->getPost('wiki_subcategory');

        $product = $this->productModel->find($productId);
        $cat = $this->categoryModel->find($catId);
        $sub = is_numeric($subId) ? $this->subcategoryModel->find((int) $subId) : null;

        $safeHtml = $this->sanitizeArticleContent($content);

        return $this->response->setJSON([
            'status'           => 'success',
            'title'            => $title ?: 'Untitled Article Preview',
            'product_name'     => $product ? $product['pro_name'] : 'Product',
            'category_name'    => $cat ? $cat['name'] : 'Category',
            'subcategory_name' => $sub ? $sub['subcategory'] : '',
            'short_desc'       => $shortDesc,
            'html'             => $safeHtml,
            'updated_at'       => date('d F Y'),
            'csrf_token'       => csrf_hash(),
        ]);
    }

    /* -------------------------------------------------------------
     * MEDIA & IMAGE UPLOADS (ARTICLE, PRODUCT, CATEGORY)
     * ------------------------------------------------------------- */
    public function uploadArticleImage(): ResponseInterface
    {
        $service = new \App\Services\ImageUploadService();
        $file = $this->request->getFile('image');
        $result = $service->handleUpload($file, 'article');

        if (! $result['success']) {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => $result['error'],
            ], 400);
        }

        return $this->response->setJSON([
            'status'     => 'success',
            'url'        => $result['url'],
            'filename'   => $result['filename'],
            'csrf_token' => csrf_hash(),
        ]);
    }

    public function uploadProductImage(): ResponseInterface
    {
        $isAjax = $this->request->isAJAX() || $this->request->getHeaderLine('X-Requested-With') === 'XMLHttpRequest';
        $productId = (int) $this->request->getPost('product_id');
        $product = $this->productModel->find($productId);
        if (! $product) {
            $err = 'Product not found.';
            return $isAjax ? $this->response->setJSON(['status' => 'error', 'message' => $err], 404) : redirect()->back()->with('error', $err);
        }

        $service = new \App\Services\ImageUploadService();
        $file = $this->request->getFile('image') ?? $this->request->getFile('product_image');
        $result = $service->handleUpload($file, 'product');

        if (! $result['success']) {
            return $isAjax ? $this->response->setJSON([
                'status'  => 'error',
                'message' => $result['error'],
            ], 400) : redirect()->back()->with('error', $result['error']);
        }

        $oldImage = (string) ($product['image'] ?? '');
        $this->productModel->update($productId, ['image' => $result['filename']]);
        $service->safeCleanupOldImage($oldImage, 'product', $productId);

        $msg = "Product image for '{$product['pro_name']}' updated.";
        if ($isAjax) {
            return $this->response->setStatusCode(200)->setJSON([
                'status'     => 'success',
                'message'    => $msg,
                'url'        => $result['url'],
                'filename'   => $result['filename'],
                'csrf_token' => csrf_hash(),
            ]);
        }

        return redirect()->to(site_url('admin/documentation?tab=media'))->with('success', $msg);
    }

    public function uploadCategoryImage(): ResponseInterface
    {
        $isAjax = $this->request->isAJAX() || $this->request->getHeaderLine('X-Requested-With') === 'XMLHttpRequest';
        $categoryId = (int) $this->request->getPost('category_id');
        $catModel = model(\App\Models\ProductCategoryModel::class);
        $category = $catModel->find($categoryId);
        if (! $category) {
            $err = 'Product category not found.';
            return $isAjax ? $this->response->setJSON(['status' => 'error', 'message' => $err], 404) : redirect()->back()->with('error', $err);
        }

        $service = new \App\Services\ImageUploadService();
        $file = $this->request->getFile('image') ?? $this->request->getFile('category_image');
        $result = $service->handleUpload($file, 'product_category');

        if (! $result['success']) {
            return $isAjax ? $this->response->setJSON([
                'status'  => 'error',
                'message' => $result['error'],
            ], 400) : redirect()->back()->with('error', $result['error']);
        }

        $oldImage = (string) ($category['features_img'] ?? '');
        $catModel->update($categoryId, ['features_img' => $result['filename']]);
        $service->safeCleanupOldImage($oldImage, 'product_category', $categoryId);

        $msg = "Category image for '{$category['name']}' updated.";
        if ($isAjax) {
            return $this->response->setStatusCode(200)->setJSON([
                'status'     => 'success',
                'message'    => $msg,
                'url'        => $result['url'],
                'filename'   => $result['filename'],
                'csrf_token' => csrf_hash(),
            ]);
        }

        return redirect()->to(site_url('admin/documentation?tab=media'))->with('success', $msg);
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

        $cleaned = $html;

        // 1. Recursively strip dangerous executable tags to prevent nested tag bypasses (e.g. <scr<script>ipt>)
        do {
            $prev = $cleaned;
            $cleaned = preg_replace('/<\s*(script|iframe|object|embed|applet|form|input|button|textarea|select)\b[^>]*>.*?<\s*\/\s*\1\s*>/is', '', $cleaned);
            $cleaned = preg_replace('/<\s*(script|iframe|object|embed|applet|form|input|button|textarea|select)\b[^>]*\/?>/is', '', $cleaned);
        } while ($cleaned !== $prev);

        // 2. Remove inline event handlers (supporting single quotes, double quotes, unquoted)
        $cleaned = preg_replace('/\s+on[a-z0-9_-]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $cleaned);

        // 3. Remove dangerous URI schemes (javascript:, vbscript:, data:text/html)
        $cleaned = preg_replace('/(href|src)\s*=\s*"([^"]*(?:javascript\s*:|vbscript\s*:|data\s*:\s*text\/html)[^"]*)"/i', '$1="#"', $cleaned);
        $cleaned = preg_replace('/(href|src)\s*=\s*\'([^\']*(?:javascript\s*:|vbscript\s*:|data\s*:\s*text\/html)[^\']*)\'/i', '$1="#"', $cleaned);
        $cleaned = preg_replace('/(href|src)\s*=\s*(javascript\s*:|vbscript\s*:|data\s*:\s*text\/html)[^\s>]*/i', '$1="#"', $cleaned);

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

    /* -------------------------------------------------------------
     * RELEASE NOTES MANAGEMENT
     * ------------------------------------------------------------- */

    public function releaseNotesRedirect(): ResponseInterface
    {
        return redirect()->to(site_url('admin/documentation?tab=release-notes'));
    }

    public function saveReleaseNote(): ResponseInterface
    {
        $id = (int) $this->request->getPost('id');
        $version = trim((string) $this->request->getPost('version'));
        $title = trim((string) $this->request->getPost('title'));
        $releaseDate = trim((string) $this->request->getPost('release_date'));
        $summary = trim((string) $this->request->getPost('summary'));
        $featuresRaw = $this->request->getPost('features');
        $improvementsRaw = $this->request->getPost('improvements');
        $bugFixesRaw = $this->request->getPost('bug_fixes');
        $securityUpdatesRaw = $this->request->getPost('security_updates');
        $status = (int) ($this->request->getPost('status') ?? 1);
        $sortOrder = (int) ($this->request->getPost('sort_order') ?? 0);

        if ($version === '' || $title === '' || $releaseDate === '') {
            session()->setFlashdata('error', 'Release version, title, and release date are required.');
            return redirect()->to(site_url('admin/documentation?tab=release-notes'));
        }

        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $releaseDate)) {
            session()->setFlashdata('error', 'Invalid release date format. Please use YYYY-MM-DD.');
            return redirect()->to(site_url('admin/documentation?tab=release-notes'));
        }

        $releaseModel = model(\App\Models\ReleaseNoteModel::class);

        $cleanVersion = strip_tags($version);
        $cleanTitle = strip_tags($title);
        $cleanSummary = $this->sanitizeHtml($summary);

        $data = [
            'version'          => $cleanVersion,
            'title'            => $cleanTitle,
            'release_date'     => $releaseDate,
            'summary'          => $cleanSummary,
            'features'         => $releaseModel->encodeList($featuresRaw),
            'improvements'     => $releaseModel->encodeList($improvementsRaw),
            'bug_fixes'        => $releaseModel->encodeList($bugFixesRaw),
            'security_updates' => $releaseModel->encodeList($securityUpdatesRaw),
            'status'           => ($status === 1 ? 1 : 0),
            'sort_order'       => $sortOrder,
            'updated_at'       => date('Y-m-d H:i:s'),
        ];

        if ($id > 0) {
            $existing = $releaseModel->find($id);
            if (! $existing) {
                session()->setFlashdata('error', 'Release note not found.');
                return redirect()->to(site_url('admin/documentation?tab=release-notes'));
            }
            $releaseModel->update($id, $data);
            session()->setFlashdata('success', "Release note {$cleanVersion} updated successfully.");
        } else {
            $data['created_at'] = date('Y-m-d H:i:s');
            $releaseModel->insert($data);
            session()->setFlashdata('success', "Release note {$cleanVersion} published successfully.");
        }

        return redirect()->to(site_url('admin/documentation?tab=release-notes'));
    }

    public function deleteReleaseNote(): ResponseInterface
    {
        $id = (int) $this->request->getPost('id');
        $releaseModel = model(\App\Models\ReleaseNoteModel::class);
        $note = $releaseModel->find($id);

        if (! $note) {
            session()->setFlashdata('error', 'Release note not found.');
            return redirect()->to(site_url('admin/documentation?tab=release-notes'));
        }

        $version = $note['version'];
        $releaseModel->delete($id);
        session()->setFlashdata('success', "Release note {$version} deleted successfully.");

        return redirect()->to(site_url('admin/documentation?tab=release-notes'));
    }

    public function toggleReleaseNoteStatus(): ResponseInterface
    {
        $id = (int) $this->request->getPost('id');
        $releaseModel = model(\App\Models\ReleaseNoteModel::class);
        $note = $releaseModel->find($id);

        if (! $note) {
            session()->setFlashdata('error', 'Release note not found.');
            return redirect()->to(site_url('admin/documentation?tab=release-notes'));
        }

        $newStatus = ((int)$note['status'] === 1) ? 0 : 1;
        $releaseModel->update($id, [
            'status'     => $newStatus,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        $statusLabel = ($newStatus === 1) ? 'published' : 'moved to drafts';
        session()->setFlashdata('success', "Release note {$note['version']} {$statusLabel}.");

        return redirect()->to(site_url('admin/documentation?tab=release-notes'));
    }

    public function apiReleaseNote(int $id): ResponseInterface
    {
        $releaseModel = model(\App\Models\ReleaseNoteModel::class);
        $note = $releaseModel->findNote($id);

        if (! $note) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Release note not found']);
        }

        return $this->response->setJSON($note);
    }

    /**
     * Sanitize user submitted HTML to prevent XSS while allowing basic styling tags.
     */
    protected function sanitizeHtml(string $html): string
    {
        $clean = strip_tags(trim($html), '<p><br><strong><em><b><i><ul><ol><li><a><code><pre>');
        $clean = (string) preg_replace('/javascript\s*:/i', '', $clean);
        $clean = (string) preg_replace('/on\w+\s*=\s*(["\']).*?\1/i', '', $clean);
        return $clean;
    }

    /* -------------------------------------------------------------
     * PRODUCT MANAGEMENT CRUD
     * ------------------------------------------------------------- */
    public function saveProduct(): ResponseInterface
    {
        $id = (int) $this->request->getPost('id');
        $isAjax = $this->request->isAJAX() || $this->request->getHeaderLine('X-Requested-With') === 'XMLHttpRequest';

        $existing = null;
        if ($id > 0) {
            $existing = $this->productModel->find($id);
            if (! $existing) {
                $err = 'Product not found.';
                return $isAjax ? $this->response->setStatusCode(404)->setJSON([
                    'status'     => 'error',
                    'message'    => $err,
                    'csrf_token' => csrf_hash(),
                ]) : redirect()->back()->with('error', $err);
            }
        }

        $proName = trim((string) $this->request->getPost('pro_name'));
        $title = trim((string) $this->request->getPost('title'));
        $proCat = trim((string) $this->request->getPost('pro_cat'));
        $proTech = trim((string) $this->request->getPost('pro_tech')) ?: 'Telematics';
        $type = trim((string) $this->request->getPost('type')) ?: 'Hardware';
        $description = trim((string) $this->request->getPost('description'));
        $metaDescription = trim((string) $this->request->getPost('meta_description')) ?: ($title . ' - Atlanta Systems');
        $position = trim((string) $this->request->getPost('position'));
        $status = (int) ($this->request->getPost('status') ?? 1);

        $fieldErrors = [];
        if ($proName === '') {
            $fieldErrors['pro_name'] = 'Product Code / Model is required.';
        }
        if ($title === '') {
            $fieldErrors['title'] = 'Product Title is required.';
        }
        if ($proCat === '') {
            $fieldErrors['pro_cat'] = 'Product Category is required.';
        }

        if (! empty($fieldErrors)) {
            $err = implode(' ', $fieldErrors);
            return $isAjax ? $this->response->setStatusCode(400)->setJSON([
                'status'     => 'error',
                'message'    => $err,
                'errors'     => $fieldErrors,
                'csrf_token' => csrf_hash(),
            ]) : redirect()->back()->with('error', $err);
        }

        // Check uniqueness of pro_name
        $checkQuery = $this->productModel->where('pro_name', $proName);
        if ($id > 0) {
            $checkQuery->where('id !=', $id);
        }
        if ($checkQuery->countAllResults() > 0) {
            $err = "A product with code '{$proName}' already exists.";
            return $isAjax ? $this->response->setStatusCode(400)->setJSON([
                'status'     => 'error',
                'message'    => $err,
                'errors'     => ['pro_name' => $err],
                'csrf_token' => csrf_hash(),
            ]) : redirect()->back()->with('error', $err);
        }

        $data = [
            'pro_name'         => $proName,
            'title'            => $title,
            'pro_cat'          => $proCat,
            'pro_tech'         => $proTech,
            'type'             => $type,
            'description'      => $description,
            'meta_description' => $metaDescription,
            'position'         => ($position !== '' && is_numeric($position)) ? (int) $position : null,
            'status'           => $status,
        ];

        // Handle optional product image upload
        $imageFile = $this->request->getFile('product_image');
        if ($imageFile && $this->isFileUploadedValid($imageFile)) {
            $service = new \App\Services\ImageUploadService();
            $result = $service->handleUpload($imageFile, 'product');
            if ($result['success']) {
                $data['image'] = $result['filename'];
                if ($id > 0 && ! empty($existing['image']) && $existing['image'] !== 'default.png') {
                    $service->safeCleanupOldImage($existing['image'], 'product', $id);
                }
            } else {
                $errMsg = $result['error'] ?? ($result['message'] ?? 'Product image upload failed.');
                return $isAjax ? $this->response->setStatusCode(400)->setJSON([
                    'status'     => 'error',
                    'message'    => $errMsg,
                    'errors'     => ['product_image' => $errMsg],
                    'csrf_token' => csrf_hash(),
                ]) : redirect()->back()->with('error', $errMsg);
            }
        }

        if ($id > 0) {
            $updated = $this->productModel->update($id, $data);
            if (! $updated) {
                $modelErrors = $this->productModel->errors() ?: [];
                $err = ! empty($modelErrors) ? implode(' ', $modelErrors) : 'Failed to update product in database.';
                return $isAjax ? $this->response->setStatusCode(400)->setJSON([
                    'status'     => 'error',
                    'message'    => $err,
                    'errors'     => $modelErrors,
                    'csrf_token' => csrf_hash(),
                ]) : redirect()->back()->with('error', $err);
            }
            $msg = "Product '{$proName}' updated successfully.";
        } else {
            $data['row_created'] = date('d/m/Y h:i:sa');
            if (! isset($data['image'])) {
                $data['image'] = 'default.png';
            }
            $newId = $this->productModel->insert($data);
            if (! $newId) {
                $modelErrors = $this->productModel->errors() ?: [];
                $err = ! empty($modelErrors) ? implode(' ', $modelErrors) : 'Failed to create product in database.';
                return $isAjax ? $this->response->setStatusCode(400)->setJSON([
                    'status'     => 'error',
                    'message'    => $err,
                    'errors'     => $modelErrors,
                    'csrf_token' => csrf_hash(),
                ]) : redirect()->back()->with('error', $err);
            }
            $id = (int) $newId;
            $msg = "Product '{$proName}' created successfully.";
        }

        return $isAjax ? $this->response->setJSON([
            'status'     => 'success',
            'message'    => $msg,
            'id'         => $id,
            'csrf_token' => csrf_hash(),
        ]) : redirect()->to(site_url('admin/documentation?tab=products'))->with('success', $msg);
    }

    public function deleteProduct(): ResponseInterface
    {
        $id = (int) $this->request->getPost('id');
        $isAjax = $this->request->isAJAX() || $this->request->getHeaderLine('X-Requested-With') === 'XMLHttpRequest';

        if ($id <= 0) {
            $err = 'Invalid product ID.';
            return $isAjax ? $this->response->setStatusCode(400)->setJSON([
                'status'     => 'error',
                'message'    => $err,
                'csrf_token' => csrf_hash(),
            ]) : redirect()->back()->with('error', $err);
        }

        $product = $this->productModel->find($id);
        if (! $product) {
            $err = 'Product not found.';
            return $isAjax ? $this->response->setStatusCode(404)->setJSON([
                'status'     => 'error',
                'message'    => $err,
                'csrf_token' => csrf_hash(),
            ]) : redirect()->back()->with('error', $err);
        }

        $force = (bool) $this->request->getPost('force');
        $db = \Config\Database::connect();
        $conCount = $db->table('wiki_content')->where('pid', $id)->countAllResults();
        $subCount = $db->table('wiki_subcategory')->where('pid', $id)->countAllResults();
        $docCount = $this->documentModel->where('product_id', $id)->countAllResults();
        $hasAttachedContent = ($conCount > 0 || $subCount > 0 || $docCount > 0);

        // Soft deletion safeguard: If product has attached documentation or files, deactivate it unless explicitly forced
        if ($hasAttachedContent && ! $force) {
            $isAlreadyDisabled = ((int) $product['status'] === 0);
            if (! $isAlreadyDisabled) {
                $this->productModel->update($id, ['status' => 0]);
            }

            $details = [];
            if ($conCount > 0) $details[] = "{$conCount} article(s)";
            if ($subCount > 0) $details[] = "{$subCount} subcategory(ies)";
            if ($docCount > 0) $details[] = "{$docCount} document(s)";
            $detailsStr = implode(', ', $details);

            if ($isAlreadyDisabled) {
                $msg = "Cannot permanently delete product '{$product['pro_name']}': It is associated with {$detailsStr}. It remains deactivated (soft-deleted) to prevent content loss.";
            } else {
                $msg = "Product '{$product['pro_name']}' has {$detailsStr}. It has been deactivated (soft-deleted) to prevent content loss.";
            }

            return $isAjax ? $this->response->setJSON([
                'status'         => 'success',
                'action'         => 'soft_delete',
                'message'        => $msg,
                'id'             => $id,
                'product_status' => 0,
                'csrf_token'     => csrf_hash(),
            ]) : redirect()->to(site_url('admin/documentation?tab=products'))->with('success', $msg);
        }

        // Hard delete path (for products with no attached content, or explicit force)
        $db->transStart();

        // Safe cleanup of product documents
        $docs = $this->documentModel->where('product_id', $id)->findAll();
        foreach ($docs as $doc) {
            if (! empty($doc['file_path'])) {
                $otherUses = $this->documentModel->where('file_path', $doc['file_path'])->where('product_id !=', $id)->countAllResults();
                if ($otherUses === 0) {
                    $baseWritable = realpath(WRITEPATH . 'documents');
                    $fullPath = realpath(WRITEPATH . $doc['file_path']);
                    if ($fullPath !== false && $baseWritable !== false && str_starts_with($fullPath, $baseWritable) && is_file($fullPath)) {
                        @unlink($fullPath);
                    }
                }
            }
        }
        $this->documentModel->where('product_id', $id)->delete();

        // Safe cleanup of product image if custom
        if (! empty($product['image']) && $product['image'] !== 'default.png') {
            $service = new \App\Services\ImageUploadService();
            $service->safeCleanupOldImage($product['image'], 'product', $id);
        }

        // Clean up associated wiki content & subcategories
        if ($conCount > 0) {
            $db->table('wiki_content')->where('pid', $id)->delete();
        }
        if ($subCount > 0) {
            $db->table('wiki_subcategory')->where('pid', $id)->delete();
        }

        // Delete product
        $this->productModel->delete($id);

        $db->transComplete();

        if ($db->transStatus() === false) {
            $err = 'Failed to delete product from database.';
            return $isAjax ? $this->response->setStatusCode(500)->setJSON([
                'status'     => 'error',
                'message'    => $err,
                'csrf_token' => csrf_hash(),
            ]) : redirect()->back()->with('error', $err);
        }

        $msg = "Product '{$product['pro_name']}' and its associated records deleted successfully.";

        return $isAjax ? $this->response->setJSON([
            'status'     => 'success',
            'action'     => 'hard_delete',
            'message'    => $msg,
            'id'         => $id,
            'csrf_token' => csrf_hash(),
        ]) : redirect()->to(site_url('admin/documentation?tab=products'))->with('success', $msg);
    }

    public function toggleProductStatus(): ResponseInterface
    {
        $id = (int) $this->request->getPost('id');
        $isAjax = $this->request->isAJAX() || $this->request->getHeaderLine('X-Requested-With') === 'XMLHttpRequest';

        if ($id <= 0) {
            $err = 'Invalid product ID.';
            return $isAjax ? $this->response->setStatusCode(400)->setJSON(['status' => 'error', 'message' => $err, 'csrf_token' => csrf_hash()]) : redirect()->back()->with('error', $err);
        }

        $product = $this->productModel->find($id);
        if (! $product) {
            $err = 'Product not found.';
            return $isAjax ? $this->response->setStatusCode(404)->setJSON(['status' => 'error', 'message' => $err, 'csrf_token' => csrf_hash()]) : redirect()->back()->with('error', $err);
        }

        $newStatus = ((int)$product['status'] === 1) ? 0 : 1;
        $this->productModel->update($id, ['status' => $newStatus]);

        $statusLabel = $newStatus === 1 ? 'Active' : 'Disabled';
        $msg = "Product '{$product['pro_name']}' status updated to {$statusLabel}.";

        return $isAjax ? $this->response->setJSON([
            'status'         => 'success',
            'message'        => $msg,
            'id'             => $id,
            'product_status' => $newStatus,
            'csrf_token'     => csrf_hash(),
        ]) : redirect()->back()->with('success', $msg);
    }

    public function apiProduct(int $id): ResponseInterface
    {
        $product = $this->productModel->find($id);
        if (! $product) {
            return $this->response->setStatusCode(404)->setJSON(['status' => 'error', 'message' => 'Product not found.', 'csrf_token' => csrf_hash()]);
        }

        $categoryName = '';
        if (! empty($product['pro_cat'])) {
            $cat = model(\App\Models\ProductCategoryModel::class)->find((int) $product['pro_cat']);
            if ($cat) {
                $categoryName = $cat['name'];
            }
        }
        $product['category_name'] = $categoryName;

        return $this->response->setJSON([
            'status'     => 'success',
            'product'    => $product,
            'csrf_token' => csrf_hash(),
        ]);
    }

    public function apiCsrf(): ResponseInterface
    {
        return $this->response->setJSON([
            'status'     => 'success',
            'csrf_token' => csrf_hash(),
        ]);
    }

    public function apiProductDocuments(int $productId): ResponseInterface
    {
        if ($productId <= 0) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'     => 'error',
                'message'    => 'Invalid product ID.',
                'csrf_token' => csrf_hash(),
            ]);
        }

        $product = $this->productModel->find($productId);
        if (! $product) {
            return $this->response->setStatusCode(404)->setJSON([
                'status'     => 'error',
                'message'    => 'Product not found.',
                'csrf_token' => csrf_hash(),
            ]);
        }

        $docs = $this->documentModel
            ->where('product_id', $productId)
            ->orderBy('sort_order', 'ASC')
            ->orderBy('id', 'DESC')
            ->findAll();

        foreach ($docs as &$doc) {
            $doc['doc_type_label'] = ProductDocumentModel::DOC_TYPES[$doc['doc_type']] ?? ucwords(str_replace('_', ' ', $doc['doc_type']));
            $doc['file_size_formatted'] = $this->documentModel->formatFileSize((int) $doc['file_size']);
            $doc['view_url'] = site_url('documentation/view/' . $doc['id']);
            $doc['download_url'] = site_url('documentation/download/' . $doc['id']);
        }
        unset($doc);

        return $this->response->setJSON([
            'status'     => 'success',
            'product'    => [
                'id'       => (int) $product['id'],
                'pro_name' => $product['pro_name'],
                'title'    => $product['title'],
            ],
            'documents'  => $docs,
            'doc_types'  => ProductDocumentModel::DOC_TYPES,
            'csrf_token' => csrf_hash(),
        ]);
    }
}
