<?php

namespace Tests\Unit;

use App\Models\ProductModel;
use App\Models\ProductDocumentModel;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class WikiProductVisibilityTest extends CIUnitTestCase
{
    private ProductModel $productModel;
    private ProductDocumentModel $docModel;

    protected function setUp(): void
    {
        parent::setUp();
        $this->db = \Config\Database::connect();
        $this->productModel = model(ProductModel::class);
        $this->docModel = model(ProductDocumentModel::class);
    }

    public function testWikiPublishedConditionReturnsExpectedSql(): void
    {
        $condition = ProductModel::wikiPublishedCondition('p');
        $this->assertStringContainsString('EXISTS', $condition);
        $this->assertStringContainsString('wiki_content', $condition);
        $this->assertStringContainsString('p.id', $condition);
        $this->assertStringContainsString('status = 1', $condition);
    }

    public function testProductWithPublishedWikiIsPubliclyVisible(): void
    {
        // Product 1 (E-101) has published wiki articles (status = 1)
        $product = $this->productModel->findActivePublicProduct(1);
        $this->assertNotNull($product, 'Product 1 (E-101) with published wiki articles must be visible.');
        $this->assertSame(1, (int)$product['id']);
        $this->assertSame('E-101', $product['pro_name']);
    }

    public function testProductWithoutPublishedWikiIsHidden(): void
    {
        // Product 2 (LC-100) has NO published wiki articles
        $product = $this->productModel->findActivePublicProduct(2);
        $this->assertNull($product, 'Product 2 (LC-100) without published wiki must return null (hidden).');

        // Verify product 2 still exists in database (NOT deleted!)
        $dbProduct = $this->db->table('products')->where('id', 2)->get()->getRowArray();
        $this->assertNotNull($dbProduct, 'Product 2 must still exist in the database even though hidden.');
        $this->assertSame('LC-100', $dbProduct['pro_name']);
    }

    public function testCategorySummariesExcludeProductsWithoutPublishedWiki(): void
    {
        // Category 2 (Vehicle Telematics) has many products, but only published-wiki products should be returned
        $summaries = $this->productModel->findActiveCardSummariesByCategoryId(2);
        $this->assertNotEmpty($summaries, 'Category 2 should have published products.');

        $returnedPids = array_column($summaries, 'id');

        // Product 1 (E-101) has published wiki -> should be present
        $this->assertContains('1', array_map('strval', $returnedPids));

        // Product 2 (LC-100) has NO published wiki -> must NOT be present
        $this->assertNotContains('2', array_map('strval', $returnedPids));
        // Product 3 (TC-100) has NO published wiki -> must NOT be present
        $this->assertNotContains('3', array_map('strval', $returnedPids));
    }

    public function testDynamicVisibilityToggleOnWikiStatusChange(): void
    {
        // Create a temporary test product
        $testProName = 'TEST-VIS-' . bin2hex(random_bytes(4));
        $this->db->table('products')->insert([
            'pro_name'         => $testProName,
            'title'            => 'Visibility Test Device',
            'pro_cat'          => '2',
            'status'           => 1,
            'description'      => 'Test description',
            'row_created'      => date('d/m/Y h:i:sa'),
            'type'             => 'Hardware',
            'meta_description' => 'Test meta',
        ]);
        $testPid = (int) $this->db->insertID();

        try {
            // Case 1: Product with no wiki -> MUST be hidden
            $visible = $this->productModel->findActivePublicProduct($testPid);
            $this->assertNull($visible, 'Product without any wiki article must be hidden.');

            // Case 2: Add draft wiki article (status = 0) -> MUST STILL be hidden
            $this->db->table('wiki_content')->insert([
                'title'             => 'Draft Guide',
                'pid'               => $testPid,
                'wiki_category'     => 1,
                'wiki_subcategory'  => '1',
                'discription'       => 'Draft content',
                'status'            => 0, // DRAFT
                'created_on'        => date('d-m-Y'),
                'meta_description'  => 'Draft meta',
            ]);
            $draftArticleId = (int) $this->db->insertID();

            $visibleAfterDraft = $this->productModel->findActivePublicProduct($testPid);
            $this->assertNull($visibleAfterDraft, 'Product with draft wiki article (status = 0) must remain hidden.');

            // Case 3: Publish the wiki article (status = 1) -> MUST AUTOMATICALLY BECOME VISIBLE
            $this->db->table('wiki_content')->where('id', $draftArticleId)->update(['status' => 1]);

            $visibleAfterPublish = $this->productModel->findActivePublicProduct($testPid);
            $this->assertNotNull($visibleAfterPublish, 'Product must automatically become visible when wiki article is published.');
            $this->assertSame($testProName, $visibleAfterPublish['pro_name']);

            // Case 4: Unpublish the wiki article (status = 0) -> MUST AUTOMATICALLY BECOME HIDDEN AGAIN
            $this->db->table('wiki_content')->where('id', $draftArticleId)->update(['status' => 0]);

            $visibleAfterUnpublish = $this->productModel->findActivePublicProduct($testPid);
            $this->assertNull($visibleAfterUnpublish, 'Product must automatically disappear when wiki is unpublished.');

            // Verify product row was NOT deleted from products table
            $persisted = $this->db->table('products')->where('id', $testPid)->get()->getRowArray();
            $this->assertNotNull($persisted, 'Product must never be deleted when wiki is unpublished.');
        } finally {
            // Clean up test records
            $this->db->table('wiki_content')->where('pid', $testPid)->delete();
            $this->db->table('products')->where('id', $testPid)->delete();
        }
    }

    public function testDocumentsAreHiddenWhenProductWikiIsUnpublished(): void
    {
        // Product 27 (PT-100) has document ID 99 (PT-100.pdf) but product 27 has NO published wiki
        $doc = $this->docModel->findAccessible(99);
        $this->assertNull($doc, 'Document for product 27 must not be accessible because product 27 has no published wiki.');

        $productDocs = $this->docModel->findActiveByProductId(27);
        $this->assertEmpty($productDocs, 'Product 27 active documents list must be empty because its wiki is not published.');
    }
}
