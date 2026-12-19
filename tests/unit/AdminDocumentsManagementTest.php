<?php

namespace Tests\Unit;

use App\Controllers\AdminDocumentation;
use App\Models\ProductDocumentModel;
use App\Models\ProductModel;
use CodeIgniter\Config\Services;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\URI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Comprehensive test suite for Phase 3: Documents Management (Centralized).
 *
 * @internal
 */
final class AdminDocumentsManagementTest extends CIUnitTestCase
{
    private array $createdDocIds = [];
    private array $createdProductIds = [];
    private array $createdTempFiles = [];

    protected function setUp(): void
    {
        parent::setUp();
        Services::resetSingle('response');
        $_SESSION = [];
        $_GET = [];
        $_POST = [];
        $_FILES = [];
        $this->authenticateAdmin();
    }

    protected function tearDown(): void
    {
        Services::resetSingle('response');
        session()->destroy();
        $_SESSION = [];
        $_GET = [];
        $_POST = [];
        $_FILES = [];

        $db = \Config\Database::connect();
        if (! empty($this->createdDocIds)) {
            $db->table('product_documents')->whereIn('id', $this->createdDocIds)->delete();
            $this->createdDocIds = [];
        }

        if (! empty($this->createdProductIds)) {
            $db->table('wiki_content')->whereIn('pid', $this->createdProductIds)->delete();
            $db->table('wiki_subcategory')->whereIn('pid', $this->createdProductIds)->delete();
            $db->table('product_documents')->whereIn('product_id', $this->createdProductIds)->delete();
            $db->table('products')->whereIn('id', $this->createdProductIds)->delete();
            $this->createdProductIds = [];
        }

        foreach ($this->createdTempFiles as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }
        $this->createdTempFiles = [];

        parent::tearDown();
    }

    private function authenticateAdmin(): void
    {
        session()->set([
            'portal_admin_id'       => 1,
            'portal_admin_role'     => 'admin',
            'portal_admin_username' => 'admin_test',
        ]);
    }

    private function createRequest(string $method = 'GET', array $post = [], array $get = [], bool $isAjax = false, string $uriString = 'admin/documents'): IncomingRequest
    {
        $uri = new \CodeIgniter\HTTP\SiteURI(config('App'), $uriString);
        if (! empty($get)) {
            $uri->setQuery(http_build_query($get));
        }
        $request = new IncomingRequest(config('App'), $uri, null, new UserAgent());
        $request->setMethod($method);
        if (! empty($post)) {
            $request->setGlobal('post', $post);
        }
        if (! empty($get)) {
            $request->setGlobal('get', $get);
        }
        if ($isAjax) {
            $request->setHeader('X-Requested-With', 'XMLHttpRequest');
        }

        return $request;
    }

    public function testAdminDocumentsRequiresAdminAuth(): void
    {
        session()->remove(['portal_admin_id', 'portal_admin_role', 'portal_admin_username']);
        $_SESSION = [];

        $filter = new \App\Filters\AdminAuthFilter();
        $request = Services::incomingrequest();
        $result = $filter->before($request);

        $this->assertInstanceOf(\CodeIgniter\HTTP\RedirectResponse::class, $result);
        $this->assertTrue($result->hasHeader('Location'));
    }

    public function testAdminDocumentsIndexRendersForAuthenticatedAdmin(): void
    {
        $controller = new AdminDocumentation();
        $controller->initController(
            $this->createRequest('GET', [], [], false, 'admin/documents'),
            Services::response(),
            Services::logger()
        );

        $response = $controller->index();
        $this->assertIsString($response);

        // Header & Design Verification
        $this->assertStringContainsString('Documents Management', $response);
        $this->assertStringContainsString('Centralized repository for product manuals', $response);

        // 4 Dynamic Summary Cards
        $this->assertStringContainsString('Total Documents', $response);
        $this->assertStringContainsString('Active Documents', $response);
        $this->assertStringContainsString('Inactive / Disabled', $response);
        $this->assertStringContainsString('Products Covered', $response);

        // Filter Controls
        $this->assertStringContainsString('id="docSearchInput"', $response);
        $this->assertStringContainsString('id="docProductFilter"', $response);
        $this->assertStringContainsString('id="docTypeFilter"', $response);
        $this->assertStringContainsString('id="docStatusFilter"', $response);

        // Modals
        $this->assertStringContainsString('id="modalAddDocument"', $response);
        $this->assertStringContainsString('id="modalEditDocument"', $response);
        $this->assertStringContainsString('id="modalBulkUploadDocuments"', $response);
        $this->assertStringContainsString('id="modalDeleteDocument"', $response);

        // JavaScript Asset
        $this->assertStringContainsString('admin_documents.js', $response);
    }

