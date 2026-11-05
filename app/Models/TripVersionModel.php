<?php

namespace App\Models;

use CodeIgniter\Model;

class TripVersionModel extends Model
{
    protected $table            = 'trip_versions';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $allowedFields    = [
        'trip_id',
        'version_no',
        'summary',
        'source',
        'model',
        'created_at',
        'updated_at',
    ];
    protected $useTimestamps = true;

    public function getLatestVersion(int $tripId): ?array
    {
        return $this->where('trip_id', $tripId)
            ->orderBy('version_no', 'DESC')
            ->first();
    }

    public function getVersion(int $tripId, int $versionNo): ?array
    {
        return $this->where('trip_id', $tripId)
            ->where('version_no', $versionNo)
            ->first();
    }

    public function getAllVersions(int $tripId): array
    {
        return $this->where('trip_id', $tripId)
            ->orderBy('version_no', 'DESC')
            ->findAll();
    }

    /**
     * Enforce maximum 10 versions per trip. Deletes oldest versions when count > 10.
     */
    public function pruneOldVersions(int $tripId, int $max = 10): void
    {
        $all = $this->where('trip_id', $tripId)
            ->orderBy('version_no', 'ASC')
            ->findAll();

        if (count($all) > $max) {
            $toDeleteCount = count($all) - $max;
            for ($i = 0; $i < $toDeleteCount; $i++) {
                $this->delete($all[$i]['id']);
            }
        }
    }
}
