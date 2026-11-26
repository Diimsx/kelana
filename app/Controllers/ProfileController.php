<?php

namespace App\Controllers;

use App\Models\BlockModel;
use App\Models\CommentModel;
use App\Models\FollowModel;
use App\Models\NotificationModel;
use App\Models\PostModel;
use App\Models\ProfileModel;
use App\Models\TripModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\Shield\Models\UserModel;

class ProfileController extends BaseController
{
    protected ProfileModel $profileModel;
    protected UserModel $userModel;
    protected FollowModel $followModel;
    protected BlockModel $blockModel;
    protected PostModel $postModel;

    public function __construct()
    {
        $this->profileModel = new ProfileModel();
        $this->userModel    = model(UserModel::class);
        $this->followModel  = new FollowModel();
        $this->blockModel   = new BlockModel();
        $this->postModel    = new PostModel();
    }

    /**
     * Public profile page by username.
     */
    public function show(string $username)
    {
        $decoded = rawurldecode($username);
        $targetUser = $this->userModel->where('username', $decoded)->first()
            ?? $this->userModel->where('username', $username)->first();

        return $this->renderProfile($targetUser);
    }

    /**
     * Public profile page by user ID (supports any arbitrary characters in username).
     */
    public function showById(int $userId)
    {
        $targetUser = $this->userModel->findById($userId);

        return $this->renderProfile($targetUser);
    }

    /**
     * Shared profile rendering logic.
     */
    protected function renderProfile($targetUser)
    {
        if (! $targetUser) {
            throw PageNotFoundException::forPageNotFound('Pengguna tidak ditemukan.');
        }

        $viewerId = auth()->id();
        $targetId = $targetUser->id;

        // Block check: 404 if blocked
        if ($this->blockModel->isBlocked($viewerId, $targetId)) {
            throw PageNotFoundException::forPageNotFound('Pengguna tidak ditemukan.');
        }

        $profile = $this->profileModel->getByUserId($targetId);
        $isSelf = ($viewerId === $targetId);

        $followStatus = $isSelf ? null : $this->followModel->getFollowStatus($viewerId, $targetId);
        $isFollowing = ($followStatus === 'accepted');

        // Check privacy
        $isPrivate = (bool) ($profile['is_private'] ?? false);
        $canViewPosts = $isSelf || ! $isPrivate || $isFollowing;

        $posts = [];
        if ($canViewPosts) {
            $posts = $this->postModel->where('user_id', $targetId)
                ->orderBy('id', 'DESC')
                ->findAll(20);
        }

        $followersCount = $this->followModel->where('following_id', $targetId)->where('status', 'accepted')->countAllResults();
        $followingCount = $this->followModel->where('follower_id', $targetId)->where('status', 'accepted')->countAllResults();

        $followersList = $this->followModel->getFollowers($targetId);
        $followingList = $this->followModel->getFollowing($targetId);

        return view('profile/show', [
            'title'          => esc($profile['display_name'] ?? $targetUser->username) . ' (@' . esc($targetUser->username) . ') - KELANA',
            'user'           => $targetUser,
            'profile'        => $profile,
            'isSelf'         => $isSelf,
            'followStatus'   => $followStatus,
            'canViewPosts'   => $canViewPosts,
            'posts'          => $posts,
            'followersCount' => $followersCount,
            'followingCount' => $followingCount,
            'followersList'  => $followersList,
            'followingList'  => $followingList,
        ]);
    }

    /**
     * Follow a user by username.
     */
    public function follow(string $username)
    {
        $decoded = rawurldecode($username);
        $targetUser = $this->userModel->where('username', $decoded)->first()
            ?? $this->userModel->where('username', $username)->first();

        return $this->performFollow($targetUser);
    }

    /**
     * Follow a user by ID.
     */
    public function followById(int $userId)
    {
        return $this->performFollow($this->userModel->findById($userId));
    }

    protected function performFollow($targetUser)
    {
        $viewerId = auth()->id();

        if (! $targetUser || $targetUser->id === $viewerId) {
            return redirect()->back()->with('error', 'Aksi tidak valid.');
        }

        $targetId = $targetUser->id;

        if ($this->blockModel->isBlocked($viewerId, $targetId)) {
            return redirect()->back()->with('error', 'Tidak dapat mengikuti akun ini.');
        }

        $profile = $this->profileModel->getByUserId($targetId);
        $isPrivate = (bool) ($profile['is_private'] ?? false);
        $status = $isPrivate ? 'pending' : 'accepted';

        $existing = $this->followModel->where('follower_id', $viewerId)->where('following_id', $targetId)->first();
        if (! $existing) {
            $this->followModel->insert([
                'follower_id'  => $viewerId,
                'following_id' => $targetId,
                'status'       => $status,
            ]);

            $notif = new NotificationModel();
            if ($isPrivate) {
                $notif->notify(
                    $targetId,
                    'follow_request',
                    auth()->user()->username . ' meminta untuk mengikuti Anda.',
                    ['follower_id' => $viewerId]
                );
            } else {
                $notif->notify(
                    $targetId,
                    'follow_accepted',
                    auth()->user()->username . ' mulai mengikuti Anda.',
                    ['follower_id' => $viewerId]
                );
            }
        }

        $msg = $isPrivate ? 'Permintaan mengikuti telah dikirim ke pemilik akun.' : 'Anda sekarang mengikuti @' . $targetUser->username;
        return redirect()->back()->with('message', $msg);
    }