    public function testAdminDocumentsDirectRouteMatchesQueryTabRoute(): void
    {
        // Route 1: admin/documents
        $controller1 = new AdminDocumentation();
        $controller1->initController(
            $this->createRequest('GET', [], [], false, 'admin/documents'),
            Services::response(),
            Services::logger()
        );
        $res1 = $controller1->index();

        // Route 2: admin/documentation?tab=documents
        Services::resetSingle('response');
        $controller2 = new AdminDocumentation();
        $controller2->initController(
            $this->createRequest('GET', [], ['tab' => 'documents'], false, 'admin/documentation'),
            Services::response(),
            Services::logger()
        );
        $res2 = $controller2->index();

        $this->assertIsString($res1);
        $this->assertIsString($res2);
        $this->assertStringContainsString('Documents Management', $res1);
        $this->assertStringContainsString('Documents Management', $res2);
    }

    public function testApiDocumentsReturnsFilteredJsonListAndStats(): void
    {
        $controller = new AdminDocumentation();
        $controller->initController(
            $this->createRequest('GET', [], ['product_id' => 1], true, 'admin/documentation/api/documents'),
            Services::response(),
            Services::logger()
        );

        $response = $controller->apiDocuments();
        $this->assertSame(200, $response->getStatusCode());
        $body = json_decode((string) $response->getBody(), true);

        $this->assertSame('success', $body['status']);
        $this->assertArrayHasKey('documents', $body);
        $this->assertArrayHasKey('stats', $body);
        $this->assertArrayHasKey('csrf_token', $body);
        $this->assertNotEmpty($body['csrf_token']);

        // Verify stats structure
        $this->assertArrayHasKey('total', $body['stats']);
        $this->assertArrayHasKey('active', $body['stats']);
        $this->assertArrayHasKey('inactive', $body['stats']);
        $this->assertArrayHasKey('products_with_docs', $body['stats']);

        // Verify document structure
        if (! empty($body['documents'])) {
            $firstDoc = $body['documents'][0];
            $this->assertArrayHasKey('id', $firstDoc);
            $this->assertArrayHasKey('title', $firstDoc);
            $this->assertArrayHasKey('file_name', $firstDoc);
            $this->assertArrayHasKey('doc_type_label', $firstDoc);
            $this->assertArrayHasKey('file_size_formatted', $firstDoc);
            $this->assertArrayHasKey('view_url', $firstDoc);
            $this->assertArrayHasKey('download_url', $firstDoc);
        }
    }

    public function testApiDocumentReturnsDocumentDetailsAndFormattedFields(): void
    {
        $docModel = model(ProductDocumentModel::class);
        $first = $docModel->first();
        $this->assertNotNull($first);

        $controller = new AdminDocumentation();
        $controller->initController(
            $this->createRequest('GET', [], [], true, 'admin/documentation/api/document/' . $first['id']),
            Services::response(),
            Services::logger()
        );

        $response = $controller->apiDocument((int) $first['id']);
        $this->assertSame(200, $response->getStatusCode());
        $body = json_decode((string) $response->getBody(), true);

        $this->assertSame('success', $body['status']);
        $this->assertArrayHasKey('document', $body);
        $doc = $body['document'];
        $this->assertSame((int) $first['id'], (int) $doc['id']);
        $this->assertArrayHasKey('file_size_formatted', $doc);
        $this->assertArrayHasKey('doc_type_label', $doc);
        $this->assertArrayHasKey('view_url', $doc);
        $this->assertArrayHasKey('download_url', $doc);
        $this->assertArrayHasKey('product_name', $doc);
    }

