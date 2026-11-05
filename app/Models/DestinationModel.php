<?php

namespace App\Models;

use CodeIgniter\Model;

class DestinationModel extends Model
{
    protected $table            = 'destinations';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'slug',
        'name',
        'region',
        'category',
        'object',
        'photo',
        'tagline',
        'description',
        'best_season',
        'avg_cost_per_day',
        'avg_rating',
        'review_count',
        'highlights',
        'travel_tips',
        'created_at',
        'updated_at',
    ];
    protected $useTimestamps = true;

    /**
     * Get destinations with search, region, category filter, and sorting.
     */
    public function getFiltered(string $search = '', string $region = '', string $category = '', string $sort = 'popular', int $perPage = 9): array
    {
        $builder = $this;

        if (!empty($search)) {
            $builder = $builder->groupStart()
                ->like('name', $search)
                ->orLike('object', $search)
                ->orLike('tagline', $search)
                ->orLike('region', $search)
                ->groupEnd();
        }

        if (!empty($region) && $region !== 'Semua') {
            $builder = $builder->where('region', $region);
        }

        if (!empty($category) && $category !== 'Semua') {
            $builder = $builder->where('category', $category);
        }

        switch ($sort) {
            case 'rating':
                $builder = $builder->orderBy('avg_rating', 'DESC')->orderBy('review_count', 'DESC');
                break;
            case 'reviews':
                $builder = $builder->orderBy('review_count', 'DESC');
                break;
            case 'cheapest':
                $builder = $builder->orderBy('avg_cost_per_day', 'ASC');
                break;
            case 'name':
                $builder = $builder->orderBy('name', 'ASC');
                break;
            case 'popular':
            default:
                $builder = $builder->orderBy('avg_rating', 'DESC')->orderBy('review_count', 'DESC');
                break;
        }

        return $builder->paginate($perPage);
    }

    /**
     * Get destination by slug with json-decoded highlights & tips.
     */
    public function getBySlug(string $slug): ?array
    {
        $item = $this->where('slug', $slug)->first();
        if (!$item) {
            return null;
        }

        $item['highlights_list'] = !empty($item['highlights']) ? json_decode($item['highlights'], true) : [];
        $item['travel_tips_list'] = !empty($item['travel_tips']) ? json_decode($item['travel_tips'], true) : [];

        return $item;
    }

    /**
     * Recalculate and update avg_rating and review_count.
     */
    public function recalculateRating(string $slug): void
    {
        $db = \Config\Database::connect();
        $row = $db->table('reviews')
            ->select('COUNT(id) as cnt, AVG(rating) as avg_score')
            ->where('destination_slug', $slug)
            ->get()->getRow();

        $count = (int) ($row->cnt ?? 0);
        $avg   = $count > 0 ? round((float) $row->avg_score, 2) : 5.00;

        $this->where('slug', $slug)->set([
            'review_count' => $count,
            'avg_rating'   => $avg,
        ])->update();
    }
}
