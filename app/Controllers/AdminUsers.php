<?php

namespace App\Controllers;

use App\Models\RegistrationStateModel;
use App\Models\RegistrationUserModel;
use App\Services\RegistrationMailer;
use CodeIgniter\HTTP\ResponseInterface;

class AdminUsers extends BaseController
{
    public function index(): string|ResponseInterface
    {
        $currentTab = strtolower(trim((string) ($this->request->getGet('tab') ?? 'pending')));
        if (! in_array($currentTab, ['pending', 'approved', 'rejected', 'all'], true)) {
            $currentTab = 'pending';
        }

        $search = trim((string) ($this->request->getGet('q') ?? ''));

        $db = db_connect();

        // 1. Calculate status counts
        $countPendingBuilder = $db->table('user_registration_states s')
            ->join('users u', 'u.id = s.user_id')
            ->where('s.state', 'PENDING_ADMIN_APPROVAL');

        $countApprovedBuilder = $db->table('users u')
            ->join('user_registration_states s', 's.user_id = u.id', 'left')
            ->groupStart()
                ->where('s.state', 'APPROVED')
                ->orGroupStart()
                    ->where('s.state IS NULL', null, false)
                    ->where('u.status', 1)
                ->groupEnd()
            ->groupEnd();

        $countRejectedBuilder = $db->table('users u')
            ->join('user_registration_states s', 's.user_id = u.id', 'left')
            ->groupStart()
                ->where('s.state', 'REJECTED')
                ->orGroupStart()
                    ->where('s.state IS NULL', null, false)
                    ->where('u.status', 0)
                ->groupEnd()
            ->groupEnd();

        $countAllBuilder = $db->table('users u');

        if ($search !== '') {
            $applySearch = static function ($builder) use ($search) {
                $builder->groupStart()
                    ->like('u.name', $search)
                    ->orLike('u.email', $search)
                ->groupEnd();
            };
            $applySearch($countPendingBuilder);
            $applySearch($countApprovedBuilder);
            $applySearch($countRejectedBuilder);
            $applySearch($countAllBuilder);
        }

        $counts = [
            'pending'  => $countPendingBuilder->countAllResults(),
            'approved' => $countApprovedBuilder->countAllResults(),
            'rejected' => $countRejectedBuilder->countAllResults(),
            'all'      => $countAllBuilder->countAllResults(),
        ];

        // 2. Fetch rows for current tab and search query
        $builder = $db->table('users u')
            ->select('u.id, u.name, u.email, u.phone, u.is_verified, u.status, u.created_at, s.state, s.reviewed_by, s.reviewed_at, s.created_at as state_created_at, a.username as reviewer_username')
            ->join('user_registration_states s', 's.user_id = u.id', 'left')
            ->join('portal_admins a', 'a.id = s.reviewed_by', 'left');

        if ($search !== '') {
            $builder->groupStart()
                ->like('u.name', $search)
                ->orLike('u.email', $search)
            ->groupEnd();
        }

        switch ($currentTab) {
            case 'pending':
                $builder->where('s.state', 'PENDING_ADMIN_APPROVAL');
                $builder->orderBy('s.created_at', 'ASC');
                break;

            case 'approved':
                $builder->groupStart()
                    ->where('s.state', 'APPROVED')
                    ->orGroupStart()
                        ->where('s.state IS NULL', null, false)
                        ->where('u.status', 1)
                    ->groupEnd()
                ->groupEnd();
                $builder->orderBy('u.id', 'DESC');
                break;

            case 'rejected':
                $builder->groupStart()
                    ->where('s.state', 'REJECTED')
                    ->orGroupStart()
                        ->where('s.state IS NULL', null, false)
                        ->where('u.status', 0)
                    ->groupEnd()
                ->groupEnd();
                $builder->orderBy('u.id', 'DESC');
                break;

            case 'all':
            default:
                $builder->orderBy('u.id', 'DESC');
                break;
        }

        $rows = $builder->get()->getResultArray();

        // Normalize state display for legacy records
        foreach ($rows as &$row) {
            if (empty($row['state'])) {
                $row['state'] = ((int) $row['status'] === 1) ? 'APPROVED' : 'REJECTED';
            }
        }
        unset($row);

        return view('admin/users', [
            'users'      => $rows,
            'counts'     => $counts,
            'currentTab' => $currentTab,
            'search'     => $search,
            'pageTitle'  => 'Partner User Management - Admin Console',
        ]);
    }

    public function approve(): ResponseInterface
    {
        return $this->transition('APPROVED');
    }

    public function reject(): ResponseInterface
    {
        return $this->transition('REJECTED');
    }

