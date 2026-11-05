<?php

namespace App\Models;

use CodeIgniter\Model;

class SpendingItemModel extends Model
{
    protected $table            = 'spending_items';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'version_id',
        'category',
        'total_amount',
        'created_at',
        'updated_at',
    ];
    protected $useTimestamps = true;

    public function getByVersion(int $versionId): array
    {
        return $this->where('version_id', $versionId)->findAll();
    }
}
