<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;
use RuntimeException;

class PortalAdminSeeder extends Seeder
{
    public function run(): void
    {
        $adminModel = model(\App\Models\PortalAdminModel::class);

        $adminEmail = env('INITIAL_ADMIN_USERNAME') ?: 'admin@atlantasys.com';
        $envPassword = env('INITIAL_ADMIN_PASSWORD');

        $isProduction = (defined('ENVIRONMENT') && ENVIRONMENT === 'production');

        if ($isProduction) {
            if (! $envPassword || strlen((string) $envPassword) < 12) {
                throw new RuntimeException(
                    'INITIAL_ADMIN_PASSWORD environment variable must be set with at least 12 characters when seeding portal admins in production.'
                );
            }
            $initialPassword = (string) $envPassword;
        } else {
            // In development and testing environments, use environment variable if set,
            // or provide a standard local development password fallback to avoid breaking local workflows.
            $initialPassword = $envPassword ?: 'AdminPass@12345';
        }

        // Check if default portal admin already exists
        if ($adminModel->where('username', $adminEmail)->first() === null) {
            $adminModel->insert([
                'username'      => strtolower(trim($adminEmail)),
                'password_hash' => password_hash($initialPassword, PASSWORD_DEFAULT),
                'role'          => 'super_admin',
                'is_active'     => 1,
                'created_at'    => date('Y-m-d H:i:s'),
                'updated_at'    => date('Y-m-d H:i:s'),
            ]);
        }
    }
}
