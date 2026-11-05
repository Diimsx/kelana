<?php

namespace App\Models;

use CodeIgniter\Model;

class LikeModel extends Model
{
    protected $table            = 'likes';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'post_id',
        'user_id',
        'created_at',
    ];
    protected $useTimestamps = false;

    public function toggleLike(int $postId, int $userId): bool
    {
        $existing = $this->where('post_id', $postId)->where('user_id', $userId)->first();
        if ($existing) {
            $this->delete($existing['id']);
            return false; // unliked
        }

        $this->insert([
            'post_id'    => $postId,
            'user_id'    => $userId,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        return true; // liked
    }
}
