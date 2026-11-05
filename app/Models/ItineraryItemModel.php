<?php

namespace App\Models;

use CodeIgniter\Model;

class ItineraryItemModel extends Model
{
    protected $table            = 'itinerary_items';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'version_id',
        'day',
        'time',
        'title',
        'location',
        'category',
        'estimated_cost',
        'notes',
        'sort_order',
        'is_manual',
        'created_at',
        'updated_at',
    ];
    protected $useTimestamps = true;

    public function getByVersion(int $versionId): array
    {
        return $this->where('version_id', $versionId)
            ->orderBy('day', 'ASC')
            ->orderBy('sort_order', 'ASC')
            ->orderBy('time', 'ASC')
            ->findAll();
    }
}
