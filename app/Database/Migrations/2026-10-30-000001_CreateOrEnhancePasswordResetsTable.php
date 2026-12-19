<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateOrEnhancePasswordResetsTable extends Migration
{
    public function up(): void
    {
        $db = $this->db;

        if (! $db->tableExists('password_resets')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'email' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                ],
                'token' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                ],
                'created_at' => [
                    'type' => 'DATETIME',
                ],
                'expires_at' => [
                    'type' => 'DATETIME',
                ],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('email');
            $this->forge->addKey('token');
            $this->forge->createTable('password_resets', true, [
                'ENGINE'  => 'InnoDB',
                'CHARSET' => 'utf8mb4',
                'COLLATE' => 'utf8mb4_unicode_ci',
            ]);
        } else {
            if (! $db->fieldExists('expires_at', 'password_resets')) {
                $this->forge->addColumn('password_resets', [
                    'expires_at' => [
                        'type'  => 'DATETIME',
                        'null'  => true,
                        'after' => 'created_at',
                    ],
                ]);
            }

            // Check if index on token exists
            $indexQuery = $db->query("SHOW INDEX FROM `password_resets` WHERE `Column_name` = 'token'");
            if (empty($indexQuery->getResultArray())) {
                $db->query("ALTER TABLE `password_resets` ADD INDEX `idx_password_resets_token` (`token`)");
            }

            $emailIndexQuery = $db->query("SHOW INDEX FROM `password_resets` WHERE `Column_name` = 'email'");
            if (empty($emailIndexQuery->getResultArray())) {
                $db->query("ALTER TABLE `password_resets` ADD INDEX `idx_password_resets_email` (`email`)");
            }
        }
    }

    public function down(): void
    {
        if ($this->db->tableExists('password_resets')) {
            $this->forge->dropTable('password_resets', true);
        }
    }
}

