<?php

namespace Tests\Unit;

use App\Controllers\Home;
use CodeIgniter\Config\Services;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\URI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Final Enterprise Verification Suite for Atlanta Systems Wiki Homepage
 */
final class FinalVerificationTest extends CIUnitTestCase
{
    private Home $controller;

    protected function setUp(): void
    {
        parent::setUp();
        $this->controller = new Home();
    }

    private function executeRequest(string $url, array $params = []): string
    {
        $uri = new URI(site_url($url));
        if (!empty($params)) {
            $uri->setQuery(http_build_query($params));
        }

        $request = new IncomingRequest(config('App'), $uri, null, new UserAgent());
        if (!empty($params)) {
            $request->setGlobal('get', $params);
        }

        $this->controller->initController($request, Services::response(), Services::logger());

        if ($url === '/' || $url === 'products') {
            $res = $this->controller->products();
        } elseif (preg_match('#^products/(\d+)$#', $url, $m)) {
            $res = $this->controller->category((int) $m[1]);
        } elseif (str_starts_with($url, 'product/')) {
            $id = (int) substr($url, 8);
            $res = $this->controller->product($id);
        } elseif ($url === 'search') {
            $res = $this->controller->search();
        } elseif (str_starts_with($url, 'documentation/category/')) {
            $id = substr($url, strlen('documentation/category/'));
            $res = $this->controller->wikiCategory($id);
        } elseif (in_array($url, ['user-guide', 'integration-guides', 'api-reference', 'troubleshooting'], true)) {
            $res = $this->controller->resourceHub($url);
        } else {
            $res = $this->controller->products();
        }

        return is_string($res) ? $res : (string) $res->getBody();
    }

    public function testHomepageReturnsHttp200AndRendersCleanLayout(): void
    {
        $html = $this->executeRequest('/');
        $this->assertStringContainsString('<!doctype html>', $html);
        $this->assertStringContainsString('Technical Documentation', $html);
        $this->assertStringContainsString('Connected World', $html);
        $this->assertStringContainsString('data-portal-fragment', $html);
        $this->assertStringContainsString('wiki-hero-card', $html);
        $this->assertStringContainsString('Product Categories', $html);
        $this->assertStringContainsString('Quick Links &amp; Guides', $html);
        $this->assertStringContainsString('Recent Documentation', $html);
        $this->assertStringContainsString('Popular Hardware', $html);
    }

    public function testCatalogAndProductDetailsReturnHttp200(): void
    {
        $productsHtml = $this->executeRequest('products');
        $this->assertStringContainsString('Product Categories', $productsHtml);

        $product1Html = $this->executeRequest('product/1');
        $this->assertStringContainsString('E-101', $product1Html);
        $this->assertStringContainsString('Vehicle Telematics', $product1Html);
    }

    public function testHeaderOrderAndElements(): void
    {
        $html = $this->executeRequest('/');

        // Verify Atlanta logo in header to left of search
        $this->assertStringContainsString('wiki-header-brand', $html);
        $this->assertStringContainsString('header-search-form', $html);
        $this->assertStringContainsString('Products', $html);
        $this->assertStringContainsString('Support', $html);

        // Verify "About" removed completely from header nav
        $this->assertDoesNotMatchRegularExpression('/<header.*?<a[^>]*>About<\/a>.*?<\/header>/is', $html);
    }

    public function testRealDatabaseSearchFunctionality(): void
    {
        // 1. Search for telematics
        $html = $this->executeRequest('search', ['q' => 'telematics']);
        $this->assertStringContainsString('Search Results', $html);
        $this->assertStringContainsString('Telematics', $html);
        $this->assertStringContainsString('Found', $html);

        // 2. Search for E-101
        $e101Html = $this->executeRequest('search', ['q' => 'E-101']);
        $this->assertStringContainsString('E-101', $e101Html);
        $this->assertStringContainsString('Hardware / Device', $e101Html);

        // 3. Empty query
        $emptyHtml = $this->executeRequest('search', ['q' => '']);
        $this->assertStringContainsString('Search Atlanta Systems Documentation', $emptyHtml);
        $this->assertStringContainsString('Try searching for:', $emptyHtml);
    }

