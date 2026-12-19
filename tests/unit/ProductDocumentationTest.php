<?php

namespace Tests\Unit;

use App\Controllers\AdminDocumentation;
use App\Controllers\Home;
use App\Models\ProductDocumentModel;
use App\Models\ProductModel;
use App\Models\RegistrationStateModel;
use App\Models\RegistrationUserModel;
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
final class ProductDocumentationTest extends CIUnitTestCase
{
    private function createPartnerWithState(string $state = 'APPROVED'): int
    {
        $userModel = model(RegistrationUserModel::class);
        $email = 'unit_test_' . strtolower($state) . '@example.com';
        $existing = $userModel->byEmail($email);
        if ($existing) {
            model(RegistrationStateModel::class)->where('user_id', $existing['id'])->delete();
            $userModel->delete($existing['id']);
        }

        $userId = (int) $userModel->insert([
            'name'         => 'Unit Test ' . ucfirst(strtolower($state)),
            'email'        => $email,
            'phone'        => '+19998887777',
            'password'     => password_hash('ValidPartnerPass#1', PASSWORD_DEFAULT),
            'is_verified'  => 1,
            'status'       => ($state === 'APPROVED' ? 1 : 0),
            'created_at'   => date('Y-m-d H:i:s'),
        ], true);

        model(RegistrationStateModel::class)->insert([
            'user_id'     => $userId,
            'state'       => $state,
            'reviewed_by' => 1,
            'reviewed_at' => date('Y-m-d H:i:s'),
            'created_at'  => date('Y-m-d H:i:s'),
            'updated_at'  => date('Y-m-d H:i:s'),
        ]);

        return $userId;
    }

    private function cleanupUser(int $userId): void
    {
        model(RegistrationStateModel::class)->where('user_id', $userId)->delete();
        model(RegistrationUserModel::class)->delete($userId);
    }

    public function testProductPageRendersLockedForGuest(): void
    {
        session()->destroy();

        $controller = new Home();
        $controller->initController(
            new IncomingRequest(config('App'), new URI(site_url('product/1')), null, new UserAgent()),
            Services::response(),
            Services::logger()
        );

        $response = $controller->product(1);
        $html = is_string($response) ? $response : (string) $response->getBody();

        $this->assertStringContainsString('E-101', $html);
        $this->assertStringContainsString('Technical Resources & Pinouts Locked', $html);
        $this->assertStringNotContainsString('Approved Partner Documentation Unlocked', $html);
    }

    public function testProductPageRendersCleanDocumentationHubForApprovedPartner(): void
    {
        $userId = $this->createPartnerWithState('APPROVED');

        session()->set([
            'auth_user_id'            => $userId,
            'auth_user_name'          => 'Unit Test Partner',
            'auth_user_email'         => 'unit_test_partner@example.com',
            'auth_user_authenticated' => true,
        ]);

        $controller = new Home();
        $controller->initController(
            new IncomingRequest(config('App'), new URI(site_url('product/1')), null, new UserAgent()),
            Services::response(),
            Services::logger()
        );

        $response = $controller->product(1);
        $html = is_string($response) ? $response : (string) $response->getBody();

        $this->assertStringContainsString('E-101', $html);
        $this->assertStringNotContainsString('Technical Resources & Pinouts Locked', $html);
        $this->assertStringContainsString('Approved Partner Documentation Unlocked', $html);
        $this->assertStringContainsString('Documentation', $html);
        $this->assertStringContainsString('Downloads', $html);
        $this->assertStringContainsString('Hardware Features', $html);
        $this->assertStringContainsString('Technical Specifications', $html);
        $this->assertStringContainsString('E-101.webp', $html);
        $this->assertStringContainsString('product-detail-img', $html);

        session()->destroy();
        $this->cleanupUser($userId);
    }

