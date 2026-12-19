<?php

namespace App\Controllers;

use App\Models\ProductDocumentModel;
use App\Models\ProductModel;
use App\Models\RegistrationStateModel;
use App\Models\RegistrationUserModel;
use App\Models\ReleaseNoteModel;
use App\Models\WikiCategoryModel;
use App\Models\WikiContentModel;
use CodeIgniter\HTTP\ResponseInterface;

class AdminDashboard extends BaseController
{
    public function index(): string|ResponseInterface
    {
        $role = session('portal_admin_role');
        $adminId = session('portal_admin_id');
        if (! $adminId || ! in_array($role, ['super_admin', 'admin'], true)) {
            return redirect()->to(site_url('admin/login'));
        }

        $db = db_connect();

        // -------------------------------------------------------------
        // 1. OVERVIEW METRIC CARDS (REAL DATABASE COUNTS)
        // -------------------------------------------------------------
        $totalProducts = (int) $db->table('products')->countAllResults();
        $totalUsers    = (int) $db->table('users')->countAllResults();
        $pendingApprovals = (int) $db->table('user_registration_states s')
            ->join('users u', 'u.id = s.user_id')
            ->where('s.state', 'PENDING_ADMIN_APPROVAL')
            ->countAllResults();
        $totalDocuments = (int) $db->table('product_documents')->countAllResults();

        $metrics = [
            'total_products'    => $totalProducts,
            'total_users'       => $totalUsers,
            'pending_approvals' => $pendingApprovals,
            'total_documents'   => $totalDocuments,
        ];

        // -------------------------------------------------------------
        // 2. PENDING USER APPROVALS (LATEST 5 REQUESTS)
        // -------------------------------------------------------------
        $pendingUsers = $db->table('user_registration_states s')
            ->select('u.id, u.name, u.email, u.phone, u.created_at as user_created_at, s.created_at as state_created_at')
            ->join('users u', 'u.id = s.user_id')
            ->where('s.state', 'PENDING_ADMIN_APPROVAL')
            ->orderBy('s.created_at', 'DESC')
            ->limit(5)
            ->get()
            ->getResultArray();

        // -------------------------------------------------------------
        // 3. PRODUCT & WIKI PUBLICATION STATUS (CANONICAL VISIBILITY)
        // -------------------------------------------------------------
        $publishedProducts = (int) $db->table('products p')
            ->where('p.status', 1)
            ->where(ProductModel::wikiPublishedCondition('p'), null, false)
            ->countAllResults();

        $draftProducts = max(0, $totalProducts - $publishedProducts);

        $totalArticles     = (int) $db->table('wiki_content')->countAllResults();
        $publishedArticles = (int) $db->table('wiki_content')->where('status', 1)->countAllResults();
        $draftArticles     = max(0, $totalArticles - $publishedArticles);

        $productWikiStatus = [
            'total_products'     => $totalProducts,
            'published_products' => $publishedProducts,
            'draft_products'     => $draftProducts,
            'product_pct'        => $totalProducts > 0 ? round(($publishedProducts / $totalProducts) * 100) : 0,
            'total_articles'     => $totalArticles,
            'published_articles' => $publishedArticles,
            'draft_articles'     => $draftArticles,
            'article_pct'        => $totalArticles > 0 ? round(($publishedArticles / $totalArticles) * 100) : 0,
        ];

        // -------------------------------------------------------------
        // 4. RECENT VERIFIED ACTIVITIES (AGGREGATED REAL RECORDS)
        // -------------------------------------------------------------
        $recentActivities = $this->collectRecentActivities($db);

        return view('admin/dashboard', [
            'pageTitle'         => 'Admin Dashboard - Atlanta Systems',
            'currentNav'        => 'dashboard',
            'metrics'           => $metrics,
            'pendingUsers'      => $pendingUsers,
            'productWikiStatus' => $productWikiStatus,
            'recentActivities'  => $recentActivities,
            'adminUsername'     => session('portal_admin_username') ?: 'Administrator',
            'adminRole'         => session('portal_admin_role') ?: 'admin',
        ]);
    }

