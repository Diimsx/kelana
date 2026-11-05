<?php

namespace App\Models;

use CodeIgniter\Model;

class WorstCaseModel extends Model
{
    protected $table            = 'worst_cases';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'version_id',
        'scenario',
        'impact',
        'backup_plan',
        'created_at',
        'updated_at',
    ];
    protected $useTimestamps = true;

    public function getByVersion(int $versionId): array
    {
        return $this->where('version_id', $versionId)->findAll();
    }
}
