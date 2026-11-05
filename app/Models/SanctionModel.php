<?php

namespace App\Models;

use CodeIgniter\Model;

class SanctionModel extends Model
{
    protected $table            = 'sanctions';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'user_id',
        'report_id',
        'type',
        'days',
        'reason',
        'issued_by',
        'end_at',
        'created_at',
        'updated_at',
    ];
    protected $useTimestamps = true;

    /**
     * Check if user currently has an active suspension or ban.
     */
    public function getActiveSanction(int $userId): ?array
    {
        $now = date('Y-m-d H:i:s');

        // Check active permanent ban
        $ban = $this->where('user_id', $userId)
            ->where('type', 'ban')
            ->orderBy('id', 'DESC')
            ->first();

        if ($ban) {
            return $ban;
        }

        // Check active suspension
        $suspend = $this->where('user_id', $userId)
            ->where('type', 'suspend')
            ->where('end_at >', $now)
            ->orderBy('id', 'DESC')
            ->first();

        return $suspend;
    }
}