    /**
     * Collects and sorts authentic recent activity records from domain tables.
     * Prevents database collation conflicts by retrieving and sorting in PHP.
     *
     * @return array<int, array<string, mixed>>
     */
    private function collectRecentActivities($db): array
    {
        $activities = [];

        // 1. User Registrations & Admin Reviews
        $userEvents = $db->table('user_registration_states s')
            ->select('s.state, s.created_at, s.reviewed_at, u.name as user_name, u.email as user_email, a.username as reviewer_username')
            ->join('users u', 'u.id = s.user_id')
            ->join('portal_admins a', 'a.id = s.reviewed_by', 'left')
            ->orderBy('s.updated_at', 'DESC')
            ->limit(8)
            ->get()
            ->getResultArray();

        foreach ($userEvents as $row) {
            $isReviewed = ! empty($row['reviewed_at']);
            $time = $isReviewed ? $row['reviewed_at'] : $row['created_at'];
            if (! $time) continue;

            if ($row['state'] === 'APPROVED') {
                $activities[] = [
                    'category'    => 'user',
                    'type'        => 'user_approved',
                    'badge'       => 'Approved',
                    'badge_class' => 'bg-success-subtle text-success border border-success-subtle',
                    'icon'        => 'user-check',
                    'title'       => 'Partner Registration Approved',
                    'description' => "Account for {$row['user_name']} ({$row['user_email']}) was approved" . ($row['reviewer_username'] ? " by admin {$row['reviewer_username']}." : '.'),
                    'timestamp'   => $time,
                    'sort_time'   => strtotime($time),
                ];
            } elseif ($row['state'] === 'REJECTED') {
                $activities[] = [
                    'category'    => 'user',
                    'type'        => 'user_rejected',
                    'badge'       => 'Rejected',
                    'badge_class' => 'bg-danger-subtle text-danger border border-danger-subtle',
                    'icon'        => 'user-x',
                    'title'       => 'Partner Registration Rejected',
                    'description' => "Registration for {$row['user_name']} ({$row['user_email']}) was rejected" . ($row['reviewer_username'] ? " by admin {$row['reviewer_username']}." : '.'),
                    'timestamp'   => $time,
                    'sort_time'   => strtotime($time),
                ];
            } else {
                $activities[] = [
                    'category'    => 'user',
                    'type'        => 'user_pending',
                    'badge'       => 'New Registration',
                    'badge_class' => 'bg-warning-subtle text-warning border border-warning-subtle',
                    'icon'        => 'user-plus',
                    'title'       => 'New Partner Registration',
                    'description' => "New registration requested by {$row['user_name']} ({$row['user_email']}).",
                    'timestamp'   => $time,
                    'sort_time'   => strtotime($time),
                ];
            }
        }

        // 2. Product Documents Uploaded or Updated
        $docEvents = $db->table('product_documents d')
            ->select('d.title, d.doc_type, d.created_at, d.updated_at, p.pro_name')
            ->join('products p', 'p.id = d.product_id', 'left')
            ->orderBy('d.id', 'DESC')
            ->limit(8)
            ->get()
            ->getResultArray();

        foreach ($docEvents as $doc) {
            $time = $doc['updated_at'] ?: $doc['created_at'];
            if (! $time) continue;

            $docTypeLabel = ucwords(str_replace('_', ' ', $doc['doc_type'] ?: 'Document'));
            $proName = $doc['pro_name'] ?: 'Product';

            $activities[] = [
                'category'    => 'document',
                'type'        => 'document_uploaded',
                'badge'       => $docTypeLabel,
                'badge_class' => 'bg-info-subtle text-info border border-info-subtle',
                'icon'        => 'file-text',
                'title'       => "Document Added: {$doc['title']}",
                'description' => "Associated with {$proName} as {$docTypeLabel}.",
                'timestamp'   => $time,
                'sort_time'   => strtotime($time),
            ];
        }

        // 3. Announcements & Release Notes
        $releaseEvents = $db->table('release_notes')
            ->select('version, title, release_date, created_at')
            ->orderBy('id', 'DESC')
            ->limit(5)
            ->get()
            ->getResultArray();

        foreach ($releaseEvents as $rel) {
            $time = $rel['created_at'] ?: ($rel['release_date'] . ' 12:00:00');
            $activities[] = [
                'category'    => 'release',
                'type'        => 'release_published',
                'badge'       => 'v' . $rel['version'],
                'badge_class' => 'bg-primary-subtle text-primary border border-primary-subtle',
                'icon'        => 'megaphone',
                'title'       => "Release Note v{$rel['version']}",
                'description' => $rel['title'],
                'timestamp'   => $time,
                'sort_time'   => strtotime($time),
            ];
        }

        // Sort descending by timestamp
        usort($activities, static fn($a, $b) => $b['sort_time'] <=> $a['sort_time']);

        // Return latest 5 items
        return array_slice($activities, 0, 5);
    }
}
