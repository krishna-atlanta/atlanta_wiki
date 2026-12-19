<?php

namespace Tests\Unit;

use App\Controllers\AdminDocumentation;
use App\Models\ProductModel;
use App\Models\WikiCategoryModel;
use App\Models\WikiContentModel;
use App\Models\WikiSubcategoryModel;
use CodeIgniter\Config\Services;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class AdminDocumentationMultiSectionTest extends CIUnitTestCase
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

    public function testSaveCategoryViaAjaxSuccessAndValidation(): void
    {
        $this->authenticateAdmin();

        $catName = 'Inline Test Cat ' . bin2hex(random_bytes(3));
        $request = Services::incomingrequest(null, false);
        $request->setMethod('POST');
        $request->setHeader('X-Requested-With', 'XMLHttpRequest');
        $request->setGlobal('post', [
            'name'        => $catName,
            'description' => 'Created via inline modal',
            'status'      => 1,
        ]);

        $controller = new AdminDocumentation();
        $controller->initController($request, Services::response(), Services::logger());

        $response = $controller->saveCategory();
        $this->assertSame(200, $response->getStatusCode());

        $json = json_decode((string) $response->getBody(), true);
        $this->assertIsArray($json);
        $this->assertSame('success', $json['status']);
        $this->assertSame($catName, $json['data']['name']);
        $this->assertNotEmpty($json['data']['id']);
        $this->assertNotEmpty($json['data']['slug']);

        $catModel = new WikiCategoryModel();
        $created = $catModel->find($json['data']['id']);
        $this->assertNotNull($created);
        $this->assertSame($catName, $created['name']);

        // Clean up
        $catModel->delete($json['data']['id']);

        // Test validation failure on empty name
        $reqFail = Services::incomingrequest(null, false);
        $reqFail->setMethod('POST');
        $reqFail->setHeader('X-Requested-With', 'XMLHttpRequest');
        $reqFail->setGlobal('post', [
            'name' => '   ',
        ]);
        $controllerFail = new AdminDocumentation();
        $controllerFail->initController($reqFail, Services::response(), Services::logger());
        $resFail = $controllerFail->saveCategory();
        $this->assertSame(400, $resFail->getStatusCode());
        $jsonFail = json_decode((string) $resFail->getBody(), true);
        $this->assertSame('error', $jsonFail['status']);

        $this->deauthenticateAdmin();
    }

    public function testSaveSubcategoryViaAjaxWithParentValidation(): void
    {
        $this->authenticateAdmin();

        $productModel = new ProductModel();
        $firstProduct = $productModel->where('status', 1)->first();
        $this->assertNotNull($firstProduct);
        $pId = (int) $firstProduct['id'];

        $catModel = new WikiCategoryModel();
        $firstCat = $catModel->where('status', 1)->first();
        $this->assertNotNull($firstCat);
        $cId = (int) $firstCat['id'];

        $subName = 'Inline Sub ' . bin2hex(random_bytes(3));
        $request = Services::incomingrequest(null, false);
        $request->setMethod('POST');
        $request->setHeader('X-Requested-With', 'XMLHttpRequest');
        $request->setGlobal('post', [
            'pid'           => $pId,
            'wiki_category' => $cId,
            'subcategory'   => $subName,
            'description'   => 'Inline test subcategory description',
            'status'        => 1,
        ]);

        $controller = new AdminDocumentation();
        $controller->initController($request, Services::response(), Services::logger());

        $response = $controller->saveSubcategory();
        $this->assertSame(200, $response->getStatusCode());

        $json = json_decode((string) $response->getBody(), true);
        $this->assertIsArray($json);
        $this->assertSame('success', $json['status']);
        $this->assertSame($subName, $json['data']['subcategory']);
        $this->assertSame($pId, (int) $json['data']['pid']);
        $this->assertSame($cId, (int) $json['data']['wiki_category']);

        $subModel = new WikiSubcategoryModel();
        $created = $subModel->find($json['data']['id']);
        $this->assertNotNull($created);
        $this->assertSame($subName, $created['subcategory']);

        // Clean up
        $subModel->delete($json['data']['id']);

        // Test failure when missing parent product
        $reqFail = Services::incomingrequest(null, false);
        $reqFail->setMethod('POST');
        $reqFail->setHeader('X-Requested-With', 'XMLHttpRequest');
        $reqFail->setGlobal('post', [
            'pid'           => '',
            'wiki_category' => $cId,
            'subcategory'   => 'Orphan Subcategory',
        ]);
        $controllerFail = new AdminDocumentation();
        $controllerFail->initController($reqFail, Services::response(), Services::logger());
        $resFail = $controllerFail->saveSubcategory();
        $this->assertSame(400, $resFail->getStatusCode());

        $this->deauthenticateAdmin();
    }

    public function testApiArticleImagesReturnsSafeList(): void
    {
        $this->authenticateAdmin();

        $request = Services::incomingrequest(null, false);
        $request->setHeader('X-Requested-With', 'XMLHttpRequest');

        $controller = new AdminDocumentation();
        $controller->initController($request, Services::response(), Services::logger());

        $response = $controller->apiArticleImages();
        $this->assertSame(200, $response->getStatusCode());

        $json = json_decode((string) $response->getBody(), true);
        $this->assertIsArray($json);
        $this->assertSame('success', $json['status']);
        $this->assertIsArray($json['data']);

        foreach ($json['data'] as $item) {
            $this->assertArrayHasKey('filename', $item);
            $this->assertArrayHasKey('url', $item);
            $ext = strtolower(pathinfo($item['filename'], PATHINFO_EXTENSION));
            $this->assertContains($ext, ['jpg', 'jpeg', 'png', 'webp']);
            $this->assertStringNotContainsString('..', $item['filename']);
        }

        $this->deauthenticateAdmin();
    }

    public function testSaveMultiContentTransactionalSuccess(): void
    {
        $this->authenticateAdmin();

        $subModel = new WikiSubcategoryModel();
        // Find a product and category that has at least 1 subcategory
        $firstSub = $subModel->where('status', 1)->first();
        $this->assertNotNull($firstSub);
        $pId = (int) $firstSub['pid'];
        $cId = (int) $firstSub['wiki_category'];
        $sId = (int) $firstSub['id'];

        $uniqueKey = bin2hex(random_bytes(3));
        $sec1Title = 'Multi Section 1 ' . $uniqueKey;
        $sec2Title = 'Multi Section 2 ' . $uniqueKey;

        $sections = [
            [
                'wiki_subcategory'  => $sId,
                'title'             => $sec1Title,
                'slug'              => 'multi-sec-1-' . $uniqueKey,
                'short_description' => 'Summary 1',
                'discription'       => '<p>Content for section 1 with <img src="/assets/images/wiki/test.png" alt="Diagram"></p>',
                'sort_order'        => 1,
                'status'            => 1,
            ],
            [
                'wiki_subcategory'  => $sId,
                'title'             => $sec2Title,
                'slug'              => 'multi-sec-2-' . $uniqueKey,
                'short_description' => 'Summary 2',
                'discription'       => '<p>Content for section 2 with <strong>bold</strong> specifications.</p>',
                'sort_order'        => 2,
                'status'            => 1,
            ],
        ];

        $request = Services::incomingrequest(null, false);
        $request->setMethod('POST');
        $request->setHeader('X-Requested-With', 'XMLHttpRequest');
        $request->setGlobal('post', [
            'pid'           => $pId,
            'wiki_category' => $cId,
            'status'        => 1,
            'sections'      => json_encode($sections),
        ]);

        $controller = new AdminDocumentation();
        $controller->initController($request, Services::response(), Services::logger());

        $response = $controller->saveMultiContent();
        $this->assertSame(200, $response->getStatusCode());

        $json = json_decode((string) $response->getBody(), true);
        $this->assertIsArray($json);
        $this->assertSame('success', $json['status']);
        $this->assertSame(2, $json['count']);
        $this->assertCount(2, $json['saved_articles']);

        $contentModel = new WikiContentModel();
        $art1 = $contentModel->where('title', $sec1Title)->first();
        $art2 = $contentModel->where('title', $sec2Title)->first();

        $this->assertNotNull($art1);
        $this->assertNotNull($art2);
        $this->assertSame($pId, (int) $art1['pid']);
        $this->assertSame($cId, (int) $art1['wiki_category']);
        $this->assertSame($sId, (int) $art1['wiki_subcategory']);
        $this->assertSame(1, (int) $art1['sort_order']);
        $this->assertSame(2, (int) $art2['sort_order']);
        $this->assertStringContainsString('Content for section 1', $art1['discription']);

        // Clean up created records to strictly preserve database counts
        $contentModel->delete($art1['id']);
        $contentModel->delete($art2['id']);

        $this->deauthenticateAdmin();
    }

    public function testSaveMultiContentRollsBackOnSectionValidationError(): void
    {
        $this->authenticateAdmin();

        $subModel = new WikiSubcategoryModel();
        $firstSub = $subModel->where('status', 1)->first();
        $this->assertNotNull($firstSub);
        $pId = (int) $firstSub['pid'];
        $cId = (int) $firstSub['wiki_category'];
        $sId = (int) $firstSub['id'];

        $uniqueKey = bin2hex(random_bytes(3));
        $sec1Title = 'Valid Section ' . $uniqueKey;
        // Section 2 has empty title - should fail validation
        $sections = [
            [
                'wiki_subcategory' => $sId,
                'title'            => $sec1Title,
                'discription'      => '<p>Valid content</p>',
            ],
            [
                'wiki_subcategory' => $sId,
                'title'            => '', // INVALID!
                'discription'      => '<p>Invalid section</p>',
            ],
        ];

        $request = Services::incomingrequest(null, false);
        $request->setMethod('POST');
        $request->setHeader('X-Requested-With', 'XMLHttpRequest');
        $request->setGlobal('post', [
            'pid'           => $pId,
            'wiki_category' => $cId,
            'sections'      => json_encode($sections),
        ]);

        $controller = new AdminDocumentation();
        $controller->initController($request, Services::response(), Services::logger());

        $response = $controller->saveMultiContent();
        $this->assertSame(400, $response->getStatusCode());

        $json = json_decode((string) $response->getBody(), true);
        $this->assertSame('error', $json['status']);
        $this->assertStringContainsString('Section 2: Article title is required.', $json['message']);

        // Assert rollback: Section 1 MUST NOT be present in database
        $contentModel = new WikiContentModel();
        $art1 = $contentModel->where('title', $sec1Title)->first();
        $this->assertNull($art1, 'Transactional integrity failed: Section 1 was inserted despite batch validation failure!');

        $this->deauthenticateAdmin();
    }

    public function testSaveMultiContentRejectsUnauthorizedUser(): void
    {
        $this->deauthenticateAdmin();

        $request = Services::incomingrequest(null, false);
        $request->setMethod('POST');
        $request->setHeader('X-Requested-With', 'XMLHttpRequest');
        $request->setGlobal('post', [
            'pid'           => 1,
            'wiki_category' => 1,
            'sections'      => json_encode([['title' => 'Sneak Title']]),
        ]);

        $controller = new AdminDocumentation();
        $controller->initController($request, Services::response(), Services::logger());

        $response = $controller->saveMultiContent();
        $this->assertSame(403, $response->getStatusCode());
    }
}
