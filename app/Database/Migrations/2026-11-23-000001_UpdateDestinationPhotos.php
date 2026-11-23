<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class UpdateDestinationPhotos extends Migration
{
    public function up()
    {
        $updates = [
            'bali'         => '/img/destinations/bali.jpg',
            'yogyakarta'   => '/img/destinations/yogyakarta.jpg',
            'labuan-bajo'  => '/img/destinations/labuan-bajo.jpg',
            'raja-ampat'   => '/img/destinations/raja-ampat.jpg',
            'malang-bromo' => '/img/destinations/malang.jpg',
            'bandung'      => '/img/destinations/bandung.jpg',
            'lombok'       => '/img/destinations/lombok.jpg',
            'danau-toba'   => '/img/destinations/danau-toba.jpg',
            'banda-neira'  => '/img/destinations/banda-neira.jpg',
            'tana-toraja'  => '/img/destinations/tana-toraja.jpg',
            'belitung'     => '/img/destinations/belitung.jpg',
            'derawan'      => '/img/destinations/derawan.jpg',
        ];

        foreach ($updates as $slug => $photo) {
            $this->db->table('destinations')->where('slug', $slug)->update(['photo' => $photo]);
        }
    }

    public function down()
    {
        // No down operation needed
    }
}