    public function testGuestCannotAccessCategoryDocumentationReader(): void
    {
        session()->destroy();

        $controller = new Home();
        $controller->initController(
            new IncomingRequest(config('App'), new URI(site_url('product/1/documentation/1')), null, new UserAgent()),
            Services::response(),
            Services::logger()
        );

        $response = $controller->categoryDocumentation(1, 1);
        $this->assertInstanceOf(\CodeIgniter\HTTP\RedirectResponse::class, $response);
        $this->assertTrue($response->hasHeader('Location'));
    }

    public function testPendingUserCannotAccessCategoryDocumentationReader(): void
    {
        $userId = $this->createPartnerWithState('PENDING');

        session()->set([
            'auth_user_id'            => $userId,
            'auth_user_name'          => 'Unit Test Pending',
            'auth_user_email'         => 'unit_test_pending@example.com',
            'auth_user_authenticated' => true,
        ]);

        $controller = new Home();
        $controller->initController(
            new IncomingRequest(config('App'), new URI(site_url('product/1/documentation/1')), null, new UserAgent()),
            Services::response(),
            Services::logger()
        );

        $response = $controller->categoryDocumentation(1, 1);
        $this->assertInstanceOf(\CodeIgniter\HTTP\RedirectResponse::class, $response);
        $this->assertTrue($response->hasHeader('Location'));

        session()->destroy();
        $this->cleanupUser($userId);
    }

    public function testApprovedPartnerCanAccessCategoryDocumentationReader(): void
    {
        $userId = $this->createPartnerWithState('APPROVED');

        session()->set([
            'auth_user_id'            => $userId,
            'auth_user_name'          => 'Unit Test Partner',
            'auth_user_email'         => 'unit_test_partner@example.com',
            'auth_user_authenticated' => true,
        ]);

        $controller = new Home();
        $controller->initController(
            new IncomingRequest(config('App'), new URI(site_url('product/1/documentation/1')), null, new UserAgent()),
            Services::response(),
            Services::logger()
        );

        $response = $controller->categoryDocumentation(1, 1);
        $html = is_string($response) ? $response : (string) $response->getBody();

        $this->assertStringContainsString('E-101', $html);
        $this->assertStringContainsString('doc-platform-layout', $html);
        $this->assertStringContainsString('doc-sidebar', $html);
        $this->assertStringContainsString('doc-main-content', $html);

        session()->destroy();
        $this->cleanupUser($userId);
    }

    public function testProtectedDownloadBlocksUnauthenticatedAccess(): void
    {
        session()->destroy();

        $controller = new Home();
        $controller->initController(
            new IncomingRequest(config('App'), new URI(site_url('product/1/download/manual')), null, new UserAgent()),
            Services::response(),
            Services::logger()
        );

        $response = $controller->downloadDocument(1, 'manual');
        $this->assertInstanceOf(\CodeIgniter\HTTP\RedirectResponse::class, $response);
        $this->assertTrue($response->hasHeader('Location'));
    }

    public function testProtectedDownloadServesManualToApprovedPartner(): void
    {
        $userId = $this->createPartnerWithState('APPROVED');

        session()->set([
            'auth_user_id'            => $userId,
            'auth_user_name'          => 'Unit Test Partner',
            'auth_user_email'         => 'unit_test_partner@example.com',
            'auth_user_authenticated' => true,
        ]);

        $controller = new Home();
        $controller->initController(
            new IncomingRequest(config('App'), new URI(site_url('product/1/download/manual')), null, new UserAgent()),
            Services::response(),
            Services::logger()
        );

        $response = $controller->downloadDocument(1, 'manual');
        $this->assertEquals(200, $response->getStatusCode());
        $response->buildHeaders();
        $this->assertStringContainsString('application/pdf', $response->getHeaderLine('Content-Type'));
        $this->assertStringContainsString('attachment', $response->getHeaderLine('Content-Disposition'));
        $this->assertStringContainsString('E-101_Manual.pdf', $response->getHeaderLine('Content-Disposition'));

        session()->destroy();
        $this->cleanupUser($userId);
    }

