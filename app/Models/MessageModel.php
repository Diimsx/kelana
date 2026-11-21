<?php

namespace App\Models;

use CodeIgniter\Model;

class MessageModel extends Model
{
    protected $table            = 'messages';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'sender_id',
        'receiver_id',
        'body',
        'attachment_type',
        'attachment_path',
        'attachment_name',
        'attachment_size',
        'is_read',
        'created_at',
    ];

    protected $useTimestamps = false;

    /**
     * Check if user1 is allowed to message user2:
     * - Must not be blocked either way
     * - Must be mutual follows (both follow each other with status 'accepted')
     */
    public function canMessage(int $userId1, int $userId2): array
    {
        if ($userId1 === $userId2) {
            return ['allowed' => false, 'reason' => 'Tidak dapat mengirim pesan ke diri sendiri.'];
        }

        $db = $this->db;

        // Check blocks
        $hasBlock = $db->table('blocks')
            ->where("(blocker_id = {$userId1} AND blocked_id = {$userId2}) OR (blocker_id = {$userId2} AND blocked_id = {$userId1})")
            ->countAllResults();

        if ($hasBlock > 0) {
            return ['allowed' => false, 'reason' => 'Pengguna tidak dapat dihubungi karena adanya pemblokiran.'];
        }

        // Allow messaging if either user1 follows user2, user2 follows user1, or mutual follow
        $user1FollowsUser2 = $db->table('follows')
            ->where('follower_id', $userId1)
            ->where('following_id', $userId2)
            ->where('status', 'accepted')
            ->countAllResults();

        $user2FollowsUser1 = $db->table('follows')
            ->where('follower_id', $userId2)
            ->where('following_id', $userId1)
            ->where('status', 'accepted')
            ->countAllResults();

        if (! $user1FollowsUser2 && ! $user2FollowsUser1) {
            return ['allowed' => false, 'reason' => 'Anda harus mengikuti akun ini untuk dapat mengirim pesan.'];
        }

        return ['allowed' => true, 'reason' => ''];
    }

    /**
     * Get recent conversations list for $userId with latest message and unread count.
     */
    public function getConversations(int $userId): array
    {
        $db = $this->db;

        // Find all users who have exchanged messages with $userId
        $sql = "
            SELECT 
                CASE WHEN sender_id = ? THEN receiver_id ELSE sender_id END as contact_id,
                MAX(id) as last_msg_id
            FROM messages
            WHERE sender_id = ? OR receiver_id = ?
            GROUP BY contact_id
            ORDER BY last_msg_id DESC
        ";

        $threads = $db->query($sql, [$userId, $userId, $userId])->getResultArray();

        $results = [];
        foreach ($threads as $t) {
            $contactId = (int) $t['contact_id'];
            $lastMsg = $this->find((int) $t['last_msg_id']);

            $user = $db->table('users')->select('id, username')->where('id', $contactId)->get()->getRowArray();
            if (! $user) {
                continue;
            }

            $profile = $db->table('profiles')->where('user_id', $contactId)->get()->getRowArray();

            $unread = $this->where('sender_id', $contactId)
                ->where('receiver_id', $userId)
                ->where('is_read', 0)
                ->countAllResults();

            $lastText = $lastMsg['body'] ?? '';
            if (empty($lastText) && ! empty($lastMsg['attachment_type'])) {
                $attachLabels = [
                    'image'    => '📷 Foto',
                    'video'    => '🎥 Video',
                    'audio'    => '🎤 Pesan Suara (VN)',
                    'document' => '📎 Dokumen: ' . ($lastMsg['attachment_name'] ?? 'File'),
                ];
                $lastText = $attachLabels[$lastMsg['attachment_type']] ?? '📎 Lampiran';
            }

            $results[] = [
                'contact_id'   => $contactId,
                'username'     => $user['username'],
                'display_name' => $profile['display_name'] ?? $user['username'],
                'avatar'       => $profile['avatar'] ?? null,
                'last_message' => $lastText,
                'last_time'    => $lastMsg['created_at'] ?? '',
                'unread_count' => $unread,
            ];
        }

        return $results;
    }

    /**
     * Get thread between user1 and user2.
     */
    public function getThread(int $userId1, int $userId2, int $limit = 50): array
    {
        $builder = $this->builder();
        $builder->where("((sender_id = {$userId1} AND receiver_id = {$userId2}) OR (sender_id = {$userId2} AND receiver_id = {$userId1}))")
            ->orderBy('id', 'ASC')
            ->limit($limit);

        return $builder->get()->getResultArray();
    }

    /**
     * Mark unread messages sent by $otherUserId to $myUserId as read.
     */
    public function markAsRead(int $otherUserId, int $myUserId): void
    {
        $this->builder()
            ->where('sender_id', $otherUserId)
            ->where('receiver_id', $myUserId)
            ->where('is_read', 0)
            ->update(['is_read' => 1]);
    }

    /**
     * Check rate limit: max 15 messages in the last 60 seconds per sender.
     */
    public function isRateLimited(int $senderId, int $maxPerMinute = 15): bool
    {
        $oneMinuteAgo = date('Y-m-d H:i:s', strtotime('-1 minute'));
        $count = $this->where('sender_id', $senderId)
            ->where('created_at >=', $oneMinuteAgo)
            ->countAllResults();

        return $count >= $maxPerMinute;
    }

    /**
     * Total unread DM count for navigation badge.
     */
    public function getTotalUnread(int $userId): int
    {
        return $this->where('receiver_id', $userId)
            ->where('is_read', 0)
            ->countAllResults();
    }
}
