<?php

namespace App\Models;

use CodeIgniter\Model;

class ReviewVoteModel extends Model
{
    protected $table            = 'review_votes';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'review_id',
        'user_id',
        'created_at',
    ];
    protected $useTimestamps = false;

    /**
     * Toggle helpful vote. Returns ['action' => 'voted'|'unvoted', 'helpful_count' => int]
     */
    public function toggleVote(int $reviewId, int $userId): array
    {
        $db = \Config\Database::connect();
        $existing = $this->where('review_id', $reviewId)->where('user_id', $userId)->first();

        $reviewModel = new ReviewModel();
        $review = $reviewModel->find($reviewId);
        if (!$review) {
            return ['status' => 'error', 'message' => 'Review tidak ditemukan'];
        }

        if ($existing) {
            $this->delete($existing['id']);
            $newCount = max(0, ((int) $review['helpful_count']) - 1);
            $reviewModel->update($reviewId, ['helpful_count' => $newCount]);
            return ['status' => 'success', 'action' => 'unvoted', 'helpful_count' => $newCount];
        } else {
            $this->insert([
                'review_id'  => $reviewId,
                'user_id'    => $userId,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
            $newCount = ((int) $review['helpful_count']) + 1;
            $reviewModel->update($reviewId, ['helpful_count' => $newCount]);
            return ['status' => 'success', 'action' => 'voted', 'helpful_count' => $newCount];
        }
    }
}