    /**
     * Unfollow a user by username.
     */
    public function unfollow(string $username)
    {
        $decoded = rawurldecode($username);
        $targetUser = $this->userModel->where('username', $decoded)->first()
            ?? $this->userModel->where('username', $username)->first();

        return $this->performUnfollow($targetUser, $decoded);
    }

    /**
     * Unfollow a user by ID.
     */
    public function unfollowById(int $userId)
    {
        return $this->performUnfollow($this->userModel->findById($userId));
    }

    protected function performUnfollow($targetUser, string $fallbackName = '')
    {
        $viewerId = auth()->id();

        if ($targetUser) {
            $this->followModel->where('follower_id', $viewerId)
                ->where('following_id', $targetUser->id)
                ->delete();
        }

        $name = $targetUser ? $targetUser->username : $fallbackName;
        return redirect()->back()->with('message', 'Berhenti mengikuti @' . $name);
    }

    /**
     * Block a user by username.
     */
    public function block(string $username)
    {
        $decoded = rawurldecode($username);
        $targetUser = $this->userModel->where('username', $decoded)->first()
            ?? $this->userModel->where('username', $username)->first();

        return $this->performBlock($targetUser);
    }

    /**
     * Block a user by ID.
     */
    public function blockById(int $userId)
    {
        return $this->performBlock($this->userModel->findById($userId));
    }

    protected function performBlock($targetUser)
    {
        $viewerId = auth()->id();

        if (! $targetUser || $targetUser->id === $viewerId) {
            return redirect()->back()->with('error', 'Aksi tidak valid.');
        }

        $targetId = $targetUser->id;

        $existing = $this->blockModel->where('blocker_id', $viewerId)->where('blocked_id', $targetId)->first();
        if (! $existing) {
            $this->blockModel->insert([
                'blocker_id' => $viewerId,
                'blocked_id' => $targetId,
                'created_at' => date('Y-m-d H:i:s'),
            ]);

            // Two-way unfollow
            $this->followModel->removeMutualFollow($viewerId, $targetId);
        }

        return redirect()->to('/feed')->with('message', 'Pengguna @' . $targetUser->username . ' berhasil diblokir.');
    }

    /**
     * Unblock a user.
     */
    public function unblock(int $blockedId)
    {
        $viewerId = auth()->id();
        $this->blockModel->where('blocker_id', $viewerId)->where('blocked_id', $blockedId)->delete();

        return redirect()->back()->with('message', 'Pengguna berhasil dibuka blokirnya.');
    }

    /**
     * Edit Profile form.
     */
    public function edit()
    {
        $userId = auth()->id();
        $profile = $this->profileModel->getByUserId($userId);

        return view('profile/edit', [
            'title'   => 'Edit Profil - KELANA',
            'profile' => $profile,
            'user'    => auth()->user(),
        ]);
    }

    /**
     * Save Profile changes.
     */
    public function update()
    {
        $userId = auth()->id();
        $displayName = trim((string) $this->request->getPost('display_name'));
        $bio = trim((string) $this->request->getPost('bio'));
        $isPrivate = (int) $this->request->getPost('is_private');

        if (empty($displayName)) {
            return redirect()->back()->with('error', 'Nama tampilan tidak boleh kosong.');
        }

        $data = [
            'display_name' => $displayName,
            'bio'          => $bio,
            'is_private'   => $isPrivate,
        ];

        // Avatar upload
        $avatarFile = $this->request->getFile('avatar');
        if ($avatarFile && $avatarFile->getError() !== UPLOAD_ERR_NO_FILE) {
            if (! $avatarFile->isValid()) {
                return redirect()->back()->with('error', 'Upload avatar gagal: ' . $avatarFile->getErrorString() . ' (Maksimal 5MB).');
            }

            $allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
            $mime = $avatarFile->getMimeType();
            if (! in_array($mime, $allowedMimes, true) || $avatarFile->getSizeByUnit('mb') > 5) {
                return redirect()->back()->with('error', 'Upload avatar gagal: Format file tidak didukung atau ukuran melebihi 5MB.');
            }

            $avatarName = $avatarFile->getRandomName();
            $path = WRITEPATH . 'uploads/avatars/';
            if (! is_dir($path)) {
                @mkdir($path, 0777, true);
            }
            $avatarFile->move($path, $avatarName);
            $data['avatar'] = $avatarName;
        }

        // If profile row doesn't exist, insert; otherwise update
        $existing = $this->profileModel->where('user_id', $userId)->first();
        if ($existing) {
            $this->profileModel->where('user_id', $userId)->set($data)->update();
        } else {
            $data['user_id'] = $userId;
            $this->profileModel->insert($data);
        }

        return redirect()->to('/profile/edit')->with('message', 'Profil Anda berhasil diperbarui.');
    }

