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
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\URI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Comprehensive verification test suite for Atlanta Systems Wiki Portal
 * Product Management & Document Management System (Phases 1-5).
 *
 * @internal
 */
final class DownloadsAndProductSystemTest extends CIUnitTestCase
{
    private array $createdUserIds = [];
    private array $createdProductIds = [];
    private array $createdDocIds = [];

    protected function setUp(): void
    {
        parent::setUp();
        Services::resetSingle('request');
        Services::resetSingle('response');
        session()->destroy();
        $_SESSION = [];
        $_GET = [];
        $_POST = [];
    }

    protected function tearDown(): void
    {
        Services::resetSingle('request');
        Services::resetSingle('response');
        session()->destroy();
        $_SESSION = [];
        $_GET = [];
        $_POST = [];
        foreach ($this->createdUserIds as $uid) {
            $this->cleanupUser($uid);
        }
        $this->createdUserIds = [];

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

        parent::tearDown();
    }

    private function createPartnerWithState(string $state = 'APPROVED'): int
    {
        $userModel = model(RegistrationUserModel::class);
        $email = 'unit_test_' . strtolower($state) . '_' . uniqid() . '@example.com';

        $userId = (int) $userModel->insert([
            'name'        => 'Unit Test ' . ucfirst(strtolower($state)),
            'email'       => $email,
            'phone'       => '+19998887777',
            'password'    => password_hash('ValidPartnerPass#1', PASSWORD_DEFAULT),
            'is_verified' => 1,
            'status'      => ($state === 'APPROVED' ? 1 : 0),
            'created_at'  => date('Y-m-d H:i:s'),
        ], true);

        model(RegistrationStateModel::class)->insert([
            'user_id'     => $userId,
            'state'       => $state,
            'reviewed_by' => 1,
            'reviewed_at' => date('Y-m-d H:i:s'),
            'created_at'  => date('Y-m-d H:i:s'),
            'updated_at'  => date('Y-m-d H:i:s'),
        ]);

        $this->createdUserIds[] = $userId;
        return $userId;
    }

    private function cleanupUser(int $userId): void
    {
        if ($userId <= 0) return;
        model(RegistrationStateModel::class)->where('user_id', $userId)->delete();
        model(RegistrationUserModel::class)->delete($userId);
    }

    private function createHomeRequest(string $uriString = 'downloads', array $get = []): IncomingRequest
    {
        $_GET = $get;
        $_POST = [];
        $siteUri = new \CodeIgniter\HTTP\SiteURI(config('App'), $uriString);
        if (! empty($get)) {
            $siteUri->setQuery(http_build_query($get));
        }
        $request = new IncomingRequest(config('App'), $siteUri, null, new UserAgent());
        $request->setMethod('GET');
        $request->setGlobal('get', $get);
        Services::injectMock('request', $request);

        return $request;
    }

    public function testPublicDownloadsPageRendersForGuest(): void
    {
        $controller = new Home();
        $controller->initController(
            $this->createHomeRequest('downloads'),
            Services::response(),
            Services::logger()
        );

        $response = $controller->downloads();
        $this->assertIsString($response);
        $this->assertStringContainsString('Downloads, User Manuals & Firmware Center', $response);
        $this->assertStringContainsString('Partner Login Required for Downloads', $response);
        $this->assertStringContainsString('Login to Download', $response);
    }

    public function testPublicDownloadsPageShowsAuthorizedAccessForPartner(): void
    {
        $userId = $this->createPartnerWithState('APPROVED');
        session()->set([
            'auth_user_id'            => $userId,
            'auth_user_name'          => 'Approved Partner',
            'auth_user_email'         => 'partner@example.com',
            'auth_user_authenticated' => true,
        ]);

        $controller = new Home();
        $controller->initController(
            $this->createHomeRequest('downloads'),
            Services::response(),
            Services::logger()
        );

        $response = $controller->downloads();
        $this->assertIsString($response);
        $this->assertStringContainsString('Approved Partner Access Active', $response);
        $this->assertStringContainsString('documentation/download/', $response);
    }

