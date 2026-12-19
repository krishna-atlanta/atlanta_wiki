<?php

namespace Tests\Unit;

use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class PortalViewsTest extends CIUnitTestCase
{
    private array $sampleCategories;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sampleCategories = [
            [
                'id' => 1,
                'name' => 'Vehicle Telematics',
                'title' => 'Vehicle Telematics',
                'short_description' => 'Real-time vehicle tracking, fleet monitoring and sensors.',
                'features_img' => '',
                'status' => 1,
                'products' => [
                    [
                        'id' => 101,
                        'pro_cat' => 1,
                        'title' => 'Advanced 4G GPS Tracker',
                        'pro_name' => 'E-101',
                        'pro_tech' => 'LTE-M / NB-IoT',
                        'type' => 'Telematics',
                        'image' => ''
                    ],
                    [
                        'id' => 102,
                        'pro_cat' => 1,
                        'title' => 'Compact Fleet Tracker',
                        'pro_name' => 'LC-100',
                        'pro_tech' => 'GSM / GNSS',
                        'type' => 'Fleet Tracker',
                        'image' => ''
                    ]
                ]
            ],
            [
                'id' => 2,
                'name' => 'Electric Vehicle Telematics',
                'title' => 'Electric Vehicle Telematics',
                'short_description' => 'EV CAN bus analytics, battery state of health, and motor monitoring.',
                'features_img' => '',
                'status' => 1,
                'products' => [
                    [
                        'id' => 201,
                        'pro_cat' => 2,
                        'title' => 'EV CAN Interface Tracker',
                        'pro_name' => 'EV-300',
                        'pro_tech' => 'CAN / 4G',
                        'type' => 'EV Telematics',
                        'image' => ''
                    ]
                ]
            ]
        ];
    }

    public function testIndexViewRendersFullLayoutWithCleanCategoryStructure(): void
    {
        $html = view('portal/index', [
            'pageTitle' => 'Atlanta Systems Technical Wiki',
            'categories' => $this->sampleCategories,
            'isAjax' => false
        ]);

        $this->assertStringContainsString('<!doctype html>', $html);
        $this->assertStringContainsString('data-portal-fragment', $html);
        $this->assertStringContainsString('wiki-category-card', $html);
        $this->assertStringContainsString('Vehicle Telematics', $html);
        $this->assertStringContainsString('Electric Vehicle Telematics', $html);
        $this->assertStringContainsString('Explore', $html);
        $this->assertStringContainsString('data-searchable', $html);
        // Verify no individual devices or band labels inside homepage category cards
        $this->assertStringNotContainsString('wiki-product-link', $html);
        $this->assertStringNotContainsString('2G Band', $html);
        $this->assertStringNotContainsString('4G Band', $html);
    }

    public function testIndexViewRendersAjaxFragmentWithoutOuterLayout(): void
    {
        $html = view('portal/index', [
            'pageTitle' => 'Atlanta Systems Technical Wiki',
            'categories' => $this->sampleCategories,
            'isAjax' => true
        ]);

        $this->assertStringNotContainsString('<!doctype html>', $html);
        $this->assertStringNotContainsString('<header class="site-header', $html);
        $this->assertStringContainsString('data-portal-fragment', $html);
        $this->assertStringContainsString('wiki-category-card', $html);
        $this->assertStringContainsString('Vehicle Telematics', $html);
    }

    public function testCategoryViewRendersProductCatalogue(): void
    {
        $category = $this->sampleCategories[0];
        $html = view('portal/category', [
            'pageTitle' => $category['title'],
            'category' => $category,
            'products' => $category['products'],
            'isAjax' => false
        ]);

        $this->assertStringContainsString('catalogue-product-card', $html);
        $this->assertStringContainsString('E-101', $html);
        $this->assertStringContainsString('LC-100', $html);
        $this->assertStringContainsString('breadcrumb-trail', $html);
    }

    public function testProductViewRendersTechnicalSpecifications(): void
    {
        $product = [
            'id' => 101,
            'title' => 'Advanced 4G GPS Tracker',
            'pro_name' => 'E-101',
            'pro_tech' => 'LTE-M / NB-IoT',
            'type' => 'Telematics',
            'description' => 'High sensitivity GNSS tracking unit with internal antennas.',
            'image' => '',
            'category_id' => 1,
            'category_name' => 'Vehicle Telematics'
        ];

        $html = view('portal/product', [
            'pageTitle' => $product['title'],
            'product' => $product,
            'isAjax' => false
        ]);

        $this->assertStringContainsString('product-detail-layout', $html);
        $this->assertStringContainsString('E-101', $html);
        $this->assertStringContainsString('LTE-M / NB-IoT', $html);
        $this->assertStringContainsString('Technical Resources & Pinouts Locked', $html);
    }

    public function testProductViewRendersUnlockedDocumentationForApprovedPartner(): void
    {
        $product = [
            'id' => 1,
            'title' => 'E-101 Vehicle Tracker',
            'pro_name' => 'E-101',
            'pro_tech' => '2G Band',
            'type' => 'Telematics',
            'description' => 'Compact 2G vehicle tracking device.',
            'image' => 'E-101.webp',
            'category_id' => 2,
            'category_name' => 'Vehicle Telematics'
        ];

        $specs = [
            ['name' => 'Voltage Range', 'value' => '8-36V DC', 'ordering' => '2G Band']
        ];
        $features = [
            ['feature_name' => 'Built-in Battery Backup', 'feature_description' => 'Sustained power', 'image' => '']
        ];
        $wikiDocs = [
            [
                'id' => 2,
                'title' => 'Pin Configuration',
                'discription' => '<table><tr><td>PIN 1</td><td>VCC</td></tr></table>',
                'category_name' => 'Setup',
                'subcategory_name' => 'Pin Configuration'
            ]
        ];
        $downloads = [
            'manual' => [
                'type' => 'manual',
                'label' => 'Technical User Manual',
                'desc' => 'Hardware wiring and pinout reference',
                'size' => 3984588,
                'url' => site_url('product/1/download/manual')
            ]
        ];

        $html = view('portal/product', [
            'pageTitle' => $product['title'],
            'product' => $product,
            'isApprovedPartner' => true,
            'specs' => $specs,
            'features' => $features,
            'usecases' => [],
            'wikiDocs' => $wikiDocs,
            'downloads' => $downloads,
            'isAjax' => false
        ]);

        $this->assertStringNotContainsString('Technical Resources & Pinouts Locked', $html);
        $this->assertStringContainsString('Approved Partner Documentation Unlocked', $html);
        $this->assertStringContainsString('Technical Specifications', $html);
        $this->assertStringContainsString('Voltage Range', $html);
        $this->assertStringContainsString('8-36V DC', $html);
        $this->assertStringContainsString('Built-in Battery Backup', $html);
        $this->assertStringContainsString('Pin Configuration', $html);
        $this->assertStringContainsString('Technical User Manual', $html);
        $this->assertStringContainsString('Download User Manual', $html);
        // Use cases was empty, so section must not be displayed
        $this->assertStringNotContainsString('Application Use Cases', $html);
    }

    public function testProductViewRendersDynamicProductImageWhenAvailable(): void
    {
        $product = [
            'id' => 1,
            'title' => 'E-101 Vehicle Tracker',
            'pro_name' => 'E-101',
            'pro_tech' => '2G Band',
            'type' => 'Telematics',
            'description' => 'Compact tracker.',
            'image' => 'E-101.webp',
            'category_id' => 2,
            'category_name' => 'Vehicle Telematics'
        ];

        $html = view('portal/product', [
            'pageTitle' => $product['title'],
            'product' => $product,
            'isApprovedPartner' => false,
            'isAjax' => false
        ]);

        $this->assertStringContainsString('product-detail-img', $html);
        $this->assertStringContainsString('assets/images/products/E-101.webp', $html);
        $this->assertStringContainsString('Active Production', $html);
        $this->assertStringContainsString('Device ID: #1', $html);
    }

    public function testHomePageFourColumnGridAndExpandablePreviews(): void
    {
        $controller = new \App\Controllers\Home();
        $controller->initController(
            new \CodeIgniter\HTTP\IncomingRequest(config('App'), new \CodeIgniter\HTTP\URI(site_url('/')), null, new \CodeIgniter\HTTP\UserAgent()),
            \Config\Services::response(),
            \Config\Services::logger()
        );

        $response = $controller->products();
        $html = is_string($response) ? $response : (string) $response->getBody();

        // Must use 4-column responsive grid on desktop
        $this->assertStringContainsString('row-cols-lg-4', $html);
        $this->assertStringContainsString('row-cols-md-2', $html);
        $this->assertStringContainsString('row-cols-1', $html);

        // Category card must have expandable products
        $this->assertStringContainsString('category-products-collapse', $html);
        $this->assertStringContainsString('category-toggle-btn', $html);
        $this->assertStringContainsString('View more', $html);
    }

    public function testRealSearchReturnsMatchingDatabaseContent(): void
    {
        $controller = new \App\Controllers\Home();
        $controller->initController(
            new \CodeIgniter\HTTP\IncomingRequest(config('App'), new \CodeIgniter\HTTP\URI(site_url('search?q=Telematics')), null, new \CodeIgniter\HTTP\UserAgent()),
            \Config\Services::response(),
            \Config\Services::logger()
        );

        $response = $controller->search();
        $html = is_string($response) ? $response : (string) $response->getBody();

        $this->assertStringContainsString('Search Results', $html);
        $this->assertStringContainsString('Telematics', $html);
        $this->assertStringContainsString('data-portal-fragment', $html);
    }

    public function testSearchEmptyQueryDisplaysHelpfulState(): void
    {
        $controller = new \App\Controllers\Home();
        $controller->initController(
            new \CodeIgniter\HTTP\IncomingRequest(config('App'), new \CodeIgniter\HTTP\URI(site_url('search?q=')), null, new \CodeIgniter\HTTP\UserAgent()),
            \Config\Services::response(),
            \Config\Services::logger()
        );

        $response = $controller->search();
        $html = is_string($response) ? $response : (string) $response->getBody();

        $this->assertStringContainsString('Search Atlanta Systems Documentation', $html);
        $this->assertStringContainsString('Try searching for:', $html);
    }

    public function testQuickLinkResourceHubsAreGlobalAndNotHardcodedToE101(): void
    {
        $hubs = ['user-guide', 'integration-guides', 'api-reference', 'troubleshooting'];

        foreach ($hubs as $hub) {
            $controller = new \App\Controllers\Home();
            $controller->initController(
                new \CodeIgniter\HTTP\IncomingRequest(config('App'), new \CodeIgniter\HTTP\URI(site_url($hub)), null, new \CodeIgniter\HTTP\UserAgent()),
                \Config\Services::response(),
                \Config\Services::logger()
            );

            $response = $controller->resourceHub($hub);
            $html = is_string($response) ? $response : (string) $response->getBody();

            $this->assertStringContainsString('Global Technical Resource', $html);
            $this->assertStringContainsString('data-portal-fragment', $html);
            $this->assertStringContainsString('Available Technical Resources', $html);
            // Must have links to switch resources
            $this->assertStringContainsString('Switch Resource:', $html);
        }
    }

    public function testZeroNetworkBandLabelsOnHomePage(): void
    {
        $controller = new \App\Controllers\Home();
        $controller->initController(
            new \CodeIgniter\HTTP\IncomingRequest(config('App'), new \CodeIgniter\HTTP\URI(site_url('/')), null, new \CodeIgniter\HTTP\UserAgent()),
            \Config\Services::response(),
            \Config\Services::logger()
        );

        $response = $controller->products();
        $html = is_string($response) ? $response : (string) $response->getBody();

        // Isolate main dashboard content
        preg_match('/<div class="wiki-main-col.*?>(.*?)<\/div>\s*<\/div>\s*<\/div>/s', $html, $matches);
        $mainColHtml = $matches[1] ?? $html;

        // Ensure ZERO network band labels: 2G, 3G, 4G, 5G, Band
        $this->assertDoesNotMatchRegularExpression('/\b[2-5]G\s*Band\b/i', $mainColHtml);
        $this->assertDoesNotMatchRegularExpression('/\b[2-5]G\b/i', $mainColHtml);
        $this->assertDoesNotMatchRegularExpression('/\bBand\b/i', $mainColHtml);
    }
}
