<?php

namespace App\Commands;

use App\Models\StoryModel;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class StoriesClean extends BaseCommand
{
    protected $group       = 'Kelana';
    protected $name        = 'stories:clean';
    protected $description = 'Bersihkan story yang sudah kedaluwarsa (> 24 jam) beserta file gambarnya.';

    public function run(array $params)
    {
        CLI::write("=== PEMBERSIHAN STORY KEDALUWARSA ===", 'yellow');

        $storyModel = new StoryModel();
        $expiredStories = $storyModel->getExpiredStories();
        $count = count($expiredStories);

        if ($count === 0) {
            CLI::write("Tidak ada story kedaluwarsa. Sistem bersih.", 'green');
            return;
        }

        CLI::write("Ditemukan {$count} story kedaluwarsa (> 24 jam). Menghapus...", 'cyan');

        $deletedFiles = 0;
        $deletedRecords = 0;

        foreach ($expiredStories as $story) {
            if (! empty($story['photo'])) {
                $filePath = WRITEPATH . 'uploads/stories/' . basename($story['photo']);
                if (is_file($filePath)) {
                    if (@unlink($filePath)) {
                        $deletedFiles++;
                    }
                }
            }

            if ($storyModel->delete($story['id'])) {
                $deletedRecords++;
            }
        }

        CLI::write("Selesai! {$deletedRecords} record story dan {$deletedFiles} file gambar berhasil dibersihkan.", 'green');
    }
}
