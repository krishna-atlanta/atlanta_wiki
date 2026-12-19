<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class EnhanceProductDocumentsAndMigrateLegacyFields extends Migration
{
    public function up(): void
    {
        $db = $this->db;

        // 1. Verify product_documents table exists; if not, create it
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

        // 2. Add composite index for optimized product document queries if not already present
        $existingIndexes = [];
        $indexRows = $db->query("SHOW INDEX FROM `product_documents`")->getResultArray();
        foreach ($indexRows as $row) {
            $existingIndexes[$row['Key_name']][] = $row['Column_name'];
        }

        if (! isset($existingIndexes['idx_prod_status_sort'])) {
            $db->query("CREATE INDEX IF NOT EXISTS `idx_prod_status_sort` ON `product_documents` (`product_id`, `status`, `sort_order`)");
        }

        // 3. Migrate legacy document columns from products table across all products
        $this->migrateLegacyColumns();

        // 4. Safely import existing physical documents in WRITEPATH that match products but lack database records
        $this->importUnindexedPhysicalDocuments();
    }

    public function down(): void
    {
        $db = $this->db;
        // Non-destructive rollback: only drop composite index and migration-added records
        // Physical files on disk are NEVER deleted.
        if ($db->tableExists('product_documents')) {
            $indexRows = $db->query("SHOW INDEX FROM `product_documents` WHERE Key_name = 'idx_prod_status_sort'")->getResultArray();
            if (! empty($indexRows)) {
                $db->query("DROP INDEX `idx_prod_status_sort` ON `product_documents`");
            }

            // Remove only the unindexed physical documents added by this migration, leaving all prior records intact
            $migrationFiles = ['PT-100.pdf', 'ATL-10M.pdf', 'ATL-50M.pdf', 'L-400_Advance.pdf', 'L-400_Basic.pdf'];
            $db->table('product_documents')->whereIn('file_name', $migrationFiles)->delete();
        }
    }

    /**
     * Safely reads legacy product document columns and creates records in product_documents
     * without modifying, dropping, or overwriting products table columns or files.
     * Scans ALL products in the table dynamically.
     */
    private function migrateLegacyColumns(): void
    {
        $db = $this->db;
        $productsTable = $db->table('products');
        $docTable = $db->table('product_documents');

        $products = $productsTable->select('id, pro_name, title, brochure, user_manual, wiring_scheme, driver')
            ->get()
            ->getResultArray();

        $legacyMap = [
            'brochure'      => ['type' => 'brochure',      'title' => 'Brochure',      'default_dir' => 'brochure'],
            'user_manual'   => ['type' => 'user_manual',   'title' => 'User Manual',   'default_dir' => 'manual'],
            'wiring_scheme' => ['type' => 'wiring_scheme', 'title' => 'Wiring Scheme', 'default_dir' => 'manual'],
            'driver'        => ['type' => 'driver',        'title' => 'Driver',        'default_dir' => 'assets'],
        ];

        $candidateDirs = ['documents/manual/', 'documents/brochure/', 'documents/assets/', 'documents/'];
        $now = date('Y-m-d H:i:s');

        foreach ($products as $p) {
            $pid = (int) $p['id'];
            $proName = trim((string) ($p['pro_name'] ?: ('Product #' . $pid)));

            foreach ($legacyMap as $col => $meta) {
                $rawVal = trim((string) ($p[$col] ?? ''));
                if ($rawVal === '' || strtolower($rawVal) === 'null') {
                    continue;
                }

                $cleanFile = basename(str_replace('\\', '/', $rawVal));
                if ($cleanFile === '') {
                    continue;
                }

                // Check where the file physically lives
                $resolvedRelPath = null;
                $preferredRelPath = 'documents/' . $meta['default_dir'] . '/' . $cleanFile;
                if (is_file(WRITEPATH . $preferredRelPath)) {
                    $resolvedRelPath = $preferredRelPath;
                } else {
                    foreach ($candidateDirs as $cand) {
                        if (is_file(WRITEPATH . $cand . $cleanFile)) {
                            $resolvedRelPath = $cand . $cleanFile;
                            break;
                        }
                    }
                }

                if ($resolvedRelPath === null) {
                    $resolvedRelPath = $preferredRelPath;
                }

                // Idempotency check: skip if record already exists for this product and file
                $exists = $docTable->where('product_id', $pid)
                    ->groupStart()
                        ->where('file_name', $cleanFile)
                        ->orWhere('original_name', $cleanFile)
                    ->groupEnd()
                    ->countAllResults();

                if ($exists > 0) {
                    continue;
                }

                $fullPath = WRITEPATH . $resolvedRelPath;
                $fileSize = is_file($fullPath) ? filesize($fullPath) : 0;
                $fileExt  = strtolower(pathinfo($cleanFile, PATHINFO_EXTENSION) ?: 'pdf');
                $mimeType = $fileExt === 'pdf' ? 'application/pdf' : 'application/octet-stream';

                $docTable->insert([
                    'product_id'    => $pid,
                    'title'         => $proName . ' ' . $meta['title'],
                    'doc_type'      => $meta['type'],
                    'file_name'     => $cleanFile,
                    'original_name' => $cleanFile,
                    'file_path'     => $resolvedRelPath,
                    'file_size'     => $fileSize,
                    'file_ext'      => $fileExt,
                    'mime_type'     => $mimeType,
                    'version'       => '1.0',
                    'sort_order'    => 1,
                    'status'        => 1,
                    'created_at'    => $now,
                    'updated_at'    => $now,
                ]);
            }
        }
    }

    /**
     * Safely indexes unlinked physical documents in WRITEPATH that match existing products.
     * Guaranteed non-destructive and idempotent.
     */
    private function importUnindexedPhysicalDocuments(): void
    {
        $db = $this->db;
        $docTable = $db->table('product_documents');

        // Known unindexed physical documents mapping to products
        $candidates = [
            [
                'product_code' => 'PT-100',
                'file_name'    => 'PT-100.pdf',
                'subfolder'    => 'manual',
                'doc_type'     => 'user_manual',
                'title_suffix' => 'Technical User Manual',
            ],
            [
                'product_code' => 'ATL-10M GPS',
                'file_name'    => 'ATL-10M.pdf',
                'subfolder'    => 'manual',
                'doc_type'     => 'user_manual',
                'title_suffix' => 'Technical User Manual',
            ],
            [
                'product_code' => 'ATL-50M GPS',
                'file_name'    => 'ATL-50M.pdf',
                'subfolder'    => 'manual',
                'doc_type'     => 'user_manual',
                'title_suffix' => 'Technical User Manual',
            ],
            [
                'product_code' => 'L-400',
                'file_name'    => 'L-400_Advance.pdf',
                'subfolder'    => 'manual',
                'doc_type'     => 'user_manual',
                'title_suffix' => 'Advance User Manual',
            ],
            [
                'product_code' => 'L-400',
                'file_name'    => 'L-400_Basic.pdf',
                'subfolder'    => 'manual',
                'doc_type'     => 'user_manual',
                'title_suffix' => 'Basic User Manual',
            ],
        ];

        $now = date('Y-m-d H:i:s');

        foreach ($candidates as $cand) {
            $product = $db->table('products')
                ->select('id, pro_name, title')
                ->where('pro_name', $cand['product_code'])
                ->get()
                ->getRowArray();

            if (! $product) {
                continue;
            }

            $pid = (int) $product['id'];
            $relPath = 'documents/' . $cand['subfolder'] . '/' . $cand['file_name'];
            $fullPath = WRITEPATH . $relPath;

            if (! is_file($fullPath)) {
                continue;
            }

            // Check if already in product_documents
            $exists = $docTable->where('product_id', $pid)
                ->where('file_name', $cand['file_name'])
                ->countAllResults();

            if ($exists > 0) {
                continue;
            }

            $docTable->insert([
                'product_id'    => $pid,
                'title'         => $product['pro_name'] . ' ' . $cand['title_suffix'],
                'doc_type'      => $cand['doc_type'],
                'file_name'     => $cand['file_name'],
                'original_name' => $cand['file_name'],
                'file_path'     => $relPath,
                'file_size'     => filesize($fullPath),
                'file_ext'      => 'pdf',
                'mime_type'     => 'application/pdf',
                'version'       => '1.0',
                'sort_order'    => 1,
                'status'        => 1,
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
        }
    }
}
