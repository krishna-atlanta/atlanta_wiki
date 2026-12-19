<?php

namespace Tests\Unit;

use App\Controllers\Home;
use App\Models\RegistrationStateModel;
use App\Models\RegistrationUserModel;
use App\Models\WikiContentModel;
use CodeIgniter\Config\Services;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\URI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class WikiArticleReaderTest extends CIUnitTestCase
{
    private function createApprovedPartner(): int
    {
        $userModel = model(RegistrationUserModel::class);
        $email = 'wiki_reader_test@example.com';
        $existing = $userModel->byEmail($email);
        if ($existing) {
            model(RegistrationStateModel::class)->where('user_id', $existing['id'])->delete();
            $userModel->delete($existing['id']);
        }

        $userId = (int) $userModel->insert([
            'name'         => 'Wiki Reader Tester',
            'email'        => $email,
            'phone'        => '+19998887777',
            'password'     => password_hash('ValidPartnerPass#1', PASSWORD_DEFAULT),
            'is_verified'  => 1,
            'status'       => 1,
            'created_at'   => date('Y-m-d H:i:s'),
        ], true);

        model(RegistrationStateModel::class)->insert([
            'user_id'     => $userId,
            'state'       => 'APPROVED',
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

    public function testUnauthenticatedUserCannotAccessArticleReader(): void
    {
        session()->destroy();

        $controller = new Home();
        $controller->initController(
            new IncomingRequest(config('App'), new URI(site_url('product/28/documentation/1/14')), null, new UserAgent()),
            Services::response(),
            Services::logger()
        );

        $response = $controller->categoryDocumentation(28, 1, '14');
        $this->assertInstanceOf(\CodeIgniter\HTTP\RedirectResponse::class, $response);
        $this->assertTrue($response->hasHeader('Location'));
        $this->assertStringContainsString('login', $response->getHeaderLine('Location'));
    }

    public function testApprovedPartnerCanViewArticleReaderWithRealData(): void
    {
        $userId = $this->createApprovedPartner();

        session()->set([
            'auth_user_id'            => $userId,
            'auth_user_name'          => 'Wiki Reader Tester',
            'auth_user_email'         => 'wiki_reader_test@example.com',
            'auth_user_authenticated' => true,
        ]);

        $controller = new Home();
        $controller->initController(
            new IncomingRequest(config('App'), new URI(site_url('product/28/documentation/1/vehicle-installation')), null, new UserAgent()),
            Services::response(),
            Services::logger()
        );

        $response = $controller->categoryDocumentation(28, 1, 'vehicle-installation');
        $html = is_string($response) ? $response : (string) $response->getBody();

        // 1. Verify Product & Category context
        $this->assertStringContainsString('AVD-100', $html);
        $this->assertStringContainsString('Setup', $html);

        // 2. Verify Breadcrumb
        $this->assertStringContainsString('breadcrumb-trail', $html);

        // 3. Verify Layout structure
        $this->assertStringContainsString('wiki-dashboard-layout', $html);
        $this->assertStringContainsString('wiki-sidebar-col', $html);
        $this->assertStringContainsString('doc-reader-main', $html);
        $this->assertStringContainsString('wiki-article-body', $html);

        // 4. Verify "On This Page" TOC containers
        $this->assertStringContainsString('doc-toc-sidebar', $html);
        $this->assertStringContainsString('docPageTocList', $html);
        $this->assertStringContainsString('docMobileTocContainer', $html);

        // 5. Verify Previous / Next navigation
        $this->assertStringContainsString('doc-article-pagination', $html);

        // 6. Verify Related Articles
        $this->assertStringContainsString('Related Articles', $html);

        // 7. Verify Reader Toolbar & Sidebar Toggle Controls
        $this->assertStringContainsString('doc-reader-toolbar', $html);
        $this->assertStringContainsString('docLeftSidebarToggle', $html);
        $this->assertStringContainsString('data-sidebar-toggle="left"', $html);
        $this->assertStringContainsString('docRightSidebarToggle', $html);
        $this->assertStringContainsString('data-sidebar-toggle="right"', $html);
        $this->assertStringContainsString('articleTocSidebar', $html);

        session()->destroy();
        $this->cleanupUser($userId);
    }

    public function testReaderSidebarToggleControlsRenderProperly(): void
    {
        $userId = $this->createApprovedPartner();

        session()->set([
            'auth_user_id'            => $userId,
            'auth_user_name'          => 'Wiki Reader Tester',
            'auth_user_email'         => 'wiki_reader_test@example.com',
            'auth_user_authenticated' => true,
        ]);

        $controller = new Home();
        $controller->initController(
            new IncomingRequest(config('App'), new URI(site_url('product/28/documentation/1/14')), null, new UserAgent()),
            Services::response(),
            Services::logger()
        );

        $response = $controller->categoryDocumentation(28, 1, '14');
        $html = is_string($response) ? $response : (string) $response->getBody();

        // Check left sidebar toggle button and aria attributes
        $this->assertStringContainsString('id="docLeftSidebarToggle"', $html);
        $this->assertStringContainsString('title="Hide sidebar"', $html);
        $this->assertStringContainsString('aria-label="Hide sidebar"', $html);

        // Check right sidebar toggle button and aria attributes
        $this->assertStringContainsString('id="docRightSidebarToggle"', $html);
        $this->assertStringContainsString('title="Hide table of contents"', $html);
        $this->assertStringContainsString('aria-label="Hide table of contents"', $html);

        // Check desktop sidebar header collapse button
        $this->assertStringContainsString('wiki-sidebar-desktop-header', $html);
        $this->assertStringContainsString('doc-sidebar-collapse-trigger', $html);

        session()->destroy();
        $this->cleanupUser($userId);
    }

    public function testRelatedArticlesQueryPrioritizesSubcategoryAndCategory(): void
    {
        $contentModel = model(WikiContentModel::class);
        // Product 28 has multiple articles across Setup (cat 1) and subcategories
        $related = $contentModel->findRelatedArticles(28, 1, 25, 14, 4);

        $this->assertIsArray($related);
        $this->assertNotEmpty($related);
        $this->assertLessThanOrEqual(4, count($related));

        // Ensure current article is not in related
        foreach ($related as $rel) {
            $this->assertNotEquals(14, (int) $rel['id']);
            $this->assertEquals(28, (int) $rel['pid']);
        }
    }
}