    public function testSaveDocumentValidationFailsOnMissingProductOrTitle(): void
    {
        $controller = new AdminDocumentation();
        $controller->initController(
            $this->createRequest('POST', ['product_id' => 0, 'title' => ''], [], true),
            Services::response(),
            Services::logger()
        );

        $response = $controller->saveDocument();
        $this->assertSame(400, $response->getStatusCode());
        $body = json_decode((string) $response->getBody(), true);
        $this->assertSame('error', $body['status']);
        $this->assertArrayHasKey('errors', $body);
        $this->assertArrayHasKey('product_id', $body['errors']);
        $this->assertArrayHasKey('title', $body['errors']);
    }

    public function testSaveDocumentValidationFailsOnMissingFileInCreateMode(): void
    {
        $controller = new AdminDocumentation();
        $controller->initController(
            $this->createRequest('POST', ['product_id' => 1, 'title' => 'Test Without File'], [], true),
            Services::response(),
            Services::logger()
        );

        $response = $controller->saveDocument();
        $this->assertSame(400, $response->getStatusCode());
        $body = json_decode((string) $response->getBody(), true);
        $this->assertSame('error', $body['status']);
        $this->assertArrayHasKey('errors', $body);
        $this->assertArrayHasKey('document_file', $body['errors']);
    }

    public function testSaveDocumentCreateModeUploadsFileAndCreatesRecord(): void
    {
        $tempDir = WRITEPATH . 'tests_media/';
        if (! is_dir($tempDir)) {
            mkdir($tempDir, 0775, true);
        }
        $testPdf = $tempDir . 'unit_test_doc_' . time() . '.pdf';
        file_put_contents($testPdf, '%PDF-1.4 Unit Test Dummy PDF Document');
        $this->createdTempFiles[] = $testPdf;

        $_FILES['document_file'] = [
            'name'     => basename($testPdf),
            'type'     => 'application/pdf',
            'size'     => filesize($testPdf),
            'tmp_name' => $testPdf,
            'error'    => UPLOAD_ERR_OK,
        ];
        service('superglobals')->setFilesArray($_FILES);

        $controller = new AdminDocumentation();
        $controller->initController(
            $this->createRequest('POST', [
                'product_id' => 1,
                'title'      => 'Unit Test Uploaded Manual',
                'doc_type'   => 'user_manual',
                'version'    => '2.1',
                'sort_order' => 5,
                'status'     => 1,
            ], [], true),
            Services::response(),
            Services::logger()
        );

        $response = $controller->saveDocument();
        $this->assertSame(200, $response->getStatusCode());
        $body = json_decode((string) $response->getBody(), true);

        $this->assertSame('success', $body['status']);
        $this->assertArrayHasKey('id', $body);
        $newId = (int) $body['id'];
        $this->createdDocIds[] = $newId;

        // Verify database record
        $docModel = model(ProductDocumentModel::class);
        $doc = $docModel->find($newId);
        $this->assertNotNull($doc);
        $this->assertSame('Unit Test Uploaded Manual', $doc['title']);
        $this->assertSame('user_manual', $doc['doc_type']);
        $this->assertSame('2.1', $doc['version']);
        $this->assertSame(1, (int) $doc['status']);

        // Verify physical file exists on disk
        $uploadedPath = WRITEPATH . $doc['file_path'];
        $this->assertFileExists($uploadedPath);
        $this->createdTempFiles[] = $uploadedPath;
    }

    public function testSaveDocumentEditModeUpdatesMetadataWithoutReplacingFile(): void
    {
        // Insert initial document
        $docModel = model(ProductDocumentModel::class);
        $docId = (int) $docModel->insert([
            'product_id'    => 1,
            'title'         => 'Original Document Title',
            'doc_type'      => 'datasheet',
            'file_name'     => 'original.pdf',
            'original_name' => 'original.pdf',
            'file_path'     => 'documents/brochure/original.pdf',
            'file_size'     => 1024,
            'file_ext'      => 'pdf',
            'mime_type'     => 'application/pdf',
            'version'       => '1.0',
            'sort_order'    => 1,
            'status'        => 1,
            'created_at'    => date('Y-m-d H:i:s'),
            'updated_at'    => date('Y-m-d H:i:s'),
        ], true);
        $this->createdDocIds[] = $docId;

        $_FILES = [];
        service('superglobals')->setFilesArray([]);

        $controller = new AdminDocumentation();
        $controller->initController(
            $this->createRequest('POST', [
                'id'         => $docId,
                'product_id' => 1,
                'title'      => 'Updated Document Title V2',
                'doc_type'   => 'datasheet',
                'version'    => '2.0',
                'sort_order' => 3,
                'status'     => 1,
            ], [], true),
            Services::response(),
            Services::logger()
        );

        $response = $controller->saveDocument();
        $this->assertSame(200, $response->getStatusCode());
        $body = json_decode((string) $response->getBody(), true);
        $this->assertSame('success', $body['status']);

        $updated = $docModel->find($docId);
        $this->assertSame('Updated Document Title V2', $updated['title']);
        $this->assertSame('2.0', $updated['version']);
        $this->assertSame(3, (int) $updated['sort_order']);
        $this->assertSame('documents/brochure/original.pdf', $updated['file_path']);
    }

