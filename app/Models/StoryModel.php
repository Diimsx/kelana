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
        'caption',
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

        // Followed user IDs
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

        $builder = $this->builder();
        $builder->select('stories.*, users.username, profiles.display_name, profiles.avatar')
            ->join('users', 'users.id = stories.user_id')
            ->join('profiles', 'profiles.user_id = stories.user_id', 'left')
            ->where('stories.created_at >=', $cutoff)
            ->whereIn('stories.user_id', $followedUserIds)
            ->whereNotIn('stories.user_id', $blockedUserIds)
            ->orderBy('stories.created_at', 'ASC');

        $stories = $builder->get()->getResultArray();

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
                'id'         => (int) $story['id'],
                'photo'      => $story['photo'],
                'caption'    => $story['caption'],
                'created_at' => $story['created_at'],
                'time_ago'   => $this->formatTimeAgo($story['created_at']),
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