    public function testCaseA_ProductWithoutWikiAndWithoutDocsIsExcludedFromDownloads(): void
    {
        $db = \Config\Database::connect();

        // Find a product that has no published wiki
        $unpubProds = $db->table('products p')
            ->select('p.id, p.pro_name')
            ->where('p.status', 1)
            ->where('NOT EXISTS (SELECT 1 FROM wiki_content wc WHERE wc.pid = p.id AND wc.status = 1)')
            ->get()->getResultArray();

        $this->assertNotEmpty($unpubProds, 'There should be products without published wiki.');
        $testTarget = $unpubProds[0];
        $targetId = (int) $testTarget['id'];
        $targetName = $testTarget['pro_name'];

        $controller = new Home();
        $controller->initController(
            $this->createHomeRequest('downloads', ['q' => $targetName]),
            Services::response(),
            Services::logger()
        );

        $response = $controller->downloads();
        $this->assertIsString($response);
        $this->assertStringNotContainsString('id="product_downloads_' . $targetId . '"', $response);
    }

    public function testCaseB_ProductWithPublishedWikiButNoDocsShowsEmptyDocState(): void
    {
        $db = \Config\Database::connect();
        $productModel = new ProductModel();

        // Create a temporary product with a published wiki but 0 documents
        $testCode = 'UNIT-EMPTYDOC-' . time();
        $pid = $productModel->insert([
            'pro_name'    => $testCode,
            'title'       => 'Test Empty Docs Product',
            'pro_cat'     => '1',
            'pro_tech'    => 'Telematics',
            'type'        => 'Hardware',
            'status'      => 1,
            'row_created' => date('d/m/Y h:i:sa'),
            'image'       => 'default.png',
        ]);
        $this->createdProductIds[] = (int) $pid;

        $db->table('wiki_content')->insert([
            'pid'               => $pid,
            'wiki_category'     => 1,
            'wiki_subcategory'  => '1',
            'title'             => 'Setup Guide for ' . $testCode,
            'slug'              => 'setup-' . strtolower($testCode),
            'meta_description'  => 'Meta desc for test',
            'short_description' => 'Short overview',
            'discription'       => '<p>Test article content</p>',
            'status'            => 1,
            'created_on'        => date('d/m/Y h:i:sa'),
        ]);

        try {
            $controller = new Home();
            $controller->initController(
                $this->createHomeRequest('downloads', ['q' => $testCode]),
                Services::response(),
                Services::logger()
            );

            $response = $controller->downloads();
            $this->assertIsString($response);
            $this->assertStringContainsString('id="product_downloads_' . $pid . '"', $response);
            $this->assertStringContainsString('No downloadable documents available for this product yet', $response);
        } finally {
            $db->table('wiki_content')->where('pid', $pid)->delete();
            $productModel->delete($pid);
        }
    }

