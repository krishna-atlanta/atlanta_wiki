<?php

namespace Tests\Unit;

use App\Controllers\AdminDocumentation;
use App\Models\WikiCategoryModel;
use App\Models\WikiContentModel;
use App\Models\WikiSubcategoryModel;
use CodeIgniter\Config\Services;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\URI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Comprehensive test suite for Phase 4: Categories & Subcategories Management.
 * Runs strictly against atlanta_test_db.
 *
 * @internal
 */
final class AdminCategoriesManagementTest extends CIUnitTestCase
{
    private array $createdCategoryIds = [];
    private array $createdSubcategoryIds = [];
    private array $createdArticleIds = [];

    protected function setUp(): void
    {
        parent::setUp();
        Services::resetSingle('response');
        $_SESSION = [];
        $_GET = [];
        $_POST = [];
        $this->authenticateAdmin();
    }

    protected function tearDown(): void
    {
        Services::resetSingle('response');
        session()->destroy();
        $_SESSION = [];
        $_GET = [];
        $_POST = [];

        $db = \Config\Database::connect();
        if (! empty($this->createdArticleIds)) {
            $db->table('wiki_content')->whereIn('id', $this->createdArticleIds)->delete();
            $this->createdArticleIds = [];
        }

        if (! empty($this->createdSubcategoryIds)) {
            $db->table('wiki_subcategory')->whereIn('id', $this->createdSubcategoryIds)->delete();
            $this->createdSubcategoryIds = [];
        }

        if (! empty($this->createdCategoryIds)) {
            $db->table('wiki_category')->whereIn('id', $this->createdCategoryIds)->delete();
            $this->createdCategoryIds = [];
        }

        parent::tearDown();
    }

    private function authenticateAdmin(): void
    {
        session()->set([
            'portal_admin_id'       => 1,
            'portal_admin_username' => 'admin',
            'portal_admin_role'     => 'super_admin',
        ]);
    }

    private function createController(string $uriStr, array $get = [], array $post = [], bool $isAjax = true): AdminDocumentation
    {
        $uri = new \CodeIgniter\HTTP\SiteURI(config('App'), $uriStr);
        if (! empty($get)) {
            $uri->setQuery(http_build_query($get));
        }
        $request = new IncomingRequest(config('App'), $uri, null, new UserAgent());
        if ($isAjax) {
            $request->setHeader('X-Requested-With', 'XMLHttpRequest');
        }
        if (! empty($post)) {
            $request->setMethod('POST');
            $request->setGlobal('post', $post);
        } else {
            $request->setMethod('GET');
            $request->setGlobal('get', $get);
        }

        Services::injectMock('request', $request);

        $controller = new AdminDocumentation();
        $controller->initController($request, Services::response(), Services::logger());

        return $controller;
    }

    public function testCategoriesIndexPageRendersSuccessfully(): void
    {
        $controller = $this->createController('admin/categories', ['tab' => 'categories'], [], false);
        $response = $controller->index();

        $body = is_string($response) ? $response : (string) $response->getBody();
        $this->assertStringContainsString('Categories &amp; Subcategories', $body);
        $this->assertStringContainsString('Total Categories', $body);
        $this->assertStringContainsString('tab-categories', $body);
        $this->assertStringContainsString('tab-subcategories', $body);
    }

    public function testSubcategoriesIndexPageRendersSuccessfully(): void
    {
        $controller = $this->createController('admin/subcategories', ['tab' => 'subcategories'], [], false);
        $response = $controller->index();

        $body = is_string($response) ? $response : (string) $response->getBody();
        $this->assertStringContainsString('Categories &amp; Subcategories', $body);
        $this->assertStringContainsString('Total Subcategories', $body);
        $this->assertStringContainsString('pane-subcategories', $body);
    }

    public function testCategoryStatsCalculation(): void
    {
        $catModel = model(WikiCategoryModel::class);
        $stats = $catModel->getStats();

        $this->assertArrayHasKey('total', $stats);
        $this->assertArrayHasKey('active', $stats);
        $this->assertArrayHasKey('inactive', $stats);
        $this->assertGreaterThan(0, $stats['total']);
        $this->assertSame($stats['total'], $stats['active'] + $stats['inactive']);
    }

