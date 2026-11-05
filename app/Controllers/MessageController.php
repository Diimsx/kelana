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
     * List all direct message conversations and mutual follow contacts.
     */
    public function index()
    {
        $userId = auth()->id();
        $db = \Config\Database::connect();

        $conversations = $this->messageModel->getConversations($userId);

        // Find mutual followers that can be messaged
        $sqlMutual = "
            SELECT u.id, u.username, p.display_name, p.avatar
            FROM follows f1
            JOIN follows f2 ON f1.follower_id = f2.following_id AND f1.following_id = f2.follower_id
            JOIN users u ON u.id = f1.following_id
            LEFT JOIN profiles p ON p.user_id = u.id
            WHERE f1.follower_id = ? 
              AND f1.status = 'accepted' 
              AND f2.status = 'accepted'
              AND u.id NOT IN (
                  SELECT CASE WHEN blocker_id = ? THEN blocked_id ELSE blocker_id END
                  FROM blocks
                  WHERE blocker_id = ? OR blocked_id = ?
              )
            ORDER BY u.username ASC
        ";

        $mutualFriends = $db->query($sqlMutual, [$userId, $userId, $userId, $userId])->getResultArray();

        return view('messages/index', [
            'conversations' => $conversations,
            'mutualFriends' => $mutualFriends,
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
     * Send direct message to contact.
     */
    public function send(int $contactId)
    {
        $userId = auth()->id();
        $body = trim((string) $this->request->getPost('body'));

        if (empty($body)) {
            return redirect()->back()->with('error', 'Pesan tidak boleh kosong.');
        }

        if (mb_strlen($body) > 1000) {
            return redirect()->back()->with('error', 'Pesan maksimal 1000 karakter.');
        }

        $check = $this->messageModel->canMessage($userId, $contactId);
        if (! $check['allowed']) {
            return redirect()->back()->with('error', $check['reason']);
        }

        if ($this->messageModel->isRateLimited($userId)) {
            return redirect()->back()->with('error', 'Anda mengirim pesan terlalu cepat. Batas 15 pesan per menit.');
        }

        $msgId = $this->messageModel->insert([
            'sender_id'   => $userId,
            'receiver_id' => $contactId,
            'body'        => $body,
            'is_read'     => 0,
            'created_at'  => date('Y-m-d H:i:s'),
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
     * Polling endpoint for incoming new messages via HTMX.
     */
    public function poll(int $contactId)
    {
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
