<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePlannerEnhancementsTables extends Migration
{
    public function up()
    {
        // 1. ALTER TRIPS TABLE - INDIVIDUAL COLUMN CHECKS
        if (! $this->db->fieldExists('is_public', 'trips')) {
            $this->forge->addColumn('trips', [
                'is_public' => [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'default'    => 0,
                    'after'      => 'status',
                ],
            ]);
        }
        if (! $this->db->fieldExists('share_token', 'trips')) {
            $this->forge->addColumn('trips', [
                'share_token' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 64,
                    'null'       => true,
                    'after'      => 'is_public',
                ],
            ]);
        }
        if (! $this->db->fieldExists('forked_from_id', 'trips')) {
            $this->forge->addColumn('trips', [
                'forked_from_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                    'after'      => 'share_token',
                ],
            ]);
        }
        if (! $this->db->fieldExists('fork_count', 'trips')) {
            $this->forge->addColumn('trips', [
                'fork_count' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'default'    => 0,
                    'after'      => 'forked_from_id',
                ],
            ]);
        }

        // 2. ALTER ITINERARY_ITEMS TABLE - INDIVIDUAL COLUMN CHECKS
        if (! $this->db->fieldExists('sort_order', 'itinerary_items')) {
            $this->forge->addColumn('itinerary_items', [
                'sort_order' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'default'    => 0,
                    'after'      => 'notes',
                ],
            ]);
        }
        if (! $this->db->fieldExists('is_manual', 'itinerary_items')) {
            $this->forge->addColumn('itinerary_items', [
                'is_manual' => [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'default'    => 0,
                    'after'      => 'sort_order',
                ],
            ]);
        }

        // 3. CREATE BOOKMARKS TABLE
        if (! $this->db->tableExists('bookmarks')) {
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
                'place_name' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 200,
                ],
                'place_location' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                ],
                'category' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 50,
                    'default'    => 'Wisata',
                ],
                'notes' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
                'destination_slug' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 100,
                    'null'       => true,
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
            $this->forge->addKey('user_id');
            $this->forge->addKey('destination_slug');
            $this->forge->createTable('bookmarks', true);
        }
    }

    public function down()
    {
        $this->forge->dropTable('bookmarks', true);

        if ($this->db->fieldExists('sort_order', 'itinerary_items')) {
            $this->forge->dropColumn('itinerary_items', ['sort_order']);
        }
        if ($this->db->fieldExists('is_manual', 'itinerary_items')) {
            $this->forge->dropColumn('itinerary_items', ['is_manual']);
        }

        if ($this->db->fieldExists('is_public', 'trips')) {
            $this->forge->dropColumn('trips', ['is_public', 'share_token', 'forked_from_id', 'fork_count']);
        }
    }
}