    public function testSubcategoryStatsCalculation(): void
    {
        $subModel = model(WikiSubcategoryModel::class);
        $stats = $subModel->getStats();

        $this->assertArrayHasKey('total', $stats);
        $this->assertArrayHasKey('active', $stats);
        $this->assertArrayHasKey('inactive', $stats);
        $this->assertGreaterThan(0, $stats['total']);
        $this->assertSame($stats['total'], $stats['active'] + $stats['inactive']);
    }

    public function testApiCategoryReturnsDetails(): void
    {
        $controller = $this->createController('admin/documentation/api/category/1');
        $response = $controller->apiCategory(1);

        $this->assertSame(200, $response->getStatusCode());
        $json = json_decode((string) $response->getBody(), true);
        $this->assertSame('success', $json['status']);
        $this->assertSame('1', (string) $json['data']['id']);
        $this->assertArrayHasKey('subcat_count', $json['data']);
        $this->assertArrayHasKey('article_count', $json['data']);
    }

    public function testApiCategoryReturns404ForInvalidId(): void
    {
        $controller = $this->createController('admin/documentation/api/category/999999');
        $response = $controller->apiCategory(999999);

        $this->assertSame(404, $response->getStatusCode());
        $json = json_decode((string) $response->getBody(), true);
        $this->assertSame('error', $json['status']);
    }

    public function testApiSubcategoryReturnsDetails(): void
    {
        $controller = $this->createController('admin/documentation/api/subcategory/1');
        $response = $controller->apiSubcategory(1);

        $this->assertSame(200, $response->getStatusCode());
        $json = json_decode((string) $response->getBody(), true);
        $this->assertSame('success', $json['status']);
        $this->assertSame('1', (string) $json['data']['id']);
        $this->assertArrayHasKey('product_name', $json['data']);
        $this->assertArrayHasKey('category_name', $json['data']);
        $this->assertArrayHasKey('article_count', $json['data']);
    }

    public function testApiSubcategoryReturns404ForInvalidId(): void
    {
        $controller = $this->createController('admin/documentation/api/subcategory/999999');
        $response = $controller->apiSubcategory(999999);

        $this->assertSame(404, $response->getStatusCode());
        $json = json_decode((string) $response->getBody(), true);
        $this->assertSame('error', $json['status']);
    }

    public function testApiCategorySubcategoriesReturnsList(): void
    {
        $controller = $this->createController('admin/documentation/api/category/1/subcategories');
        $response = $controller->apiCategorySubcategories(1);

        $this->assertSame(200, $response->getStatusCode());
        $json = json_decode((string) $response->getBody(), true);
        $this->assertSame('success', $json['status']);
        $this->assertIsArray($json['data']);
        $this->assertNotEmpty($json['data']);
    }

    public function testApiSubcategoryArticlesReturnsList(): void
    {
        $controller = $this->createController('admin/documentation/api/subcategory/1/articles');
        $response = $controller->apiSubcategoryArticles(1);

        $this->assertSame(200, $response->getStatusCode());
        $json = json_decode((string) $response->getBody(), true);
        $this->assertSame('success', $json['status']);
        $this->assertIsArray($json['data']);
    }

    public function testSaveCategoryCreatesNewCategory(): void
    {
        $catName = 'Phase 4 Test Cat ' . time();
        $controller = $this->createController('admin/documentation/save-category', [], [
            'name'        => $catName,
            'description' => 'Test Category Description',
            'sort_order'  => 50,
            'status'      => 1,
        ]);

        $response = $controller->saveCategory();
        $this->assertSame(200, $response->getStatusCode());
        $json = json_decode((string) $response->getBody(), true);

        $this->assertSame('success', $json['status']);
        $this->assertNotEmpty($json['data']['id']);
        $catId = (int) $json['data']['id'];
        $this->createdCategoryIds[] = $catId;

        $catModel = model(WikiCategoryModel::class);
        $created = $catModel->find($catId);
        $this->assertNotNull($created);
        $this->assertSame($catName, $created['name']);
        $this->assertSame(1, (int) $created['status']);
    }

