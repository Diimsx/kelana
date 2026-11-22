<?php

namespace App\Controllers;

use App\Models\CommentModel;
use App\Models\ItineraryItemModel;
use App\Models\LikeModel;
use App\Models\NotificationModel;
use App\Models\PackingItemModel;
use App\Models\PostModel;
use App\Models\SpendingItemModel;
use App\Models\TripModel;
use App\Models\TripVersionModel;
use App\Models\WorstCaseModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use Exception;

class PostController extends BaseController
{
    protected PostModel $postModel;
    protected CommentModel $commentModel;
    protected LikeModel $likeModel;

    public function __construct()
    {
        $this->postModel    = new PostModel();
        $this->commentModel = new CommentModel();
        $this->likeModel    = new LikeModel();
    }

    /**
     * Create post (either standalone or trip snapshot).
     */
    public function create()
    {
        $userId = auth()->id();
        $tripId = $this->request->getPost('trip_id');
        $caption = trim((string) $this->request->getPost('caption'));
        $hideBudget = (int) $this->request->getPost('hide_budget');
        $hideDates  = (int) $this->request->getPost('hide_dates');

        $tripSnapshot = null;
        $photoName = null;

        // 1. If sharing a trip
        if (! empty($tripId)) {
            $tripModel = new TripModel();
            $versionModel = new TripVersionModel();
            $itineraryModel = new ItineraryItemModel();
            $worstCaseModel = new WorstCaseModel();
            $packingModel = new PackingItemModel();
            $spendingModel = new SpendingItemModel();

            $trip = $tripModel->findForUser((int) $tripId, $userId);
            if (! $trip) {
                return redirect()->back()->with('error', 'Trip tidak ditemukan.');
            }

            $versionId = $this->request->getPost('version_id');
            $version = $versionId ? $versionModel->find((int) $versionId) : $versionModel->getLatestVersion($trip['id']);

            if ($version) {
                $snapshotData = [
                    'trip'        => $trip,
                    'version'     => $version,
                    'itinerary'   => $itineraryModel->getByVersion($version['id']),
                    'worst_cases' => $worstCaseModel->getByVersion($version['id']),
                    'packing'     => $packingModel->getByVersion($version['id']),
                    'spending'    => $spendingModel->getByVersion($version['id']),
                ];
                $tripSnapshot = json_encode($snapshotData);
            }
        }

        // 2. If uploading media (carousel photos / video)
        $uploadedMedia = [];

        // CI4 getFileMultiple() reliably returns flat array of UploadedFile for name="media[]"
        $mediaFiles = [];
        try {
            $files = $this->request->getFileMultiple('media');
            if (is_array($files)) {
                $mediaFiles = $files;
            }
        } catch (\Throwable $e) {}

        // Fallback: inspect getFiles() if getFileMultiple was empty
        if (empty($mediaFiles)) {
            try {
                $allFiles = $this->request->getFiles();
                if (isset($allFiles['media'])) {
                    $mediaFiles = is_array($allFiles['media']) ? $allFiles['media'] : [$allFiles['media']];
                } elseif (isset($allFiles['photo'])) {
                    $mediaFiles = is_array($allFiles['photo']) ? $allFiles['photo'] : [$allFiles['photo']];
                }
            } catch (\Throwable $e) {}
        }

        $allowedImageMimes = [
            'image/jpeg', 'image/jpg', 'image/png', 'image/webp', 'image/gif',
            'image/pjpeg', 'image/x-png', 'image/avif', 'image/heic', 'image/heif',
        ];
        $allowedVideoMimes = [
            'video/mp4', 'video/webm', 'video/quicktime', 'video/x-m4v', 'video/mpeg',
        ];
        $allowedImageExts = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'avif', 'heic', 'heif'];
        $allowedVideoExts = ['mp4', 'webm', 'mov', 'm4v'];

        $uploadPath = WRITEPATH . 'uploads/posts/';
        if (! is_dir($uploadPath)) {
            @mkdir($uploadPath, 0777, true);
        }

        $sortOrder = 0;
        foreach ($mediaFiles as $file) {
            if (! $file) {
                continue;
            }

            // Skip empty file input slot
            if ($file->getError() === UPLOAD_ERR_NO_FILE) {
                continue;
            }

            // Check upload validity
            if (! $file->isValid()) {
                $err = $file->getError();
                if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) {
                    return redirect()->back()->with('error', 'Ukuran foto/video melebihi batas maksimal server.');
                }
                return redirect()->back()->with('error', 'Gagal mengunggah file: ' . ($file->getErrorString() ?: 'Error ' . $err));
            }

