<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddViewsCountToStories extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('stories') && ! $this->db->fieldExists('views_count', 'stories')) {
            $this->forge->addColumn('stories', [
                'views_count' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'default'    => 0,
                    'after'      => 'caption',
                ],
            ]);
        }
    }

    public function down()
    {
        if ($this->db->tableExists('stories') && $this->db->fieldExists('views_count', 'stories')) {
            $this->forge->dropColumn('stories', 'views_count');
        }
    }
}
