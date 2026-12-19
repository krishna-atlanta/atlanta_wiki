<?php

namespace Tests\Unit;

use App\Controllers\AdminDocumentation;
use App\Models\ProductCategoryModel;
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
 * Automated tests for Grouped Documentation Listing & Interactive Section Modal.
 *
 * @internal
 */
final class AdminDocumentationGroupedTest extends CIUnitTestCase
{
    private static ?array $baselineCounts = null;
    private WikiContentModel $contentModel;
    private WikiCategoryModel $categoryModel;
    private WikiSubcategoryModel $subcategoryModel;
    private ProductModel $productModel;

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        $db = \Config\Database::connect();
        self::$baselineCounts = [
            'wiki_content'       => (int) $db->table('wiki_content')->countAllResults(),
            'wiki_category'      => (int) $db->table('wiki_category')->countAllResults(),
            'wiki_subcategory'   => (int) $db->table('wiki_subcategory')->countAllResults(),
            'products'           => (int) $db->table('products')->countAllResults(),
            'product_categories' => (int) $db->table('product_categories')->countAllResults(),
        ];
    }

    protected function setUp(): void
    {
        parent::setUp();
        Services::resetSingle('response');
        $this->contentModel = new WikiContentModel();
        $this->categoryModel = new WikiCategoryModel();
        $this->subcategoryModel = new WikiSubcategoryModel();
        $this->productModel = new ProductModel();
    }

    protected function tearDown(): void
    {
        $this->deauthenticateAdmin();
        Services::resetSingle('response');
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

    private function createRequest(string $method = 'GET', array $params = [], string $uriStr = 'http://localhost/admin/documentation'): IncomingRequest
    {
        $uri = new URI($uriStr);
        $config = config('App');
        $request = new IncomingRequest($config, $uri, null, new UserAgent());
        $request->setMethod($method);

        if (strtoupper($method) === 'GET') {
            $request->setGlobal('get', $params);
        } else {
            $request->setGlobal('post', $params);
        }

        return $request;
    }

    /**
     * Test 1: Verify findGroupedForAdmin groups by unique Product + Main Category.
     */
    public function testGroupedForAdminReturnsUniqueProductAndCategoryCombinations(): void
    {
        $groups = $this->contentModel->findGroupedForAdmin();

        $this->assertNotEmpty($groups, 'Groups list should not be empty.');

        $seenCombinations = [];
        $totalSumSections = 0;

        foreach ($groups as $g) {
            $this->assertArrayHasKey('pid', $g);
            $this->assertArrayHasKey('product_name', $g);
            $this->assertArrayHasKey('wiki_category', $g);
            $this->assertArrayHasKey('category_name', $g);
            $this->assertArrayHasKey('total_sections', $g);
            $this->assertArrayHasKey('published_count', $g);
            $this->assertArrayHasKey('draft_count', $g);
            $this->assertArrayHasKey('last_updated', $g);

            $combo = $g['pid'] . '_' . $g['wiki_category'];
            $this->assertArrayNotHasKey($combo, $seenCombinations, "Duplicate group combination found for PID {$g['pid']} and Category {$g['wiki_category']}");
            $seenCombinations[$combo] = true;

            $totalSumSections += (int) $g['total_sections'];

            // Validate that published + draft = total sections
            $this->assertSame(
                (int) $g['total_sections'],
                (int) $g['published_count'] + (int) $g['draft_count'],
                "Sum of published and draft counts must equal total_sections for {$combo}"
            );
        }

        // Total count across all groups must match exact total articles in wiki_content
        $totalArticlesInDb = $this->contentModel->countAllResults();
        $this->assertSame($totalArticlesInDb, $totalSumSections, 'Sum of grouped sections must equal total database articles.');
    }

    /**
     * Test 2: Verify accurate counts for known product groups (e.g. E-101 Setup).
     */
    public function testAccurateSectionAndStatusCountsAcrossGroups(): void
    {
        // E-101 (pid = 1), Setup (category = 1)
        $groups = $this->contentModel->findGroupedForAdmin(1, 1);

        $this->assertCount(1, $groups, 'Should return exactly 1 group for Product 1 + Category 1');
        $group = $groups[0];

        $this->assertSame(1, (int) $group['pid']);
        $this->assertSame(1, (int) $group['wiki_category']);
        $this->assertSame('Setup', $group['category_name']);
        $this->assertSame(6, (int) $group['total_sections'], 'E-101 Setup should have 6 sections');
        $this->assertSame(6, (int) $group['published_count'], 'All 6 sections should be published');
        $this->assertSame(0, (int) $group['draft_count'], 'Draft count should be 0');
    }

    /**
     * Test 3: Multiple articles under one subcategory are returned distinctly.
     */
    public function testFindArticlesInGroupReturnsAllDistinctArticlesIncludingMultipleUnderSameSubcategory(): void
    {
        $articles = $this->contentModel->findArticlesInGroup(1, 1);

        $this->assertCount(6, $articles, 'Must return all 6 distinct articles under E-101 Setup');

        $articleIds = [];
        $subcategoriesCount = [];

        foreach ($articles as $art) {
            $this->assertArrayHasKey('id', $art);
            $this->assertArrayHasKey('title', $art);
            $this->assertArrayHasKey('slug', $art);
            $this->assertArrayHasKey('subcategory_name', $art);
            $this->assertArrayHasKey('discription', $art);
            $this->assertArrayHasKey('status', $art);

            $this->assertNotContains($art['id'], $articleIds, "Duplicate article ID #{$art['id']} returned");
            $articleIds[] = $art['id'];

            $subName = $art['subcategory_name'];
            $subcategoriesCount[$subName] = ($subcategoriesCount[$subName] ?? 0) + 1;
        }

        // Subcategory "Steps to Install SIM Card" has 2 articles; verify both appear distinctly
        $this->assertTrue(
            isset($subcategoriesCount['Steps to Install SIM Card']) && $subcategoriesCount['Steps to Install SIM Card'] >= 2,
            'Subcategory with multiple articles should have all its articles listed individually.'
        );
    }

    /**
     * Test 4: Verify apiGroupedArticles endpoint returns correct JSON.
     */
    public function testApiGroupedArticlesEndpointReturnsJsonWithCorrectCounts(): void
    {
        $this->authenticateAdmin();

        $controller = new AdminDocumentation();
        $request = $this->createRequest('GET', [], 'http://localhost/admin/documentation/api/grouped-articles');
        $controller->initController($request, Services::response(), Services::logger());

        $response = $controller->apiGroupedArticles();

        $this->assertSame(200, $response->getStatusCode());
        $body = json_decode($response->getBody(), true);

        $this->assertSame('success', $body['status']);
        $this->assertGreaterThan(0, $body['count']);
        $this->assertGreaterThan(0, $body['total_articles']);
        $this->assertIsArray($body['data']);
        $this->assertArrayHasKey('csrf_token', $body);
    }

    /**
     * Test 5: Verify apiGroupDetails endpoint returns group metadata and individual articles for modal.
     */
    public function testApiGroupDetailsEndpointReturnsAccurateGroupMetadataAndArticles(): void
    {
        $this->authenticateAdmin();

        $controller = new AdminDocumentation();
        $request = $this->createRequest('GET', ['product_id' => 1, 'category_id' => 1], 'http://localhost/admin/documentation/api/group-details');
        $controller->initController($request, Services::response(), Services::logger());

        $response = $controller->apiGroupDetails();

        $this->assertSame(200, $response->getStatusCode());
        $body = json_decode($response->getBody(), true);

        $this->assertSame('success', $body['status']);
        $this->assertArrayHasKey('group', $body);
        $this->assertSame(1, (int) $body['group']['product_id']);
        $this->assertSame(1, (int) $body['group']['category_id']);
        $this->assertSame('Setup', $body['group']['category_name']);
        $this->assertSame(6, (int) $body['group']['total_sections']);

        $this->assertArrayHasKey('articles', $body);
        $this->assertCount(6, $body['articles']);

        // Check article attributes
        $firstArt = $body['articles'][0];
        $this->assertNotEmpty($firstArt['title']);
        $this->assertNotEmpty($firstArt['subcategory_name']);
        $this->assertArrayHasKey('status', $firstArt);
    }

    /**
     * Test 6: Verify apiGroupDetails returns 400 when invalid IDs are supplied.
     */
    public function testApiGroupDetailsRequiresValidIds(): void
    {
        $this->authenticateAdmin();

        $controller = new AdminDocumentation();
        $request = $this->createRequest('GET', ['product_id' => 0, 'category_id' => 0], 'http://localhost/admin/documentation/api/group-details');
        $controller->initController($request, Services::response(), Services::logger());

        $response = $controller->apiGroupDetails();

        $this->assertSame(400, $response->getStatusCode());
        $body = json_decode($response->getBody(), true);
        $this->assertSame('error', $body['status']);
    }

    /**
     * Test 7: Verify search and filter parameters on grouped results.
     */
    public function testSearchAndFiltersOnGroupedResults(): void
    {
        // Product filter
        $groupsProduct1 = $this->contentModel->findGroupedForAdmin(1);
        $this->assertNotEmpty($groupsProduct1);
        foreach ($groupsProduct1 as $g) {
            $this->assertSame(1, (int) $g['pid']);
        }

        // Category filter
        $groupsCat1 = $this->contentModel->findGroupedForAdmin(null, 1);
        $this->assertNotEmpty($groupsCat1);
        foreach ($groupsCat1 as $g) {
            $this->assertSame(1, (int) $g['wiki_category']);
        }

        // Search filter
        $searchGroups = $this->contentModel->findGroupedForAdmin(null, null, null, 'SIM');
        $this->assertNotEmpty($searchGroups, 'Searching for SIM should return matching product groups');
    }

    /**
     * Test 8: Verify missing/legacy products are handled safely without crashing.
     */
    public function testMissingOrLegacyProductSafelyHandled(): void
    {
        // Legacy product ID 30 exists in wiki_content but not in products table
        $groups = $this->contentModel->findGroupedForAdmin(30);

        $this->assertNotEmpty($groups, 'Legacy product 30 records should be found.');
        foreach ($groups as $g) {
            $this->assertSame('Product #30', $g['product_name'], 'Fallback name should be Product #30');
            $this->assertGreaterThan(0, (int) $g['total_sections']);
        }
    }

    /**
     * Test 9: Verify index action content tab renders grouped table and modal elements.
     */
    public function testGroupedViewRendersGroupedColumnsAndModalElements(): void
    {
        $this->authenticateAdmin();

        $controller = new AdminDocumentation();
        $request = $this->createRequest('GET', ['tab' => 'content']);
        $controller->initController($request, Services::response(), Services::logger());

        $viewHtml = $controller->index();

        $this->assertIsString($viewHtml);
        $this->assertStringContainsString('Subcategories / Sections', $viewHtml);
        $this->assertStringContainsString('Content Status', $viewHtml);
        $this->assertStringContainsString('Last Updated', $viewHtml);
        $this->assertStringContainsString('openGroupArticlesModal', $viewHtml);
        $this->assertStringContainsString('modalGroupArticles', $viewHtml);
        $this->assertStringContainsString('section-count-btn', $viewHtml);
        $this->assertStringContainsString('modalDuplicateArticle', $viewHtml);

        $viewFile = APPPATH . 'Views/admin/documentation.php';
        $this->assertFileExists($viewFile);
        $this->assertStringContainsString('cloneSingleArticleFromGroup', file_get_contents($viewFile));

        $jsFile = FCPATH . 'assets/js/admin_documentation.js';
        $this->assertFileExists($jsFile);
        $jsContent = file_get_contents($jsFile);
        $this->assertStringContainsString('cloneArticleFromGroup', $jsContent);
        $this->assertStringContainsString('cloneSingleArticleFromGroup', $jsContent);
    }

    /**
     * Test 10: Verify cloning article creates new record with copied fields and unique slug.
     */
    public function testCloningArticleCreatesNewRecordWithCopiedFieldsAndUniqueSlug(): void
    {
        $this->authenticateAdmin();

        $original = $this->contentModel->find(1);
        $this->assertNotNull($original, 'Original article #1 must exist');

        $cloneTitle = 'SIM Installation Cloned Test';
        $request = $this->createRequest('POST', [
            'source_id'               => 1,
            'target_pid'              => 1,
            'target_wiki_category'    => 1,
            'target_wiki_subcategory' => (string) $original['wiki_subcategory'],
            'new_title'               => $cloneTitle,
            'status'                  => 0, // Test draft cloning
        ], 'http://localhost/admin/documentation/duplicate');

        // Mark as AJAX
        $request->setHeader('X-Requested-With', 'XMLHttpRequest');

        $controller = new AdminDocumentation();
        $controller->initController($request, Services::response(), Services::logger());

        $response = $controller->duplicateContent();
        $this->assertSame(200, $response->getStatusCode());

        $body = json_decode($response->getBody(), true);
        $this->assertSame('success', $body['status']);
        $this->assertArrayHasKey('new_id', $body);
        $newId = (int) $body['new_id'];
        $this->assertGreaterThan(0, $newId);
        $this->assertNotSame((int) $original['id'], $newId);

        // Fetch cloned article from DB
        $cloned = $this->contentModel->find($newId);
        $this->assertNotNull($cloned);
        $this->assertSame($cloneTitle, $cloned['title']);
        $this->assertSame((int) $original['pid'], (int) $cloned['pid']);
        $this->assertSame((int) $original['wiki_category'], (int) $cloned['wiki_category']);
        $this->assertSame((string) $original['wiki_subcategory'], (string) $cloned['wiki_subcategory']);
        $this->assertSame($original['discription'], $cloned['discription']);
        $this->assertSame($original['short_description'], $cloned['short_description']);
        $this->assertSame(0, (int) $cloned['status'], 'Status should be saved as Draft (0)');
        $this->assertNotEmpty($cloned['slug']);

        // Check original article is untouched
        $refreshedOriginal = $this->contentModel->find(1);
        $this->assertSame($original['title'], $refreshedOriginal['title']);
        $this->assertSame($original['slug'], $refreshedOriginal['slug']);
        $this->assertSame($original['status'], $refreshedOriginal['status']);

        // Clean up
        $this->contentModel->delete($newId);
    }

    /**
     * Test 11: Verify cloning generates -copy suffix when title/slug already exists.
     */
    public function testCloningGeneratesUniqueSlugWithCopySuffixWhenOriginalTitleReused(): void
    {
        $this->authenticateAdmin();

        $original = $this->contentModel->find(1);
        $this->assertNotNull($original);

        // Submit with empty title so it reuses the original title
        $request = $this->createRequest('POST', [
            'source_id'               => 1,
            'target_pid'              => (int) $original['pid'],
            'target_wiki_category'    => (int) $original['wiki_category'],
            'target_wiki_subcategory' => (string) $original['wiki_subcategory'],
            'new_title'               => $original['title'],
            'status'                  => 1,
        ], 'http://localhost/admin/documentation/duplicate');
        $request->setHeader('X-Requested-With', 'XMLHttpRequest');

        $controller = new AdminDocumentation();
        $controller->initController($request, Services::response(), Services::logger());

        $response = $controller->duplicateContent();
        $this->assertSame(200, $response->getStatusCode());
        $body = json_decode($response->getBody(), true);
        $newId = (int) $body['new_id'];

        $cloned = $this->contentModel->find($newId);
        $this->assertNotNull($cloned);
        $this->assertStringContainsString('-copy', $cloned['slug'], 'Slug must have -copy suffix');

        // Clean up
        $this->contentModel->delete($newId);
    }

    /**
     * Test 12: Verify newly cloned article updates group section count and modal articles.
     */
    public function testClonedArticleAppearsInGroupedCountsAndModalArticles(): void
    {
        $this->authenticateAdmin();

        $beforeGroups = $this->contentModel->findGroupedForAdmin(1, 1);
        $beforeCount = (int) $beforeGroups[0]['total_sections'];

        // Clone into E-101 Setup
        $cloneTitle = 'E-101 Temporary Cloned Section ' . bin2hex(random_bytes(3));
        $request = $this->createRequest('POST', [
            'source_id'               => 1,
            'target_pid'              => 1,
            'target_wiki_category'    => 1,
            'target_wiki_subcategory' => '1',
            'new_title'               => $cloneTitle,
            'status'                  => 1,
        ], 'http://localhost/admin/documentation/duplicate');
        $request->setHeader('X-Requested-With', 'XMLHttpRequest');

        $controller = new AdminDocumentation();
        $controller->initController($request, Services::response(), Services::logger());
        $response = $controller->duplicateContent();
        $body = json_decode($response->getBody(), true);
        $newId = (int) $body['new_id'];

        // Verify group count increases by 1
        $afterGroups = $this->contentModel->findGroupedForAdmin(1, 1);
        $this->assertSame($beforeCount + 1, (int) $afterGroups[0]['total_sections']);

        // Verify group details modal articles include the new clone
        $articles = $this->contentModel->findArticlesInGroup(1, 1);
        $articleTitles = array_column($articles, 'title');
        $this->assertContains($cloneTitle, $articleTitles);

        // Clean up
        $this->contentModel->delete($newId);

        // Verify count returns to original
        $revertedGroups = $this->contentModel->findGroupedForAdmin(1, 1);
        $this->assertSame($beforeCount, (int) $revertedGroups[0]['total_sections']);
    }

    /**
     * Test 13: Verify database record counts remain strictly unchanged after test operations.
     */
    public function testDatabaseRecordCountsArePreserved(): void
    {
        $this->assertNotNull(self::$baselineCounts);
        $this->assertSame(self::$baselineCounts['wiki_content'], $this->contentModel->countAllResults(), 'wiki_content count must remain unchanged after test operations');
        $this->assertSame(self::$baselineCounts['wiki_category'], $this->categoryModel->countAllResults(), 'wiki_category count must remain unchanged after test operations');
        $this->assertSame(self::$baselineCounts['wiki_subcategory'], $this->subcategoryModel->countAllResults(), 'wiki_subcategory count must remain unchanged after test operations');
        $this->assertSame(self::$baselineCounts['products'], $this->productModel->countAllResults(), 'products count must remain unchanged after test operations');
        $this->assertSame(self::$baselineCounts['product_categories'], (new ProductCategoryModel())->countAllResults(), 'product_categories count must remain unchanged after test operations');

        // Verify counts meet minimum required catalog baseline
        $this->assertGreaterThanOrEqual(172, $this->contentModel->countAllResults(), 'wiki_content must have at least 172 records');
        $this->assertGreaterThanOrEqual(61, $this->productModel->countAllResults(), 'products must have at least 61 records');
        $this->assertGreaterThanOrEqual(12, $this->categoryModel->countAllResults(), 'wiki_category must have at least 12 records');
        $this->assertGreaterThanOrEqual(181, $this->subcategoryModel->countAllResults(), 'wiki_subcategory must have at least 181 records');
        $this->assertGreaterThanOrEqual(9, (new ProductCategoryModel())->countAllResults(), 'product_categories must have at least 9 records');
    }
}
