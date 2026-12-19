<?php

namespace App\Controllers;

use App\Models\PortalAdminModel;
use CodeIgniter\HTTP\ResponseInterface;

class AdminAuth extends BaseController
{
    public function index(): ResponseInterface
    {
        $role = session('portal_admin_role');
        if (session('portal_admin_id') && in_array($role, ['super_admin', 'admin'], true)) {
            return redirect()->to(site_url('admin/dashboard'));
        }

        return redirect()->to(site_url('admin/login'));
    }

    public function login(): string|ResponseInterface
    {
        // If already authenticated as admin, redirect directly to admin dashboard
        $role = session('portal_admin_role');
        if (session('portal_admin_id') && in_array($role, ['super_admin', 'admin'], true)) {
            return redirect()->to(site_url('admin/dashboard'));
        }

        return $this->renderPortal('admin/login', [
            'pageTitle' => 'Staff & Admin Sign In',
        ]);
    }

    public function authenticate(): ResponseInterface
    {
        // Rate limiting: max 10 login attempts per minute per IP
        $throttler = service('throttler');
        $ip = $this->request->getIPAddress();
        if ($throttler->check(md5($ip . 'admin_auth'), 10, MINUTE) === false) {
            return redirect()->to(site_url('admin/login'))->withInput()->with('error', 'Too many login attempts. Please try again later.');
        }

        $rules = [
            'username' => 'required|max_length[100]',
            'password' => 'required|max_length[255]',
        ];

        if (! $this->validateData($this->request->getPost(), $rules)) {
            return redirect()->to(site_url('admin/login'))->withInput()->with('error', 'Invalid credentials.');
        }

        $username = strtolower(trim((string) $this->request->getPost('username')));
        $admin = model(PortalAdminModel::class)->active($username);

        if (! $admin || ! password_verify((string) $this->request->getPost('password'), $admin['password_hash'])) {
            return redirect()->to(site_url('admin/login'))->withInput()->with('error', 'Invalid credentials.');
        }

        // Protect against session fixation
        session()->regenerate(true);
        session()->set([
            'portal_admin_id'       => (int) $admin['id'],
            'portal_admin_role'     => $admin['role'],
            'portal_admin_username' => $admin['username'],
        ]);

        return redirect()->to(site_url('admin/dashboard'));
    }

    public function logout(): ResponseInterface
    {
        session()->remove([
            'portal_admin_id',
            'portal_admin_role',
            'portal_admin_username',
        ]);
        session()->destroy();

        return redirect()->to(site_url('admin/login'));
    }
}
