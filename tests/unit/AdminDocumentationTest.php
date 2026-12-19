<?php

namespace Tests\Unit;

use App\Controllers\AdminDocumentation;
use App\Models\ProductDocumentModel;
use App\Models\WikiCategoryModel;
use App\Models\WikiContentModel;
use App\Models\WikiSubcategoryModel;
use CodeIgniter\Config\Services;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\URI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class AdminDocumentationTest extends CIUnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Services::resetSingle('response');
    }

    protected function tearDown(): void
    {
        Services::resetSingle('response');
        session()->destroy();
        parent::tearDown();
    }

    private function authenticateAdmin(): void
    {
        session()->set([
            'portal_admin_id'   => 1,
            'portal_admin_role' => 'admin',
        ]);
    }

    public function testAdminDocumentationRequiresAdminAuth(): void
    {
        session()->destroy();

        $filter = new \App\Filters\AdminAuthFilter();
        $request = Services::incomingrequest();
        $result = $filter->before($request);

        $this->assertInstanceOf(\CodeIgniter\HTTP\RedirectResponse::class, $result);
        $this->assertTrue($result->hasHeader('Location'));
    }

    public function testAdminDocumentationIndexRendersForAuthenticatedAdmin(): void
    {
        $this->authenticateAdmin();

        $controller = new AdminDocumentation();
        $controller->initController(
            new IncomingRequest(config('App'), new URI(site_url('admin/documentation')), null, new UserAgent()),
            Services::response(),
            Services::logger()
        );

        $response = $controller->index();
        $html = is_string($response) ? $response : (string) $response->getBody();

        $this->assertStringContainsString('Documentation Management', $html);
        $this->assertStringContainsString('Categories', $html);
        $this->assertStringContainsString('Subcategories', $html);
        $this->assertStringContainsString('Articles / Content', $html);
        $this->assertStringContainsString('Downloads', $html);
        $this->assertStringContainsString('Bulk CSV Import', $html);

        session()->destroy();
    }

    public function testApiCategoriesReturnsJsonList(): void
    {
        $this->authenticateAdmin();

        $request = Services::incomingrequest(null, false);
        $request->setGlobal('get', ['product_id' => 1]);

        $controller = new AdminDocumentation();
        $controller->initController($request, Services::response(), Services::logger());

        $response = $controller->apiCategories();
        $this->assertEquals(200, $response->getStatusCode());

        $body = json_decode((string) $response->getBody(), true);
        $this->assertIsArray($body);
        $this->assertEquals('success', $body['status']);
        $this->assertIsArray($body['data']);
        $this->assertNotEmpty($body['data']);
        $this->assertArrayHasKey('id', $body['data'][0]);
        $this->assertArrayHasKey('name', $body['data'][0]);

        session()->destroy();
    }

    public function testApiSubcategoriesReturnsJsonList(): void
    {
        $this->authenticateAdmin();

        $request = Services::incomingrequest(null, false);
        $request->setGlobal('get', ['product_id' => 1, 'category_id' => 1]);

        $controller = new AdminDocumentation();
        $controller->initController($request, Services::response(), Services::logger());

        $response = $controller->apiSubcategories();
        $this->assertEquals(200, $response->getStatusCode());

        $body = json_decode((string) $response->getBody(), true);
        $this->assertIsArray($body);
        $this->assertEquals('success', $body['status']);
        $this->assertIsArray($body['data']);
        $this->assertNotEmpty($body['data']);
        $this->assertArrayHasKey('id', $body['data'][0]);
        $this->assertArrayHasKey('subcategory', $body['data'][0]);

        unset($_GET['product_id'], $_GET['category_id']);
        session()->destroy();
    }

    public function testCsvTemplateDownload(): void
    {
        $this->authenticateAdmin();

        $controller = new AdminDocumentation();
        $controller->initController(
            new IncomingRequest(config('App'), new URI(site_url('admin/documentation/bulk-import/template')), null, new UserAgent()),
            Services::response(),
            Services::logger()
        );

        $response = $controller->downloadCsvTemplate();
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertStringContainsString('text/csv', $response->getHeaderLine('Content-Type'));
        $this->assertStringContainsString('product,category,subcategory,content_title', (string) $response->getBody());

        session()->destroy();
    }

    public function testBulkImportPreviewValidatesCsvAndDetectsDuplicates(): void
    {
        $this->authenticateAdmin();

        // Create temporary test CSV
        $tempCsv = WRITEPATH . 'test_import_' . time() . '.csv';
        $csvData = "product,category,subcategory,content_title,content_slug,short_description,content,sort_order,status\n";
        // Row 1: Valid new article for E-101
        $csvData .= "E-101,Technical Manual,Test Subcat,Bulk Article 1,bulk-art-1,Short desc,Test content text,1,1\n";
        // Row 2: Invalid product
        $csvData .= "NonExistentProduct999,Technical Manual,Test Subcat,Bulk Article 2,bulk-art-2,Short desc,Test content text,2,1\n";
        // Row 3: Duplicate of an existing article in database (Pin Configuration exists in E-101)
        $csvData .= "E-101,Setup,Pin Configuration,Pin Configuration,pin-configuration,Duplicate,Some content,3,1\n";
        file_put_contents($tempCsv, $csvData);

        // Mock uploaded file via Superglobals service
        $fileInfo = [
            'name'     => 'test_import.csv',
            'type'     => 'text/csv',
            'size'     => filesize($tempCsv),
            'tmp_name' => $tempCsv,
            'error'    => UPLOAD_ERR_OK,
        ];
        $_FILES['csv_file'] = $fileInfo;
        service('superglobals')->setFilesArray(['csv_file' => $fileInfo]);

        $controller = new AdminDocumentation();
        $controller->initController(
            new IncomingRequest(config('App'), new URI(site_url('admin/documentation/bulk-import/preview')), null, new UserAgent()),
            Services::response(),
            Services::logger()
        );

        $response = $controller->previewCsv();
        $this->assertInstanceOf(\CodeIgniter\HTTP\RedirectResponse::class, $response);

        // Check preview stored in session
        $preview = session('bulk_import_preview');
        $this->assertIsArray($preview);
        $this->assertEquals(1, $preview['valid_count'], 'Should have exactly 1 valid row');
        $this->assertEquals(1, $preview['invalid_count'], 'Should have 1 invalid row for non-existent product');
        $this->assertEquals(1, $preview['duplicate_count'], 'Should detect 1 duplicate article');

        // Check execution of the valid row
        $execResponse = $controller->executeImport();
        $this->assertInstanceOf(\CodeIgniter\HTTP\RedirectResponse::class, $execResponse);

        // Verify the article was inserted
        $inserted = model(WikiContentModel::class)->where(['title' => 'Bulk Article 1', 'pid' => 1])->first();
        $this->assertNotNull($inserted, 'Imported article must exist in wiki_content');
        $this->assertEquals('bulk-art-1', $inserted['slug']);

        // Clean up
        model(WikiContentModel::class)->delete($inserted['id']);
        if (file_exists($tempCsv)) {
            unlink($tempCsv);
        }
        unset($_FILES['csv_file']);
        session()->destroy();
    }

    public function testExecuteCsvImportWithoutSessionRedirectsWithError(): void
    {
        $this->authenticateAdmin();
        $controller = new AdminDocumentation();
        $controller->initController(
            new IncomingRequest(config('App'), new URI(site_url('admin/documentation/bulk-import/execute')), null, new UserAgent()),
            Services::response(),
            Services::logger()
        );

        $response = $controller->executeCsvImport();
        $this->assertInstanceOf(\CodeIgniter\HTTP\RedirectResponse::class, $response);
        $this->assertSame('No valid rows found in session. Please upload a CSV first.', session('error'));
    }

    public function testClearCsvPreviewClearsSession(): void
    {
        $this->authenticateAdmin();
        session()->set('bulk_import_valid_rows', [['title' => 'Sample']]);
        session()->set('bulk_import_preview', ['valid_count' => 1]);

        $controller = new AdminDocumentation();
        $controller->initController(
            new IncomingRequest(config('App'), new URI(site_url('admin/documentation/bulk-import/clear')), null, new UserAgent()),
            Services::response(),
            Services::logger()
        );

        $response = $controller->clearCsvPreview();
        $this->assertInstanceOf(\CodeIgniter\HTTP\RedirectResponse::class, $response);
        $this->assertNull(session('bulk_import_valid_rows'));
        $this->assertNull(session('bulk_import_preview'));
        $this->assertSame('Bulk import preview cleared.', session('info'));
    }

    public function testBulkImportDetectsDuplicateRowsWithinCsv(): void
    {
        $this->authenticateAdmin();

        $tempCsv = WRITEPATH . 'test_intra_dup_' . time() . '.csv';
        $csvData = "product,category,subcategory,content_title,content_slug,short_description,content,sort_order,status\n";
        // Row 1: Valid new article for E-101
        $csvData .= "E-101,Technical Manual,Intra Test,Unique Title " . time() . ",unique-slug,Short desc,Some text,1,1\n";
        // Row 2: Same product and same title inside this CSV
        $csvData .= "E-101,Technical Manual,Intra Test,Unique Title " . time() . ",unique-slug,Short desc,Duplicate text,2,1\n";
        file_put_contents($tempCsv, $csvData);

        $fileInfo = [
            'name'     => 'test_intra_dup.csv',
            'type'     => 'text/csv',
            'size'     => filesize($tempCsv),
            'tmp_name' => $tempCsv,
            'error'    => UPLOAD_ERR_OK,
        ];
        $_FILES['csv_file'] = $fileInfo;
        service('superglobals')->setFilesArray(['csv_file' => $fileInfo]);

        $controller = new AdminDocumentation();
        $controller->initController(
            new IncomingRequest(config('App'), new URI(site_url('admin/documentation/bulk-import/preview')), null, new UserAgent()),
            Services::response(),
            Services::logger()
        );

        $response = $controller->previewCsv();
        $this->assertInstanceOf(\CodeIgniter\HTTP\RedirectResponse::class, $response);

        $preview = session('bulk_import_preview');
        $this->assertIsArray($preview);
        $this->assertSame(1, $preview['valid_count'], 'Only the first instance should be valid');
        $this->assertSame(1, $preview['duplicate_count'], 'Second instance within CSV must be detected as duplicate');

        if (file_exists($tempCsv)) {
            unlink($tempCsv);
        }
        unset($_FILES['csv_file']);
        session()->destroy();
    }

    public function testRepeatedImportExecutionIsPrevented(): void
    {
        $this->authenticateAdmin();

        $testTitle = 'Disposable Repeat Test ' . time();
        $testSlug = 'disp-repeat-' . time();

        // 1. Session with valid rows
        session()->set('bulk_import_valid_rows', [
            [
                'product_id'        => 1,
                'product_name'      => 'E-101',
                'category_name'     => 'Setup',
                'subcategory_name'  => 'Pin Configuration',
                'title'             => $testTitle,
                'slug'              => $testSlug,
                'short_description' => 'Test',
                'content'           => '<p>Test</p>',
                'sort_order'        => 99,
                'status'            => 1,
            ],
        ]);

        $controller = new AdminDocumentation();
        $controller->initController(
            new IncomingRequest(config('App'), new URI(site_url('admin/documentation/bulk-import/execute')), null, new UserAgent()),
            Services::response(),
            Services::logger()
        );

        // First execution succeeds
        $res1 = $controller->executeImport();
        $this->assertInstanceOf(\CodeIgniter\HTTP\RedirectResponse::class, $res1);
        $this->assertStringContainsString('Bulk Import Complete', (string) session('success'));

        // Clean up the created test content record
        $inserted = model(WikiContentModel::class)->where('title', $testTitle)->first();
        if ($inserted) {
            model(WikiContentModel::class)->delete($inserted['id']);
        }

        // Second execution immediately fails because session is cleared
        $res2 = $controller->executeImport();
        $this->assertInstanceOf(\CodeIgniter\HTTP\RedirectResponse::class, $res2);
        $this->assertSame('No valid rows found in session. Please upload a CSV first.', session('error'));

        session()->destroy();
    }

    public function testDeleteDocumentRemovesRecordAndUnlinksFile(): void
    {
        $this->authenticateAdmin();
        $docModel = model(ProductDocumentModel::class);

        // Create temporary disposable file
        $tempDir = WRITEPATH . 'documents/assets/';
        if (! is_dir($tempDir)) {
            mkdir($tempDir, 0755, true);
        }
        $tempFilePath = $tempDir . 'test_unlink_' . time() . '.txt';
        file_put_contents($tempFilePath, 'dummy test content');

        $docId = (int) $docModel->insert([
            'product_id'    => 1,
            'title'         => 'Test Document To Delete',
            'doc_type'      => 'other',
            'file_name'     => basename($tempFilePath),
            'original_name' => 'test.txt',
            'file_path'     => 'documents/assets/' . basename($tempFilePath),
            'file_size'     => filesize($tempFilePath),
            'file_ext'      => 'txt',
            'mime_type'     => 'text/plain',
            'version'       => '1.0',
            'sort_order'    => 1,
            'status'        => 1,
            'created_at'    => date('Y-m-d H:i:s'),
            'updated_at'    => date('Y-m-d H:i:s'),
        ], true);

        $this->assertFileExists($tempFilePath);

        $request = new IncomingRequest(config('App'), new URI(site_url('admin/documentation/delete-document')), null, new UserAgent());
        $request->setMethod('POST');
        $request->setGlobal('post', ['id' => $docId]);

        $controller = new AdminDocumentation();
        $controller->initController($request, Services::response(), Services::logger());

        $response = $controller->deleteDocument();
        $this->assertInstanceOf(\CodeIgniter\HTTP\RedirectResponse::class, $response);

        // Record must be deleted
        $this->assertNull($docModel->find($docId));

        // Physical file must be unlinked
        $this->assertFileDoesNotExist($tempFilePath);
    }

    public function testDeleteCategoryAjaxReturnsJsonErrorWhenCategoryHasChildren(): void
    {
        $this->authenticateAdmin();

        $request = new IncomingRequest(config('App'), new URI(site_url('admin/documentation/delete-category')), null, new UserAgent());
        $request->setMethod('POST');
        $request->setHeader('X-Requested-With', 'XMLHttpRequest');
        $request->setGlobal('post', ['id' => 1]);

        $controller = new AdminDocumentation();
        $controller->initController($request, Services::response(), Services::logger());

        $response = $controller->deleteCategory();
        $this->assertSame(200, $response->getStatusCode());

        $json = json_decode((string) $response->getBody(), true);
        $this->assertIsArray($json);
        $this->assertSame('error', $json['status']);
        $this->assertStringContainsString('Cannot delete category', $json['message']);
        $this->assertNotEmpty($json['csrf_token']);

        // Category 1 must still exist
        $this->assertNotNull(model(WikiCategoryModel::class)->find(1));
    }

    public function testDeleteCategoryAjaxReturnsJsonSuccessForDisposableCategory(): void
    {
        $this->authenticateAdmin();
        $catModel = model(WikiCategoryModel::class);

        $tempId = (int) $catModel->insert([
            'name'        => 'Disposable Test Category For Ajax Delete',
            'description' => 'Test Desc',
            'slug'        => 'disposable-test-cat-' . time(),
            'sort_order'  => 999,
            'status'      => 1,
            'created_on'  => date('d F Y'),
        ], true);

        $request = new IncomingRequest(config('App'), new URI(site_url('admin/documentation/delete-category')), null, new UserAgent());
        $request->setMethod('POST');
        $request->setHeader('X-Requested-With', 'XMLHttpRequest');
        $request->setGlobal('post', ['id' => $tempId]);

        $controller = new AdminDocumentation();
        $controller->initController($request, Services::response(), Services::logger());

        $response = $controller->deleteCategory();
        $this->assertSame(200, $response->getStatusCode());

        $json = json_decode((string) $response->getBody(), true);
        $this->assertIsArray($json);
        $this->assertSame('success', $json['status']);
        $this->assertSame($tempId, $json['id']);
        $this->assertNotEmpty($json['csrf_token']);

        $this->assertNull($catModel->find($tempId));
    }

    public function testDeleteSubcategoryAjaxReturnsJsonSuccessForDisposableSubcategory(): void
    {
        $this->authenticateAdmin();
        $subModel = model(WikiSubcategoryModel::class);

        $tempId = (int) $subModel->insert([
            'pid'           => 1,
            'wiki_category' => 1,
            'subcategory'   => 'Disposable Test Subcat For Ajax Delete',
            'slug'          => 'disposable-test-subcat-' . time(),
            'description'   => 'Temporary',
            'sort_order'    => 999,
            'status'        => 1,
            'created_on'    => date('d F Y'),
        ], true);

        $request = new IncomingRequest(config('App'), new URI(site_url('admin/documentation/delete-subcategory')), null, new UserAgent());
        $request->setMethod('POST');
        $request->setHeader('X-Requested-With', 'XMLHttpRequest');
        $request->setGlobal('post', ['id' => $tempId]);

        $controller = new AdminDocumentation();
        $controller->initController($request, Services::response(), Services::logger());

        $response = $controller->deleteSubcategory();
        $this->assertSame(200, $response->getStatusCode());

        $json = json_decode((string) $response->getBody(), true);
        $this->assertIsArray($json);
        $this->assertSame('success', $json['status']);
        $this->assertSame($tempId, $json['id']);
        $this->assertNotEmpty($json['csrf_token']);

        $this->assertNull($subModel->find($tempId));
    }

    public function testDeleteDocumentAjaxReturnsJsonSuccessForDisposableDocument(): void
    {
        $this->authenticateAdmin();
        $docModel = model(ProductDocumentModel::class);

        $docId = (int) $docModel->insert([
            'product_id'    => 1,
            'title'         => 'Disposable Test Doc For Ajax Delete',
            'doc_type'      => 'other',
            'file_name'     => 'disposable_doc_' . time() . '.pdf',
            'original_name' => 'doc.pdf',
            'file_path'     => '',
            'file_size'     => 1024,
            'file_ext'      => 'pdf',
            'mime_type'     => 'application/pdf',
            'version'       => '1.0',
            'sort_order'    => 1,
            'status'        => 1,
            'created_at'    => date('Y-m-d H:i:s'),
            'updated_at'    => date('Y-m-d H:i:s'),
        ], true);

        $request = new IncomingRequest(config('App'), new URI(site_url('admin/documentation/delete-document')), null, new UserAgent());
        $request->setMethod('POST');
        $request->setHeader('X-Requested-With', 'XMLHttpRequest');
        $request->setGlobal('post', ['id' => $docId]);

        $controller = new AdminDocumentation();
        $controller->initController($request, Services::response(), Services::logger());

        $response = $controller->deleteDocument();
        $this->assertSame(200, $response->getStatusCode());

        $json = json_decode((string) $response->getBody(), true);
        $this->assertIsArray($json);
        $this->assertSame('success', $json['status']);
        $this->assertSame($docId, $json['id']);
        $this->assertNotEmpty($json['csrf_token']);

        $this->assertNull($docModel->find($docId));
    }

    public function testDeleteContentAjaxReturnsJsonSuccessForDisposableArticle(): void
    {
        $this->authenticateAdmin();
        $contentModel = model(WikiContentModel::class);

        $artId = (int) $contentModel->insert([
            'pid'              => 1,
            'wiki_category'    => 1,
            'wiki_subcategory' => '1',
            'title'            => 'Disposable Test Article For Ajax Delete',
            'slug'             => 'disposable-article-' . time(),
            'content'          => '<p>Disposable Article Content</p>',
            'status'           => 1,
            'sort_order'       => 999,
            'created_on'       => date('d F Y'),
            'updated_at'       => date('Y-m-d H:i:s'),
        ], true);

        $request = new IncomingRequest(config('App'), new URI(site_url('admin/documentation/delete-content')), null, new UserAgent());
        $request->setMethod('POST');
        $request->setHeader('X-Requested-With', 'XMLHttpRequest');
        $request->setGlobal('post', ['id' => $artId]);

        $controller = new AdminDocumentation();
        $controller->initController($request, Services::response(), Services::logger());

        $response = $controller->deleteContent();
        $this->assertSame(200, $response->getStatusCode());

        $json = json_decode((string) $response->getBody(), true);
        $this->assertIsArray($json);
        $this->assertSame('success', $json['status']);
        $this->assertSame($artId, $json['id']);
        $this->assertNotEmpty($json['csrf_token']);

        $this->assertNull($contentModel->find($artId));
    }
}