    public function testProtectedDocumentDownloadByIdServesFile(): void
    {
        $userId = $this->createPartnerWithState('APPROVED');

        session()->set([
            'auth_user_id'            => $userId,
            'auth_user_name'          => 'Unit Test Partner',
            'auth_user_email'         => 'unit_test_partner@example.com',
            'auth_user_authenticated' => true,
        ]);

        // Find an active seeded document
        $doc = model(ProductDocumentModel::class)->where('status', 1)->first();
        $this->assertNotNull($doc, 'At least one active document must exist');

        $controller = new Home();
        $controller->initController(
            new IncomingRequest(config('App'), new URI(site_url('documentation/download/' . $doc['id'])), null, new UserAgent()),
            Services::response(),
            Services::logger()
        );

        $response = $controller->downloadDocumentAsset((int) $doc['id']);
        $this->assertEquals(200, $response->getStatusCode());
        $response->buildHeaders();
        $this->assertStringContainsString('application/pdf', $response->getHeaderLine('Content-Type'));
        $this->assertStringContainsString('attachment', $response->getHeaderLine('Content-Disposition'));

        session()->destroy();
        $this->cleanupUser($userId);
    }

    public function testDocumentationLandingHubRendersActiveProducts(): void
    {
        $controller = new Home();
        $controller->initController(
            new IncomingRequest(config('App'), new URI(site_url('documentation')), null, new UserAgent()),
            Services::response(),
            Services::logger()
        );

        $response = $controller->documentation();
        $html = is_string($response) ? $response : (string) $response->getBody();

        $this->assertStringContainsString('Technical Documentation Hub', $html);
        $this->assertStringContainsString('E-101', $html);
        $this->assertStringContainsString('Recently Updated Articles', $html);
        $this->assertStringContainsString('Recent Document Releases', $html);
    }

    public function testWikiRelationshipsAndCategoryHierarchy(): void
    {
        $categories = model(WikiCategoryModel::class)->findActiveByProductId(1);
        $this->assertNotEmpty($categories, 'E-101 must have active wiki categories');

        $firstCatId = (int) $categories[0]['id'];
        $subcategories = model(WikiSubcategoryModel::class)->findActiveByProductAndCategory(1, $firstCatId);
        $this->assertNotEmpty($subcategories, 'Active subcategories must exist for product 1 and category ' . $firstCatId);

        $articles = model(WikiContentModel::class)->findActiveByProductAndCategory(1, $firstCatId);
        $this->assertNotEmpty($articles, 'Active wiki articles must exist for product 1 and category ' . $firstCatId);

        // Subcategory belongs to Category and Product
        $this->assertEquals(1, (int) $subcategories[0]['pid']);
        $this->assertEquals($firstCatId, (int) $subcategories[0]['wiki_category']);

        // Article belongs to Product, Category, and Subcategory
        $this->assertEquals(1, (int) $articles[0]['pid']);
        $this->assertEquals($firstCatId, (int) $articles[0]['wiki_category']);
    }

    public function testWikiHomePageMatchesScreen1LayoutAndElements(): void
    {
        $controller = new Home();
        $controller->initController(
            new IncomingRequest(config('App'), new URI(site_url('/')), null, new UserAgent()),
            Services::response(),
            Services::logger()
        );

        $response = $controller->products();
        $html = is_string($response) ? $response : (string) $response->getBody();

        // Screen 1 Layout assertions
        $this->assertStringContainsString('Technical Documentation', $html);
        $this->assertStringContainsString('Connected World', $html);
        $this->assertStringContainsString('wiki-cat-card', $html);
        $this->assertStringContainsString('Quick Links &amp; Guides', $html);
        $this->assertStringContainsString('Setup', $html);
        $this->assertStringContainsString('Technical Manual', $html);
        $this->assertStringContainsString('Troubleshooting', $html);
        $this->assertStringContainsString('FAQ', $html);
        $this->assertStringContainsString('Popular Hardware', $html);
        $this->assertStringContainsString('wiki-sidebar-brand', $html);
        $this->assertStringContainsString('Need Help?', $html);
        $this->assertStringContainsString('Contact Support', $html);
    }