    public function testSaveDocumentEditModeWithFileReplacementSafelyRetiresOldFile(): void
    {
        $tempDir = WRITEPATH . 'documents/assets/';
        if (! is_dir($tempDir)) {
            mkdir($tempDir, 0775, true);
        }
        $oldFile = $tempDir . 'unit_old_file_' . time() . '.txt';
        file_put_contents($oldFile, 'Old file content to be safely replaced');
        $this->createdTempFiles[] = $oldFile;

        $docModel = model(ProductDocumentModel::class);
        $docId = (int) $docModel->insert([
            'product_id'    => 1,
            'title'         => 'Doc with File Replacement',
            'doc_type'      => 'other',
            'file_name'     => basename($oldFile),
            'original_name' => 'old_file.txt',
            'file_path'     => 'documents/assets/' . basename($oldFile),
            'file_size'     => filesize($oldFile),
            'file_ext'      => 'txt',
            'mime_type'     => 'text/plain',
            'version'       => '1.0',
            'sort_order'    => 1,
            'status'        => 1,
            'created_at'    => date('Y-m-d H:i:s'),
            'updated_at'    => date('Y-m-d H:i:s'),
        ], true);
        $this->createdDocIds[] = $docId;
        $this->assertFileExists($oldFile);

        // Prepare new replacement file
        $mediaDir = WRITEPATH . 'tests_media/';
        if (! is_dir($mediaDir)) {
            mkdir($mediaDir, 0775, true);
        }
        $newFile = $mediaDir . 'unit_replacement_new_' . time() . '.txt';
        file_put_contents($newFile, 'Brand new replacement content');
        $this->createdTempFiles[] = $newFile;

        $_FILES['document_file'] = [
            'name'     => basename($newFile),
            'type'     => 'text/plain',
            'size'     => filesize($newFile),
            'tmp_name' => $newFile,
            'error'    => UPLOAD_ERR_OK,
        ];
        service('superglobals')->setFilesArray($_FILES);

        $controller = new AdminDocumentation();
        $controller->initController(
            $this->createRequest('POST', [
                'id'         => $docId,
                'product_id' => 1,
                'title'      => 'Doc After File Replacement',
                'doc_type'   => 'other',
                'version'    => '2.0',
            ], [], true),
            Services::response(),
            Services::logger()
        );

        $response = $controller->saveDocument();
        $this->assertSame(200, $response->getStatusCode());
        $body = json_decode((string) $response->getBody(), true);
        $this->assertSame('success', $body['status']);

        // Verify database updated to new file
        $updatedDoc = $docModel->find($docId);
        $this->assertSame(basename($newFile), $updatedDoc['file_name']);

        // Verify new physical file exists in documents/assets/
        $newFull = WRITEPATH . $updatedDoc['file_path'];
        $this->assertFileExists($newFull);
        $this->createdTempFiles[] = $newFull;

        // Verify old physical file was cleanly retired
        $this->assertFileDoesNotExist($oldFile);
    }