    private function transition(string $state): ResponseInterface
    {
        $id = (int) $this->request->getPost('user_id');
        $isAjax = $this->request->isAJAX() || $this->request->getHeaderLine('X-Requested-With') === 'XMLHttpRequest';

        if ($id <= 0) {
            $err = 'The requested account cannot be updated.';
            return $isAjax ? $this->response->setStatusCode(400)->setJSON(['status' => 'error', 'message' => $err, 'csrf_token' => csrf_hash()]) : redirect()->to(site_url('admin/users'))->with('error', $err);
        }

        $userModel = model(RegistrationUserModel::class);
        $user = $userModel->find($id);

        $stateModel = model(RegistrationStateModel::class);
        $current = $stateModel->where('user_id', $id)->first();

        if (! $user || ! $current || $current['state'] !== 'PENDING_ADMIN_APPROVAL' || ($state === 'APPROVED' && (int) $user['is_verified'] !== 1)) {
            $err = 'The requested account cannot be updated.';
            return $isAjax ? $this->response->setStatusCode(400)->setJSON(['status' => 'error', 'message' => $err, 'csrf_token' => csrf_hash()]) : redirect()->to(site_url('admin/users'))->with('error', $err);
        }

        $db = db_connect();
        $db->transStart();

        $affected = $db->table('user_registration_states')
            ->where('id', $current['id'])
            ->where('state', 'PENDING_ADMIN_APPROVAL')
            ->set([
                'state'       => $state,
                'reviewed_by' => (int) session('portal_admin_id'),
                'reviewed_at' => date('Y-m-d H:i:s'),
                'updated_at'  => date('Y-m-d H:i:s'),
            ])
            ->update();

        if (! $affected) {
            $db->transRollback();
            $err = 'The requested account cannot be updated.';
            return $isAjax ? $this->response->setStatusCode(500)->setJSON(['status' => 'error', 'message' => $err, 'csrf_token' => csrf_hash()]) : redirect()->to(site_url('admin/users'))->with('error', $err);
        }

        $userModel->update($id, [
            'status' => ($state === 'APPROVED' ? 1 : 0),
        ]);

        if ($state === 'REJECTED') {
            model(\App\Models\TrustedDeviceModel::class)->revokeAllForUser($id);
        }

        $db->transComplete();

        $mailer = new RegistrationMailer();
        if ($state === 'APPROVED') {
            $mailer->approval($user['email'], $user['name']);
        } else {
            $mailer->rejection($user['email'], $user['name']);
        }

        log_message('info', 'Portal registration {state} by admin {admin} for user {uid}.', [
            'state' => $state,
            'admin' => (int) session('portal_admin_id'),
            'uid'   => $id,
        ]);

        if ($isAjax) {
            return $this->response->setJSON([
                'status'     => 'success',
                'message'    => 'Registration ' . strtolower($state) . ' successfully.',
                'user_id'    => $id,
                'state'      => $state,
                'csrf_token' => csrf_hash(),
            ]);
        }

        return redirect()->to(site_url('admin/users'))->with('success', 'Registration updated successfully.');
    }

    public function toggleStatus(): ResponseInterface
    {
        $id = (int) $this->request->getPost('user_id');
        if ($id <= 0) {
            return redirect()->to(site_url('admin/users'))->with('error', 'The requested account cannot be updated.');
        }

        $userModel = model(RegistrationUserModel::class);
        $user = $userModel->find($id);

        if (! $user) {
            return redirect()->to(site_url('admin/users'))->with('error', 'The requested account cannot be updated.');
        }

        $stateModel = model(RegistrationStateModel::class);
        $stateRow = $stateModel->where('user_id', $id)->first();
        $isApproved = ($stateRow && $stateRow['state'] === 'APPROVED') || (! $stateRow && (int) $user['status'] === 1);

        if (! $isApproved && ($stateRow && $stateRow['state'] !== 'APPROVED')) {
            return redirect()->to(site_url('admin/users'))->with('error', 'Only approved partner accounts can have their access status changed.');
        }

        $currentStatus = (int) $user['status'];
        $newStatus = ($currentStatus === 1) ? 0 : 1;
        $statusLabel = ($newStatus === 1) ? 'activated' : 'suspended';

        $userModel->update($id, [
            'status' => $newStatus,
        ]);

        if ($newStatus === 0) {
            model(\App\Models\TrustedDeviceModel::class)->revokeAllForUser($id);
        }

        log_message('info', 'Partner account {uid} {label} by admin {admin}.', [
            'uid'   => $id,
            'label' => $statusLabel,
            'admin' => (int) session('portal_admin_id'),
        ]);

        $message = ($newStatus === 1)
            ? 'Partner account has been reactivated. The partner can now sign in.'
            : 'Partner account has been suspended. The partner cannot sign in.';

        $tab = (string) ($this->request->getPost('tab') ?: 'approved');
        return redirect()->to(site_url('admin/users?tab=' . urlencode($tab)))->with('success', $message);
    }
}