    public function testSaveCategoryUpdatesExistingCategory(): void
    {
        $catModel = model(WikiCategoryModel::class);
        $tempId = (int) $catModel->insert([
            'name'       => 'Temporary Cat For Update ' . time(),
            'slug'       => 'temp-cat-update-' . time(),
            'status'     => 1,
            'sort_order' => 10,
            'created_on' => date('d F Y'),
        ], true);
        $this->createdCategoryIds[] = $tempId;

        $updatedName = 'Updated Category Name ' . time();
        $controller = $this->createController('admin/documentation/save-category', [], [
            'id'          => $tempId,
            'name'        => $updatedName,
            'description' => 'Updated Description',
            'sort_order'  => 25,
            'status'      => 0,
        ]);

        $response = $controller->saveCategory();
        $this->assertSame(200, $response->getStatusCode());
        $json = json_decode((string) $response->getBody(), true);
        $this->assertSame('success', $json['status']);

        $updated = $catModel->find($tempId);
        $this->assertSame($updatedName, $updated['name']);
        $this->assertSame(0, (int) $updated['status']);
        $this->assertSame(25, (int) $updated['sort_order']);
    }

    public function testSaveCategoryValidationRejectsEmptyName(): void
    {
        $controller = $this->createController('admin/documentation/save-category', [], [
            'name' => '   ',
        ]);

        $response = $controller->saveCategory();
        $this->assertSame(400, $response->getStatusCode());
        $json = json_decode((string) $response->getBody(), true);
        $this->assertSame('error', $json['status']);
        $this->assertStringContainsString('Category name is required', $json['message']);
    }

    public function testSaveCategoryValidationRejectsDuplicateName(): void
    {
        $controller = $this->createController('admin/documentation/save-category', [], [
            'name' => 'Setup', // Category 1 already named Setup
        ]);

        $response = $controller->saveCategory();
        $this->assertSame(400, $response->getStatusCode());
        $json = json_decode((string) $response->getBody(), true);
        $this->assertSame('error', $json['status']);
        $this->assertStringContainsString('already exists', $json['message']);
    }

    public function testToggleCategoryStatus(): void
    {
        $catModel = model(WikiCategoryModel::class);
        $tempId = (int) $catModel->insert([
            'name'       => 'Toggle Test Cat ' . time(),
            'slug'       => 'toggle-cat-' . time(),
            'status'     => 1,
            'sort_order' => 99,
            'created_on' => date('d F Y'),
        ], true);
        $this->createdCategoryIds[] = $tempId;

        // Toggle to Inactive (0)
        $controller = $this->createController('admin/documentation/toggle-category-status', [], ['id' => $tempId]);
        $response = $controller->toggleCategoryStatus();
        $json = json_decode((string) $response->getBody(), true);
        $this->assertSame('success', $json['status']);
        $this->assertSame(0, $json['new_status']);
        $this->assertSame(0, (int) $catModel->find($tempId)['status']);

        // Toggle back to Active (1)
        $controller2 = $this->createController('admin/documentation/toggle-category-status', [], ['id' => $tempId]);
        $response2 = $controller2->toggleCategoryStatus();
        $json2 = json_decode((string) $response2->getBody(), true);
        $this->assertSame('success', $json2['status']);
        $this->assertSame(1, $json2['new_status']);
        $this->assertSame(1, (int) $catModel->find($tempId)['status']);
    }

    public function testDeleteCategoryBlocksWhenDependenciesExist(): void
    {
        // Category 1 has subcategories and articles
        $controller = $this->createController('admin/documentation/delete-category', [], ['id' => 1]);
        $response = $controller->deleteCategory();

        $json = json_decode((string) $response->getBody(), true);
        $this->assertSame('error', $json['status']);
        $this->assertStringContainsString('Cannot delete category', $json['message']);
        $this->assertNotNull(model(WikiCategoryModel::class)->find(1));
    }

