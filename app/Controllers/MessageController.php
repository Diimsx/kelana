<?php

namespace App\Controllers;

use App\Models\BlockModel;
use App\Models\FollowModel;
use App\Models\MessageModel;
use App\Models\ProfileModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class MessageController extends BaseController
{
    protected MessageModel $messageModel;

    public function __construct()
    {
        $this->messageModel = new MessageModel();
    }

    /**
     * List all direct message conversations and contacts the user follows,
     * with real-time search support.
     */
    public function index()
    {
        $userId = auth()->id();
        $db = \Config\Database::connect();
        $search = trim((string) ($this->request->getGet('q') ?? ''));

        $conversations = $this->messageModel->getConversations($userId);

        // Find users that the current user is following (and mutual follows), excluding blocked
        $sqlFollowing = "
            SELECT u.id, u.username, p.display_name, p.avatar,
                   CASE WHEN f2.id IS NOT NULL THEN 1 ELSE 0 END AS is_mutual
            FROM follows f1
            JOIN users u ON u.id = f1.following_id
            LEFT JOIN profiles p ON p.user_id = u.id
            LEFT JOIN follows f2 ON f2.follower_id = f1.following_id AND f2.following_id = f1.follower_id AND f2.status = 'accepted'
            WHERE f1.follower_id = ? 
              AND f1.status = 'accepted'
              AND u.id NOT IN (
                  SELECT CASE WHEN blocker_id = ? THEN blocked_id ELSE blocker_id END
                  FROM blocks
                  WHERE blocker_id = ? OR blocked_id = ?
              )
            ORDER BY u.username ASC
        ";

        $followingUsers = $db->query($sqlFollowing, [$userId, $userId, $userId, $userId])->getResultArray();

        // Search users if query provided
        $searchResults = [];
        if (! empty($search)) {
            $sqlSearch = "
                SELECT u.id, u.username, p.display_name, p.avatar,
                       CASE WHEN f1.id IS NOT NULL THEN 1 ELSE 0 END AS is_following
                FROM users u
                LEFT JOIN profiles p ON p.user_id = u.id
                LEFT JOIN follows f1 ON f1.follower_id = ? AND f1.following_id = u.id AND f1.status = 'accepted'
                WHERE u.id != ?
                  AND (u.username LIKE ? OR p.display_name LIKE ?)
                  AND u.id NOT IN (
                      SELECT CASE WHEN blocker_id = ? THEN blocked_id ELSE blocker_id END
                      FROM blocks
                      WHERE blocker_id = ? OR blocked_id = ?
                  )
                ORDER BY is_following DESC, u.username ASC
                LIMIT 15
            ";
            $like = '%' . $db->escapeLikeString($search) . '%';
            $searchResults = $db->query($sqlSearch, [
                $userId,
                $userId,
                $like,
                $like,
                $userId,
                $userId,
                $userId,
            ])->getResultArray();
        }

        return view('messages/index', [
            'conversations'  => $conversations,
            'followingUsers' => $followingUsers,
            'mutualFriends'  => $followingUsers,
            'search'         => $search,
            'searchResults'  => $searchResults,
        ]);
    }

    /**
     * View conversation thread with a specific contact.
     */
    public function thread(int $contactId)
    {
        $userId = auth()->id();
        $db = \Config\Database::connect();

        $contactUser = $db->table('users')->select('id, username')->where('id', $contactId)->get()->getRowArray();
        if (! $contactUser) {
            throw PageNotFoundException::forPageNotFound('Pengguna tidak ditemukan.');
        }

        $contactProfile = $db->table('profiles')->where('user_id', $contactId)->get()->getRowArray();
        $canMessage = $this->messageModel->canMessage($userId, $contactId);

        // Mark incoming messages as read
        $this->messageModel->markAsRead($contactId, $userId);

        $messages = $this->messageModel->getThread($userId, $contactId, 100);

        return view('messages/thread', [
            'contact'    => [
                'id'           => $contactUser['id'],
                'username'     => $contactUser['username'],
                'display_name' => $contactProfile['display_name'] ?? $contactUser['username'],
                'avatar'       => $contactProfile['avatar'] ?? null,
            ],
            'canMessage' => $canMessage,
            'messages'   => $messages,
            'userId'     => $userId,
        ]);
    }

    /**
     * Send direct message to contact with optional attachments (photo, video, document, voice note).
     */
    public function send(int $contactId)
    {
        $userId = auth()->id();
        $body = trim((string) $this->request->getPost('body'));

        $check = $this->messageModel->canMessage($userId, $contactId);
        if (! $check['allowed']) {
            return redirect()->back()->with('error', $check['reason']);
        }

        if ($this->messageModel->isRateLimited($userId)) {
            return redirect()->back()->with('error', 'Anda mengirim pesan terlalu cepat. Batas 15 pesan per menit.');
        }

        $attachmentFile = $this->request->getFile('attachment') ?: $this->request->getFile('vn');
        $attachmentType = null;
        $attachmentPath = null;
        $attachmentName = null;
        $attachmentSize = null;

        if ($attachmentFile && $attachmentFile->isValid() && ! $attachmentFile->hasMoved()) {
            $mime = $attachmentFile->getMimeType();
            $origName = $attachmentFile->getClientName();
            $ext = strtolower($attachmentFile->getClientExtension() ?: pathinfo($origName, PATHINFO_EXTENSION));
            $attachmentSize = $attachmentFile->getSize();

            $imageExts = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
            $videoExts = ['mp4', 'webm', 'mov', 'm4v', '3gp'];
            $audioExts = ['mp3', 'wav', 'ogg', 'm4a', 'aac', 'weba'];
            $docExts   = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'zip', 'rar', 'csv'];

            if ($this->request->getPost('is_vn') || in_array($ext, ['weba', 'ogg', 'wav', 'mp3', 'm4a'], true) || str_starts_with($mime, 'audio/')) {
                if ($attachmentFile->getSizeByUnit('mb') > 25) {
                    return redirect()->back()->with('error', 'Ukuran voice note maksimal 25MB.');
                }
                $attachmentType = 'audio';
                if (empty($ext) || $ext === 'bin') {
                    $ext = 'webm';
                }
            } elseif (str_starts_with($mime, 'image/') || in_array($ext, $imageExts, true)) {
                if ($attachmentFile->getSizeByUnit('mb') > 10) {
                    return redirect()->back()->with('error', 'Ukuran foto maksimal 10MB.');
                }
                $attachmentType = 'image';
            } elseif (str_starts_with($mime, 'video/') || in_array($ext, $videoExts, true)) {
                if ($attachmentFile->getSizeByUnit('mb') > 50) {
                    return redirect()->back()->with('error', 'Ukuran video maksimal 50MB.');
                }
                $attachmentType = 'video';
            } elseif (in_array($ext, $docExts, true) || str_starts_with($mime, 'application/') || str_starts_with($mime, 'text/')) {
                if ($attachmentFile->getSizeByUnit('mb') > 25) {
                    return redirect()->back()->with('error', 'Ukuran dokumen maksimal 25MB.');
                }
                $attachmentType = 'document';
            } else {
                return redirect()->back()->with('error', 'Tipe file lampiran tidak didukung.');
            }

            $uploadDir = WRITEPATH . 'uploads/messages/';
            if (! is_dir($uploadDir)) {
                @mkdir($uploadDir, 0777, true);
            }

            $attachmentPath = $attachmentFile->getRandomName();
            if (! empty($ext) && ! str_ends_with($attachmentPath, '.' . $ext)) {
                $attachmentPath = pathinfo($attachmentPath, PATHINFO_FILENAME) . '.' . $ext;
            }

            $attachmentFile->move($uploadDir, $attachmentPath);
            $attachmentName = $origName;
        }

        if (empty($body) && empty($attachmentPath)) {
            return redirect()->back()->with('error', 'Pesan atau lampiran tidak boleh kosong.');
        }

        if (! empty($body) && mb_strlen($body) > 1000) {
            return redirect()->back()->with('error', 'Pesan maksimal 1000 karakter.');
        }

        $msgId = $this->messageModel->insert([
            'sender_id'       => $userId,
            'receiver_id'     => $contactId,
            'body'            => ! empty($body) ? $body : null,
            'attachment_type' => $attachmentType,
            'attachment_path' => $attachmentPath,
            'attachment_name' => $attachmentName,
            'attachment_size' => $attachmentSize,
            'is_read'         => 0,
            'created_at'      => date('Y-m-d H:i:s'),
        ]);

        if ($this->request->isAJAX() || $this->request->getHeaderLine('HX-Request')) {
            $msg = $this->messageModel->find($msgId);
            return view('messages/_bubble', [
                'msg'    => $msg,
                'userId' => $userId,
            ]);
        }

        return redirect()->to("/messages/{$contactId}");
    }

    /**
     * Securely serve DM attachments to participants only.
     */
    public function attachment(string $filename)
    {
        $userId = auth()->id();
        $safeFile = basename($filename);

        $msg = $this->messageModel->where('attachment_path', $safeFile)->first();
        if (! $msg) {
            throw PageNotFoundException::forPageNotFound('Lampiran tidak ditemukan.');
        }

        // Privacy check: only sender or receiver can access
        if ((int) $msg['sender_id'] !== $userId && (int) $msg['receiver_id'] !== $userId) {
            return $this->response->setStatusCode(403)->setBody('Akses ditolak: Anda bukan partisipan obrolan ini.');
        }

        $filePath = WRITEPATH . 'uploads/messages/' . $safeFile;
        if (! is_file($filePath)) {
            throw PageNotFoundException::forPageNotFound('File fisik lampiran tidak ditemukan.');
        }

        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        if ($ext === 'mp4') {
            $mime = 'video/mp4';
        } elseif ($ext === 'webm') {
            $mime = ($msg['attachment_type'] === 'audio') ? 'audio/webm' : 'video/webm';
        } elseif ($ext === 'ogg') {
            $mime = 'audio/ogg';
        } elseif ($ext === 'mp3') {
            $mime = 'audio/mpeg';
        } elseif ($ext === 'wav') {
            $mime = 'audio/wav';
        } elseif ($ext === 'pdf') {
            $mime = 'application/pdf';
        } else {
            $mime = mime_content_type($filePath);
        }

        $size = filesize($filePath);
        $res = $this->response
            ->setHeader('Content-Type', $mime)
            ->setHeader('Content-Length', (string) $size)
            ->setHeader('Accept-Ranges', 'bytes');

        if ($msg['attachment_type'] === 'document' && $ext !== 'pdf') {
            $downloadName = $msg['attachment_name'] ?: $safeFile;
            $res->setHeader('Content-Disposition', 'attachment; filename="' . addslashes($downloadName) . '"');
        } else {
            $res->setHeader('Content-Disposition', 'inline');
        }

        return $res->setBody(file_get_contents($filePath));
    }

    /**
     * Polling endpoint for incoming new messages via HTMX.
     */
    public function poll(int $contactId)
    {
        // If accessed directly via browser (not HTMX and not AJAX), redirect to the chat thread
        if (! $this->request->hasHeader('HX-Request') && ! $this->request->isAJAX()) {
            return redirect()->to(site_url('/messages/' . $contactId));
        }

        $userId = auth()->id();

        // Get unread messages sent by contact to current user
        $newMessages = $this->messageModel
            ->where('sender_id', $contactId)
            ->where('receiver_id', $userId)
            ->where('is_read', 0)
            ->orderBy('id', 'ASC')
            ->findAll();

        if (empty($newMessages)) {
            return '';
        }

        // Mark as read
        $this->messageModel->markAsRead($contactId, $userId);

        $html = '';
        foreach ($newMessages as $msg) {
            $html .= view('messages/_bubble', [
                'msg'    => $msg,
                'userId' => $userId,
            ]);
        }

        return $html;
    }
}