            if ($file->hasMoved()) {
                continue;
            }

            if ($sortOrder >= 10) {
                break; // Limit carousel to max 10 items
            }

            $mime = $file->getMimeType();
            $ext  = strtolower($file->getClientExtension());
            $isVideo = str_starts_with($mime, 'video/') || in_array($ext, $allowedVideoExts, true);

            if ($isVideo) {
                if ($file->getSizeByUnit('mb') > 50) {
                    return redirect()->back()->with('error', 'Ukuran video maksimal 50MB.');
                }
                $type = 'video';
            } else {
                $isImage = in_array($mime, $allowedImageMimes, true) || in_array($ext, $allowedImageExts, true);
                if (! $isImage) {
                    return redirect()->back()->with('error', 'Format gambar tidak didukung (' . esc($ext ?: $mime) . '). Gunakan format JPG, PNG, WEBP, atau MP4.');
                }
                if ($file->getSizeByUnit('mb') > 25) {
                    return redirect()->back()->with('error', 'Ukuran gambar maksimal 25MB.');
                }
                $type = 'image';
            }

            $fileName = $file->getRandomName();
            $file->move($uploadPath, $fileName);

            $uploadedMedia[] = [
                'media_type' => $type,
                'media_path' => $fileName,
                'sort_order' => $sortOrder++,
                'created_at' => date('Y-m-d H:i:s'),
            ];
        }

        $photoName = ! empty($uploadedMedia) ? $uploadedMedia[0]['media_path'] : null;

        if (empty($caption) && empty($tripSnapshot) && empty($photoName)) {
            return redirect()->back()->with('error', 'Post tidak boleh kosong.');
        }

        $postId = $this->postModel->insert([
            'user_id'       => $userId,
            'caption'       => $caption,
            'photo'         => $photoName,
            'trip_snapshot' => $tripSnapshot,
            'hide_budget'   => $hideBudget,
            'hide_dates'    => $hideDates,
        ]);

        if ($postId && ! empty($uploadedMedia)) {
            $postMediaModel = new \App\Models\PostMediaModel();
            foreach ($uploadedMedia as $m) {
                $m['post_id'] = $postId;
                $postMediaModel->insert($m);
            }
        }

        return redirect()->to('/feed')->with('message', 'Post berhasil dibagikan ke Feed.');
    }

    /**
     * View Post details & comments.
     */
    public function show(int $id)
    {
        $viewerId = auth()->id();
        $post = $this->postModel->getPostDetail($id, $viewerId);

        if (! $post) {
            throw PageNotFoundException::forPageNotFound('Post tidak ditemukan.');
        }

        $comments = $this->commentModel->getForPost($id);
        $snapshot = ! empty($post['trip_snapshot']) ? json_decode($post['trip_snapshot'], true) : null;

        $postMediaModel = new \App\Models\PostMediaModel();
        $media = $postMediaModel->getByPostId($id);
        if (empty($media) && ! empty($post['photo'])) {
            $ext = strtolower(pathinfo($post['photo'], PATHINFO_EXTENSION));
            $type = in_array($ext, ['mp4', 'webm', 'mov', 'm4v'], true) ? 'video' : 'image';
            $media = [
                [
                    'media_type' => $type,
                    'media_path' => $post['photo'],
                    'sort_order' => 0,
                ],
            ];
        }
        $post['media'] = $media;

        return view('posts/show', [
            'title'    => 'Post oleh ' . esc($post['display_name'] ?? $post['username']) . ' - KELANA',
            'post'     => $post,
            'comments' => $comments,
            'snapshot' => $snapshot,
        ]);
    }

    /**
     * AJAX Toggle Like.
     */
    public function like(int $id)
    {
        $userId = auth()->id();
        $post = $this->postModel->find($id);

        if (! $post) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Post tidak ditemukan']);
        }

        $liked = $this->likeModel->toggleLike($id, $userId);
        $count = $this->likeModel->where('post_id', $id)->countAllResults();

        // Notify post owner if liked and not self
        if ($liked && $post['user_id'] != $userId) {
            $notif = new NotificationModel();
            $notif->notify(
                $post['user_id'],
                'like',
                auth()->user()->username . ' menyukai postingan Anda.',
                ['post_id' => $id]
            );
        }

        return $this->response->setJSON([
            'success'     => true,
            'liked'       => $liked,
            'likes_count' => $count,
        ]);
    }

    /**
     * Add comment to post.
     */
    public function comment(int $id)
    {
        $userId = auth()->id();
        $post = $this->postModel->find($id);

        if (! $post) {
            throw PageNotFoundException::forPageNotFound('Post tidak ditemukan.');
        }

        $body = trim((string) $this->request->getPost('body'));
        if (empty($body)) {
            return redirect()->back()->with('error', 'Komentar tidak boleh kosong.');
        }

        $this->commentModel->insert([
            'post_id' => $id,
            'user_id' => $userId,
            'body'    => $body,
        ]);

        if ($post['user_id'] != $userId) {
            $notif = new NotificationModel();
            $notif->notify(
                $post['user_id'],
                'comment',
                auth()->user()->username . ' mengomentari postingan Anda: "' . mb_strimwidth($body, 0, 40, '...') . '"',
                ['post_id' => $id]
            );
        }

        return redirect()->to("/posts/{$id}")->with('message', 'Komentar berhasil ditambahkan.');
    }

    /**
     * Copy Itinerary from Post Snapshot to user's account.
     * WITHOUT LLM CALL, WITHOUT CONSUMING QUOTA.
     */
    public function copy(int $id)
    {
        $userId = auth()->id();
        $post = $this->postModel->find($id);

        if (! $post || empty($post['trip_snapshot'])) {
            return redirect()->back()->with('error', 'Post ini tidak memuat itinerary liburan.');
        }

        $data = json_decode($post['trip_snapshot'], true);
        if (empty($data['trip']) || empty($data['itinerary'])) {
            return redirect()->back()->with('error', 'Data snapshot itinerary rusak atau tidak valid.');
        }

        $origTrip = $data['trip'];
        $origVersion = $data['version'] ?? [];

        $db = \Config\Database::connect();
        $db->transStart();

        $tripModel = new TripModel();
        $versionModel = new TripVersionModel();
        $itineraryModel = new ItineraryItemModel();
        $worstCaseModel = new WorstCaseModel();
        $packingModel = new PackingItemModel();
        $spendingModel = new SpendingItemModel();

        // 1. Insert new trip for current user
        $newTripId = $tripModel->insert([
            'user_id'      => $userId,
            'destination'  => $origTrip['destination'] . ' (Salinan)',
            'start_date'   => $origTrip['start_date'] ?? date('Y-m-d', strtotime('+7 days')),
            'end_date'     => $origTrip['end_date'] ?? date('Y-m-d', strtotime('+9 days')),
            'start_time'   => $origTrip['start_time'] ?? '08:00',
            'end_time'     => $origTrip['end_time'] ?? '21:00',
            'budget'       => (int) ($origTrip['budget'] ?? 0),
            'currency'     => $origTrip['currency'] ?? 'IDR',
            'people_count' => (int) ($origTrip['people_count'] ?? 1),
            'filters'      => is_array($origTrip['filters'] ?? null) ? json_encode($origTrip['filters']) : ($origTrip['filters'] ?? '{}'),
            'notes'        => 'Disalin dari postingan komunitas KELANA.',
            'status'       => 'done',
        ]);

        // 2. Insert new version
        $newVersionId = $versionModel->insert([
            'trip_id'    => $newTripId,
            'version_no' => 1,
            'summary'    => $origVersion['summary'] ?? 'Itinerary hasil salinan dari komunitas.',
            'source'     => 'copy',
            'model'      => $origVersion['model'] ?? 'snapshot',
        ]);

        // 3. Insert itinerary items
        foreach ($data['itinerary'] as $item) {
            $itineraryModel->insert([
                'version_id'     => $newVersionId,
                'day'            => (int) $item['day'],
                'time'           => $item['time'],
                'title'          => $item['title'],
                'location'       => $item['location'],
                'category'       => $item['category'],
                'estimated_cost' => (int) $item['estimated_cost'],
                'notes'          => $item['notes'] ?? null,
            ]);
        }

        // 4. Insert worst cases
        if (! empty($data['worst_cases'])) {
            foreach ($data['worst_cases'] as $wc) {
                $worstCaseModel->insert([
                    'version_id'  => $newVersionId,
                    'scenario'    => $wc['scenario'],
                    'impact'      => $wc['impact'],
                    'backup_plan' => $wc['backup_plan'],
                ]);
            }
        }

        // 5. Insert packing items
        if (! empty($data['packing'])) {
            foreach ($data['packing'] as $pi) {
                $packingModel->insert([
                    'version_id' => $newVersionId,
                    'category'   => $pi['category'],
                    'item_name'  => $pi['item_name'],
                ]);
            }
        }

        // 6. Recalculate spending items via PHP
        $calc = new \App\Libraries\SpendingCalculator();
        $spendingRes = $calc->calculate($data['itinerary']);
        foreach ($spendingRes['categories'] as $cat => $amount) {
            $spendingModel->insert([
                'version_id'   => $newVersionId,
                'category'     => $cat,
                'total_amount' => $amount,
            ]);
        }

        $db->transComplete();

        return redirect()->to("/trips/{$newTripId}")->with('message', 'Itinerary berhasil disalin ke akun Anda tanpa memotong kuota harian!');
    }

    /**
     * Delete post.
     */
    public function delete(int $id)
    {
        $userId = auth()->id();
        $post = $this->postModel->find($id);

        if (! $post) {
            throw PageNotFoundException::forPageNotFound('Post tidak ditemukan.');
        }

        // Check if owner or moderator
        $isMod = auth()->user()->inGroup('moderator', 'superadmin');
        if ($post['user_id'] != $userId && ! $isMod) {
            return redirect()->back()->with('error', 'Anda tidak memiliki hak untuk menghapus post ini.');
        }

        $this->postModel->delete($id);

        return redirect()->to('/feed')->with('message', 'Post berhasil dihapus.');
    }

    /**
     * Delete comment.
     */
    public function deleteComment(int $id)
    {
        $userId = auth()->id();
        $comment = $this->commentModel->find($id);

        if (! $comment) {
            throw PageNotFoundException::forPageNotFound('Komentar tidak ditemukan.');
        }

        $post = $this->postModel->find($comment['post_id']);

        // Allowed if author of comment, owner of post, or moderator
        $isCommentOwner = ($comment['user_id'] == $userId);
        $isPostOwner    = ($post && $post['user_id'] == $userId);
        $isMod          = auth()->user()->inGroup('moderator', 'superadmin');

        if (! $isCommentOwner && ! $isPostOwner && ! $isMod) {
            return redirect()->back()->with('error', 'Anda tidak berhak menghapus komentar ini.');
        }

        $this->commentModel->delete($id);

        return redirect()->back()->with('message', 'Komentar telah dihapus.');
    }

    /**
     * Secure image and video serving from writable/uploads/posts/.
     */
    public function photo(string $filename)
    {
        $safeFile = basename($filename);
        $filePath = WRITEPATH . 'uploads/posts/' . $safeFile;

        if (! is_file($filePath)) {
            $destFile = FCPATH . 'img/destinations/' . $safeFile;
            if (is_file($destFile)) {
                $filePath = $destFile;
            } else {
                $destFiles = ['yogyakarta.jpg', 'bali.jpg', 'labuan-bajo.jpg', 'bandung.jpg', 'malang.jpg', 'lombok.jpg', 'danau-toba.jpg', 'raja-ampat.jpg'];
                $idx = abs(crc32($safeFile)) % count($destFiles);
                $fallback = FCPATH . 'img/destinations/' . $destFiles[$idx];
                if (is_file($fallback)) {
                    $filePath = $fallback;
                } else {
                    throw PageNotFoundException::forPageNotFound('Gambar/video tidak ditemukan.');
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
            $mime = @mime_content_type($filePath);
            if (! $mime) {
                $mime = match ($ext) {
                    'png'   => 'image/png',
                    'webp'  => 'image/webp',
                    'gif'   => 'image/gif',
                    'avif'  => 'image/avif',
                    'heic'  => 'image/heic',
                    'heif'  => 'image/heif',
                    default => 'image/jpeg',
                };
            }
        }

        $size = filesize($filePath);
        return $this->response
            ->setHeader('Content-Type', $mime)
            ->setHeader('Content-Length', (string) $size)
            ->setHeader('Accept-Ranges', 'bytes')
            ->setBody(file_get_contents($filePath));
    }
}
