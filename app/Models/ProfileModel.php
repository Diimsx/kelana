<?php

namespace App\Models;

use CodeIgniter\Model;

class ProfileModel extends Model
{
    protected $table            = 'profiles';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $allowedFields    = [
        'user_id',
        'display_name',
        'bio',
        'avatar',
        'is_private',
        'must_change_password',
        'created_at',
        'updated_at',
    ];
    protected $useTimestamps = true;

    public function getByUserId(int $userId): ?array
    {
        return $this->where('user_id', $userId)->first();
    }

    /**
     * Search users by username, display_name, or bio.
     * Excludes users who block or are blocked by $viewerId.
     */
    public function searchUsers(string $query, int $viewerId, int $limit = 20): array
    {
        $cleanQuery = trim(ltrim(trim($query), '@'));
        if ($cleanQuery === '') {
            return [];
        }

        $db = $this->db;

        // 1. Get blocked user IDs in both directions
        $blockRows = $db->table('blocks')
            ->select('blocked_id')
            ->where('blocker_id', $viewerId)
            ->get()->getResultArray();
        $blockedByRows = $db->table('blocks')
            ->select('blocker_id')
            ->where('blocked_id', $viewerId)
            ->get()->getResultArray();

        $excludedIds = array_unique(array_merge(
            array_column($blockRows, 'blocked_id'),
            array_column($blockedByRows, 'blocker_id')
        ));

        // 2. Query users and profiles
        $builder = $db->table('users')
            ->select('users.id, users.username, profiles.display_name, profiles.bio, profiles.avatar, profiles.is_private, profiles.created_at')
            ->join('profiles', 'profiles.user_id = users.id', 'left')
            ->groupStart()
                ->like('users.username', $cleanQuery)
                ->orLike('profiles.display_name', $cleanQuery)
                ->orLike('profiles.bio', $cleanQuery)
            ->groupEnd();

        if (! empty($excludedIds)) {
            $builder->whereNotIn('users.id', $excludedIds);
        }

        $builder->limit($limit);
        $results = $builder->get()->getResultArray();

        return $this->enrichUserData($results, $viewerId);
    }

    /**
     * Get active/popular users to discover on the Traveler tab.
     */
    public function getDiscoverUsers(int $viewerId, int $limit = 20): array
    {
        $db = $this->db;

        $blockRows = $db->table('blocks')
            ->select('blocked_id')
            ->where('blocker_id', $viewerId)
            ->get()->getResultArray();
        $blockedByRows = $db->table('blocks')
            ->select('blocker_id')
            ->where('blocked_id', $viewerId)
            ->get()->getResultArray();

        $excludedIds = array_unique(array_merge(
            [$viewerId],
            array_column($blockRows, 'blocked_id'),
            array_column($blockedByRows, 'blocker_id')
        ));

        $builder = $db->table('users')
            ->select('users.id, users.username, profiles.display_name, profiles.bio, profiles.avatar, profiles.is_private, profiles.created_at')
            ->join('profiles', 'profiles.user_id = users.id', 'left');

        if (! empty($excludedIds)) {
            $builder->whereNotIn('users.id', $excludedIds);
        }

        $builder->orderBy('users.id', 'DESC')->limit($limit);
        $results = $builder->get()->getResultArray();

        return $this->enrichUserData($results, $viewerId);
    }

    /**
     * Enrich users with follow status, follower counts, and post counts.
     */
    protected function enrichUserData(array $results, int $viewerId): array
    {
        if (empty($results)) {
            return [];
        }

        $db = $this->db;
        $userIds = array_map('intval', array_column($results, 'id'));

        // Follow status for viewerId
        $followRows = $db->table('follows')
            ->where('follower_id', $viewerId)
            ->whereIn('following_id', $userIds)
            ->get()->getResultArray();

        $followMap = [];
        foreach ($followRows as $fr) {
            $followMap[(int) $fr['following_id']] = $fr['status'];
        }

        // Follower counts
        $followerCounts = $db->table('follows')
            ->select('following_id, COUNT(*) as cnt')
            ->whereIn('following_id', $userIds)
            ->where('status', 'accepted')
            ->groupBy('following_id')
            ->get()->getResultArray();

        $countMap = [];
        foreach ($followerCounts as $fc) {
            $countMap[(int) $fc['following_id']] = (int) $fc['cnt'];
        }

        // Post counts
        $postCounts = $db->table('posts')
            ->select('user_id, COUNT(*) as cnt')
            ->whereIn('user_id', $userIds)
            ->groupBy('user_id')
            ->get()->getResultArray();

        $postMap = [];
        foreach ($postCounts as $pc) {
            $postMap[(int) $pc['user_id']] = (int) $pc['cnt'];
        }

        foreach ($results as &$user) {
            $uId = (int) $user['id'];
            $user['is_self'] = ($uId === $viewerId);
            $user['follow_status'] = $followMap[$uId] ?? null; // 'accepted', 'pending', or null
            $user['followers_count'] = $countMap[$uId] ?? 0;
            $user['posts_count'] = $postMap[$uId] ?? 0;
            $user['display_name'] = ! empty($user['display_name']) ? $user['display_name'] : $user['username'];
        }
        unset($user);

        return $results;
    }
}