    public function testCategoryDocumentationWorksForLegacyProductWithActiveWikiContent(): void
    {
        $userId = $this->createPartnerWithState('APPROVED');

        session()->set([
            'auth_user_id'            => $userId,
            'auth_user_name'          => 'Unit Test Partner',
            'auth_user_email'         => 'unit_test_partner@example.com',
            'auth_user_authenticated' => true,
        ]);

        $controller = new Home();
        $controller->initController(
            new IncomingRequest(config('App'), new URI(site_url('product/30/documentation/1')), null, new UserAgent()),
            Services::response(),
            Services::logger()
        );

        $response = $controller->categoryDocumentation(30, 1);
        $html = is_string($response) ? $response : (string) $response->getBody();

        $this->assertStringContainsString('Product #30', $html);
        $this->assertStringContainsString('Setup', $html);
        $this->assertStringContainsString('doc-platform-layout', $html);
        $this->assertStringContainsString('doc-sidebar', $html);
        $this->assertStringContainsString('Main Unit Preparation Installation', $html);

        session()->destroy();
        $this->cleanupUser($userId);
    }

    public function testAuthenticatedAdminCanAccessCategoryDocumentationDirectly(): void
    {
        session()->destroy();
        $_SESSION['portal_admin_id'] = 1;
        $_SESSION['portal_admin_role'] = 'admin';
        session()->set([
            'portal_admin_id'   => 1,
            'portal_admin_role' => 'admin',
        ]);

        $controller = new Home();
        $controller->initController(
            new IncomingRequest(config('App'), new URI(site_url('product/30/documentation/1')), null, new UserAgent()),
            Services::response(),
            Services::logger()
        );

        $response = $controller->categoryDocumentation(30, 1);
        $html = is_string($response) ? $response : (string) $response->getBody();

        $this->assertStringContainsString('Product #30', $html);
        $this->assertStringContainsString('Setup', $html);

        session()->destroy();
    }

    public function testCategoryDocumentationReturns404ForUnknownProduct(): void
    {
        session()->destroy();
        session()->set([
            'portal_admin_id'   => 1,
            'portal_admin_role' => 'admin',
        ]);

        $controller = new Home();
        $controller->initController(
            new IncomingRequest(config('App'), new URI(site_url('product/99999/documentation/1')), null, new UserAgent()),
            Services::response(),
            Services::logger()
        );

        $this->expectException(\CodeIgniter\Exceptions\PageNotFoundException::class);
        $controller->categoryDocumentation(99999, 1);

        session()->destroy();
    }

    public function testCategoryDocumentationReturns404ForUnknownCategory(): void
    {
        session()->destroy();
        session()->set([
            'portal_admin_id'   => 1,
            'portal_admin_role' => 'admin',
        ]);

        $controller = new Home();
        $controller->initController(
            new IncomingRequest(config('App'), new URI(site_url('product/1/documentation/99999')), null, new UserAgent()),
            Services::response(),
            Services::logger()
        );

        $this->expectException(\CodeIgniter\Exceptions\PageNotFoundException::class);
        $controller->categoryDocumentation(1, 99999);

        session()->destroy();
    }

    public function testViewInPortalReaderUrlPatternInViewsAndJavascript(): void
    {
        $viewFile = APPPATH . 'Views/admin/documentation.php';
        $this->assertFileExists($viewFile);
        $viewContent = file_get_contents($viewFile);
        $this->assertStringContainsString("site_url('product/' . \$pId . '/documentation/' . \$cId)", $viewContent);
        $this->assertStringContainsString('View in Portal Reader', $viewContent);
        $this->assertStringContainsString('btnGroupModalViewReader', $viewContent);
        $this->assertStringContainsString('meta name="site-base"', $viewContent);

        $jsFile = FCPATH . 'assets/js/admin_documentation.js';
        $this->assertFileExists($jsFile);
        $jsContent = file_get_contents($jsFile);
        $this->assertStringContainsString('getSiteBaseUrl()', $jsContent);
        $this->assertStringContainsString("'/product/' + pIdVal + '/documentation/' + cIdVal", $jsContent);
        $this->assertStringContainsString('btnGroupModalViewReader', $jsContent);
    }
}
