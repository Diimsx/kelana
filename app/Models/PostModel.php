<?php

namespace App\Models;

use CodeIgniter\Model;

class PostModel extends Model
{
    protected $table            = 'posts';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'user_id',
        'caption',
        'photo',
        'trip_snapshot',
        'hide_budget',
        'hide_dates',
        'created_at',
        'updated_at',
    ];
    protected $useTimestamps = true;

    /**
     * Get feed for viewer (own posts + posts from accepted following or public), with search support, excluding blocked users.
     */
    public function getFeed(int $viewerId, int $perPage = 10, ?string $search = null, string $tab = 'all'): array
    {
        $db = \Config\Database::connect();

        // Get blocked user IDs
        $blockedUserIds = [];
        $blockRows = $db->table('blocks')
            ->select('blocked_id, blocker_id')
            ->where('blocker_id', $viewerId)
            ->orWhere('blocked_id', $viewerId)
            ->get()->getResultArray();

        foreach ($blockRows as $b) {
            $blockedUserIds[] = ($b['blocker_id'] == $viewerId) ? $b['blocked_id'] : $b['blocker_id'];
        }
        $blockedUserIds = array_unique($blockedUserIds);

        // Get followed user IDs (accepted)
        $followingIds = [$viewerId];
        $followRows = $db->table('follows')
            ->select('following_id')
            ->where('follower_id', $viewerId)
            ->where('status', 'accepted')
            ->get()->getResultArray();

        foreach ($followRows as $f) {
            $followingIds[] = (int) $f['following_id'];
        }

        $builder = $this->select('posts.*, profiles.display_name, profiles.avatar, profiles.is_private, users.username, 
                (SELECT COUNT(*) FROM likes WHERE likes.post_id = posts.id) as likes_count,
                (SELECT COUNT(*) FROM likes WHERE likes.post_id = posts.id AND likes.user_id = ' . (int) $viewerId . ') as is_liked,
                (SELECT COUNT(*) FROM comments WHERE comments.post_id = posts.id) as comments_count')
            ->join('users', 'users.id = posts.user_id')
            ->join('profiles', 'profiles.user_id = users.id', 'left');

        if ($tab === 'following') {
            $builder->whereIn('posts.user_id', $followingIds);
        } else {
            // 'all': show posts from followed users OR public profiles
            $builder->groupStart()
                ->whereIn('posts.user_id', $followingIds)
                ->orWhere('profiles.is_private', 0)
                ->orWhere('profiles.is_private', null)
            ->groupEnd();
        }

        if (! empty($blockedUserIds)) {
            $builder->whereNotIn('posts.user_id', $blockedUserIds);
        }

        // Search in caption, username, display_name, or trip_snapshot destination
        if (! empty($search)) {
            $cleanSearch = trim($search);
            $builder->groupStart()
                ->like('posts.caption', $cleanSearch)
                ->orLike('users.username', $cleanSearch)
                ->orLike('profiles.display_name', $cleanSearch)
                ->orLike('posts.trip_snapshot', $cleanSearch)
            ->groupEnd();
        }

        return $builder->orderBy('posts.id', 'DESC')->paginate($perPage);
    }

    public function getPostDetail(int $postId, int $viewerId): ?array
    {
        return $this->select('posts.*, profiles.display_name, profiles.avatar, profiles.is_private, users.username,
                (SELECT COUNT(*) FROM likes WHERE likes.post_id = posts.id) as likes_count,
                (SELECT COUNT(*) FROM likes WHERE likes.post_id = posts.id AND likes.user_id = ' . (int) $viewerId . ') as is_liked,
                (SELECT COUNT(*) FROM comments WHERE comments.post_id = posts.id) as comments_count')
            ->join('users', 'users.id = posts.user_id')
            ->join('profiles', 'profiles.user_id = users.id', 'left')
            ->where('posts.id', $postId)
            ->first();
    }
}
