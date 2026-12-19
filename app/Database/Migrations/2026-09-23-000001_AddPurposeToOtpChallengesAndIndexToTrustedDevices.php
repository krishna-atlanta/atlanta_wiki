<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddPurposeToOtpChallengesAndIndexToTrustedDevices extends Migration
{
    public function up(): void
    {
        // 1. Add purpose column to email_otp_challenges to separate EMAIL_VERIFICATION and LOGIN
        if (! $this->db->fieldExists('purpose', 'email_otp_challenges')) {
            $this->forge->addColumn('email_otp_challenges', [
                'purpose' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 30,
                    'default'    => 'EMAIL_VERIFICATION',
                    'after'      => 'user_id',
                ],
            ]);

            $this->db->query('ALTER TABLE email_otp_challenges ADD INDEX idx_user_purpose_active (user_id, purpose, invalidated_at)');
        }

        // 2. Add user_id and index on device_token to trusted_devices
        if (! $this->db->fieldExists('user_id', 'trusted_devices')) {
            $this->forge->addColumn('trusted_devices', [
                'user_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                    'after'      => 'id',
                ],
            ]);

            $this->db->query('ALTER TABLE trusted_devices ADD INDEX idx_device_token (device_token)');
            $this->db->query('ALTER TABLE trusted_devices ADD INDEX idx_user_id (user_id)');
        }
    }

    public function down(): void
    {
        if ($this->db->fieldExists('purpose', 'email_otp_challenges')) {
            $indexes = $this->db->query("SHOW INDEX FROM `email_otp_challenges` WHERE `Key_name` = 'idx_user_purpose_active'")->getResultArray();
            if (! empty($indexes)) {
                $this->db->query('ALTER TABLE email_otp_challenges DROP INDEX idx_user_purpose_active');
            }
            $this->forge->dropColumn('email_otp_challenges', 'purpose');
        }

        if ($this->db->fieldExists('user_id', 'trusted_devices')) {
            $indexes = $this->db->query("SHOW INDEX FROM `trusted_devices` WHERE `Key_name` IN ('idx_device_token', 'idx_user_id')")->getResultArray();
            $existingKeys = array_column($indexes, 'Key_name');
            if (in_array('idx_device_token', $existingKeys, true)) {
                $this->db->query('ALTER TABLE trusted_devices DROP INDEX idx_device_token');
            }
            if (in_array('idx_user_id', $existingKeys, true)) {
                $this->db->query('ALTER TABLE trusted_devices DROP INDEX idx_user_id');
            }
            $this->forge->dropColumn('trusted_devices', 'user_id');
        }
    }
}
