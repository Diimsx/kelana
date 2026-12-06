<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateHotelBookingsTable extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('hotel_bookings')) {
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
                'version_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                ],
                'user_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                ],
                'booking_reference' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 32,
                ],
                'hotel_name' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                ],
                'location' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                ],
                'room_type' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 150,
                    'null'       => true,
                ],
                'checkin_date' => [
                    'type' => 'DATE',
                ],
                'checkout_date' => [
                    'type' => 'DATE',
                ],
                'nights' => [
                    'type'       => 'INT',
                    'constraint' => 4,
                    'default'    => 1,
                ],
                'price_per_night' => [
                    'type'       => 'BIGINT',
                    'constraint' => 15,
                    'default'    => 0,
                ],
                'total_price' => [
                    'type'       => 'BIGINT',
                    'constraint' => 15,
                    'default'    => 0,
                ],
                'status' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 24,
                    'default'    => 'confirmed',
                ],
                'is_over_budget' => [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'default'    => 0,
                ],
                'external_url' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
                'notes' => [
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

            $this->forge->addPrimaryKey('id');
            $this->forge->addUniqueKey('booking_reference');
            $this->forge->addKey('trip_id');
            $this->forge->addKey('user_id');
            $this->forge->addKey('status');
            $this->forge->addForeignKey('trip_id', 'trips', 'id', '', 'CASCADE');
            $this->forge->addForeignKey('user_id', 'users', 'id', '', 'CASCADE');
            $this->forge->createTable('hotel_bookings', true);
        }
    }

    public function down()
    {
        if ($this->db->tableExists('hotel_bookings')) {
            $this->forge->dropTable('hotel_bookings', true);
        }
    }
}
