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
            return redirect()->back()->with('error', 'Silakan pilih foto untuk story Anda.');
        }

        $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];
        if (! in_array($photoFile->getMimeType(), $allowedMimes, true) || $photoFile->getSizeByUnit('mb') > 2) {
            return redirect()->back()->with('error', 'Format foto tidak valid. Hanya JPG, PNG, WEBP maksimal 2MB.');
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
            'avatar_url'   => $story['avatar'] ? base_url('uploads/avatars/' . $story['avatar']) : null,
            'photo_url'    => base_url('stories/photo/' . $story['photo']),
            'caption'      => esc($story['caption']),
            'created_at'   => $story['created_at'],
        ]);
    }

    /**
     * Secure photo serving from writable/uploads/stories/.
     */
    public function photo(string $filename)
    {
        $safeFile = basename($filename);
        $filePath = WRITEPATH . 'uploads/stories/' . $safeFile;

        if (! is_file($filePath)) {
            throw PageNotFoundException::forPageNotFound('Foto story tidak ditemukan.');
        }

        $mime = mime_content_type($filePath);
        return $this->response
            ->setHeader('Content-Type', $mime)
            ->setBody(file_get_contents($filePath));
    }
}