    public function testToggleDocumentStatusUpdatesStatusAndTimestamp(): void
    {
        $docModel = model(ProductDocumentModel::class);
        $docId = (int) $docModel->insert([
            'product_id'    => 1,
            'title'         => 'Toggle Status Test Document',
            'doc_type'      => 'other',
            'file_name'     => 'toggle.pdf',
            'original_name' => 'toggle.pdf',
            'file_path'     => 'documents/assets/toggle.pdf',
            'file_size'     => 1024,
            'file_ext'      => 'pdf',
            'mime_type'     => 'application/pdf',
            'version'       => '1.0',
            'sort_order'    => 1,
            'status'        => 1,
            'created_at'    => date('Y-m-d H:i:s'),
            'updated_at'    => date('Y-m-d H:i:s'),
        ], true);
        $this->createdDocIds[] = $docId;

        $controller = new AdminDocumentation();
        $controller->initController(
            $this->createRequest('POST', ['id' => $docId], [], true),
            Services::response(),
            Services::logger()
        );

        // 1. Toggle from 1 (active) to 0 (disabled)
        $response1 = $controller->toggleDocumentStatus();
        $this->assertSame(200, $response1->getStatusCode());
        $body1 = json_decode((string) $response1->getBody(), true);
        $this->assertSame('success', $body1['status']);
        $this->assertSame(0, (int) $body1['doc_status']);
        $this->assertArrayHasKey('stats', $body1);
        $this->assertSame(0, (int) $docModel->find($docId)['status']);

        // 2. Toggle from 0 (disabled) back to 1 (active)
        Services::resetSingle('response');
        $controller2 = new AdminDocumentation();
        $controller2->initController(
            $this->createRequest('POST', ['id' => $docId], [], true),
            Services::response(),
            Services::logger()
        );
        $response2 = $controller2->toggleDocumentStatus();
        $this->assertSame(200, $response2->getStatusCode());
        $body2 = json_decode((string) $response2->getBody(), true);
        $this->assertSame('success', $body2['status']);
        $this->assertSame(1, (int) $body2['doc_status']);
        $this->assertSame(1, (int) $docModel->find($docId)['status']);
    }

    public function testDeleteDocumentSafelyRemovesRecordAndUnlinksFileWithoutTouchingProductsOrWiki(): void
    {
        $db = \Config\Database::connect();
        $productModel = new ProductModel();
        $docModel = model(ProductDocumentModel::class);

        // 1. Create temporary product
        $prodCode = 'UNIT-SAFE-PROD-' . time();
        $prodId = (int) $productModel->insert([
            'pro_name'    => $prodCode,
            'title'       => 'Product Protected During Doc Delete',
            'pro_cat'     => '1',
            'status'      => 1,
            'row_created' => date('d/m/Y h:i:sa'),
            'image'       => 'default.png',
        ], true);
        $this->createdProductIds[] = $prodId;

        // 2. Create linked Wiki article
        $artId = (int) $db->table('wiki_content')->insert([
            'pid'               => $prodId,
            'wiki_category'     => 1,
            'wiki_subcategory'  => '1',
            'title'             => 'Protected Wiki Article for ' . $prodCode,
            'slug'              => 'protected-' . strtolower($prodCode),
            'meta_description'  => 'Meta desc',
            'short_description' => 'Short overview',
            'discription'       => '<p>Valuable content</p>',
            'status'            => 1,
            'created_on'        => date('d/m/Y h:i:sa'),
        ]);

        // 3. Create disposable physical file and document record
        $tempDir = WRITEPATH . 'documents/assets/';
        if (! is_dir($tempDir)) {
            mkdir($tempDir, 0775, true);
        }
        $tempFile = $tempDir . 'unit_safe_delete_doc_' . time() . '.txt';
        file_put_contents($tempFile, 'Disposable document file');
        $this->createdTempFiles[] = $tempFile;

        $docId = (int) $docModel->insert([
            'product_id'    => $prodId,
            'title'         => 'Disposable Document',
            'doc_type'      => 'other',
            'file_name'     => basename($tempFile),
            'original_name' => 'disposable.txt',
            'file_path'     => 'documents/assets/' . basename($tempFile),
            'file_size'     => filesize($tempFile),
            'file_ext'      => 'txt',
            'mime_type'     => 'text/plain',
            'version'       => '1.0',
            'sort_order'    => 1,
            'status'        => 1,
            'created_at'    => date('Y-m-d H:i:s'),
            'updated_at'    => date('Y-m-d H:i:s'),
        ], true);

        $this->assertFileExists($tempFile);

        // 4. Delete the document
        $controller = new AdminDocumentation();
        $controller->initController(
            $this->createRequest('POST', ['id' => $docId], [], true),
            Services::response(),
            Services::logger()
        );

        $response = $controller->deleteDocument();
        $this->assertSame(200, $response->getStatusCode());
        $body = json_decode((string) $response->getBody(), true);
        $this->assertSame('success', $body['status']);
        $this->assertArrayHasKey('stats', $body);

        // Document record must be deleted
        $this->assertNull($docModel->find($docId));

        // Physical file must be unlinked
        $this->assertFileDoesNotExist($tempFile);

        // PRODUCT MUST REMAIN 100% INTACT
        $survivingProd = $productModel->find($prodId);
        $this->assertNotNull($survivingProd);
        $this->assertSame($prodCode, $survivingProd['pro_name']);

        // WIKI ARTICLE MUST REMAIN 100% INTACT
        $survivingArticle = $db->table('wiki_content')->where('pid', $prodId)->get()->getRowArray();
        $this->assertNotNull($survivingArticle);
        $this->assertSame('Protected Wiki Article for ' . $prodCode, $survivingArticle['title']);
    }

