<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateReleaseNotesTable extends Migration
{
    public function up(): void
    {
        $db = $this->db;

        if (! $db->tableExists('release_notes')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'version' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 50,
                ],
                'title' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 200,
                ],
                'release_date' => [
                    'type' => 'DATE',
                ],
                'summary' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
                'features' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
                'improvements' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
                'bug_fixes' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
                'security_updates' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
                'status' => [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'default'    => 1,
                ],
                'sort_order' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'default'    => 0,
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
            $this->forge->addKey('version');
            $this->forge->addKey('status');
            $this->forge->addKey('release_date');

            $this->forge->createTable('release_notes', true, [
                'ENGINE'  => 'InnoDB',
                'CHARSET' => 'utf8mb4',
                'COLLATE' => 'utf8mb4_unicode_ci',
            ]);
        }

        $this->seedVerifiedReleaseNotes();
    }

    public function down(): void
    {
        $this->forge->dropTable('release_notes', true);
    }

    private function seedVerifiedReleaseNotes(): void
    {
        $db = $this->db;
        $now = date('Y-m-d H:i:s');

        // Verified historical release records based on actual repository milestones & implementations
        $verifiedReleases = [
            [
                'version'      => '1.3.0',
                'title'        => 'Enterprise Design System & Navigation Overhaul',
                'release_date' => '2026-10-21',
                'summary'      => 'Finalized Atlanta Systems Wiki visual language, typography, dark/light theme switcher, real-time search, and instant SPA navigation transitions.',
                'features'     => json_encode([
                    'Theme Switcher: Full Dark and Light Mode support with persistent local storage preference.',
                    'Global Real-Time Search: Unified search modal covering devices, categories, and technical articles.',
                    'Responsive Navigation: Enhanced mobile offcanvas drawer and collapsible on-page table of contents.',
                ], JSON_UNESCAPED_SLASHES),
                'improvements' => json_encode([
                    'Modern Typography: Adopted Inter and JetBrains Mono fonts across portal and reader interfaces.',
                    'Design System: Curated soft enterprise borders, modern card elevations, and consistent badge accents.',
                    'SPA Optimizations: Client-side memory caching and hover prefetching for sub-100ms catalog transitions.',
                ], JSON_UNESCAPED_SLASHES),
                'bug_fixes' => json_encode([
                    'Authentication Redirect Loop: Fixed URL desynchronization causing unexpected redirects to homepage.',
                    'Thumbnail Resolution: Added multi-candidate image fallbacks for Telematics category cards.',
                ], JSON_UNESCAPED_SLASHES),
                'security_updates' => json_encode([
                    'Content Sanitization: Strict stripping of executable script tags, iframes, and inline event handlers.',
                ], JSON_UNESCAPED_SLASHES),
                'status'     => 1,
                'sort_order' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'version'      => '1.2.0',
                'title'        => 'Partner Documentation Hub & Admin CMS',
                'release_date' => '2026-10-18',
                'summary'      => 'Introduced dedicated Partner Documentation Hub, hierarchical documentation reader, and admin documentation console with bulk import workflows.',
                'features'     => json_encode([
                    'Partner Hub: Dedicated technical resources area unlocked exclusively for approved partner credentials.',
                    'Hierarchical Reader: 4-level navigation structure (Product -> Category -> Subcategory -> Content).',
                    'Admin Management Console: Tabbed dashboard for categories, subcategories, articles, and document downloads.',
                    'Bulk Tools: Multi-row CSV article import and multi-file document upload capabilities.',
                ], JSON_UNESCAPED_SLASHES),
                'improvements' => json_encode([
                    'Protected Downloads: Authenticated binary streaming for engineering manuals and brochures.',
                    'Hardware Accordions: Modular technical specifications, device features, and use case panels.',
                ], JSON_UNESCAPED_SLASHES),
                'bug_fixes' => json_encode([
                    'Hierarchy Foreign Keys: Resolved orphaned subcategory queries when filtering by product and category.',
                ], JSON_UNESCAPED_SLASHES),
                'security_updates' => json_encode([
                    'Role-Based Authorization: Enforced strict adminauth filter for all CMS mutation endpoints.',
                ], JSON_UNESCAPED_SLASHES),
                'status'     => 1,
                'sort_order' => 2,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'version'      => '1.1.0',
                'title'        => 'Partner Authentication & State Machine',
                'release_date' => '2026-10-12',
                'summary'      => 'Implemented end-to-end partner registration, multi-factor email OTP verification, and administrative review workflows.',
                'features'     => json_encode([
                    'Partner Onboarding: Self-service registration flow with business details and phone verification.',
                    'Multi-Factor Verification: Time-sensitive 6-digit email OTP challenges powered by secure SMTP.',
                    'Admin User Management: Staff console for approving, rejecting, or toggling partner account status.',
                ], JSON_UNESCAPED_SLASHES),
                'improvements' => json_encode([
                    'Remember Me Security: Encrypted cookie tokens with automatic rotation and device binding.',
                    'Developer Mode: Local OTP bypass configuration for offline development testing.',
                ], JSON_UNESCAPED_SLASHES),
                'bug_fixes' => json_encode([
                    'Session Fixation: Enforced session ID regeneration across authentication state boundaries.',
                ], JSON_UNESCAPED_SLASHES),
                'security_updates' => json_encode([
                    'Password Hashing: Industry-standard Argon2id hashing algorithms with CSRF protection on all forms.',
                ], JSON_UNESCAPED_SLASHES),
                'status'     => 1,
                'sort_order' => 3,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'version'      => '1.0.0',
                'title'        => 'Initial Atlanta Wiki CI4 Foundation',
                'release_date' => '2026-10-06',
                'summary'      => 'Initial CodeIgniter 4 platform launch mapping the Atlanta hardware database with public product directory and category navigation.',
                'features'     => json_encode([
                    'Product Directory: Public catalog showcasing Atlanta Systems hardware telematics devices.',
                    'Category Navigation: Browse Vehicle Telematics, Asset Tracking, Personal Tracking, and Accessories.',
                    'Database Mapping: Non-destructive PDO mapping preserving existing MySQL production data.',
                ], JSON_UNESCAPED_SLASHES),
                'improvements' => json_encode([
                    'Batch Queries: Optimized product categorization queries eliminating N+1 database roundtrips.',
                ], JSON_UNESCAPED_SLASHES),
                'bug_fixes' => json_encode([]),
                'security_updates' => json_encode([
                    'Prepared Statements: 100% parameterization across all SQL queries to prevent injection vulnerabilities.',
                ], JSON_UNESCAPED_SLASHES),
                'status'     => 1,
                'sort_order' => 4,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ];

        foreach ($verifiedReleases as $rel) {
            $existing = $db->table('release_notes')->where('version', $rel['version'])->countAllResults();
            if ($existing === 0) {
                $db->table('release_notes')->insert($rel);
            }
        }
    }
}