    public function testCategoryCardGridAndInPlaceExpandablePreviews(): void
    {
        $html = $this->executeRequest('/');

        // 4 Columns per row on desktop
        $this->assertStringContainsString('row-cols-lg-4', $html);
        $this->assertStringContainsString('row-cols-md-2', $html);
        $this->assertStringContainsString('row-cols-1', $html);

        // In-place expansion markup
        $this->assertStringContainsString('category-products-collapse', $html);
        $this->assertStringContainsString('category-toggle-btn', $html);
        $this->assertStringContainsString('View more', $html);
    }

    public function testQuickLinksAreGlobalResourceEntryPointsNotHardcodedToE101(): void
    {
        $html = $this->executeRequest('/');

        // Must NOT link directly to /product/1 for Setup
        $this->assertDoesNotMatchRegularExpression('/<div[^>]*Setup.*?href="[^"]*\/product\/1"/is', $html);

        // Must link to wiki category documentation hubs
        $this->assertStringContainsString('documentation/category/1', $html);
        $this->assertStringContainsString('documentation/category/2', $html);
        $this->assertStringContainsString('documentation/category/9', $html);
        $this->assertStringContainsString('documentation/category/10', $html);

        // Verify each category hub works and lists multiple products without downloads
        foreach ([1, 2, 9, 10] as $catId) {
            $hubHtml = $this->executeRequest('documentation/category/' . $catId);
            $this->assertStringContainsString('catProductsGrid', $hubHtml);
            $this->assertStringNotContainsString('Download User Manual', $hubHtml);
        }
    }

    public function testPopularHardwareUsesCuratedPositionOrdering(): void
    {
        $html = $this->executeRequest('/');
        $this->assertStringContainsString('Popular Hardware', $html);

        // Database curated query (with Wiki published requirement)
        $db = \Config\Database::connect();
        $expected = $db->table('products p')
            ->select('p.id, p.pro_name')
            ->where('p.status', 1)
            ->where(\App\Models\ProductModel::wikiPublishedCondition('p'), null, false)
            ->orderBy('(CASE WHEN p.position IS NOT NULL AND p.position != "" AND p.position != 0 THEN CAST(p.position AS UNSIGNED) ELSE 999999 END) ASC, p.id ASC')
            ->limit(4)
            ->get()->getResultArray();

        foreach ($expected as $p) {
            $this->assertStringContainsString($p['pro_name'], $html);
        }
    }

    public function testZeroNetworkBandLabelsOnHomepage(): void
    {
        $html = $this->executeRequest('/');

        // Isolate main dashboard area
        preg_match('/<div class="wiki-main-col.*?>(.*?)<\/div>\s*<\/div>\s*<\/div>/s', $html, $matches);
        $mainColHtml = $matches[1] ?? $html;

        // Verify ZERO occurrences of network band labels
        $this->assertDoesNotMatchRegularExpression('/\b[2-5]G\s*Band\b/i', $mainColHtml, 'Found network band label in homepage');
        $this->assertDoesNotMatchRegularExpression('/\b[2-5]G\b/i', $mainColHtml, 'Found 2G/3G/4G/5G in homepage');
        $this->assertDoesNotMatchRegularExpression('/\bBand\b/i', $mainColHtml, 'Found "Band" in homepage');
    }

    public function testDatabaseIntegrityUnchanged(): void
    {
        $db = \Config\Database::connect();
        $this->assertGreaterThan(0, $db->table('products')->countAllResults());
        $this->assertGreaterThan(0, $db->table('product_categories')->countAllResults());
        $this->assertGreaterThan(0, $db->table('wiki_category')->countAllResults());
        $this->assertGreaterThan(0, $db->table('wiki_subcategory')->countAllResults());
        $this->assertGreaterThan(0, $db->table('wiki_content')->countAllResults());
    }

    public function testCategoryCardStructureAndTogglePosition(): void
    {
        $html = $this->executeRequest('/');

        // 1. View More toggle button must exist and appear before Explore Documentation
        $this->assertStringContainsString('category-toggle-btn', $html);
        $this->assertStringContainsString('View more', $html);
        $this->assertStringContainsString('Explore Documentation', $html);

        $posToggle = strpos($html, 'category-toggle-btn');
        $posExplore = strpos($html, 'Explore Documentation');
        $this->assertNotFalse($posToggle);
        $this->assertNotFalse($posExplore);
        $this->assertLessThan($posExplore, $posToggle, 'View more toggle must be placed above Explore Documentation');

        // 2. No category descriptions or network band labels
        $this->assertStringNotContainsString('category-short-desc', $html);
    }

