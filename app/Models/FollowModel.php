<?php

namespace App\Models;

use CodeIgniter\Model;

class FollowModel extends Model
{
    protected $table            = 'follows';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'follower_id',
        'following_id',
        'status',
        'created_at',
        'updated_at',
    ];
    protected $useTimestamps = true;

    public function getFollowStatus(int $followerId, int $followingId): ?string
    {
        $row = $this->where('follower_id', $followerId)
            ->where('following_id', $followingId)
            ->first();

        return $row ? $row['status'] : null;
    }

    public function isFollowing(int $followerId, int $followingId): bool
    {
        return $this->where('follower_id', $followerId)
            ->where('following_id', $followingId)
            ->where('status', 'accepted')
            ->countAllResults() > 0;
    }

    public function removeMutualFollow(int $userA, int $userB): void
    {
        $this->where("(follower_id = {$userA} AND following_id = {$userB}) OR (follower_id = {$userB} AND following_id = {$userA})")
            ->delete();
    }

    public function getPendingRequests(int $userId): array
    {
        return $this->select('follows.*, profiles.display_name, users.username, profiles.avatar')
            ->join('users', 'users.id = follows.follower_id')
            ->join('profiles', 'profiles.user_id = users.id', 'left')
            ->where('follows.following_id', $userId)
            ->where('follows.status', 'pending')
            ->findAll();
    }

    public function getFollowers(int $userId): array
    {
        return $this->select('users.id, users.username, profiles.display_name, profiles.avatar')
            ->join('users', 'users.id = follows.follower_id')
            ->join('profiles', 'profiles.user_id = users.id', 'left')
            ->where('follows.following_id', $userId)
            ->where('follows.status', 'accepted')
            ->orderBy('follows.id', 'DESC')
            ->findAll();
    }

    public function getFollowing(int $userId): array
    {
        return $this->select('users.id, users.username, profiles.display_name, profiles.avatar')
            ->join('users', 'users.id = follows.following_id')
            ->join('profiles', 'profiles.user_id = users.id', 'left')
            ->where('follows.follower_id', $userId)
            ->where('follows.status', 'accepted')
            ->orderBy('follows.id', 'DESC')
            ->findAll();
    }
}
