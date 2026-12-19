<?php

namespace Tests\Unit;

use App\Controllers\AdminDocumentation;
use App\Controllers\Home;
use App\Models\ProductDocumentModel;
use App\Models\ProductModel;
use App\Models\RegistrationStateModel;
use App\Models\RegistrationUserModel;
use App\Models\ReleaseNoteModel;
use CodeIgniter\Config\Services;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\URI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class ReleaseNotesAndApiReferenceTest extends CIUnitTestCase
{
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

        return $userId;
    }

    private function cleanupUser(int $userId): void
    {
        model(RegistrationStateModel::class)->where('user_id', $userId)->delete();
        model(RegistrationUserModel::class)->delete($userId);
    }

    /* -------------------------------------------------------------
     * RELEASE NOTES TESTS
     * ------------------------------------------------------------- */

    public function testReleaseNotesPageRendersPublishedNotesInChronologicalOrder(): void
    {
        session()->destroy();

        $controller = new Home();
        $controller->initController(
            new IncomingRequest(config('App'), new URI(site_url('release-notes')), null, new UserAgent()),
            Services::response(),
            Services::logger()
        );

        $response = $controller->releaseNotes();
        $html = is_string($response) ? $response : (string) $response->getBody();

        $this->assertStringContainsString('Release Notes', $html);
        $this->assertStringContainsString('v1.3.0', $html);
        $this->assertStringContainsString('v1.2.0', $html);
        $this->assertStringContainsString('v1.1.0', $html);
        $this->assertStringContainsString('v1.0.0', $html);

        // Verify newest first order
        $pos130 = strpos($html, 'v1.3.0');
        $pos120 = strpos($html, 'v1.2.0');
        $pos110 = strpos($html, 'v1.1.0');
        $pos100 = strpos($html, 'v1.0.0');

        $this->assertTrue($pos130 < $pos120, 'v1.3.0 must appear before v1.2.0');
        $this->assertTrue($pos120 < $pos110, 'v1.2.0 must appear before v1.1.0');
        $this->assertTrue($pos110 < $pos100, 'v1.1.0 must appear before v1.0.0');

        // Verify structured section labels
        $this->assertStringContainsString('New Features', $html);
        $this->assertStringContainsString('Improvements', $html);
        $this->assertStringContainsString('Bug Fixes', $html);
        $this->assertStringContainsString('Security Updates', $html);
    }

    public function testDraftReleaseNoteNotVisiblePubliclyUntilPublished(): void
    {
        session()->destroy();
        $model = model(ReleaseNoteModel::class);

        // Insert a draft release
        $draftId = (int) $model->insert([
            'version'          => '9.9.9-draft',
            'title'            => 'Unpublished Experimental Release',
            'release_date'     => '2026-12-31',
            'summary'          => 'Top secret experimental draft notes.',
            'features'         => json_encode(['Secret Quantum Feature']),
            'improvements'     => json_encode([]),
            'bug_fixes'        => json_encode([]),
            'security_updates' => json_encode([]),
            'status'           => 0, // Draft
            'created_at'       => date('Y-m-d H:i:s'),
            'updated_at'       => date('Y-m-d H:i:s'),
        ], true);

        // Public user views release notes
        $controller = new Home();
        $controller->initController(
            new IncomingRequest(config('App'), new URI(site_url('release-notes')), null, new UserAgent()),
            Services::response(),
            Services::logger()
        );

        $response = $controller->releaseNotes();
        $html = is_string($response) ? $response : (string) $response->getBody();

        // Draft must NOT appear
        $this->assertStringNotContainsString('9.9.9-draft', $html);
        $this->assertStringNotContainsString('Unpublished Experimental Release', $html);

        // Now publish it
        $model->update($draftId, ['status' => 1]);

        $responsePublished = $controller->releaseNotes();
        $htmlPublished = is_string($responsePublished) ? $responsePublished : (string) $responsePublished->getBody();

        // Now it MUST appear
        $this->assertStringContainsString('9.9.9-draft', $htmlPublished);
        $this->assertStringContainsString('Unpublished Experimental Release', $htmlPublished);

        // Clean up
        $model->delete($draftId);
    }

    public function testAdminCanManageReleaseNotes(): void
    {
        session()->set([
            'portal_admin_id'       => 1,
            'portal_admin_username' => 'admin',
            'portal_admin_role'     => 'super_admin',
        ]);

        $adminCtrl = new AdminDocumentation();

        // 1. Save new release note
        $postData = [
            'id'               => '',
            'version'          => '2.0.0-test',
            'title'            => 'Major Test Release 2.0',
            'release_date'     => '2026-11-01',
            'summary'          => 'Test release created by admin unit test.',
            'features'         => "Feature Alpha\nFeature Beta",
            'improvements'     => "Speed improvement 50%",
            'bug_fixes'        => "Fixed test glitch",
            'security_updates' => "Patched test token",
            'status'           => '1',
            'sort_order'       => '0',
        ];

        $request = Services::incomingrequest(null, false);
        $request->setMethod('POST');
        $request->setGlobal('post', $postData);
        $adminCtrl->initController($request, Services::response(), Services::logger());

        $saveResponse = $adminCtrl->saveReleaseNote();
        $this->assertInstanceOf(\CodeIgniter\HTTP\RedirectResponse::class, $saveResponse);

        $model = model(ReleaseNoteModel::class);
        $created = $model->where('version', '2.0.0-test')->first();
        $this->assertNotNull($created, 'Created release note must exist in database');
        $this->assertEquals('Major Test Release 2.0', $created['title']);

        // Check list parsing
        $featuresList = $model->parseList($created['features']);
        $this->assertCount(2, $featuresList);
        $this->assertEquals('Feature Alpha', $featuresList[0]);
        $this->assertEquals('Feature Beta', $featuresList[1]);

        // 2. Toggle Status (publish -> draft)
        $toggleReq = Services::incomingrequest(null, false);
        $toggleReq->setMethod('POST');
        $toggleReq->setGlobal('post', ['id' => $created['id']]);
        $adminCtrl->initController($toggleReq, Services::response(), Services::logger());
        $adminCtrl->toggleReleaseNoteStatus();

        $updated = $model->find($created['id']);
        $this->assertEquals(0, (int) $updated['status']);

        // 3. API endpoint for edit modal
        $apiResponse = $adminCtrl->apiReleaseNote((int) $created['id']);
        $this->assertEquals(200, $apiResponse->getStatusCode());
        $jsonData = json_decode((string) $apiResponse->getBody(), true);
        $this->assertEquals('2.0.0-test', $jsonData['version']);
        $this->assertIsArray($jsonData['features_list']);

        // 4. Delete release note
        $delReq = Services::incomingrequest(null, false);
        $delReq->setMethod('POST');
        $delReq->setGlobal('post', ['id' => $created['id']]);
        $adminCtrl->initController($delReq, Services::response(), Services::logger());
        $adminCtrl->deleteReleaseNote();

        $deleted = $model->find($created['id']);
        $this->assertNull($deleted, 'Release note must be deleted');

        session()->destroy();
    }

    public function testSaveReleaseNoteValidation(): void
    {
        session()->set([
            'portal_admin_id'       => 1,
            'portal_admin_username' => 'admin',
            'portal_admin_role'     => 'admin',
        ]);

        $adminCtrl = new AdminDocumentation();

        // Missing required fields
        $req1 = Services::incomingrequest(null, false);
        $req1->setMethod('POST');
        $req1->setGlobal('post', [
            'version'      => '',
            'title'        => '',
            'release_date' => '',
        ]);
        $adminCtrl->initController($req1, Services::response(), Services::logger());

        $resp = $adminCtrl->saveReleaseNote();
        $this->assertInstanceOf(\CodeIgniter\HTTP\RedirectResponse::class, $resp);
        $this->assertEquals('Release version, title, and release date are required.', session()->getFlashdata('error'));

        // Invalid date format
        $req2 = Services::incomingrequest(null, false);
        $req2->setMethod('POST');
        $req2->setGlobal('post', [
            'version'      => '1.5.0',
            'title'        => 'Test',
            'release_date' => 'not-a-date',
        ]);
        $adminCtrl->initController($req2, Services::response(), Services::logger());

        $respDate = $adminCtrl->saveReleaseNote();
        $this->assertInstanceOf(\CodeIgniter\HTTP\RedirectResponse::class, $respDate);
        $this->assertEquals('Invalid release date format. Please use YYYY-MM-DD.', session()->getFlashdata('error'));

        session()->destroy();
    }

    /* -------------------------------------------------------------
     * API REFERENCE & PROTOCOL DOCUMENTS TESTS
     * ------------------------------------------------------------- */

    public function testApiReferenceEmptyStateWhenNoVerifiedProtocolDocuments(): void
    {
        session()->destroy();

        // Ensure no protocol documents exist right now
        $docModel = model(ProductDocumentModel::class);
        $docModel->where('doc_type', 'protocol')->delete();

        $controller = new Home();
        $controller->initController(
            new IncomingRequest(config('App'), new URI(site_url('api-reference')), null, new UserAgent()),
            Services::response(),
            Services::logger()
        );

        $response = $controller->apiReference();
        $html = is_string($response) ? $response : (string) $response->getBody();

        $this->assertStringContainsString('API Reference', $html);
        $this->assertStringContainsString('No Protocol Documents Available', $html);
        $this->assertStringContainsString('Browse Product Catalog', $html);
    }

    public function testApiReferenceFilteringDisplaysOnlyProductsWithVerifiedPhysicalFiles(): void
    {
        session()->destroy();
        $docModel = model(ProductDocumentModel::class);

        // Existing physical file in WRITEPATH:
        $validPhysicalPath = 'documents/manual/E-101.pdf';
        $fullValidPath = WRITEPATH . $validPhysicalPath;
        $this->assertFileExists($fullValidPath, 'E-101.pdf must exist for valid test');

        // Product 1 (E-101) with VERIFIED, EXISTING file
        $validDocId = (int) $docModel->insert([
            'product_id'    => 1,
            'title'         => 'E-101 Communication Protocol Specification',
            'doc_type'      => 'protocol',
            'file_name'     => 'E-101.pdf',
            'original_name' => 'E-101_Protocol_Spec.pdf',
            'file_path'     => $validPhysicalPath,
            'file_size'     => filesize($fullValidPath),
            'file_ext'      => 'pdf',
            'mime_type'     => 'application/pdf',
            'version'       => '2.1',
            'status'        => 1,
            'created_at'    => date('Y-m-d H:i:s'),
            'updated_at'    => date('Y-m-d H:i:s'),
        ], true);

        // Product 2 (LC-100) with MISSING/NON-EXISTENT physical file
        $missingDocId = (int) $docModel->insert([
            'product_id'    => 2,
            'title'         => 'LC-100 Protocol Document Missing',
            'doc_type'      => 'protocol',
            'file_name'     => 'missing_file.pdf',
            'original_name' => 'missing_file.pdf',
            'file_path'     => 'documents/manual/totally_missing_protocol_file_9999.pdf',
            'file_size'     => 1024,
            'file_ext'      => 'pdf',
            'mime_type'     => 'application/pdf',
            'version'       => '1.0',
            'status'        => 1,
            'created_at'    => date('Y-m-d H:i:s'),
            'updated_at'    => date('Y-m-d H:i:s'),
        ], true);

        // Product 3 (TC-100) has NO protocol documents at all

        $controller = new Home();
        $controller->initController(
            new IncomingRequest(config('App'), new URI(site_url('api-reference')), null, new UserAgent()),
            Services::response(),
            Services::logger()
        );

        $response = $controller->apiReference();
        $html = is_string($response) ? $response : (string) $response->getBody();

        // 1. Product 1 with verified file MUST be shown
        $this->assertStringContainsString('E-101', $html);
        $this->assertStringContainsString('E-101 Communication Protocol Specification', $html);
        $this->assertStringContainsString('Protocol Spec Version: v2.1', $html);
        // Guest user sees login prompt
        $this->assertStringContainsString('Login to Access Protocol', $html);

        // When authenticated as partner, link to view document is shown
        $userId = $this->createPartnerWithState('APPROVED');
        session()->set([
            'auth_user_id'            => $userId,
            'auth_user_name'          => 'Approved Partner',
            'auth_user_email'         => 'partner@example.com',
            'auth_user_authenticated' => true,
        ]);

        $authResponse = $controller->apiReference();
        $authHtml = is_string($authResponse) ? $authResponse : (string) $authResponse->getBody();
        $this->assertStringContainsString(site_url('documentation/view/' . $validDocId), $authHtml);
        $this->assertStringContainsString('Open Document', $authHtml);

        session()->destroy();
        $this->cleanupUser($userId);

        // 2. Product 2 with missing file MUST NOT be shown
        $this->assertStringNotContainsString('LC-100 Protocol Document Missing', $html);

        // 3. Product 3 without any protocol document MUST NOT be shown
        $this->assertStringNotContainsString('TC-100 Vehicle Tracker', $html);

        // Clean up
        $docModel->delete($validDocId);
        $docModel->delete($missingDocId);
    }

    public function testViewDocumentAssetRequiresAuthenticationAndServesInline(): void
    {
        session()->destroy();

        $validPhysicalPath = 'documents/manual/E-101.pdf';
        $fullValidPath = WRITEPATH . $validPhysicalPath;
        $this->assertFileExists($fullValidPath);

        $docModel = model(ProductDocumentModel::class);
        $testDocId = (int) $docModel->insert([
            'product_id'    => 1,
            'title'         => 'Test Protocol View Asset',
            'doc_type'      => 'protocol',
            'file_name'     => 'E-101.pdf',
            'original_name' => 'E-101_Spec.pdf',
            'file_path'     => $validPhysicalPath,
            'file_size'     => filesize($fullValidPath),
            'file_ext'      => 'pdf',
            'mime_type'     => 'application/pdf',
            'version'       => '1.0',
            'status'        => 1,
            'created_at'    => date('Y-m-d H:i:s'),
            'updated_at'    => date('Y-m-d H:i:s'),
        ], true);

        // 1. Guest user is redirected
        $controller = new Home();
        $controller->initController(
            new IncomingRequest(config('App'), new URI(site_url('documentation/view/' . $testDocId)), null, new UserAgent()),
            Services::response(),
            Services::logger()
        );

        $guestResp = $controller->viewDocumentAsset($testDocId);
        $this->assertInstanceOf(\CodeIgniter\HTTP\RedirectResponse::class, $guestResp);

        // 2. Approved partner can view inline
        $userId = $this->createPartnerWithState('APPROVED');
        session()->set([
            'auth_user_id'            => $userId,
            'auth_user_name'          => 'Approved Partner',
            'auth_user_email'         => 'partner@example.com',
            'auth_user_authenticated' => true,
        ]);

        $partnerResp = $controller->viewDocumentAsset($testDocId);
        $this->assertEquals(200, $partnerResp->getStatusCode());
        $this->assertStringContainsString('application/pdf', $partnerResp->getHeaderLine('Content-Type'));
        $this->assertStringContainsString('inline', $partnerResp->getHeaderLine('Content-Disposition'));
        $this->assertStringContainsString('E-101_Spec.pdf', $partnerResp->getHeaderLine('Content-Disposition'));

        // Clean up
        session()->destroy();
        $this->cleanupUser($userId);
        $docModel->delete($testDocId);
    }

    public function testSidebarContainsReleaseNotesAndApiReferenceLinks(): void
    {
        $view = view('layouts/partials/sidebar');

        $this->assertStringContainsString(site_url('release-notes'), $view);
        $this->assertStringContainsString('Release Notes', $view);
        $this->assertStringContainsString(site_url('api-reference'), $view);
        $this->assertStringContainsString('API Reference', $view);
    }

    public function testDedicatedEndpointsRenderCorrectly(): void
    {
        $controller = new Home();
        $controller->initController(
            new IncomingRequest(config('App'), new URI(site_url('release-notes')), null, new UserAgent()),
            Services::response(),
            Services::logger()
        );

        $rnResp = $controller->releaseNotes();
        $htmlRn = is_string($rnResp) ? $rnResp : (string) $rnResp->getBody();
        $this->assertStringContainsString('Release Notes', $htmlRn);

        $apiResp = $controller->apiReference();
        $htmlApi = is_string($apiResp) ? $apiResp : (string) $apiResp->getBody();
        $this->assertStringContainsString('API Reference', $htmlApi);
    }
}