    public function testSafeDeletePreservesSharedPhysicalFileWhenOtherDocumentReferencesIt(): void
    {
        $tempDir = WRITEPATH . 'documents/assets/';
        if (! is_dir($tempDir)) {
            mkdir($tempDir, 0775, true);
        }
        $sharedFile = $tempDir . 'unit_shared_doc_' . time() . '.txt';
        file_put_contents($sharedFile, 'Shared file content referenced by Doc A and Doc B');
        $this->createdTempFiles[] = $sharedFile;

        $docModel = model(ProductDocumentModel::class);
        $sharedRelPath = 'documents/assets/' . basename($sharedFile);

        // Create Doc A
        $docA = (int) $docModel->insert([
            'product_id'    => 1,
            'title'         => 'Doc A (Shared File)',
            'doc_type'      => 'other',
            'file_name'     => basename($sharedFile),
            'original_name' => 'shared.txt',
            'file_path'     => $sharedRelPath,
            'file_size'     => filesize($sharedFile),
            'file_ext'      => 'txt',
            'mime_type'     => 'text/plain',
            'version'       => '1.0',
            'sort_order'    => 1,
            'status'        => 1,
            'created_at'    => date('Y-m-d H:i:s'),
            'updated_at'    => date('Y-m-d H:i:s'),
        ], true);
        $this->createdDocIds[] = $docA;

        // Create Doc B referencing the exact same file
        $docB = (int) $docModel->insert([
            'product_id'    => 1,
            'title'         => 'Doc B (Shared File)',
            'doc_type'      => 'other',
            'file_name'     => basename($sharedFile),
            'original_name' => 'shared.txt',
            'file_path'     => $sharedRelPath,
            'file_size'     => filesize($sharedFile),
            'file_ext'      => 'txt',
            'mime_type'     => 'text/plain',
            'version'       => '1.0',
            'sort_order'    => 2,
            'status'        => 1,
            'created_at'    => date('Y-m-d H:i:s'),
            'updated_at'    => date('Y-m-d H:i:s'),
        ], true);
        $this->createdDocIds[] = $docB;

        $this->assertFileExists($sharedFile);

        // Delete Doc A -> Physical file must NOT be unlinked because Doc B still references it!
        $controller = new AdminDocumentation();
        $controller->initController(
            $this->createRequest('POST', ['id' => $docA], [], true),
            Services::response(),
            Services::logger()
        );
        $response = $controller->deleteDocument();
        $this->assertSame(200, $response->getStatusCode());

        $this->assertNull($docModel->find($docA));
        $this->assertNotNull($docModel->find($docB));
        $this->assertFileExists($sharedFile, 'Physical file must remain because Doc B still references it');

        // Delete Doc B -> Physical file should now be safely unlinked
        Services::resetSingle('response');
        $controller2 = new AdminDocumentation();
        $controller2->initController(
            $this->createRequest('POST', ['id' => $docB], [], true),
            Services::response(),
            Services::logger()
        );
        $response2 = $controller2->deleteDocument();
        $this->assertSame(200, $response2->getStatusCode());

        $this->assertNull($docModel->find($docB));
        $this->assertFileDoesNotExist($sharedFile, 'Physical file must now be safely unlinked');
    }
}
