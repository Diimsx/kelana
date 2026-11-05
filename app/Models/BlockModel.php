<?php

namespace App\Models;

use CodeIgniter\Model;

class BlockModel extends Model
{
    protected $table            = 'blocks';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'blocker_id',
        'blocked_id',
        'created_at',
    ];
    protected $useTimestamps = false;

    /**
     * Checks if either user has blocked the other (two-way block rule).
     */
    public function isBlocked(int $userA, int $userB): bool
    {
        return $this->where("(blocker_id = {$userA} AND blocked_id = {$userB}) OR (blocker_id = {$userB} AND blocked_id = {$userA})")
            ->countAllResults() > 0;
    }

    public function getBlockedUsers(int $userId): array
    {
        return $this->select('blocks.*, profiles.display_name, users.username, profiles.avatar')
            ->join('users', 'users.id = blocks.blocked_id')
            ->join('profiles', 'profiles.user_id = users.id', 'left')
            ->where('blocks.blocker_id', $userId)
            ->findAll();
    }
}