    public function testDeleteCategoryDeletesWhenNoDependencies(): void
    {
        $catModel = model(WikiCategoryModel::class);
        $tempId = (int) $catModel->insert([
            'name'       => 'Disposable Cat ' . time(),
            'slug'       => 'disposable-cat-' . time(),
            'status'     => 1,
            'sort_order' => 99,
            'created_on' => date('d F Y'),
        ], true);

        $controller = $this->createController('admin/documentation/delete-category', [], ['id' => $tempId]);
        $response = $controller->deleteCategory();

        $json = json_decode((string) $response->getBody(), true);
        $this->assertSame('success', $json['status']);
        $this->assertNull($catModel->find($tempId));
    }

    public function testReassignCategoryMovesDependenciesAndDeletes(): void
    {
        $catModel = model(WikiCategoryModel::class);
        $subModel = model(WikiSubcategoryModel::class);

        // Create Source Category
        $sourceId = (int) $catModel->insert([
            'name'       => 'Reassign Source Cat ' . time(),
            'slug'       => 'reassign-src-' . time(),
            'status'     => 1,
            'sort_order' => 99,
            'created_on' => date('d F Y'),
        ], true);

        // Create Target Category
        $targetId = (int) $catModel->insert([
            'name'       => 'Reassign Target Cat ' . time(),
            'slug'       => 'reassign-tgt-' . time(),
            'status'     => 1,
            'sort_order' => 100,
            'created_on' => date('d F Y'),
        ], true);
        $this->createdCategoryIds[] = $targetId;

        // Attach a subcategory to Source Category
        $subId = (int) $subModel->insert([
            'pid'           => 1,
            'wiki_category' => $sourceId,
            'subcategory'   => 'Orphaned Subcat ' . time(),
            'slug'          => 'orphaned-subcat-' . time(),
            'status'        => 1,
            'created_on'    => date('d F Y'),
        ], true);
        $this->createdSubcategoryIds[] = $subId;

        $controller = $this->createController('admin/documentation/category/reassign', [], [
            'source_id' => $sourceId,
            'target_id' => $targetId,
        ]);
        $response = $controller->reassignCategory();
        $this->assertSame(200, $response->getStatusCode());
        $json = json_decode((string) $response->getBody(), true);
        $this->assertSame('success', $json['status']);

        // Verify subcategory moved to target
        $subAfter = $subModel->find($subId);
        $this->assertSame($targetId, (int) $subAfter['wiki_category']);

        // Verify source category deleted
        $this->assertNull($catModel->find($sourceId));
    }

    public function testSaveSubcategoryCreatesNewSubcategory(): void
    {
        $subName = 'Phase 4 Test Subcategory ' . time();
        $controller = $this->createController('admin/documentation/save-subcategory', [], [
            'pid'           => 1,
            'wiki_category' => 1,
            'subcategory'   => $subName,
            'sort_order'    => 10,
            'status'        => 1,
            'description'   => 'Test Subcat Description',
        ]);

        $response = $controller->saveSubcategory();
        $this->assertSame(200, $response->getStatusCode());
        $json = json_decode((string) $response->getBody(), true);
        $this->assertSame('success', $json['status']);

        $subId = (int) $json['data']['id'];
        $this->createdSubcategoryIds[] = $subId;

        $subModel = model(WikiSubcategoryModel::class);
        $created = $subModel->find($subId);
        $this->assertNotNull($created);
        $this->assertSame($subName, $created['subcategory']);
        $this->assertSame(1, (int) $created['pid']);
        $this->assertSame(1, (int) $created['wiki_category']);
    }

