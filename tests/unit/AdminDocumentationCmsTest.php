<?php

namespace Tests\Unit;

use App\Controllers\AdminDocumentation;
use App\Models\ProductCategoryModel;
use App\Models\ProductModel;
use App\Models\WikiCategoryModel;
use App\Models\WikiContentModel;
use App\Models\WikiSubcategoryModel;
use App\Services\ImageUploadService;
use CodeIgniter\Config\Services;
use CodeIgniter\HTTP\Files\UploadedFile;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\URI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class AdminDocumentationCmsTest extends CIUnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Services::resetSingle('response');
    }

    private function authenticateAdmin(): void
    {
        $_SESSION['portal_admin_id'] = 1;
        $_SESSION['portal_admin_role'] = 'admin';
        session()->set([
            'portal_admin_id'   => 1,
            'portal_admin_role' => 'admin',
        ]);
    }

    private function deauthenticateAdmin(): void
    {
        unset($_SESSION['portal_admin_id'], $_SESSION['portal_admin_role']);
        session()->remove(['portal_admin_id', 'portal_admin_role']);
    }

    public function testExistingDataCountsArePreserved(): void
    {
        $catModel = new WikiCategoryModel();
        $subModel = new WikiSubcategoryModel();
        $contentModel = new WikiContentModel();
        $productModel = new ProductModel();
        $prodCatModel = new ProductCategoryModel();

        // Baseline counts recorded before CMS changes:
        // wiki_category >= 12
        // wiki_subcategory >= 181
        // wiki_content >= 171
        // products >= 61
        // product_categories >= 9

        $catCount = $catModel->countAllResults();
        $subCount = $subModel->countAllResults();
        $contentCount = $contentModel->countAllResults();
        $prodCount = $productModel->countAllResults();
        $prodCatCount = $prodCatModel->countAllResults();

        fwrite(STDOUT, sprintf(
            "\n[RECORD COUNTS AFTER]\nwiki_category: %d\nwiki_subcategory: %d\nwiki_content: %d\nproducts: %d\nproduct_categories: %d\n",
            $catCount,
            $subCount,
            $contentCount,
            $prodCount,
            $prodCatCount
        ));

        $this->assertGreaterThanOrEqual(12, $catCount);
        $this->assertGreaterThanOrEqual(181, $subCount);
        $this->assertGreaterThanOrEqual(171, $contentCount);
        $this->assertGreaterThanOrEqual(61, $prodCount);
        $this->assertGreaterThanOrEqual(9, $prodCatCount);
    }

    public function testCreateArticleWithValidRelationship(): void
    {
        $this->authenticateAdmin();

        $subModel = new WikiSubcategoryModel();
        $firstSub = $subModel->where('status', 1)->first();
        $this->assertNotNull($firstSub);

        $prodId = (int) $firstSub['pid'];
        $catId = (int) $firstSub['wiki_category'];
        $subId = (int) $firstSub['id'];

        $uniqueTitle = 'Test CMS Article ' . bin2hex(random_bytes(4));

        $request = Services::incomingrequest(null, false);
        $request->setMethod('POST');
        $request->setGlobal('post', [
            'pid'               => $prodId,
            'wiki_category'     => $catId,
            'wiki_subcategory'  => $subId,
            'title'             => $uniqueTitle,
            'slug'              => '',
            'short_description' => 'Test summary for unit testing',
            'discription'       => '<p>Test documentation content with <strong>bold</strong> text.</p>',
            'sort_order'        => 5,
            'status'            => 1,
        ]);

        $controller = new AdminDocumentation();
        $controller->initController($request, Services::response(), Services::logger());

        $response = $controller->saveContent();
        $this->assertTrue($response->getStatusCode() === 302 || $response->getStatusCode() === 200);

        $contentModel = new WikiContentModel();
        $created = $contentModel->where('title', $uniqueTitle)->first();
        $this->assertNotNull($created);
        $this->assertSame($prodId, (int) $created['pid']);
        $this->assertSame($catId, (int) $created['wiki_category']);
        $this->assertSame($subId, (int) $created['wiki_subcategory']);
        $this->assertSame(1, (int) $created['status']);
        $this->assertStringContainsString('Test documentation content', $created['discription']);

        // Clean up test article
        $contentModel->delete($created['id']);
        session()->destroy();
    }

    public function testCreateArticleRejectsMismatchedHierarchy(): void
    {
        $this->authenticateAdmin();

        $subModel = new WikiSubcategoryModel();
        $firstSub = $subModel->where('status', 1)->first();
        $this->assertNotNull($firstSub);

        // Intentionally provide invalid mismatched category ID
        $wrongCatId = 999999;

        $request = Services::incomingrequest(null, false);
        $request->setMethod('POST');
        $request->setGlobal('post', [
            'pid'               => (int) $firstSub['pid'],
            'wiki_category'     => $wrongCatId,
            'wiki_subcategory'  => (int) $firstSub['id'],
            'title'             => 'Invalid Hierarchy Article',
            'discription'       => '<p>Should fail.</p>',
        ]);

        $controller = new AdminDocumentation();
        $controller->initController($request, Services::response(), Services::logger());

        $response = $controller->saveContent();
        $this->assertTrue(session()->has('error'));

        session()->destroy();
    }

    public function testDuplicateArticleCreatesNewRecordAndLeavesOriginalUntouched(): void
    {
        $this->authenticateAdmin();

        $contentModel = new WikiContentModel();
        $original = $contentModel->first();
        $this->assertNotNull($original);

        $originalTitle = $original['title'];
        $originalDesc = $original['discription'];

        $subModel = new WikiSubcategoryModel();
        $targetSub = $subModel->where('status', 1)->where('id !=', $original['wiki_subcategory'])->first();
        if (! $targetSub) {
            $targetSub = $subModel->where('status', 1)->first();
        }

        $duplicateTitle = 'Duplicated Article ' . bin2hex(random_bytes(4));

        $request = Services::incomingrequest(null, false);
        $request->setMethod('POST');
        $request->setGlobal('post', [
            'source_id'               => (int) $original['id'],
            'target_pid'              => (int) $targetSub['pid'],
            'target_wiki_category'    => (int) $targetSub['wiki_category'],
            'target_wiki_subcategory' => (int) $targetSub['id'],
            'new_title'               => $duplicateTitle,
        ]);

        $controller = new AdminDocumentation();
        $controller->initController($request, Services::response(), Services::logger());

        $response = $controller->duplicateContent();

        $newArticle = $contentModel->where('title', $duplicateTitle)->first();
        $this->assertNotNull($newArticle);
        $this->assertNotSame((int) $original['id'], (int) $newArticle['id']);
        $this->assertSame((int) $targetSub['pid'], (int) $newArticle['pid']);
        $this->assertSame($originalDesc, $newArticle['discription']);

        // Verify original remains untouched
        $refreshedOriginal = $contentModel->find($original['id']);
        $this->assertSame($originalTitle, $refreshedOriginal['title']);

        // Clean up duplicated record
        $contentModel->delete($newArticle['id']);
        session()->destroy();
    }

    public function testToggleArticleStatusFlipsBetweenPublishedAndDraft(): void
    {
        $this->authenticateAdmin();

        $contentModel = new WikiContentModel();
        $article = $contentModel->first();
        $this->assertNotNull($article);

        $initialStatus = (int) $article['status'];
        $expectedNextStatus = $initialStatus === 1 ? 0 : 1;

        $request = Services::incomingrequest(null, false);
        $request->setMethod('POST');
        $request->setGlobal('post', ['id' => $article['id']]);

        $controller = new AdminDocumentation();
        $controller->initController($request, Services::response(), Services::logger());

        $response = $controller->toggleContentStatus();
        $json = json_decode((string) $response->getBody(), true);

        $this->assertSame('success', $json['status']);
        $this->assertSame($expectedNextStatus, (int) $json['new_status']);

        // Flip back to preserve original state
        $request->setGlobal('post', ['id' => $article['id']]);
        $controller->toggleContentStatus();

        $final = $contentModel->find($article['id']);
        $this->assertSame($initialStatus, (int) $final['status']);

        session()->destroy();
    }

    public function testPreviewDraftSanitizesMaliciousPayload(): void
    {
        $this->authenticateAdmin();

        $request = Services::incomingrequest(null, false);
        $request->setMethod('POST');
        $request->setGlobal('post', [
            'title'       => 'Test Preview Title',
            'discription' => '<p>Valid text</p><script>alert("XSS")</script><img src="x" onerror="alert(1)">',
        ]);

        $controller = new AdminDocumentation();
        $controller->initController($request, Services::response(), Services::logger());

        $response = $controller->previewDraft();
        $json = json_decode((string) $response->getBody(), true);

        $this->assertSame('success', $json['status']);
        $this->assertStringNotContainsString('<script>', $json['html']);
        $this->assertStringNotContainsString('onerror=', $json['html']);
        $this->assertStringContainsString('Valid text', $json['html']);

        session()->destroy();
    }

    public function testImageUploadServiceValidatesAllowedImageTypes(): void
    {
        $tempDir = WRITEPATH . 'tests_media/';
        if (! is_dir($tempDir)) {
            mkdir($tempDir, 0775, true);
        }

        // Create a 10x10 genuine PNG image using GD
        $pngPath = $tempDir . 'valid_test.png';
        $im = imagecreatetruecolor(10, 10);
        imagepng($im, $pngPath);
        imagedestroy($im);

        $service = new ImageUploadService();
        $uploadFile = new UploadedFile($pngPath, 'valid_test.png', 'image/png', filesize($pngPath), UPLOAD_ERR_OK);

        $result = $service->handleUpload($uploadFile, 'article');
        $this->assertTrue($result['success']);
        $this->assertNotEmpty($result['filename']);
        $this->assertNotEmpty($result['url']);

        // Cleanup created file
        if (isset($result['filepath']) && is_file($result['filepath'])) {
            unlink($result['filepath']);
        }
        if (is_file($pngPath)) {
            unlink($pngPath);
        }
    }

    public function testImageUploadServiceRejectsExecutableRenamedAsImage(): void
    {
        $tempDir = WRITEPATH . 'tests_media/';
        if (! is_dir($tempDir)) {
            mkdir($tempDir, 0775, true);
        }

        // Create a fake JPG containing PHP code
        $fakeJpg = $tempDir . 'exploit.php.jpg';
        file_put_contents($fakeJpg, '<?php phpinfo(); ?>');

        $service = new ImageUploadService();
        $uploadFile = new UploadedFile($fakeJpg, 'exploit.php.jpg', 'image/jpeg', filesize($fakeJpg), UPLOAD_ERR_OK);

        $result = $service->handleUpload($uploadFile, 'article');
        $this->assertFalse($result['success']);
        $this->assertStringContainsString('Security violation', $result['error']);

        if (is_file($fakeJpg)) {
            unlink($fakeJpg);
        }
    }

    public function testImageUploadServiceRejectsPhpExtension(): void
    {
        $tempDir = WRITEPATH . 'tests_media/';
        if (! is_dir($tempDir)) {
            mkdir($tempDir, 0775, true);
        }

        $phpFile = $tempDir . 'webshell.php';
        file_put_contents($phpFile, '<?php echo "bad"; ?>');

        $service = new ImageUploadService();
        $uploadFile = new UploadedFile($phpFile, 'webshell.php', 'application/x-php', filesize($phpFile), UPLOAD_ERR_OK);

        $result = $service->handleUpload($uploadFile, 'article');
        $this->assertFalse($result['success']);
        $this->assertStringContainsString('Unsupported image format', $result['error']);

        if (is_file($phpFile)) {
            unlink($phpFile);
        }
    }

    public function testImageCleanupDoesNotDeleteSharedImage(): void
    {
        $service = new ImageUploadService();
        $targetFile = FCPATH . 'assets/images/products/AIK-10.webp';
        $this->assertTrue(is_file($targetFile));

        // Attempt cleanup with an arbitrary ID (legacy asset protection and DB reference protect it)
        $service->safeCleanupOldImage('AIK-10.webp', 'product', 999999);

        // Verify image is preserved and never deleted
        $this->assertTrue(is_file($targetFile));
    }

    public function testArticleSortingModelAndApi(): void
    {
        $this->authenticateAdmin();
        $contentModel = new WikiContentModel();

        // 1. Test model sorting by title ASC
        $resultsAsc = $contentModel->findForAdmin(null, null, null, null, null, 'title', 'ASC');
        $this->assertNotEmpty($resultsAsc);
        $firstTitle = mb_strtolower($resultsAsc[0]['title'] ?? '');
        $secondTitle = mb_strtolower($resultsAsc[min(1, count($resultsAsc) - 1)]['title'] ?? '');
        $this->assertLessThanOrEqual(0, strcmp($firstTitle, $secondTitle));

        // 2. Test model sorting by sort_order ASC
        $resultsOrder = $contentModel->findForAdmin(null, null, null, null, null, 'sort_order', 'ASC');
        $this->assertNotEmpty($resultsOrder);
        $this->assertLessThanOrEqual((int) ($resultsOrder[min(1, count($resultsOrder) - 1)]['sort_order'] ?? 0), (int) ($resultsOrder[0]['sort_order'] ?? 0));

        // 3. Test API articles with sorting parameters
        $request = Services::incomingrequest(null, false);
        $request->setGlobal('get', [
            'sort_by'  => 'title',
            'sort_dir' => 'DESC',
        ]);
        $controller = new AdminDocumentation();
        $controller->initController($request, Services::response(), Services::logger());

        $response = $controller->apiArticles();
        $this->assertSame(200, $response->getStatusCode());
        $json = json_decode((string) $response->getBody(), true);
        $this->assertSame('success', $json['status']);
        $this->assertIsArray($json['data']);
        $this->assertNotEmpty($json['data']);

        unset($_GET['sort_by'], $_GET['sort_dir']);
        session()->destroy();
    }

    public function testUpdateSortOrderEndpoint(): void
    {
        $this->authenticateAdmin();
        $contentModel = new WikiContentModel();
        $article = $contentModel->first();
        $this->assertNotNull($article);

        $originalOrder = (int) ($article['sort_order'] ?? 0);
        $newOrder = $originalOrder + 99;

        $request = Services::incomingrequest(null, false);
        $request->setHeader('X-Requested-With', 'XMLHttpRequest');
        $request->setMethod('POST');
        $request->setGlobal('post', [
            'id'         => (int) $article['id'],
            'sort_order' => $newOrder,
        ]);

        $controller = new AdminDocumentation();
        $controller->initController($request, Services::response(), Services::logger());

        $response = $controller->updateSortOrder();
        $this->assertSame(200, $response->getStatusCode());
        $json = json_decode((string) $response->getBody(), true);
        $this->assertSame('success', $json['status']);
        $this->assertSame($newOrder, (int) $json['sort_order']);

        // Verify updated in database
        $updated = $contentModel->find($article['id']);
        $this->assertSame($newOrder, (int) $updated['sort_order']);

        // Revert to original order to preserve database integrity
        $contentModel->update($article['id'], ['sort_order' => $originalOrder]);
        $reverted = $contentModel->find($article['id']);
        $this->assertSame($originalOrder, (int) $reverted['sort_order']);

        session()->destroy();
    }

    public function testUpdateSortOrderRequiresAuthentication(): void
    {
        $this->deauthenticateAdmin();

        $request = Services::incomingrequest(null, false);
        $request->setHeader('X-Requested-With', 'XMLHttpRequest');
        $request->setMethod('POST');
        $request->setGlobal('post', [
            'id'         => 1,
            'sort_order' => 5,
        ]);

        $controller = new AdminDocumentation();
        $controller->initController($request, Services::response(), Services::logger());

        $response = $controller->updateSortOrder();
        $this->assertSame(403, $response->getStatusCode());
        $json = json_decode((string) $response->getBody(), true);
        $this->assertSame('error', $json['status']);
        $this->assertStringContainsString('Unauthorized', $json['message']);
    }

    public function testUploadProductImageAndAllowedFieldsPersistence(): void
    {
        $this->authenticateAdmin();
        $prodModel = new ProductModel();
        $product = $prodModel->first();
        $this->assertNotNull($product);

        $prodId = (int) $product['id'];
        $originalImage = $product['image'];

        // Create temporary valid PNG
        $tempDir = WRITEPATH . 'tests_media/';
        if (! is_dir($tempDir)) {
            mkdir($tempDir, 0775, true);
        }
        $pngPath = $tempDir . 'test_prod_img.png';
        $im = imagecreatetruecolor(20, 20);
        imagepng($im, $pngPath);
        imagedestroy($im);

        $fileInfo = [
            'name'     => 'test_prod_img.png',
            'type'     => 'image/png',
            'size'     => filesize($pngPath),
            'tmp_name' => $pngPath,
            'error'    => UPLOAD_ERR_OK,
        ];
        $_FILES['image'] = $fileInfo;
        service('superglobals')->setFilesArray(['image' => $fileInfo]);

        $request = Services::incomingrequest(null, false);
        $request->setHeader('X-Requested-With', 'XMLHttpRequest');
        $request->setMethod('POST');
        $request->setGlobal('post', [
            'product_id' => $prodId,
        ]);

        $controller = new AdminDocumentation();
        $controller->initController($request, Services::response(), Services::logger());

        $response = $controller->uploadProductImage();
        $json = json_decode((string) $response->getBody(), true);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('success', $json['status']);
        $this->assertNotEmpty($json['filename']);

        // Verify product model actually updated the allowed field in database
        $refreshed = $prodModel->find($prodId);
        $this->assertSame($json['filename'], $refreshed['image']);

        // Clean up newly uploaded file
        $uploadedPath = FCPATH . 'assets/images/products/' . $json['filename'];
        if (is_file($uploadedPath)) {
            unlink($uploadedPath);
        }

        // Restore original image in product record
        $prodModel->update($prodId, ['image' => $originalImage]);
        $final = $prodModel->find($prodId);
        $this->assertSame($originalImage, $final['image']);

        if (is_file($pngPath)) {
            unlink($pngPath);
        }
        unset($_FILES['image']);
        session()->destroy();
    }

    public function testUploadCategoryImageAndAllowedFieldsPersistence(): void
    {
        $this->authenticateAdmin();
        $catModel = new ProductCategoryModel();
        $category = $catModel->first();
        $this->assertNotNull($category);

        $catId = (int) $category['id'];
        $originalImage = $category['features_img'];

        // Create temporary valid PNG
        $tempDir = WRITEPATH . 'tests_media/';
        if (! is_dir($tempDir)) {
            mkdir($tempDir, 0775, true);
        }
        $pngPath = $tempDir . 'test_cat_img.png';
        $im = imagecreatetruecolor(20, 20);
        imagepng($im, $pngPath);
        imagedestroy($im);

        $fileInfo = [
            'name'     => 'test_cat_img.png',
            'type'     => 'image/png',
            'size'     => filesize($pngPath),
            'tmp_name' => $pngPath,
            'error'    => UPLOAD_ERR_OK,
        ];
        $_FILES['image'] = $fileInfo;
        service('superglobals')->setFilesArray(['image' => $fileInfo]);

        $request = Services::incomingrequest(null, false);
        $request->setHeader('X-Requested-With', 'XMLHttpRequest');
        $request->setMethod('POST');
        $request->setGlobal('post', [
            'category_id' => $catId,
        ]);

        $controller = new AdminDocumentation();
        $controller->initController($request, Services::response(), Services::logger());

        $response = $controller->uploadCategoryImage();
        $json = json_decode((string) $response->getBody(), true);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('success', $json['status']);
        $this->assertNotEmpty($json['filename']);

        // Verify product category model actually updated features_img in database
        $refreshed = $catModel->find($catId);
        $this->assertSame($json['filename'], $refreshed['features_img']);

        // Clean up newly uploaded file
        $uploadedPath = FCPATH . 'assets/images/product_categories/' . $json['filename'];
        if (is_file($uploadedPath)) {
            unlink($uploadedPath);
        }

        // Restore original image in product category record
        $catModel->update($catId, ['features_img' => $originalImage]);
        $final = $catModel->find($catId);
        $this->assertSame($originalImage, $final['features_img']);

        if (is_file($pngPath)) {
            unlink($pngPath);
        }
        unset($_FILES['image']);
        session()->destroy();
    }

    public function testSanitizeArticleContentAdvancedEvasion(): void
    {
        $this->authenticateAdmin();

        // Test recursive tag evasion and data protocol
        $maliciousPayload = '<scr<script>ipt>alert("nested")</script>Nested'
            . '<a href="data:text/html;base64,PHNjcmlwdD5hbGVydCgxKTwvc2NyaXB0Pg==">Malicious Link</a>'
            . '<iframe src="javascript:alert(1)"></iframe>'
            . '<div onmouseover="alert(\'hover\')">Hover me</div>';

        $request = Services::incomingrequest(null, false);
        $request->setMethod('POST');
        $request->setGlobal('post', [
            'title'       => 'XSS Defense Test',
            'discription' => $maliciousPayload,
        ]);

        $controller = new AdminDocumentation();
        $controller->initController($request, Services::response(), Services::logger());

        $response = $controller->previewDraft();
        $json = json_decode((string) $response->getBody(), true);

        $this->assertSame('success', $json['status']);
        $this->assertStringNotContainsString('<script', $json['html']);
        $this->assertStringNotContainsString('<iframe', $json['html']);
        $this->assertStringNotContainsString('onmouseover', $json['html']);
        $this->assertStringNotContainsString('data:text/html', $json['html']);
        $this->assertStringContainsString('Nested', $json['html']);
        $this->assertStringContainsString('Hover me', $json['html']);

        session()->destroy();
    }
}

