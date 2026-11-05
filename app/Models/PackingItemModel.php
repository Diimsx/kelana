<?php

namespace App\Models;

use CodeIgniter\Model;

class PackingItemModel extends Model
{
    protected $table            = 'packing_items';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'version_id',
        'category',
        'item_name',
        'created_at',
        'updated_at',
    ];
    protected $useTimestamps = true;

    public function getByVersion(int $versionId): array
    {
        return $this->where('version_id', $versionId)->findAll();
    }
}