    public function testSaveSubcategoryUpdatesExistingSubcategory(): void
    {
        $subModel = model(WikiSubcategoryModel::class);
        $tempId = (int) $subModel->insert([
            'pid'           => 1,
            'wiki_category' => 1,
            'subcategory'   => 'Temporary Subcat ' . time(),
            'slug'          => 'temp-subcat-' . time(),
            'status'        => 1,
            'created_on'    => date('d F Y'),
        ], true);
        $this->createdSubcategoryIds[] = $tempId;

        $updatedName = 'Updated Subcategory Name ' . time();
        $controller = $this->createController('admin/documentation/save-subcategory', [], [
            'id'            => $tempId,
            'pid'           => 1,
            'wiki_category' => 1,
            'subcategory'   => $updatedName,
            'sort_order'    => 15,
            'status'        => 0,
        ]);

        $response = $controller->saveSubcategory();
        $this->assertSame(200, $response->getStatusCode());
        $json = json_decode((string) $response->getBody(), true);
        $this->assertSame('success', $json['status']);

        $updated = $subModel->find($tempId);
        $this->assertSame($updatedName, $updated['subcategory']);
        $this->assertSame(0, (int) $updated['status']);
        $this->assertSame(15, (int) $updated['sort_order']);
    }

    public function testSaveSubcategoryValidationRejectsInvalidProduct(): void
    {
        $controller = $this->createController('admin/documentation/save-subcategory', [], [
            'pid'           => 999999,
            'wiki_category' => 1,
            'subcategory'   => 'Invalid Product Subcat',
        ]);

        $response = $controller->saveSubcategory();
        $this->assertSame(400, $response->getStatusCode());
        $json = json_decode((string) $response->getBody(), true);
        $this->assertSame('error', $json['status']);
        $this->assertStringContainsString('Selected product does not exist', $json['message']);
    }

    public function testToggleSubcategoryStatus(): void
    {
        $subModel = model(WikiSubcategoryModel::class);
        $tempId = (int) $subModel->insert([
            'pid'           => 1,
            'wiki_category' => 1,
            'subcategory'   => 'Toggle Subcat ' . time(),
            'slug'          => 'toggle-subcat-' . time(),
            'status'        => 1,
            'created_on'    => date('d F Y'),
        ], true);
        $this->createdSubcategoryIds[] = $tempId;

        // Toggle to Inactive (0)
        $controller = $this->createController('admin/documentation/toggle-subcategory-status', [], ['id' => $tempId]);
        $response = $controller->toggleSubcategoryStatus();
        $json = json_decode((string) $response->getBody(), true);
        $this->assertSame('success', $json['status']);
        $this->assertSame(0, $json['new_status']);
        $this->assertSame(0, (int) $subModel->find($tempId)['status']);

        // Toggle back to Active (1)
        $controller2 = $this->createController('admin/documentation/toggle-subcategory-status', [], ['id' => $tempId]);
        $response2 = $controller2->toggleSubcategoryStatus();
        $json2 = json_decode((string) $response2->getBody(), true);
        $this->assertSame('success', $json2['status']);
        $this->assertSame(1, $json2['new_status']);
        $this->assertSame(1, (int) $subModel->find($tempId)['status']);
    }

    public function testDeleteSubcategoryBlocksWhenArticlesExist(): void
    {
        // Subcategory 1 has articles
        $controller = $this->createController('admin/documentation/delete-subcategory', [], ['id' => 1]);
        $response = $controller->deleteSubcategory();

        $json = json_decode((string) $response->getBody(), true);
        $this->assertSame('error', $json['status']);
        $this->assertStringContainsString('Cannot delete subcategory', $json['message']);
        $this->assertNotNull(model(WikiSubcategoryModel::class)->find(1));
    }

    public function testDeleteSubcategoryDeletesWhenNoArticles(): void
    {
        $subModel = model(WikiSubcategoryModel::class);
        $tempId = (int) $subModel->insert([
            'pid'           => 1,
            'wiki_category' => 1,
            'subcategory'   => 'Disposable Subcat ' . time(),
            'slug'          => 'disposable-subcat-' . time(),
            'status'        => 1,
            'created_on'    => date('d F Y'),
        ], true);

        $controller = $this->createController('admin/documentation/delete-subcategory', [], ['id' => $tempId]);
        $response = $controller->deleteSubcategory();

        $json = json_decode((string) $response->getBody(), true);
        $this->assertSame('success', $json['status']);
        $this->assertNull($subModel->find($tempId));
    }

