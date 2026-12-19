<?php

namespace App\Controllers;

use App\Models\RegistrationStateModel;
use App\Models\RegistrationUserModel;
use App\Services\OtpService;
use App\Services\RegistrationMailer;
use CodeIgniter\HTTP\ResponseInterface;
use Throwable;

class Registration extends BaseController
{
    private function uid(): ?int
    {
        $id = session('registration_user_id');
        return $id ? (int) $id : null;
    }

    public function create(): string|ResponseInterface
    {
        return $this->renderPortal('registration/form', [
            'pageTitle' => 'Partner Registration',
        ]);
    }

    public function store(): ResponseInterface
    {
        $rules = [
            'name'             => 'required|max_length[100]',
            'email'            => 'required|valid_email|max_length[100]',
            'phone'            => 'required|regex_match[/^[0-9+() -]{7,15}$/]',
            'password'         => 'required|min_length[12]|regex_match[/(?=.*[A-Z])(?=.*[a-z])(?=.*\d)/]',
            'confirm_password' => 'required|matches[password]',
        ];

        if (! $this->validateData($this->request->getPost(), $rules)) {
            return redirect()->to(site_url('register'))->withInput()->with('errors', $this->validator->getErrors());
        }

        $email = strtolower(trim((string) $this->request->getPost('email')));
        $userModel = model(RegistrationUserModel::class);

        if ($userModel->byEmail($email)) {
            return redirect()->to(site_url('register'))->withInput()->with('error', 'Unable to complete registration with these details.');
        }

        $db = db_connect();
        $db->transStart();

        $id = $userModel->insert([
            'name'         => trim((string) $this->request->getPost('name')),
            'email'        => $email,
            'phone'        => trim((string) $this->request->getPost('phone')),
            'password'     => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT),
            'otp'          => '',
            'is_verified'  => 0,
            'status'       => 1,
            'created_at'   => date('Y-m-d H:i:s'),
            'otp_expiry'   => null,
            'otp_attempts' => 0,
        ], true);

        model(RegistrationStateModel::class)->insert([
            'user_id'    => $id,
            'state'      => 'EMAIL_VERIFICATION_PENDING',
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        try {
            $otp = (new OtpService())->issue($id);
            if (! (new RegistrationMailer())->otp($email, (string) $this->request->getPost('name'), $otp)) {
                throw new \RuntimeException();
            }
        } catch (Throwable) {
            $db->transRollback();
            log_message('error', 'Registration verification delivery failed.');
            return redirect()->to(site_url('register'))->withInput()->with('error', 'Unable to send a verification message. Please try again later.');
        }

        $db->transComplete();
        session()->set('registration_user_id', $id);

        return redirect()->to(site_url('register/verify'));
    }

    public function verify(): string|ResponseInterface
    {
        $id = $this->uid();
        if (! $id) {
            return redirect()->to(site_url('register'));
        }

        $state = model(RegistrationStateModel::class)->where('user_id', $id)->first();
        if ($state && $state['state'] === 'PENDING_ADMIN_APPROVAL') {
            return redirect()->to(site_url('register/pending'));
        }
        if (! $state || $state['state'] !== 'EMAIL_VERIFICATION_PENDING') {
            return redirect()->to(site_url('register'));
        }

        return $this->renderPortal('registration/verify', [
            'pageTitle' => 'Verify Email',
        ]);
    }

    public function confirmOtp(): ResponseInterface
    {
        $id = $this->uid();
        if (! $id) {
            return redirect()->to(site_url('register'));
        }

        $stateModel = model(RegistrationStateModel::class);
        $state = $stateModel->where('user_id', $id)->first();
        if (! $state || $state['state'] !== 'EMAIL_VERIFICATION_PENDING') {
            return redirect()->to(site_url('register'))->with('error', 'Invalid registration state.');
        }

        $otp = trim((string) $this->request->getPost('otp'));
        if (! (new OtpService())->verify($id, $otp)) {
            return redirect()->to(site_url('register/verify'))->with('error', 'The code is invalid, expired, or no longer available.');
        }

        model(RegistrationUserModel::class)->update($id, ['is_verified' => 1]);
        $stateModel->where('user_id', $id)->where('state', 'EMAIL_VERIFICATION_PENDING')->set([
            'state'      => 'PENDING_ADMIN_APPROVAL',
            'updated_at' => date('Y-m-d H:i:s'),
        ])->update();

        return redirect()->to(site_url('register/pending'));
    }

    public function resendOtp(): ResponseInterface
    {
        $id = $this->uid();
        if (! $id) {
            return redirect()->to(site_url('register'));
        }

        $state = model(RegistrationStateModel::class)->where('user_id', $id)->first();
        if (! $state || $state['state'] !== 'EMAIL_VERIFICATION_PENDING') {
            return redirect()->to(site_url('register'));
        }

        $user = model(RegistrationUserModel::class)->find($id);
        if (! $user) {
            return redirect()->to(site_url('register'));
        }

        try {
            $otp = (new OtpService())->issue($id);
            if (! (new RegistrationMailer())->otp($user['email'], $user['name'], $otp)) {
                throw new \RuntimeException();
            }
            return redirect()->back()->with('success', 'A new verification code has been sent.');
        } catch (Throwable) {
            return redirect()->back()->with('error', 'Unable to send a new code. Please try again later.');
        }
    }

    public function pending(): string|ResponseInterface
    {
        $id = $this->uid();
        if (! $id) {
            return redirect()->to(site_url('register'));
        }

        $state = model(RegistrationStateModel::class)->where('user_id', $id)->first();
        if ($state && $state['state'] === 'EMAIL_VERIFICATION_PENDING') {
            return redirect()->to(site_url('register/verify'));
        }
        if (! $state || $state['state'] !== 'PENDING_ADMIN_APPROVAL') {
            return redirect()->to(site_url('register'));
        }

        return $this->renderPortal('registration/pending', [
            'pageTitle' => 'Registration Pending Approval',
        ]);
    }
}
