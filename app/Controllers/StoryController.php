<?php

namespace App\Controllers;

use App\Models\StoryModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class StoryController extends BaseController
{
    protected StoryModel $storyModel;

    public function __construct()
    {
        $this->storyModel = new StoryModel();
    }

    /**
     * Upload and publish a new story (expires in 24 hours).
     */
    public function create()
    {
        $userId = auth()->id();
        $caption = trim((string) $this->request->getPost('caption'));

        $photoFile = $this->request->getFile('photo');
        if (! $photoFile || ! $photoFile->isValid() || $photoFile->hasMoved()) {
            return redirect()->back()->with('error', 'Silakan pilih foto atau video untuk story Anda.');
        }

        $allowedImageMimes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
        $allowedVideoMimes = ['video/mp4', 'video/webm', 'video/quicktime', 'video/x-m4v', 'video/3gpp'];

        $mime = $photoFile->getMimeType();
        $ext = strtolower($photoFile->getClientExtension());
        $isVideo = str_starts_with($mime, 'video/') || in_array($ext, ['mp4', 'webm', 'mov', 'm4v', '3gp'], true);

        if ($isVideo) {
            if ($photoFile->getSizeByUnit('mb') > 50) {
                return redirect()->back()->with('error', 'Ukuran video story maksimal 50MB.');
            }
            $mediaType = 'video';
        } else {
            if (! in_array($mime, $allowedImageMimes, true) || $photoFile->getSizeByUnit('mb') > 10) {
                return redirect()->back()->with('error', 'Format file tidak valid. Unggah foto (JPG, PNG, WEBP maks 10MB) atau video (MP4, WEBM, MOV maks 50MB).');
            }
            $mediaType = 'image';
        }

        $photoName = $photoFile->getRandomName();
        $uploadDir = WRITEPATH . 'uploads/stories/';
        if (! is_dir($uploadDir)) {
            @mkdir($uploadDir, 0777, true);
        }

        $photoFile->move($uploadDir, $photoName);

        $this->storyModel->insert([
            'user_id'    => $userId,
            'photo'      => $photoName,
            'media_type' => $mediaType,
            'caption'    => mb_substr($caption, 0, 200),
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to('/feed')->with('message', 'Story Anda berhasil dibagikan (aktif selama 24 jam).');
    }

    /**
     * Delete story (author or moderator/superadmin only).
     */
    public function delete(int $id)
    {
        $userId = auth()->id();
        $story = $this->storyModel->find($id);

        if (! $story) {
            throw PageNotFoundException::forPageNotFound('Story tidak ditemukan.');
        }

        $isAuthor = ((int) $story['user_id'] === $userId);
        $isStaff  = auth()->user()->inGroup('moderator', 'superadmin');

        if (! $isAuthor && ! $isStaff) {
            return redirect()->back()->with('error', 'Anda tidak memiliki hak untuk menghapus story ini.');
        }

        if (! empty($story['photo'])) {
            $path = WRITEPATH . 'uploads/stories/' . basename($story['photo']);
            if (is_file($path)) {
                @unlink($path);
            }
        }

        $this->storyModel->delete($id);

        return redirect()->back()->with('message', 'Story telah dihapus.');
    }

    /**
     * View single story JSON data (used by modal viewer).
     */
    public function show(int $id)
    {
        $story = $this->storyModel->getStoryDetail($id);
        if (! $story) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Story tidak ditemukan atau sudah kedaluwarsa.']);
        }

        return $this->response->setJSON([
            'id'           => $story['id'],
            'user_id'      => $story['user_id'],
            'username'     => $story['username'],
            'display_name' => $story['display_name'] ?: $story['username'],
            'avatar_url'   => $story['avatar'] ? (str_starts_with($story['avatar'], 'http') ? $story['avatar'] : base_url('uploads/avatars/' . $story['avatar'])) : null,
            'photo_url'    => base_url('stories/photo/' . $story['photo']),
            'media_type'   => $story['media_type'] ?? 'image',
            'caption'      => esc($story['caption']),
            'views_count'  => (int) ($story['views_count'] ?? 0),
            'created_at'   => $story['created_at'],
        ]);
    }

    /**
     * Record a view on a story (increments views_count).
     */
    public function recordView(int $id)
    {
        $viewerId = auth()->id();
        $story = $this->storyModel->find($id);
        if ($story && $viewerId && (int)$story['user_id'] !== (int)$viewerId) {
            $db = \Config\Database::connect();
            $alreadyViewed = $db->table('story_views')
                ->where('story_id', $id)
                ->where('user_id', $viewerId)
                ->countAllResults();

            if ($alreadyViewed === 0) {
                try {
                    $db->table('story_views')->insert([
                        'story_id'   => $id,
                        'user_id'    => $viewerId,
                        'created_at' => date('Y-m-d H:i:s'),
                    ]);

                    $this->storyModel->builder()
                        ->where('id', $id)
                        ->increment('views_count', 1);
                } catch (\Throwable $e) {
                    // Ignore duplicate unique-key race from concurrent view pings
                }
            }
        }

        $updated = $this->storyModel->find($id);

        return $this->response->setJSON([
            'success'     => true,
            'views_count' => (int) ($updated['views_count'] ?? 0),
        ]);
    }

    /**
     * Get list of users who viewed this story.
     * Only available to story author or moderator/superadmin.
     */
    public function viewers(int $id)
    {
        if (! auth()->loggedIn()) {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'Unauthenticated']);
        }

        $story = $this->storyModel->find($id);
        if (! $story) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Story tidak ditemukan.']);
        }

        $currentUserId = auth()->id();
        $isAuthor = (int)$story['user_id'] === (int)$currentUserId;
        $isStaff  = auth()->user()->inGroup('moderator', 'superadmin');

        if (! $isAuthor && ! $isStaff) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Akses ditolak.']);
        }

        $db = \Config\Database::connect();
        $rows = $db->table('story_views')
            ->select('story_views.created_at, users.id as user_id, users.username, profiles.display_name, profiles.avatar')
            ->join('users', 'users.id = story_views.user_id')
            ->join('profiles', 'profiles.user_id = users.id', 'left')
            ->where('story_views.story_id', $id)
            ->orderBy('story_views.created_at', 'DESC')
            ->get()
            ->getResultArray();

        $viewers = array_map(function ($row) {
            $uid = (int) $row['user_id'];
            $displayName = ! empty($row['display_name']) ? $row['display_name'] : $row['username'];
            $timeAgo = $this->formatTimeAgo($row['created_at']);
            return [
                'user_id'      => $uid,
                'username'     => $row['username'],
                'display_name' => $displayName,
                'avatar'       => $row['avatar'] ?? null,
                'avatar_url'   => avatar_url($row['avatar'] ?? null),
                'profile_url'  => profile_url($row['username'], $uid),
                'time_ago'     => $timeAgo,
            ];
        }, $rows);

        return $this->response->setJSON([
            'success'     => true,
            'story_id'    => $id,
            'views_count' => count($viewers),
            'viewers'     => $viewers,
        ]);
    }

    private function formatTimeAgo(string $datetime): string
    {
        $time = strtotime($datetime);
        $diff = time() - $time;
        if ($diff < 60) return 'Baru saja';
        if ($diff < 3600) return floor($diff / 60) . ' mnt lalu';
        if ($diff < 86400) return floor($diff / 3600) . ' jam lalu';
        return floor($diff / 86400) . ' hr lalu';
    }

    /**
     * Secure photo/video serving from writable/uploads/stories/.
     */
    public function photo(string $filename)
    {
        $safeFile = basename($filename);
        $filePath = WRITEPATH . 'uploads/stories/' . $safeFile;

        if (! is_file($filePath)) {
            $destFile = FCPATH . 'img/destinations/' . $safeFile;
            if (is_file($destFile)) {
                $filePath = $destFile;
            } else {
                $unprefixed = preg_replace('/^story_/', '', $safeFile);
                $map = [
                    'bali.jpg'      => 'bali.jpg',
                    'jogja.jpg'     => 'yogyakarta.jpg',
                    'bajo.jpg'      => 'labuan-bajo.jpg',
                    'bandung.jpg'   => 'bandung.jpg',
                    'malang.jpg'    => 'malang.jpg',
                    'lombok.jpg'    => 'lombok.jpg',
                    'toba.jpg'      => 'danau-toba.jpg',
                    'rajaampat.jpg' => 'raja-ampat.jpg',
                ];
                $mapped = $map[$unprefixed] ?? $unprefixed;
                if (is_file(FCPATH . 'img/destinations/' . $mapped)) {
                    $filePath = FCPATH . 'img/destinations/' . $mapped;
                } else {
                    // Graceful fallback to destination photos so story is NEVER black or 404
                    $destFiles = ['yogyakarta.jpg', 'bali.jpg', 'labuan-bajo.jpg', 'bandung.jpg', 'malang.jpg', 'lombok.jpg', 'danau-toba.jpg', 'raja-ampat.jpg'];
                    $idx = abs(crc32($safeFile)) % count($destFiles);
                    $fallback = FCPATH . 'img/destinations/' . $destFiles[$idx];
                    if (is_file($fallback)) {
                        $filePath = $fallback;
                    } else {
                        throw PageNotFoundException::forPageNotFound('Media story tidak ditemukan.');
                    }
                }
            }
        }

        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        if ($ext === 'mp4') {
            $mime = 'video/mp4';
        } elseif ($ext === 'webm') {
            $mime = 'video/webm';
        } elseif ($ext === 'mov') {
            $mime = 'video/quicktime';
        } else {
            $mime = mime_content_type($filePath);
        }

        $size = filesize($filePath);
        return $this->response
            ->setHeader('Content-Type', $mime)
            ->setHeader('Content-Length', (string) $size)
            ->setHeader('Accept-Ranges', 'bytes')
            ->setBody(file_get_contents($filePath));
    }
}