    public function testReassignSubcategoryMovesArticlesAndDeletes(): void
    {
        $subModel = model(WikiSubcategoryModel::class);
        $contentModel = model(WikiContentModel::class);

        // Create Source Subcategory
        $sourceId = (int) $subModel->insert([
            'pid'           => 1,
            'wiki_category' => 1,
            'subcategory'   => 'Reassign Source Sub ' . time(),
            'slug'          => 'reassign-src-sub-' . time(),
            'status'        => 1,
            'created_on'    => date('d F Y'),
        ], true);

        // Create Target Subcategory
        $targetId = (int) $subModel->insert([
            'pid'           => 1,
            'wiki_category' => 1,
            'subcategory'   => 'Reassign Target Sub ' . time(),
            'slug'          => 'reassign-tgt-sub-' . time(),
            'status'        => 1,
            'created_on'    => date('d F Y'),
        ], true);
        $this->createdSubcategoryIds[] = $targetId;

        // Attach an article to Source Subcategory
        $artId = (int) $contentModel->insert([
            'pid'              => 1,
            'wiki_category'    => 1,
            'wiki_subcategory' => (string) $sourceId,
            'title'            => 'Article for Sub Reassignment ' . time(),
            'slug'             => 'art-sub-reassign-' . time(),
            'status'           => 1,
            'created_on'       => date('d F Y'),
        ], true);
        $this->createdArticleIds[] = $artId;

        $controller = $this->createController('admin/documentation/subcategory/reassign', [], [
            'source_id' => $sourceId,
            'target_id' => $targetId,
        ]);
        $response = $controller->reassignSubcategory();
        $this->assertSame(200, $response->getStatusCode());
        $json = json_decode((string) $response->getBody(), true);
        $this->assertSame('success', $json['status']);

        // Verify article moved to target
        $artAfter = $contentModel->find($artId);
        $this->assertSame((string) $targetId, (string) $artAfter['wiki_subcategory']);

        // Verify source subcategory deleted
        $this->assertNull($subModel->find($sourceId));
    }

    public function testApiCategoriesReflectsNewlyCreatedCategory(): void
    {
        $catModel = model(WikiCategoryModel::class);
        $catName = 'Dynamic API Category ' . time();
        $tempId = (int) $catModel->insert([
            'name'       => $catName,
            'slug'       => 'dynamic-api-cat-' . time(),
            'status'     => 1,
            'sort_order' => 1,
            'created_on' => date('d F Y'),
        ], true);
        $this->createdCategoryIds[] = $tempId;

        $controller = $this->createController('admin/documentation/api/categories', ['product_id' => 1]);
        $response = $controller->apiCategories();

        $this->assertSame(200, $response->getStatusCode());
        $json = json_decode((string) $response->getBody(), true);
        $this->assertSame('success', $json['status']);

        $found = false;
        foreach ($json['data'] as $cat) {
            if ((int) $cat['id'] === $tempId) {
                $found = true;
                $this->assertSame($catName, $cat['name']);
                break;
            }
        }
        $this->assertTrue($found, 'Newly created category should appear in api/categories output');
    }

    public function testApiSubcategoriesReflectsNewlyCreatedSubcategory(): void
    {
        $subModel = model(WikiSubcategoryModel::class);
        $subName = 'Dynamic API Subcategory ' . time();
        $tempId = (int) $subModel->insert([
            'pid'           => 1,
            'wiki_category' => 1,
            'subcategory'   => $subName,
            'slug'          => 'dynamic-api-subcat-' . time(),
            'status'        => 1,
            'sort_order'    => 1,
            'created_on'    => date('d F Y'),
        ], true);
        $this->createdSubcategoryIds[] = $tempId;

        $controller = $this->createController('admin/documentation/api/subcategories', ['product_id' => 1, 'category_id' => 1]);
        $response = $controller->apiSubcategories();

        $this->assertSame(200, $response->getStatusCode());
        $json = json_decode((string) $response->getBody(), true);
        $this->assertSame('success', $json['status']);

        $found = false;
        foreach ($json['data'] as $sub) {
            if ((int) $sub['id'] === $tempId) {
                $found = true;
                $this->assertSame($subName, $sub['subcategory']);
                break;
            }
        }
        $this->assertTrue($found, 'Newly created subcategory should appear in api/subcategories output');
    }
}
