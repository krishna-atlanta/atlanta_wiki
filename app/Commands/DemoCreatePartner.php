<?php

namespace App\Commands;

use App\Models\RegistrationStateModel;
use App\Models\RegistrationUserModel;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class DemoCreatePartner extends BaseCommand
{
    /**
     * The Command's Group
     *
     * @var string
     */
    protected $group = 'Demo';

    /**
     * The Command's Name
     *
     * @var string
     */
    protected $name = 'demo:create-partner';

    /**
     * The Command's Description
     *
     * @var string
     */
    protected $description = 'Safely creates a local development demo partner account for portal testing.';

    /**
     * The Command's Usage
     *
     * @var string
     */
    protected $usage = 'demo:create-partner [--name=<name>] [--email=<email>] [--password=<password>] [--phone=<phone>]';

    /**
     * The Command's Arguments
     *
     * @var array<string, string>
     */
    protected $arguments = [];

    /**
     * The Command's Options
     *
     * @var array<string, string>
     */
    protected $options = [
        '--name'     => 'Demo partner full name (prompts interactively if omitted)',
        '--email'    => 'Demo partner email address (prompts interactively if omitted)',
        '--password' => 'Demo partner password (minimum 8 characters, prompts interactively if omitted)',
        '--phone'    => 'Demo partner phone number (optional, defaults to +15551234567)',
    ];

    /**
     * Executes the demo partner account creation logic.
     *
     * @param array<int|string, string|null> $params
     */
    public function run(array $params)
    {
        // 1. Strict environment guard: ONLY 'development' is allowed
        $currentEnv = env('CI_ENVIRONMENT') ?: (defined('ENVIRONMENT') ? ENVIRONMENT : 'production');
        if ($currentEnv !== 'development' || (defined('ENVIRONMENT') && ENVIRONMENT === 'production')) {
            CLI::error("REFUSED: Demo partner account creation is strictly forbidden in '{$currentEnv}' environment.");
            CLI::write("It is only allowed when CI_ENVIRONMENT=development in local environments.", 'yellow');
            return EXIT_ERROR;
        }

        // 2. Strict explicit flag guard: LOCAL_DEMO_ACCOUNT must be enabled
        $demoFlag = env('LOCAL_DEMO_ACCOUNT');
        $isDemoEnabled = ($demoFlag === true || $demoFlag === 'true' || $demoFlag === 1 || $demoFlag === '1');
        if (! $isDemoEnabled) {
            CLI::error("REFUSED: LOCAL_DEMO_ACCOUNT setting is not enabled.");
            CLI::write("To enable demo partner account creation in local development, add or update your .env file:", 'yellow');
            CLI::write("  LOCAL_DEMO_ACCOUNT = true", 'cyan');
            CLI::write("After creating your demo account, remember to set LOCAL_DEMO_ACCOUNT = false.", 'yellow');
            return EXIT_ERROR;
        }

        // 3. Inspect actual database schema before inserting anything
        $db = db_connect();
        if (! $db->tableExists('users') || ! $db->tableExists('user_registration_states')) {
            CLI::error("Database schema error: Required table 'users' or 'user_registration_states' was not found.");
            return EXIT_ERROR;
        }

        $userColumns = $db->getFieldNames('users');
        $stateColumns = $db->getFieldNames('user_registration_states');

        $requiredUserCols = ['name', 'email', 'phone', 'password', 'is_verified', 'status', 'created_at'];
        foreach ($requiredUserCols as $col) {
            if (! in_array($col, $userColumns, true)) {
                CLI::error("Database schema mismatch: Column '{$col}' not found in 'users' table.");
                return EXIT_ERROR;
            }
        }

        $requiredStateCols = ['user_id', 'state', 'created_at', 'updated_at'];
        foreach ($requiredStateCols as $col) {
            if (! in_array($col, $stateColumns, true)) {
                CLI::error("Database schema mismatch: Column '{$col}' not found in 'user_registration_states' table.");
                return EXIT_ERROR;
            }
        }

        // 4. Obtain demo user name (CLI option or interactive prompt)
        $name = $params['name'] ?? $params['--name'] ?? CLI::getOption('name');
        if (! $name) {
            $name = CLI::prompt('Enter demo partner full name', null, 'required|max_length[100]');
        }
        $name = trim((string) $name);
        if ($name === '' || strlen($name) > 100) {
            CLI::error('Name is required and must not exceed 100 characters.');
            return EXIT_ERROR;
        }

        // 5. Obtain demo user email (CLI option or interactive prompt)
        $email = $params['email'] ?? $params['--email'] ?? CLI::getOption('email');
        if (! $email) {
            $email = CLI::prompt('Enter demo partner email address', null, 'required|valid_email|max_length[100]');
        }
        $email = strtolower(trim((string) $email));
        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
            CLI::error('A valid email address is required (maximum 100 characters).');
            return EXIT_ERROR;
        }

        // 6. Check for duplicate email - REFUSE if user already exists
        $userModel = model(RegistrationUserModel::class);
        $existing = $userModel->byEmail($email);
        if ($existing) {
            CLI::error("REFUSED: An account with email '{$email}' already exists (User ID: {$existing['id']}).");
            CLI::write("To prevent accidental data loss or credential resets, this command will NEVER overwrite or reset an existing account.", 'yellow');
            CLI::write("To create a new demo account, run the command again with a distinct email (e.g. demo.partner@local.test).", 'yellow');
            return EXIT_ERROR;
        }

        // 7. Obtain demo user password (CLI option or interactive prompt)
        $password = $params['password'] ?? $params['--password'] ?? CLI::getOption('password');
        if (! $password) {
            $password = CLI::prompt('Enter demo partner password (min 8 characters)', null, 'required|min_length[8]');
        }
        $password = (string) $password;
        if (strlen($password) < 8) {
            CLI::error('Password must be at least 8 characters long.');
            return EXIT_ERROR;
        }

        // 8. Obtain optional phone number
        $phone = $params['phone'] ?? $params['--phone'] ?? CLI::getOption('phone');
        if (! $phone) {
            $phone = '+15551234567';
        }
        $phone = trim((string) $phone);
        if (strlen($phone) > 15) {
            $phone = substr($phone, 0, 15);
        }

        // 9. Hash password using the same mechanism as the registration flow
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        // 10. Execute atomic transaction to insert user and registration state
        $stateModel = model(RegistrationStateModel::class);
        $db->transStart();

        $now = date('Y-m-d H:i:s');
        $userId = (int) $userModel->insert([
            'name'         => $name,
            'email'        => $email,
            'phone'        => $phone,
            'password'     => $passwordHash,
            'otp'          => '',
            'is_verified'  => 1, // Email verified
            'status'       => 1, // Active status
            'created_at'   => $now,
            'otp_expiry'   => null,
            'otp_attempts' => 0,
        ], true);

        $stateModel->insert([
            'user_id'     => $userId,
            'state'       => 'APPROVED', // Valid approved state required by UserAuthService
            'reviewed_by' => null,
            'reviewed_at' => $now,
            'created_at'  => $now,
            'updated_at'  => $now,
        ]);

        $db->transComplete();

        if ($db->transStatus() === false) {
            CLI::error('Transaction failed: Unable to save demo partner account to database.');
            return EXIT_ERROR;
        }

        // 11. Verify inserted account matches credentials and authentication requirements
        $createdUser = $userModel->find($userId);
        $createdState = $stateModel->where('user_id', $userId)->first();

        if (! $createdUser || ! password_verify($password, $createdUser['password']) || ! $createdState || $createdState['state'] !== 'APPROVED') {
            CLI::error('Verification failed: Created account could not be validated.');
            return EXIT_ERROR;
        }

        CLI::newLine();
        CLI::write("SUCCESS: Demo partner account created successfully!", 'green');
        CLI::write("Partner Details:", 'cyan');
        CLI::write("  User ID:             {$createdUser['id']}");
        CLI::write("  Name:                {$createdUser['name']}");
        CLI::write("  Email:               {$createdUser['email']}");
        CLI::write("  Phone:               {$createdUser['phone']}");
        CLI::write("  Email Verified:      Yes (is_verified = 1)");
        CLI::write("  Account Status:      Active (status = 1)");
        CLI::write("  Registration State:  APPROVED");
        CLI::newLine();
        CLI::write("How to test login:", 'yellow');
        CLI::write("  1. If SMTP is offline, ensure LOCAL_OTP_BYPASS = true in .env", 'white');
        CLI::write("  2. Open: " . site_url('login'), 'white');
        CLI::write("  3. Log in with: {$createdUser['email']} and the password you entered.", 'white');
        CLI::newLine();
        CLI::write("Security Note: Remember to disable demo account creation when done by setting:", 'yellow');
        CLI::write("  LOCAL_DEMO_ACCOUNT = false in your .env file.", 'cyan');
        CLI::newLine();

        return EXIT_SUCCESS;
    }
}
