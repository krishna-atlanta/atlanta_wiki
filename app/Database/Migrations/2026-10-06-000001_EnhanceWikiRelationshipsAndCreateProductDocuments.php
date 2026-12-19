<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class EnhanceWikiRelationshipsAndCreateProductDocuments extends Migration
{
    public function up(): void
    {
        $db = $this->db;

        // 1. Enhance wiki_category with product_id, slug, description, icon, updated_at
        $catFields = $db->getFieldNames('wiki_category');
        $newCatFields = [];

        if (! in_array('product_id', $catFields, true)) {
            $newCatFields['product_id'] = [
                'type'       => 'INT',
                'constraint' => 11,
                'null'       => true,
                'default'    => null,
                'after'      => 'id',
            ];
        }
        if (! in_array('slug', $catFields, true)) {
            $newCatFields['slug'] = [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null'       => true,
                'default'    => null,
                'after'      => 'name',
            ];
        }
        if (! in_array('description', $catFields, true)) {
            $newCatFields['description'] = [
                'type' => 'TEXT',
                'null' => true,
            ];
        }
        if (! in_array('icon', $catFields, true)) {
            $newCatFields['icon'] = [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
                'default'    => null,
            ];
        }
        if (! in_array('updated_at', $catFields, true)) {
            $newCatFields['updated_at'] = [
                'type' => 'DATETIME',
                'null' => true,
            ];
        }

        if (! empty($newCatFields)) {
            $this->forge->addColumn('wiki_category', $newCatFields);
        }

        // 2. Enhance wiki_subcategory with slug, description, updated_at
        $subcatFields = $db->getFieldNames('wiki_subcategory');
        $newSubcatFields = [];

        if (! in_array('slug', $subcatFields, true)) {
            $newSubcatFields['slug'] = [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null'       => true,
                'default'    => null,
                'after'      => 'subcategory',
            ];
        }
        if (! in_array('description', $subcatFields, true)) {
            $newSubcatFields['description'] = [
                'type' => 'TEXT',
                'null' => true,
            ];
        }
        if (! in_array('updated_at', $subcatFields, true)) {
            $newSubcatFields['updated_at'] = [
                'type' => 'DATETIME',
                'null' => true,
            ];
        }

        if (! empty($newSubcatFields)) {
            $this->forge->addColumn('wiki_subcategory', $newSubcatFields);
        }

        // 3. Enhance wiki_content with slug, short_description, featured_image, updated_at
        $contentFields = $db->getFieldNames('wiki_content');
        $newContentFields = [];

        if (! in_array('slug', $contentFields, true)) {
            $newContentFields['slug'] = [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null'       => true,
                'default'    => null,
                'after'      => 'title',
            ];
        }
        if (! in_array('short_description', $contentFields, true)) {
            $newContentFields['short_description'] = [
                'type'       => 'VARCHAR',
                'constraint' => 500,
                'null'       => true,
                'default'    => null,
                'after'      => 'meta_description',
            ];
        }
        if (! in_array('featured_image', $contentFields, true)) {
            $newContentFields['featured_image'] = [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
                'default'    => null,
            ];
        }
        if (! in_array('updated_at', $contentFields, true)) {
            $newContentFields['updated_at'] = [
                'type' => 'DATETIME',
                'null' => true,
            ];
        }

        if (! empty($newContentFields)) {
            $this->forge->addColumn('wiki_content', $newContentFields);
        }

        // 4. Create product_documents table
        if (! $db->tableExists('product_documents')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'product_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                ],
                'category_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                    'default'    => null,
                ],
                'subcategory_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                    'default'    => null,
                ],
                'title' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 200,
                ],
                'doc_type' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 50,
                    'default'    => 'other',
                ],
                'file_name' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                ],
                'original_name' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                ],
                'file_path' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                ],
                'file_size' => [
                    'type'       => 'BIGINT',
                    'unsigned'   => true,
                    'default'    => 0,
                ],
                'file_ext' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 20,
                    'default'    => 'pdf',
                ],
                'mime_type' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 100,
                    'default'    => 'application/pdf',
                ],
                'version' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 50,
                    'null'       => true,
                    'default'    => '1.0',
                ],
                'sort_order' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'default'    => 0,
                ],
                'status' => [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'default'    => 1,
                ],
                'created_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
                'updated_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
            ]);

            $this->forge->addKey('id', true);
            $this->forge->addKey('product_id');
            $this->forge->addKey('doc_type');
            $this->forge->addKey('status');
            $this->forge->createTable('product_documents', true, [
                'ENGINE'  => 'InnoDB',
                'CHARSET' => 'utf8mb4',
                'COLLATE' => 'utf8mb4_unicode_ci',
            ]);
        }

        // 5. Populate initial slugs and initial document records from writable/documents
        $this->seedInitialData();
    }

    public function down(): void
    {
        $this->forge->dropTable('product_documents', true);
    }

    private function seedInitialData(): void
    {
        $db = $this->db;

        // Auto-generate slugs for wiki_category where slug IS NULL
        $categories = $db->table('wiki_category')->get()->getResultArray();
        foreach ($categories as $cat) {
            $slug = mb_url_title($cat['name'], '-', true);
            $db->table('wiki_category')->where('id', $cat['id'])->update(['slug' => $slug]);
        }

        // Auto-generate slugs for wiki_subcategory where slug IS NULL
        $subcategories = $db->table('wiki_subcategory')->get()->getResultArray();
        foreach ($subcategories as $sub) {
            $slug = mb_url_title($sub['subcategory'], '-', true);
            $db->table('wiki_subcategory')->where('id', $sub['id'])->update(['slug' => $slug]);
        }

        // Auto-generate slugs for wiki_content where slug IS NULL
        $contents = $db->table('wiki_content')->get()->getResultArray();
        foreach ($contents as $con) {
            $slug = mb_url_title($con['title'], '-', true);
            $db->table('wiki_content')->where('id', $con['id'])->update(['slug' => $slug]);
        }

        // Seed product_documents from existing documents in WRITEPATH
        $products = $db->table('products')->where('status', 1)->get()->getResultArray();
        $now = date('Y-m-d H:i:s');

        foreach ($products as $p) {
            $proName = trim($p['pro_name']);
            if ($proName === '') {
                continue;
            }

            // Check manual
            $manualCandidates = [
                WRITEPATH . 'documents/manual/' . $proName . '.pdf',
                WRITEPATH . 'documents/manual/' . str_replace(' ', '_', $proName) . '.pdf',
            ];
            foreach ($manualCandidates as $manPath) {
                if (is_file($manPath)) {
                    $fileName = basename($manPath);
                    $exists = $db->table('product_documents')
                        ->where(['product_id' => $p['id'], 'doc_type' => 'user_manual'])
                        ->countAllResults();

                    if ($exists === 0) {
                        $db->table('product_documents')->insert([
                            'product_id'    => $p['id'],
                            'title'         => $proName . ' Technical User Manual',
                            'doc_type'      => 'user_manual',
                            'file_name'     => $fileName,
                            'original_name' => $fileName,
                            'file_path'     => 'documents/manual/' . $fileName,
                            'file_size'     => filesize($manPath),
                            'file_ext'      => 'pdf',
                            'mime_type'     => 'application/pdf',
                            'version'       => '1.0',
                            'sort_order'    => 1,
                            'status'        => 1,
                            'created_at'    => $now,
                            'updated_at'    => $now,
                        ]);
                    }
                    break;
                }
            }

            // Check brochure
            $brochureCandidates = [
                WRITEPATH . 'documents/brochure/' . $proName . '.pdf',
                WRITEPATH . 'documents/brochure/' . str_replace(' ', '_', $proName) . '.pdf',
            ];
            foreach ($brochureCandidates as $broPath) {
                if (is_file($broPath)) {
                    $fileName = basename($broPath);
                    $exists = $db->table('product_documents')
                        ->where(['product_id' => $p['id'], 'doc_type' => 'brochure'])
                        ->countAllResults();

                    if ($exists === 0) {
                        $db->table('product_documents')->insert([
                            'product_id'    => $p['id'],
                            'title'         => $proName . ' Datasheet & Brochure',
                            'doc_type'      => 'brochure',
                            'file_name'     => $fileName,
                            'original_name' => $fileName,
                            'file_path'     => 'documents/brochure/' . $fileName,
                            'file_size'     => filesize($broPath),
                            'file_ext'      => 'pdf',
                            'mime_type'     => 'application/pdf',
                            'version'       => '1.0',
                            'sort_order'    => 2,
                            'status'        => 1,
                            'created_at'    => $now,
                            'updated_at'    => $now,
                        ]);
                    }
                    break;
                }
            }
        }
    }
}
