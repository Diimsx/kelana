<?php

namespace App\Models;

use CodeIgniter\Model;

class PostMediaModel extends Model
{
    protected $table            = 'post_media';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'post_id',
        'media_type',
        'media_path',
        'sort_order',
        'created_at',
    ];
    protected $useTimestamps = false;

    public function getByPostId(int $postId): array
    {
        return $this->where('post_id', $postId)
            ->orderBy('sort_order', 'ASC')
            ->findAll();
    }

    /**
     * Efficiently load media for multiple posts in a single query.
     */
    public function getMediaGroupedByPosts(array $postIds): array
    {
        if (empty($postIds)) {
            return [];
        }

        $rows = $this->whereIn('post_id', $postIds)
            ->orderBy('post_id', 'ASC')
            ->orderBy('sort_order', 'ASC')
            ->findAll();

        $grouped = [];
        foreach ($rows as $row) {
            $pid = (int) $row['post_id'];
            if (! isset($grouped[$pid])) {
                $grouped[$pid] = [];
            }
            $grouped[$pid][] = $row;
        }

        return $grouped;
    }
}