    /**
     * List of blocked accounts.
     */
    public function blocks()
    {
        $userId = auth()->id();
        $blocks = $this->blockModel->getBlockedUsers($userId);

        return view('profile/blocks', [
            'title'  => 'Daftar Pengguna Diblokir - KELANA',
            'blocks' => $blocks,
        ]);
    }

    /**
     * F-14: Delete Account with cascade and comment anonymization.
     */
    public function deleteAccount()
    {
        $userId = auth()->id();
        $confirmText = trim((string) $this->request->getPost('confirm_delete'));

        if ($confirmText !== 'HAPUS AKUN') {
            return redirect()->back()->with('error', 'Ketik "HAPUS AKUN" persis untuk mengonfirmasi penghapusan.');
        }

        $db = \Config\Database::connect();
        $db->transStart();

        // 1. Delete trips and versions (cascade handles version items)
        $tripModel = new TripModel();
        $tripModel->where('user_id', $userId)->delete(null, true);

        // 2. Delete posts
        $this->postModel->where('user_id', $userId)->delete();

        // 3. Anonymize comments (set user_id = NULL)
        $commentModel = new CommentModel();
        $commentModel->where('user_id', $userId)->set(['user_id' => null])->update();

        // 4. Delete profile
        $this->profileModel->where('user_id', $userId)->delete();

        // 5. Delete follows, blocks, likes, notifications
        $this->followModel->where('follower_id', $userId)->orWhere('following_id', $userId)->delete();
        $this->blockModel->where('blocker_id', $userId)->orWhere('blocked_id', $userId)->delete();
        $db->table('likes')->where('user_id', $userId)->delete();
        $db->table('notifications')->where('user_id', $userId)->delete();

        // 6. Delete Shield user
        $user = auth()->user();
        auth()->logout();
        $this->userModel->delete($user->id, true);

        $db->transComplete();

        return redirect()->to('/')->with('message', 'Akun Anda dan seluruh datanya telah berhasil dihapus.');
    }

    /**
     * Serve avatar securely.
     */
    public function avatar(string $filename)
    {
        $safeFile = basename($filename);
        $filePath = WRITEPATH . 'uploads/avatars/' . $safeFile;

        if (! is_file($filePath)) {
            // Elegant SVG fallback with initial letter so avatar NEVER breaks or 404s
            $cleanName = preg_replace('/^[0-9]+_/', '', $safeFile);
            $cleanLetters = preg_replace('/[^a-zA-Z]/', '', $cleanName);
            $letter = strtoupper(substr($cleanLetters ?: $safeFile, 0, 1));
            if (! preg_match('/[A-Z]/', $letter)) {
                $letter = 'K';
            }

            $palettes = [
                ['#ea580c', '#fff7ed', '#ea580c'], // Brand orange
                ['#0284c7', '#f0f9ff', '#0284c7'], // Sky
                ['#16a34a', '#f0fdf4', '#16a34a'], // Green
                ['#9333ea', '#faf5ff', '#9333ea'], // Purple
                ['#e11d48', '#fff1f2', '#e11d48'], // Rose
                ['#d97706', '#fffbeb', '#d97706'], // Amber
            ];
            $palette = $palettes[abs(crc32($safeFile)) % count($palettes)];

            $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 128 128" width="128" height="128">'
                 . '<circle cx="64" cy="64" r="62" fill="' . $palette[1] . '" stroke="' . $palette[2] . '" stroke-width="4"/>'
                 . '<text x="50%" y="54%" font-family="system-ui, -apple-system, sans-serif" font-weight="700" font-size="52" fill="' . $palette[0] . '" text-anchor="middle" dominant-baseline="middle">' . $letter . '</text>'
                 . '</svg>';

            return $this->response
                ->setHeader('Content-Type', 'image/svg+xml')
                ->setHeader('Cache-Control', 'public, max-age=86400')
                ->setBody($svg);
        }

        $mime = mime_content_type($filePath);
        return $this->response
            ->setHeader('Content-Type', $mime)
            ->setBody(file_get_contents($filePath));
    }
}
