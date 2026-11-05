<?php

namespace App\Models;

use CodeIgniter\Model;

class CommentModel extends Model
{
    protected $table            = 'comments';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'post_id',
        'user_id',
        'body',
        'created_at',
        'updated_at',
    ];
    protected $useTimestamps = true;

    public function getForPost(int $postId): array
    {
        return $this->select('comments.*, profiles.display_name, profiles.avatar, users.username')
            ->join('users', 'users.id = comments.user_id', 'left')
            ->join('profiles', 'profiles.user_id = users.id', 'left')
            ->where('comments.post_id', $postId)
            ->orderBy('comments.id', 'ASC')
            ->findAll();
    }
}
