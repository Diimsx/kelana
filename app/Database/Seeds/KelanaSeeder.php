<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;
use CodeIgniter\Shield\Entities\User;

class KelanaSeeder extends Seeder
{
    public function run()
    {
        $usersModel = model('CodeIgniter\Shield\Models\UserModel');
        $db = \Config\Database::connect();

        // 1. Settings default
        $settingsTable = $db->table('settings');
        $defaults = [
            ['class' => 'Kelana', 'key' => 'llm_mode', 'value' => 'gemini', 'type' => 'string', 'context' => null, 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')],
            ['class' => 'Kelana', 'key' => 'daily_quota', 'value' => '5', 'type' => 'integer', 'context' => null, 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')],
        ];

        foreach ($defaults as $row) {
            $existing = $settingsTable->where('class', $row['class'])->where('key', $row['key'])->get()->getRow();
            if (! $existing) {
                $settingsTable->insert($row);
            }
        }

        // 2. Seed Users
        $accounts = [
            [
                'username'     => 'superadmin',
                'email'        => 'superadmin@kelana.test',
                'password'     => 'SuperAdmin123!',
                'group'        => 'superadmin',
                'display_name' => 'Super Admin Kelana',
                'bio'          => 'Administrator Sistem KELANA.',
            ],
            [
                'username'     => 'moderator',
                'email'        => 'moderator@kelana.test',
                'password'     => 'Moderator123!',
                'group'        => 'moderator',
                'display_name' => 'Moderator Kelana',
                'bio'          => 'Tim Moderasi Komunitas KELANA.',
            ],
            [
                'username'     => 'dimas',
                'email'        => 'dimas@kelana.test',
                'password'     => 'User12345!',
                'group'        => 'user',
                'display_name' => 'Dimas Abimoza',
                'bio'          => 'Solo traveler & mahasiswa pengembang KELANA.',
            ],
            [
                'username'     => 'traveler_nisa',
                'email'        => 'nisa@kelana.test',
                'password'     => 'User12345!',
                'group'        => 'user',
                'display_name' => 'Annisa Rahma',
                'bio'          => 'Pencinta kuliner & hidden gems nusantara.',
            ],
        ];

        foreach ($accounts as $acc) {
            $existingUser = $usersModel->findByCredentials(['email' => $acc['email']]);
            if (! $existingUser) {
                $user = new User([
                    'username' => $acc['username'],
                    'email'    => $acc['email'],
                    'password' => $acc['password'],
                ]);
                $usersModel->save($user);
                $user = $usersModel->findById($usersModel->getInsertID());
                $user->activate();
                $user->addGroup($acc['group']);

                // Create profile
                $db->table('profiles')->insert([
                    'user_id'              => $user->id,
                    'display_name'         => $acc['display_name'],
                    'bio'                  => $acc['bio'],
                    'avatar'               => null,
                    'is_private'           => 0,
                    'must_change_password' => 0,
                    'created_at'           => date('Y-m-d H:i:s'),
                    'updated_at'           => date('Y-m-d H:i:s'),
                ]);
            } else {
                // Ensure demo account is activated and has the exact demo password
                $existingUser->password = $acc['password'];
                $usersModel->save($existingUser);
                $existingUser->activate();
                if (! $existingUser->inGroup($acc['group'])) {
                    $existingUser->addGroup($acc['group']);
                }

                // Ensure profile exists
                $existingProfile = $db->table('profiles')->where('user_id', $existingUser->id)->get()->getRow();
                if (! $existingProfile) {
                    $db->table('profiles')->insert([
                        'user_id'              => $existingUser->id,
                        'display_name'         => $acc['display_name'],
                        'bio'                  => $acc['bio'],
                        'avatar'               => null,
                        'is_private'           => 0,
                        'must_change_password' => 0,
                        'created_at'           => date('Y-m-d H:i:s'),
                        'updated_at'           => date('Y-m-d H:i:s'),
                    ]);
                }
            }
        }
    }
}