    public function testCaseC_ProductWithPublishedWikiAndDocsDisplaysGroupedSections(): void
    {
        $db = \Config\Database::connect();
        $productModel = new ProductModel();
        $docModel = new ProductDocumentModel();

        // Create a product with published wiki and 2 documents of different types
        $testCode = 'UNIT-GROUPDOC-' . time();
        $pid = $productModel->insert([
            'pro_name'    => $testCode,
            'title'       => 'Test Grouped Docs Product',
            'pro_cat'     => '1',
            'pro_tech'    => 'Telematics',
            'type'        => 'Hardware',
            'status'      => 1,
            'row_created' => date('d/m/Y h:i:sa'),
            'image'       => 'default.png',
        ]);
        $this->createdProductIds[] = (int) $pid;

        $db->table('wiki_content')->insert([
            'pid'               => $pid,
            'wiki_category'     => 1,
            'wiki_subcategory'  => '1',
            'title'             => 'Setup Guide for ' . $testCode,
            'slug'              => 'setup-' . strtolower($testCode),
            'meta_description'  => 'Meta desc',
            'short_description' => 'Short overview',
            'discription'       => '<p>Test article content</p>',
            'status'            => 1,
            'created_on'        => date('d/m/Y h:i:sa'),
        ]);

        $docId1 = $docModel->insert([
            'product_id'    => $pid,
            'title'         => 'Device User Manual',
            'doc_type'      => 'user_manual',
            'file_name'     => 'manual.pdf',
            'original_name' => 'manual.pdf',
            'file_path'     => 'documents/manual/test_manual.pdf',
            'file_size'     => 1048576,
            'file_ext'      => 'pdf',
            'mime_type'     => 'application/pdf',
            'version'       => '1.0',
            'status'        => 1,
            'created_at'    => date('Y-m-d H:i:s'),
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);
        $this->createdDocIds[] = (int) $docId1;

        $docId2 = $docModel->insert([
            'product_id'    => $pid,
            'title'         => 'Hardware Datasheet',
            'doc_type'      => 'datasheet',
            'file_name'     => 'datasheet.pdf',
            'original_name' => 'datasheet.pdf',
            'file_path'     => 'documents/brochure/test_datasheet.pdf',
            'file_size'     => 2097152,
            'file_ext'      => 'pdf',
            'mime_type'     => 'application/pdf',
            'version'       => '2.1',
            'status'        => 1,
            'created_at'    => date('Y-m-d H:i:s'),
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);
        $this->createdDocIds[] = (int) $docId2;

        try {
            $controller = new Home();
            $controller->initController(
                $this->createHomeRequest('downloads', ['q' => $testCode]),
                Services::response(),
                Services::logger()
            );

            $response = $controller->downloads();
            $this->assertIsString($response);
            $this->assertStringContainsString('id="product_downloads_' . $pid . '"', $response);
            $this->assertStringContainsString('User Manuals &amp; Setup Guides', $response);
            $this->assertStringContainsString('Datasheets &amp; Product Brochures', $response);
            $this->assertStringContainsString('Device User Manual', $response);
            $this->assertStringContainsString('Hardware Datasheet', $response);
            $this->assertStringContainsString('1.00 MB', $response);
            $this->assertStringContainsString('2.00 MB', $response);
        } finally {
            $docModel->delete($docId1);
            $docModel->delete($docId2);
            $db->table('wiki_content')->where('pid', $pid)->delete();
            $productModel->delete($pid);
        }
    }

    public function testCaseD_ProductWithDocsButNoPublishedWikiIsExcluded(): void
    {
        $db = \Config\Database::connect();
        $productModel = new ProductModel();
        $docModel = new ProductDocumentModel();

        // Create a product with documents but NO published wiki (wiki status = 0)
        $testCode = 'UNIT-UNPUBDOC-' . time();
        $pid = $productModel->insert([
            'pro_name'    => $testCode,
            'title'       => 'Test Unpublished With Docs',
            'pro_cat'     => '1',
            'pro_tech'    => 'Telematics',
            'type'        => 'Hardware',
            'status'      => 1,
            'row_created' => date('d/m/Y h:i:sa'),
            'image'       => 'default.png',
        ]);
        $this->createdProductIds[] = (int) $pid;

        // Draft only wiki
        $db->table('wiki_content')->insert([
            'pid'               => $pid,
            'wiki_category'     => 1,
            'wiki_subcategory'  => '1',
            'title'             => 'Draft Guide for ' . $testCode,
            'slug'              => 'draft-' . strtolower($testCode),
            'meta_description'  => 'Meta desc',
            'short_description' => 'Draft overview',
            'discription'       => '<p>Draft content</p>',
            'status'            => 0, // Unpublished
            'created_on'        => date('d/m/Y h:i:sa'),
        ]);

        $docId = $docModel->insert([
            'product_id'    => $pid,
            'title'         => 'Secret Manual',
            'doc_type'      => 'user_manual',
            'file_name'     => 'secret.pdf',
            'original_name' => 'secret.pdf',
            'file_path'     => 'documents/manual/secret.pdf',
            'file_size'     => 500000,
            'file_ext'      => 'pdf',
            'mime_type'     => 'application/pdf',
            'version'       => '1.0',
            'status'        => 1,
            'created_at'    => date('Y-m-d H:i:s'),
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);
        $this->createdDocIds[] = (int) $docId;

        try {
            // Must be excluded from /downloads
            $controller = new Home();
            $controller->initController(
                $this->createHomeRequest('downloads', ['q' => $testCode]),
                Services::response(),
                Services::logger()
            );

            $response = $controller->downloads();
            $this->assertIsString($response);
            $this->assertStringNotContainsString('id="product_downloads_' . $pid . '"', $response);

            // Document must NOT be accessible publicly via findAccessible
            $accessible = $docModel->findAccessible($docId);
            $this->assertNull($accessible, 'Documents of unpublished products must not be accessible via findAccessible()');
        } finally {
            $docModel->delete($docId);
            $db->table('wiki_content')->where('pid', $pid)->delete();
            $productModel->delete($pid);
        }
    }

    public function testCaseE_UnpublishingWikiImmediatelyRemovesProductFromDownloadsWithoutDeletingProduct(): void
    {
        $db = \Config\Database::connect();
        $productModel = new ProductModel();

        // Create a published product
        $testCode = 'UNIT-UNPUBTRANS-' . time();
        $pid = $productModel->insert([
            'pro_name'    => $testCode,
            'title'       => 'Test Unpublish Transition',
            'pro_cat'     => '1',
            'pro_tech'    => 'Telematics',
            'type'        => 'Hardware',
            'status'      => 1,
            'row_created' => date('d/m/Y h:i:sa'),
            'image'       => 'default.png',
        ]);
        $this->createdProductIds[] = (int) $pid;

        $wcId = $db->table('wiki_content')->insert([
            'pid'               => $pid,
            'wiki_category'     => 1,
            'wiki_subcategory'  => '1',
            'title'             => 'Guide ' . $testCode,
            'slug'              => 'guide-' . strtolower($testCode),
            'meta_description'  => 'Meta desc',
            'short_description' => 'Overview',
            'discription'       => '<p>Content</p>',
            'status'            => 1, // Initially published
            'created_on'        => date('d/m/Y h:i:sa'),
        ]);

        try {
            // 1. Should appear in downloads
            $controller = new Home();
            $controller->initController(
                $this->createHomeRequest('downloads', ['q' => $testCode]),
                Services::response(),
                Services::logger()
            );
            $resp1 = $controller->downloads();
            $this->assertStringContainsString('id="product_downloads_' . $pid . '"', $resp1);

            // 2. Unpublish wiki (status = 0)
            $db->table('wiki_content')->where('pid', $pid)->update(['status' => 0]);

            // 3. Immediately excluded from downloads
            Services::resetSingle('response');
            $controller = new Home();
            $controller->initController(
                $this->createHomeRequest('downloads', ['q' => $testCode]),
                Services::response(),
                Services::logger()
            );
            $resp2 = $controller->downloads();
            $this->assertStringNotContainsString('id="product_downloads_' . $pid . '"', $resp2);

            // 4. Product record is 100% intact in database
            $prodInDb = $productModel->find($pid);
            $this->assertNotNull($prodInDb, 'Product must NOT be deleted when wiki is unpublished.');
            $this->assertSame($testCode, $prodInDb['pro_name']);
        } finally {
            $db->table('wiki_content')->where('pid', $pid)->delete();
            $productModel->delete($pid);
        }
    }

    public function testSecurityDownloadDocumentAssetEnforcesAuthAndSafePaths(): void
    {
        $controller = new Home();

        // 1. Unauthenticated download attempts are redirected to login (302)
        session()->destroy();
        $controller->initController(
            $this->createHomeRequest('documentation/download/1'),
            Services::response(),
            Services::logger()
        );
        $redirectResp = $controller->downloadDocumentAsset(1);
        $this->assertSame(302, $redirectResp->getStatusCode());
        $this->assertTrue($redirectResp->hasHeader('Location'));
        $this->assertStringContainsString('login', $redirectResp->getHeaderLine('Location'));

        // 2. Invalid doc ID returns PageNotFoundException for authenticated partner
        $userId = $this->createPartnerWithState('APPROVED');
        session()->set([
            'auth_user_id'            => $userId,
            'auth_user_name'          => 'Approved Partner',
            'auth_user_email'         => 'partner@example.com',
            'auth_user_authenticated' => true,
        ]);

        Services::resetSingle('response');
        $controller = new Home();
        $controller->initController(
            $this->createHomeRequest('documentation/download/999999'),
            Services::response(),
            Services::logger()
        );

        try {
            $controller->downloadDocumentAsset(999999);
            $this->fail('Expected PageNotFoundException was not thrown for non-existent document.');
        } catch (PageNotFoundException $e) {
            $this->assertStringContainsString('not found', strtolower($e->getMessage()));
        }

        // 3. Path traversal attack blocked
        $docModel = new ProductDocumentModel();
        $traversalDocId = $docModel->insert([
            'product_id'    => 1,
            'title'         => 'Malicious Traversal Document',
            'doc_type'      => 'other',
            'file_name'     => 'evil.txt',
            'original_name' => 'evil.txt',
            'file_path'     => 'documents/../../../windows/win.ini',
            'file_size'     => 100,
            'file_ext'      => 'txt',
            'mime_type'     => 'text/plain',
            'version'       => '1.0',
            'status'        => 1,
            'created_at'    => date('Y-m-d H:i:s'),
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);
        $this->createdDocIds[] = (int) $traversalDocId;

        try {
            Services::resetSingle('response');
            $controller = new Home();
            $controller->initController(
                $this->createHomeRequest('documentation/download/' . $traversalDocId),
                Services::response(),
                Services::logger()
            );

            try {
                $controller->downloadDocumentAsset($traversalDocId);
                $this->fail('Expected PageNotFoundException was not thrown for path traversal attempt.');
            } catch (PageNotFoundException $e) {
                $this->assertStringContainsString('not found', strtolower($e->getMessage()));
            }
        } finally {
            $docModel->delete($traversalDocId);
        }
    }
}