    public function testWikiCategoryListingPageFeatures(): void
    {
        $html = $this->executeRequest('documentation/category/1');

        // Toolbar: Search and Sort
        $this->assertStringContainsString('catProductSearch', $html);
        $this->assertStringContainsString('catProductSort', $html);

        // Product grid
        $this->assertStringContainsString('catProductsGrid', $html);
        $this->assertStringContainsString('product-grid-item', $html);

        // Subcategory topics listed
        $this->assertStringContainsString('Available Topics', $html);

        // NO download sections
        $this->assertStringNotContainsString('Download User Manual', $html);
        $this->assertStringNotContainsString('Protected Assets', $html);
    }

    public function testMobileResponsiveMarkup(): void
    {
        $html = $this->executeRequest('/');

        // Compact header and separate mobile search wrap for < 768px
        $this->assertStringContainsString('header-mobile-search-wrap', $html);
        $this->assertStringContainsString('header-mobile-search', $html);

        // Offcanvas sidebar for mobile/tablet with header & dismiss
        $this->assertStringContainsString('wiki-sidebar-col', $html);
        $this->assertStringContainsString('offcanvas-header', $html);
        $this->assertStringContainsString('offcanvas-body', $html);

        // Responsive grid classes
        $this->assertStringContainsString('row-cols-1', $html);
        $this->assertStringContainsString('row-cols-md-2', $html);
        $this->assertStringContainsString('row-cols-lg-4', $html);
    }

    public function testProductCategoryDocumentationPageHasSidebarAndRealImages(): void
    {
        $html = $this->executeRequest('products/2');

        // Feature 1.A: Sidebar structure present
        $this->assertStringContainsString('wiki-dashboard-layout', $html);
        $this->assertStringContainsString('wiki-sidebar-col', $html);
        $this->assertStringContainsString('id="wikiSidebar"', $html);
        $this->assertStringContainsString('wiki-sidebar-inner', $html);
        $this->assertStringContainsString('wiki-sidebar-scroll', $html);

        // Feature 1.B: Real product images loaded, no generic icon
        $this->assertStringContainsString('catalogue-product-icon', $html);
        $this->assertStringContainsString('assets/images/products/', $html);
        $this->assertStringContainsString('E-101.webp', $html);
        $this->assertStringContainsString('G-100.webp', $html);
    }

    public function testWikiCategoryListingHasRegionFilterAndImageLeftLayout(): void
    {
        $html = $this->executeRequest('documentation/category/1');

        // Feature 2.B: India / International filter controls based on products.globally
        $this->assertStringContainsString('id="catRegionFilter"', $html);
        $this->assertStringContainsString('data-region="all"', $html);
        $this->assertStringContainsString('data-region="india"', $html);
        $this->assertStringContainsString('data-region="international"', $html);

        // Products contain data-globally
        $this->assertStringContainsString('data-globally="0"', $html);
        $this->assertStringContainsString('data-globally="1"', $html);

        // Feature 2.C: Image left, name & category right
        $this->assertStringContainsString('wiki-cat-media-box', $html);

        // Feature 2.D: Explore Documentation button matching homepage
        $this->assertStringContainsString('Explore Documentation', $html);
        $this->assertStringContainsString('hover-primary', $html);
    }

    public function testDarkLightModeMarkupAndStyles(): void
    {
        $html = $this->executeRequest('/');

        // Feature 3: Theme toggle button in header
        $this->assertStringContainsString('id="portalThemeToggle"', $html);
        $this->assertStringContainsString('theme-icon-sun', $html);
        $this->assertStringContainsString('theme-icon-moon', $html);
        $this->assertStringContainsString('portal_theme', $html);

        // Dark mode styles present in portal.css
        $css = file_get_contents(FCPATH . 'assets/css/portal.css');
        $this->assertStringContainsString('[data-bs-theme="dark"]', $css);
        $this->assertStringContainsString('[data-theme="dark"]', $css);
    }
}


