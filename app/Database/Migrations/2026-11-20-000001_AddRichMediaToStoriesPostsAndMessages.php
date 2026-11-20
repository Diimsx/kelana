<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddRichMediaToStoriesPostsAndMessages extends Migration
{
    public function up()
    {
        // 1. STORIES: add media_type column
        if ($this->db->tableExists('stories') && ! $this->db->fieldExists('media_type', 'stories')) {
            $this->forge->addColumn('stories', [
                'media_type' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 10,
                    'default'    => 'image',
                    'after'      => 'photo',
                ],
            ]);
        }

        // 2. POST_MEDIA: create table for carousel & videos
        if (! $this->db->tableExists('post_media')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'post_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                ],
                'media_type' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 10,
                    'default'    => 'image', // image, video
                ],
                'media_path' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                ],
                'sort_order' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'default'    => 0,
                ],
                'created_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('post_id');
            $this->forge->addKey('sort_order');
            $this->forge->createTable('post_media', true);

            // Backfill existing posts that have 'photo' into post_media
            $postsWithPhoto = $this->db->table('posts')->where('photo IS NOT NULL')->where('photo !=', '')->get()->getResultArray();
            foreach ($postsWithPhoto as $p) {
                $ext = strtolower(pathinfo($p['photo'], PATHINFO_EXTENSION));
                $type = in_array($ext, ['mp4', 'webm', 'mov', 'm4v'], true) ? 'video' : 'image';
                $this->db->table('post_media')->insert([
                    'post_id'    => $p['id'],
                    'media_type' => $type,
                    'media_path' => $p['photo'],
                    'sort_order' => 0,
                    'created_at' => $p['created_at'] ?? date('Y-m-d H:i:s'),
                ]);
            }
        }

        // 3. MESSAGES: add attachment columns & allow null body
        if ($this->db->tableExists('messages')) {
            $newCols = [];
            if (! $this->db->fieldExists('attachment_type', 'messages')) {
                $newCols['attachment_type'] = [
                    'type'       => 'VARCHAR',
                    'constraint' => 20,
                    'null'       => true,
                    'after'      => 'body',
                ];
            }
            if (! $this->db->fieldExists('attachment_path', 'messages')) {
                $newCols['attachment_path'] = [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                    'after'      => 'attachment_type',
                ];
            }
            if (! $this->db->fieldExists('attachment_name', 'messages')) {
                $newCols['attachment_name'] = [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                    'after'      => 'attachment_path',
                ];
            }
            if (! $this->db->fieldExists('attachment_size', 'messages')) {
                $newCols['attachment_size'] = [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                    'after'      => 'attachment_name',
                ];
            }
            if (! empty($newCols)) {
                $this->forge->addColumn('messages', $newCols);
            }

            // Allow body to be nullable (for sending attachments without text caption)
            $this->forge->modifyColumn('messages', [
                'body' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
            ]);
        }
    }

    public function down()
    {
        if ($this->db->tableExists('post_media')) {
            $this->forge->dropTable('post_media', true);
        }
        if ($this->db->tableExists('stories') && $this->db->fieldExists('media_type', 'stories')) {
            $this->forge->dropColumn('stories', 'media_type');
        }
        if ($this->db->tableExists('messages')) {
            $colsToDrop = [];
            foreach (['attachment_type', 'attachment_path', 'attachment_name', 'attachment_size'] as $c) {
                if ($this->db->fieldExists($c, 'messages')) {
                    $colsToDrop[] = $c;
                }
            }
            if (! empty($colsToDrop)) {
                $this->forge->dropColumn('messages', $colsToDrop);
            }
        }
    }
}
