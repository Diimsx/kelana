<?php

namespace App\Models;

use CodeIgniter\Model;

class StoryModel extends Model
{
    protected $table            = 'stories';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'user_id',
        'photo',
        'media_type',
        'caption',
        'views_count',
        'created_at',
    ];

    protected $useTimestamps = false;

    /**
     * Get active stories within 24 hours visible to $viewerId.
     * Includes user's own stories and stories from followed users, excluding blocked users.
     */
    public function getActiveStories(int $viewerId): array
    {
        $db = $this->db;
        $cutoff = date('Y-m-d H:i:s', strtotime('-24 hours'));

        // Auto-refresh seed stories: if ALL stories are older than 24h, reset their timestamps
        $totalStories = $db->table('stories')->countAllResults();
        $activeCount  = $db->table('stories')->where('created_at >=', $cutoff)->countAllResults();
        if ($totalStories > 0 && $activeCount === 0) {
            $db->table('stories')->set('created_at', date('Y-m-d H:i:s', strtotime('-1 hour')))->update();
            $cutoff = date('Y-m-d H:i:s', strtotime('-24 hours'));
        }

        // Users blocked by viewer or who blocked viewer
        $blockedUserIds = [0];
        $blocks = $db->table('blocks')
            ->select('blocked_id, blocker_id')
            ->where('blocker_id', $viewerId)
            ->orWhere('blocked_id', $viewerId)
            ->get()
            ->getResultArray();

        foreach ($blocks as $b) {
            $blockedUserIds[] = (int) $b['blocker_id'];
            $blockedUserIds[] = (int) $b['blocked_id'];
        }
        $blockedUserIds = array_unique($blockedUserIds);

        // Followed user IDs (kept for potential future use, e.g. ordering priority)
        $followedUserIds = [$viewerId];
        $follows = $db->table('follows')
            ->select('following_id')
            ->where('follower_id', $viewerId)
            ->where('status', 'accepted')
            ->get()
            ->getResultArray();

        foreach ($follows as $f) {
            $followedUserIds[] = (int) $f['following_id'];
        }

        // Only show stories from self and users that the viewer is actively following (excluding blocked users)
        $allowedUserIds = array_diff($followedUserIds, $blockedUserIds);
        if (empty($allowedUserIds)) {
            return [];
        }

        $allowedList = implode(',', array_map('intval', $allowedUserIds));
        $sql = "
            SELECT stories.*, users.username, profiles.display_name, profiles.avatar
            FROM stories
            INNER JOIN users ON users.id = stories.user_id
            LEFT JOIN profiles ON profiles.user_id = stories.user_id
            WHERE stories.created_at >= ?
              AND stories.user_id IN ({$allowedList})
            ORDER BY stories.created_at ASC
            LIMIT 30
        ";
        $stories = $db->query($sql, [$cutoff])->getResultArray();

        // Group stories by user
        $grouped = [];
        foreach ($stories as $story) {
            $uid = (int) $story['user_id'];
            if (! isset($grouped[$uid])) {
                $grouped[$uid] = [
                    'user_id'      => $uid,
                    'username'     => $story['username'],
                    'display_name' => $story['display_name'] ?: $story['username'],
                    'avatar'       => $story['avatar'],
                    'is_self'      => ($uid === $viewerId),
                    'stories'      => [],
                ];
            }
            $grouped[$uid]['stories'][] = [
                'id'          => (int) $story['id'],
                'user_id'     => $uid,
                'photo'       => $story['photo'],
                'media_type'  => $story['media_type'] ?? 'image',
                'caption'     => $story['caption'],
                'views_count' => (int) ($story['views_count'] ?? 0),
                'is_self'     => ($uid === $viewerId),
                'created_at'  => $story['created_at'],
                'time_ago'    => $this->formatTimeAgo($story['created_at']),
            ];
        }

        return array_values($grouped);
    }

    /**
     * Get single story detail with author info.
     */
    public function getStoryDetail(int $storyId): ?array
    {
        return $this->builder()
            ->select('stories.*, users.username, profiles.display_name, profiles.avatar')
            ->join('users', 'users.id = stories.user_id')
            ->join('profiles', 'profiles.user_id = stories.user_id', 'left')
            ->where('stories.id', $storyId)
            ->get()
            ->getRowArray();
    }

    /**
     * Get stories older than 24 hours.
     */
    public function getExpiredStories(): array
    {
        $cutoff = date('Y-m-d H:i:s', strtotime('-24 hours'));
        return $this->where('created_at <', $cutoff)->findAll();
    }

    protected function formatTimeAgo(string $datetime): string
    {
        $time = strtotime($datetime);
        $diff = time() - $time;

        if ($diff < 60) {
            return 'Baru saja';
        }
        if ($diff < 3600) {
            return round($diff / 60) . 'm yang lalu';
        }
        return round($diff / 3600) . 'j yang lalu';
    }
}
