<?php

namespace App\Models;

use CodeIgniter\Model;

class ReviewModel extends Model
{
    protected $table            = 'reviews';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'user_id',
        'destination_slug',
        'trip_id',
        'rating',
        'title',
        'body',
        'visit_date',
        'helpful_count',
        'created_at',
        'updated_at',
    ];
    protected $useTimestamps = true;

    /**
     * Get reviews for a destination with user profile and helpful vote status.
     */
    public function getForDestination(string $slug, int $limit = 15, int $viewerId = 0): array
    {
        $db = \Config\Database::connect();
        $builder = $db->table('reviews')
            ->select('reviews.*, users.username, profiles.display_name, profiles.avatar')
            ->join('users', 'users.id = reviews.user_id')
            ->join('profiles', 'profiles.user_id = reviews.user_id', 'left')
            ->where('reviews.destination_slug', $slug)
            ->orderBy('reviews.helpful_count', 'DESC')
            ->orderBy('reviews.created_at', 'DESC')
            ->limit($limit);

        $results = $builder->get()->getResultArray();

        // Check voted reviews
        if ($viewerId > 0 && !empty($results)) {
            $reviewIds = array_column($results, 'id');
            $votedRows = $db->table('review_votes')
                ->where('user_id', $viewerId)
                ->whereIn('review_id', $reviewIds)
                ->get()->getResultArray();
            $votedMap = array_flip(array_column($votedRows, 'review_id'));

            foreach ($results as &$r) {
                $r['has_voted'] = isset($votedMap[$r['id']]);
            }
        } else {
            foreach ($results as &$r) {
                $r['has_voted'] = false;
            }
        }

        return $results;
    }

    /**
     * Rating distribution breakdown (5 star to 1 star) like TripAdvisor.
     */
    public function getRatingBreakdown(string $slug): array
    {
        $db = \Config\Database::connect();
        $counts = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];

        $rows = $db->table('reviews')
            ->select('rating, COUNT(id) as count')
            ->where('destination_slug', $slug)
            ->groupBy('rating')
            ->get()->getResultArray();

        $total = 0;
        $weightedSum = 0;
        foreach ($rows as $row) {
            $star = (int) $row['rating'];
            if (isset($counts[$star])) {
                $cnt = (int) $row['count'];
                $counts[$star] = $cnt;
                $total += $cnt;
                $weightedSum += ($star * $cnt);
            }
        }

        $avg = $total > 0 ? round($weightedSum / $total, 2) : 0.0;

        $percentages = [];
        foreach ($counts as $star => $count) {
            $percentages[$star] = $total > 0 ? round(($count / $total) * 100) : 0;
        }

        return [
            'counts'      => $counts,
            'percentages' => $percentages,
            'total'       => $total,
            'avg'         => $avg,
        ];
    }
}
