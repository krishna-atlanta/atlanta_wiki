<?php

namespace Tests\Unit;

use App\Controllers\AdminDocumentation;
use App\Models\ProductDocumentModel;
use App\Models\ProductModel;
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
final class AdminProductManagementTest extends CIUnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Services::resetSingle('response');
        $this->authenticateAdmin();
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

    private function createRequest(string $method = 'GET', array $post = [], array $get = [], bool $isAjax = false, array $files = []): IncomingRequest
    {
        $uri = new URI(site_url('admin/documentation'));
        $request = new IncomingRequest(config('App'), $uri, null, new UserAgent());
        $request->setMethod($method);
        if (! empty($post)) {
            $request->setGlobal('post', $post);
        }
        if (! empty($get)) {
            $request->setGlobal('get', $get);
        }
        if (! empty($files)) {
            $request->setGlobal('files', $files);
        }
        if ($isAjax) {
            $request->setHeader('X-Requested-With', 'XMLHttpRequest');
        }

        return $request;
    }

    public function testProductsTabRendersSuccessfully(): void
    {
        $controller = new AdminDocumentation();
        $controller->initController(
            $this->createRequest('GET', [], ['tab' => 'products']),
            Services::response(),
            Services::logger()
        );

        $response = $controller->index();
        $this->assertIsString($response);
        $this->assertStringContainsString('Add New Hardware Product', $response);
        $this->assertStringContainsString('id="products_table"', $response);
        $this->assertStringContainsString('modalAddProduct', $response);
        $this->assertStringContainsString('modalEditProduct', $response);
    }

    public function testSaveProductValidationFailsOnMissingFields(): void
    {
        $controller = new AdminDocumentation();
        $controller->initController(
            $this->createRequest('POST', ['pro_name' => '', 'title' => '', 'pro_cat' => ''], [], true),
            Services::response(),
            Services::logger()
        );

        $response = $controller->saveProduct();
        $this->assertSame(400, $response->getStatusCode());
        $body = json_decode($response->getBody(), true);
        $this->assertSame('error', $body['status']);
        $this->assertStringContainsString('required', strtolower($body['message']));
    }

    public function testSaveProductPreventsDuplicateCode(): void
    {
        $productModel = new ProductModel();
        $existing = $productModel->first();
        $this->assertNotNull($existing);

        $controller = new AdminDocumentation();
        $controller->initController(
            $this->createRequest('POST', [
                'pro_name' => $existing['pro_name'],
                'title'    => 'New Duplicate Test Product',
                'pro_cat'  => '1',
            ], [], true),
            Services::response(),
            Services::logger()
        );

        $response = $controller->saveProduct();
        $this->assertSame(400, $response->getStatusCode());
        $body = json_decode($response->getBody(), true);
        $this->assertSame('error', $body['status']);
        $this->assertStringContainsString('already exists', $body['message']);
    }

    public function testProductLifecycleCreateEditToggleDelete(): void
    {
        $productModel = new ProductModel();
        $testCode = 'TEST-UNIT-' . time();

        // 1. Create Product
        $controller = new AdminDocumentation();
        $controller->initController(
            $this->createRequest('POST', [
                'pro_name'         => $testCode,
                'title'            => 'Test Automated Product Unit',
                'pro_cat'          => '1',
                'pro_tech'         => 'TestTech',
                'type'             => 'Hardware',
                'position'         => '99',
                'status'           => 1,
                'description'      => 'Test description',
                'meta_description' => 'Test meta description',
            ], [], true),
            Services::response(),
            Services::logger()
        );

        $response = $controller->saveProduct();
        $this->assertSame(200, $response->getStatusCode());
        $body = json_decode($response->getBody(), true);
        $this->assertSame('success', $body['status']);
        $createdId = (int) $body['id'];
        $this->assertGreaterThan(0, $createdId);

        // Verify product in database
        $createdProd = $productModel->find($createdId);
        $this->assertNotNull($createdProd);
        $this->assertSame($testCode, $createdProd['pro_name']);
        $this->assertSame('Test Automated Product Unit', $createdProd['title']);
        $this->assertSame(1, (int) $createdProd['status']);

        // 2. ApiProduct lookup
        Services::resetSingle('response');
        $controller = new AdminDocumentation();
        $controller->initController(
            $this->createRequest('GET', [], [], true),
            Services::response(),
            Services::logger()
        );
        $apiResponse = $controller->apiProduct($createdId);
        $apiBody = json_decode($apiResponse->getBody(), true);
        $this->assertSame('success', $apiBody['status']);
        $this->assertSame($testCode, $apiBody['product']['pro_name']);

        // 3. Edit Product
        Services::resetSingle('response');
        $controller = new AdminDocumentation();
        $controller->initController(
            $this->createRequest('POST', [
                'id'       => $createdId,
                'pro_name' => $testCode,
                'title'    => 'Updated Test Product Unit Title',
                'pro_cat'  => '1',
                'status'   => 1,
            ], [], true),
            Services::response(),
            Services::logger()
        );

        $editResponse = $controller->saveProduct();
        $this->assertSame(200, $editResponse->getStatusCode());
        $updatedProd = $productModel->find($createdId);
        $this->assertSame('Updated Test Product Unit Title', $updatedProd['title']);

        // 4. Toggle Product Status
        Services::resetSingle('response');
        $controller = new AdminDocumentation();
        $controller->initController(
            $this->createRequest('POST', ['id' => $createdId], [], true),
            Services::response(),
            Services::logger()
        );

        $toggleResponse = $controller->toggleProductStatus();
        $this->assertSame(200, $toggleResponse->getStatusCode());
        $toggleBody = json_decode($toggleResponse->getBody(), true);
        $this->assertSame(0, $toggleBody['product_status']);
        $toggledProd = $productModel->find($createdId);
        $this->assertSame(0, (int) $toggledProd['status']);

        // Toggle back to active
        Services::resetSingle('response');
        $controller = new AdminDocumentation();
        $controller->initController(
            $this->createRequest('POST', ['id' => $createdId], [], true),
            Services::response(),
            Services::logger()
        );
        $toggleResponse2 = $controller->toggleProductStatus();
        $toggleBody2 = json_decode($toggleResponse2->getBody(), true);
        $this->assertSame(1, $toggleBody2['product_status']);

        // 5. Delete Product
        Services::resetSingle('response');
        $controller = new AdminDocumentation();
        $controller->initController(
            $this->createRequest('POST', ['id' => $createdId], [], true),
            Services::response(),
            Services::logger()
        );

        $delResponse = $controller->deleteProduct();
        $this->assertSame(200, $delResponse->getStatusCode());
        $delBody = json_decode($delResponse->getBody(), true);
        $this->assertSame('success', $delBody['status']);

        $deletedProd = $productModel->find($createdId);
        $this->assertNull($deletedProd);
    }

    public function testProductDeletionSafeguardSoftDeletesWhenContentExists(): void
    {
        $db = \Config\Database::connect();
        $productModel = new ProductModel();
        $docModel = new ProductDocumentModel();
        $testCode = 'SAFE-DEL-' . time();

        $pid = (int) $productModel->insert([
            'pro_name'    => $testCode,
            'title'       => 'Safe Deletion Test Product',
            'pro_cat'     => '1',
            'status'      => 1,
            'row_created' => date('d/m/Y h:i:sa'),
            'image'       => 'default.png',
        ]);

        $wcId = $db->table('wiki_content')->insert([
            'pid'               => $pid,
            'wiki_category'     => 1,
            'wiki_subcategory'  => '1',
            'title'             => 'Safe Article for ' . $testCode,
            'slug'              => 'safe-' . strtolower($testCode),
            'meta_description'  => 'Meta desc',
            'short_description' => 'Short overview',
            'discription'       => '<p>Valuable technical content</p>',
            'status'            => 1,
            'created_on'        => date('d/m/Y h:i:sa'),
        ]);

        $docId = $docModel->insert([
            'product_id'    => $pid,
            'title'         => 'Device Manual',
            'doc_type'      => 'user_manual',
            'file_name'     => 'manual.pdf',
            'original_name' => 'manual.pdf',
            'file_path'     => 'documents/manual/safe_manual.pdf',
            'file_size'     => 1024,
            'file_ext'      => 'pdf',
            'mime_type'     => 'application/pdf',
            'version'       => '1.0',
            'status'        => 1,
            'created_at'    => date('Y-m-d H:i:s'),
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);

        // 1. Delete without force -> MUST soft-delete (status = 0) and preserve content!
        $controller = new AdminDocumentation();
        $controller->initController(
            $this->createRequest('POST', ['id' => $pid], [], true),
            Services::response(),
            Services::logger()
        );

        $response = $controller->deleteProduct();
        $this->assertSame(200, $response->getStatusCode());
        $body = json_decode($response->getBody(), true);
        $this->assertSame('success', $body['status']);
        $this->assertSame('soft_delete', $body['action']);
        $this->assertSame(0, (int) $body['product_status']);

        // Verify product still exists in DB but is disabled
        $prodAfter = $productModel->find($pid);
        $this->assertNotNull($prodAfter, 'Product must NOT be deleted from DB on soft-delete.');
        $this->assertSame(0, (int) $prodAfter['status']);

        // Verify wiki article and document are 100% intact
        $articleAfter = $db->table('wiki_content')->where('pid', $pid)->get()->getRowArray();
        $this->assertNotNull($articleAfter, 'Wiki content must remain intact.');
        $docAfter = $docModel->find($docId);
        $this->assertNotNull($docAfter, 'Product document must remain intact.');

        // 2. Delete WITH force = 1 -> Permitted hard delete
        Services::resetSingle('response');
        $controller = new AdminDocumentation();
        $controller->initController(
            $this->createRequest('POST', ['id' => $pid, 'force' => 1], [], true),
            Services::response(),
            Services::logger()
        );

        $forceResp = $controller->deleteProduct();
        $this->assertSame(200, $forceResp->getStatusCode());
        $forceBody = json_decode($forceResp->getBody(), true);
        $this->assertSame('hard_delete', $forceBody['action']);

        $this->assertNull($productModel->find($pid));
        $this->assertSame(0, $db->table('wiki_content')->where('pid', $pid)->countAllResults());
        $this->assertNull($docModel->find($docId));
    }

    public function testDocumentStatusToggleAndApiLookup(): void
    {
        $docModel = new ProductDocumentModel();
        $firstDoc = $docModel->first();
        $this->assertNotNull($firstDoc);
        $docId = (int) $firstDoc['id'];
        $origStatus = (int) $firstDoc['status'];

        // 1. ApiDocument
        $controller = new AdminDocumentation();
        $controller->initController(
            $this->createRequest('GET', [], [], true),
            Services::response(),
            Services::logger()
        );

        $apiResp = $controller->apiDocument($docId);
        $this->assertSame(200, $apiResp->getStatusCode());
        $apiData = json_decode($apiResp->getBody(), true);
        $this->assertSame('success', $apiData['status']);
        $this->assertSame($docId, (int) $apiData['document']['id']);

        // 2. Toggle Status
        Services::resetSingle('response');
        $controller = new AdminDocumentation();
        $controller->initController(
            $this->createRequest('POST', ['id' => $docId], [], true),
            Services::response(),
            Services::logger()
        );

        $toggleResp = $controller->toggleDocumentStatus();
        $this->assertSame(200, $toggleResp->getStatusCode());
        $toggleData = json_decode($toggleResp->getBody(), true);
        $expectedNewStatus = $origStatus === 1 ? 0 : 1;
        $this->assertSame($expectedNewStatus, (int) $toggleData['doc_status']);

        // Restore status
        Services::resetSingle('response');
        $controller = new AdminDocumentation();
        $controller->initController(
            $this->createRequest('POST', ['id' => $docId], [], true),
            Services::response(),
            Services::logger()
        );
        $controller->toggleDocumentStatus();
        $restoredDoc = $docModel->find($docId);
        $this->assertSame($origStatus, (int) $restoredDoc['status']);
    }

    public function testSafeDeleteDocumentPreservesSharedPhysicalFile(): void
    {
        $docModel = new ProductDocumentModel();
        $now = date('Y-m-d H:i:s');
        $sharedPath = 'documents/assets/test_shared_file_unit.txt';
        $fullTestPath = WRITEPATH . $sharedPath;

        if (! is_dir(dirname($fullTestPath))) {
            mkdir(dirname($fullTestPath), 0755, true);
        }
        file_put_contents($fullTestPath, 'Shared test content for safety deletion verification');

        // Insert Doc A
        $docA = $docModel->insert([
            'product_id'    => 1,
            'title'         => 'Doc A Shared',
            'doc_type'      => 'other',
            'file_name'     => 'test_shared_file_unit.txt',
            'original_name' => 'test_shared_file_unit.txt',
            'file_path'     => $sharedPath,
            'file_size'     => filesize($fullTestPath),
            'file_ext'      => 'txt',
            'mime_type'     => 'text/plain',
            'version'       => '1.0',
            'status'        => 1,
            'created_at'    => $now,
            'updated_at'    => $now,
        ]);

        // Insert Doc B referencing the same physical file
        $docB = $docModel->insert([
            'product_id'    => 2,
            'title'         => 'Doc B Shared',
            'doc_type'      => 'other',
            'file_name'     => 'test_shared_file_unit.txt',
            'original_name' => 'test_shared_file_unit.txt',
            'file_path'     => $sharedPath,
            'file_size'     => filesize($fullTestPath),
            'file_ext'      => 'txt',
            'mime_type'     => 'text/plain',
            'version'       => '1.0',
            'status'        => 1,
            'created_at'    => $now,
            'updated_at'    => $now,
        ]);

        // Delete Doc A - should NOT delete physical file because Doc B still references it!
        $controller = new AdminDocumentation();
        $controller->initController(
            $this->createRequest('POST', ['id' => $docA], [], true),
            Services::response(),
            Services::logger()
        );

        $delResp = $controller->deleteDocument();
        $this->assertSame(200, $delResp->getStatusCode());
        $this->assertNull($docModel->find($docA));
        $this->assertFileExists($fullTestPath, 'Physical file must NOT be deleted when Doc B still references it!');

        // Delete Doc B - should safely remove the physical file because no other record references it
        Services::resetSingle('response');
        $controller = new AdminDocumentation();
        $controller->initController(
            $this->createRequest('POST', ['id' => $docB], [], true),
            Services::response(),
            Services::logger()
        );

        $delResp2 = $controller->deleteDocument();
        $this->assertSame(200, $delResp2->getStatusCode());
        $this->assertNull($docModel->find($docB));
        $this->assertFileDoesNotExist($fullTestPath, 'Physical file should be safely unlinked once all referencing records are deleted.');
    }

    public function testSaveProductReturnsFieldSpecificErrors(): void
    {
        $controller = new AdminDocumentation();
        $controller->initController(
            $this->createRequest('POST', ['pro_name' => '', 'title' => '', 'pro_cat' => ''], [], true),
            Services::response(),
            Services::logger()
        );

        $response = $controller->saveProduct();
        $this->assertSame(400, $response->getStatusCode());
        $body = json_decode($response->getBody(), true);
        $this->assertSame('error', $body['status']);
        $this->assertArrayHasKey('errors', $body);
        $this->assertArrayHasKey('pro_name', $body['errors']);
        $this->assertArrayHasKey('title', $body['errors']);
        $this->assertArrayHasKey('pro_cat', $body['errors']);
    }

    public function testEditProductFailsIfNotFound(): void
    {
        $controller = new AdminDocumentation();
        $controller->initController(
            $this->createRequest('POST', [
                'id'       => 999999,
                'pro_name' => 'NON-EXISTENT-PROD',
                'title'    => 'Non Existent Title',
                'pro_cat'  => '2',
            ], [], true),
            Services::response(),
            Services::logger()
        );

        $response = $controller->saveProduct();
        $this->assertSame(404, $response->getStatusCode());
        $body = json_decode($response->getBody(), true);
        $this->assertSame('error', $body['status']);
        $this->assertStringContainsString('not found', strtolower($body['message']));
    }

    public function testApiProductReturnsCategoryNameAndCsrf(): void
    {
        $productModel = new ProductModel();
        $prod = $productModel->first();
        $this->assertNotNull($prod);

        $controller = new AdminDocumentation();
        $controller->initController(
            $this->createRequest('GET', [], [], true),
            Services::response(),
            Services::logger()
        );

        $response = $controller->apiProduct((int) $prod['id']);
        $this->assertSame(200, $response->getStatusCode());
        $body = json_decode($response->getBody(), true);
        $this->assertSame('success', $body['status']);
        $this->assertArrayHasKey('product', $body);
        $this->assertArrayHasKey('category_name', $body['product']);
        $this->assertArrayHasKey('csrf_token', $body);
        $this->assertNotEmpty($body['csrf_token']);
    }

    public function testApiCsrfReturnsToken(): void
    {
        $controller = new AdminDocumentation();
        $controller->initController(
            $this->createRequest('GET', [], [], true),
            Services::response(),
            Services::logger()
        );

        $response = $controller->apiCsrf();
        $this->assertSame(200, $response->getStatusCode());
        $body = json_decode($response->getBody(), true);
        $this->assertSame('success', $body['status']);
        $this->assertArrayHasKey('csrf_token', $body);
        $this->assertNotEmpty($body['csrf_token']);
    }

    public function testProductSoftDeleteSafeguardWhenAlreadyDisabled(): void
    {
        $db = \Config\Database::connect();
        $productModel = new ProductModel();
        $testCode = 'SAFE-DIS-' . time();

        $pid = (int) $productModel->insert([
            'pro_name'    => $testCode,
            'title'       => 'Disabled Product with Content',
            'pro_cat'     => '2',
            'status'      => 0, // already disabled
            'row_created' => date('d/m/Y h:i:sa'),
            'image'       => 'default.png',
        ]);

        $db->table('wiki_content')->insert([
            'pid'               => $pid,
            'wiki_category'     => 1,
            'wiki_subcategory'  => '1',
            'title'             => 'Article for ' . $testCode,
            'slug'              => 'art-' . strtolower($testCode),
            'meta_description'  => 'Meta desc',
            'short_description' => 'Short overview',
            'discription'       => '<p>Valuable content</p>',
            'status'            => 1,
            'created_on'        => date('d/m/Y h:i:sa'),
        ]);

        $controller = new AdminDocumentation();
        $controller->initController(
            $this->createRequest('POST', ['id' => $pid], [], true),
            Services::response(),
            Services::logger()
        );

        $response = $controller->deleteProduct();
        $this->assertSame(200, $response->getStatusCode());
        $body = json_decode($response->getBody(), true);
        $this->assertSame('success', $body['status']);
        $this->assertSame('soft_delete', $body['action']);
        $this->assertSame(0, (int) $body['product_status']);
        $this->assertStringContainsString('Cannot permanently delete', $body['message']);

        // Clean up test records
        $db->table('wiki_content')->where('pid', $pid)->delete();
        $productModel->delete($pid);
    }

    public function testSaveProductWithImageUploadUpdatesProductImage(): void
    {
        $tempDir = WRITEPATH . 'tests_media/';
        if (! is_dir($tempDir)) {
            mkdir($tempDir, 0775, true);
        }
        $pngPath = $tempDir . 'product_test_upload.png';
        $im = imagecreatetruecolor(20, 20);
        imagepng($im, $pngPath);
        imagedestroy($im);

        $_FILES['product_image'] = [
            'name'     => 'product_test_upload.png',
            'type'     => 'image/png',
            'size'     => filesize($pngPath),
            'tmp_name' => $pngPath,
            'error'    => UPLOAD_ERR_OK,
        ];
        service('superglobals')->setFilesArray($_FILES);

        $testCode = 'TEST-IMG-' . time();
        $controller = new AdminDocumentation();
        $controller->initController(
            $this->createRequest('POST', [
                'pro_name' => $testCode,
                'title'    => 'Image Upload Test Product',
                'pro_cat'  => '2',
            ], [], true),
            Services::response(),
            Services::logger()
        );

        $response = $controller->saveProduct();
        $this->assertSame(200, $response->getStatusCode());
        $body = json_decode($response->getBody(), true);
        $this->assertSame('success', $body['status']);
        $createdId = (int) $body['id'];

        $productModel = new ProductModel();
        $prod = $productModel->find($createdId);
        $this->assertNotNull($prod);
        $this->assertNotSame('default.png', $prod['image']);
        $this->assertStringContainsString('product_test_upload', $prod['image']);

        $firstImage = $prod['image'];

        // 2. Edit existing product and replace the image
        $replacePngPath = $tempDir . 'product_test_replacement.png';
        $im2 = imagecreatetruecolor(30, 30);
        imagepng($im2, $replacePngPath);
        imagedestroy($im2);

        $_FILES['product_image'] = [
            'name'     => 'product_test_replacement.png',
            'type'     => 'image/png',
            'size'     => filesize($replacePngPath),
            'tmp_name' => $replacePngPath,
            'error'    => UPLOAD_ERR_OK,
        ];
        service('superglobals')->setFilesArray($_FILES);

        Services::resetSingle('response');
        $controller = new AdminDocumentation();
        $controller->initController(
            $this->createRequest('POST', [
                'id'       => $createdId,
                'pro_name' => $testCode,
                'title'    => 'Image Replaced Test Product Title',
                'pro_cat'  => '2',
            ], [], true),
            Services::response(),
            Services::logger()
        );

        $editResponse = $controller->saveProduct();
        $this->assertSame(200, $editResponse->getStatusCode());
        $editBody = json_decode($editResponse->getBody(), true);
        $this->assertSame('success', $editBody['status']);

        $updatedProd = $productModel->find($createdId);
        $this->assertNotNull($updatedProd);
        $this->assertNotSame($firstImage, $updatedProd['image']);
        $this->assertStringContainsString('product_test_replacement', $updatedProd['image']);

        // Verify old image was cleaned up
        $firstImagePath = FCPATH . 'assets/images/products/' . $firstImage;
        $this->assertFileDoesNotExist($firstImagePath, 'Old product image must be cleaned up on replacement.');

        // Clean up replacement file
        $secondImagePath = FCPATH . 'assets/images/products/' . $updatedProd['image'];
        if (is_file($secondImagePath)) {
            @unlink($secondImagePath);
        }
        if (is_file($replacePngPath)) {
            @unlink($replacePngPath);
        }
        if (is_file($pngPath)) {
            @unlink($pngPath);
        }
        unset($_FILES['product_image']);
        $productModel->delete($createdId);
    }
}
