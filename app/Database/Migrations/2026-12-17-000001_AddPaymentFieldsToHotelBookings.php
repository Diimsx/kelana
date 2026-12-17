<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddPaymentFieldsToHotelBookings extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('hotel_bookings')) {
            return;
        }

        $fields = [];
        if (! $this->db->fieldExists('payment_method', 'hotel_bookings')) {
            $fields['payment_method'] = [
                'type'       => 'VARCHAR',
                'constraint' => 60,
                'null'       => true,
                'after'      => 'is_over_budget',
            ];
        }
        if (! $this->db->fieldExists('guest_name', 'hotel_bookings')) {
            $fields['guest_name'] = [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null'       => true,
                'after'      => 'payment_method',
            ];
        }
        if (! $this->db->fieldExists('guest_email', 'hotel_bookings')) {
            $fields['guest_email'] = [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null'       => true,
                'after'      => 'guest_name',
            ];
        }
        if (! $this->db->fieldExists('paid_at', 'hotel_bookings')) {
            $fields['paid_at'] = [
                'type'  => 'DATETIME',
                'null'  => true,
                'after' => 'guest_email',
            ];
        }

        if (! empty($fields)) {
            $this->forge->addColumn('hotel_bookings', $fields);
        }
    }

    public function down()
    {
        if (! $this->db->tableExists('hotel_bookings')) {
            return;
        }

        foreach (['paid_at', 'guest_email', 'guest_name', 'payment_method'] as $col) {
            if ($this->db->fieldExists($col, 'hotel_bookings')) {
                $this->forge->dropColumn('hotel_bookings', $col);
            }
        }
    }
}
