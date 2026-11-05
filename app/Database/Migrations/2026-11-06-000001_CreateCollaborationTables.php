<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateCollaborationTables extends Migration
{
    public function up()
    {
        // Guard: skip if table already exists
        if ($this->db->tableExists('trip_collaborators')) {
            return;
        }

        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'trip_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'user_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'invited_by' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'role' => [
                'type'       => 'ENUM',
                'constraint' => ['viewer', 'editor'],
                'default'    => 'viewer',
            ],
            'status' => [
                'type'       => 'ENUM',
                'constraint' => ['pending', 'accepted', 'rejected'],
                'default'    => 'pending',
            ],
            'invited_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'accepted_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['trip_id', 'user_id']);
        $this->forge->addKey('user_id');
        $this->forge->addKey('status');
        $this->forge->createTable('trip_collaborators', true);
    }

    public function down()
    {
        $this->forge->dropTable('trip_collaborators', true);
    }
}
