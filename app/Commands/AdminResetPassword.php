<?php

namespace App\Commands;

use App\Models\PortalAdminModel;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class AdminResetPassword extends BaseCommand
{
    /**
     * The Command's Group
     *
     * @var string
     */
    protected $group = 'Admin';

    /**
     * The Command's Name
     *
     * @var string
     */
    protected $name = 'admin:reset-password';

    /**
     * The Command's Description
     *
     * @var string
     */
    protected $description = 'Securely reset the password for an existing portal administrator account.';

    /**
     * The Command's Usage
     *
     * @var string
     */
    protected $usage = 'admin:reset-password [username] [--password=<new_password>]';

    /**
     * The Command's Arguments
     *
     * @var array<string, string>
     */
    protected $arguments = [
        'username' => 'The administrator username (defaults to "admin")',
    ];

    /**
     * The Command's Options
     *
     * @var array<string, string>
     */
    protected $options = [
        '--password' => 'Directly specify new password (optional, will prompt securely if omitted)',
    ];

    /**
     * Executes the password reset logic.
     *
     * @param array<int|string, string|null> $params
     */
    public function run(array $params)
    {
        $adminModel = model(PortalAdminModel::class);

        // 1. Determine target username
        $username = $params[0] ?? $params['username'] ?? CLI::getOption('username');
        if (! $username) {
            $username = 'admin';
        }
        $username = strtolower(trim((string) $username));

        // 2. Locate existing admin record
        $admin = $adminModel->where('username', $username)->first();
        if (! $admin) {
            CLI::error("Administrator account '{$username}' was not found in the portal_admins table.");
            $allAdmins = $adminModel->select('id, username, role, is_active')->findAll();
            if (! empty($allAdmins)) {
                CLI::write("Existing administrator accounts:", 'yellow');
                foreach ($allAdmins as $a) {
                    CLI::write("  - ID: {$a['id']} | Username: {$a['username']} | Role: {$a['role']} | Active: {$a['is_active']}");
                }
            }
            return EXIT_ERROR;
        }

        // 3. Obtain new password securely
        $newPassword = $params['password'] ?? $params['--password'] ?? CLI::getOption('password');
        if (! $newPassword) {
            $newPassword = CLI::prompt('Enter new administrator password', null, 'required|min_length[8]');
        }

        $newPassword = (string) $newPassword;
        if (strlen($newPassword) < 8) {
            CLI::error('Password must be at least 8 characters long for administrative access.');
            return EXIT_ERROR;
        }

        // 4. Generate secure BCRYPT password hash
        $hash = password_hash($newPassword, PASSWORD_BCRYPT);

        // 5. Update only password_hash and updated_at (preserving id, username, role, and is_active)
        $adminModel->update($admin['id'], [
            'password_hash' => $hash,
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);

        // 6. Verify password hash matches immediately
        $refreshed = $adminModel->find($admin['id']);
        if (! $refreshed || ! password_verify($newPassword, $refreshed['password_hash'])) {
            CLI::error('Verification failed: Updated password hash could not be validated.');
            return EXIT_ERROR;
        }

        CLI::newLine();
        CLI::write("SUCCESS: Administrator password reset successfully!", 'green');
        CLI::write("Account Details:", 'cyan');
        CLI::write("  Account ID:   {$refreshed['id']}");
        CLI::write("  Username:     {$refreshed['username']}");
        CLI::write("  Role:         {$refreshed['role']}");
        CLI::write("  Status:       " . ($refreshed['is_active'] ? 'Active (Ready for Login)' : 'Inactive'));
        CLI::write("  Updated At:   {$refreshed['updated_at']}");
        CLI::newLine();
        CLI::write("You can now sign in at: " . site_url('admin/login'), 'yellow');

        return EXIT_SUCCESS;
    }
}
