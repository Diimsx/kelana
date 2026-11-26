<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateStoryViewsTable extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('story_views')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'story_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                ],
                'user_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                ],
                'created_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('story_id');
            $this->forge->addKey('user_id');
            $this->forge->addUniqueKey(['story_id', 'user_id']);
            $this->forge->createTable('story_views', true);
        }
    }

    public function down()
    {
        if ($this->db->tableExists('story_views')) {
            $this->forge->dropTable('story_views', true);
        }
    }
}
