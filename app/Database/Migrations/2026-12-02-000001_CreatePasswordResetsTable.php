<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePasswordResetsTable extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('password_resets')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'user_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                ],
                'email' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                ],
                // Store only the SHA-256 hex digest of the raw 32-byte token (never plaintext)
                'token_hash' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 64,
                ],
                'expires_at' => [
                    'type' => 'DATETIME',
                ],
                'used_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
                'requested_ip' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 45,
                    'null'       => true,
                ],
                'created_at' => [
                    'type' => 'DATETIME',
                ],
            ]);

            $this->forge->addPrimaryKey('id');
            $this->forge->addUniqueKey('token_hash');
            $this->forge->addKey('email');
            $this->forge->addKey('user_id');
            $this->forge->addKey('expires_at');
            $this->forge->addForeignKey('user_id', 'users', 'id', '', 'CASCADE');
            $this->forge->createTable('password_resets', true);
        }

        // Track last password change time on users table to invalidate older sessions
        if ($this->db->tableExists('users') && ! $this->db->fieldExists('password_changed_at', 'users')) {
            $this->forge->addColumn('users', [
                'password_changed_at' => [
                    'type'  => 'DATETIME',
                    'null'  => true,
                    'after' => 'last_active',
                ],
            ]);
        }
    }

    public function down()
    {
        if ($this->db->tableExists('users') && $this->db->fieldExists('password_changed_at', 'users')) {
            $this->forge->dropColumn('users', 'password_changed_at');
        }

        if ($this->db->tableExists('password_resets')) {
            $this->forge->dropTable('password_resets', true);
        }
    }
}
