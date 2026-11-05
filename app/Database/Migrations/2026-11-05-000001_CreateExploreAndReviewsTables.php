<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateExploreAndReviewsTables extends Migration
{
    public function up()
    {
        // 1. DESTINATIONS
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'slug' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
            ],
            'name' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
            ],
            'region' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
            ],
            'category' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'default'    => 'Alam',
            ],
            'object' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null'       => true,
            ],
            'photo' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
            ],
            'tagline' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'description' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'best_season' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'default'    => 'Mei - Oktober',
            ],
            'avg_cost_per_day' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
                'default'  => 350000,
            ],
            'avg_rating' => [
                'type'       => 'DECIMAL',
                'constraint' => '3,2',
                'default'    => '4.80',
            ],
            'review_count' => [
                'type'     => 'INT',
                'unsigned' => true,
                'default'  => 0,
            ],
            'highlights' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'travel_tips' => [
                'type' => 'TEXT',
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
        $this->forge->addUniqueKey('slug');
        $this->forge->addKey('region');
        $this->forge->addKey('category');
        $this->forge->createTable('destinations', true);

        // 2. REVIEWS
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
            'destination_slug' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
            ],
            'trip_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'rating' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'unsigned'   => true,
            ],
            'title' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null'       => true,
            ],
            'body' => [
                'type' => 'TEXT',
            ],
            'visit_date' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'null'       => true,
            ],
            'helpful_count' => [
                'type'     => 'INT',
                'unsigned' => true,
                'default'  => 0,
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
        $this->forge->addKey('destination_slug');
        $this->forge->addKey('user_id');
        $this->forge->createTable('reviews', true);

        // 3. REVIEW_VOTES
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'review_id' => [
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
        $this->forge->addUniqueKey(['review_id', 'user_id']);
        $this->forge->createTable('review_votes', true);
    }

    public function down()
    {
        $this->forge->dropTable('review_votes', true);
        $this->forge->dropTable('reviews', true);
        $this->forge->dropTable('destinations', true);
    }
}
