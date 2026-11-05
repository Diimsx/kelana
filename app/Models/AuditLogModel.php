<?php

namespace App\Models;

use CodeIgniter\Model;

class AuditLogModel extends Model
{
    protected $table            = 'audit_logs';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'actor_id',
        'action',
        'target_type',
        'target_id',
        'note',
        'ip_address',
        'created_at',
    ];
    protected $useTimestamps = false;

    public function record(int $actorId, string $action, string $targetType, ?int $targetId = null, ?string $note = null): void
    {
        $this->insert([
            'actor_id'    => $actorId,
            'action'      => $action,
            'target_type' => $targetType,
            'target_id'   => $targetId,
            'note'        => $note,
            'ip_address'  => service('request')->getIPAddress(),
            'created_at'  => date('Y-m-d H:i:s'),
        ]);
    }

    public function getLogs(int $limit = 50): array
    {
        return $this->select('audit_logs.*, users.username as actor_username')
            ->join('users', 'users.id = audit_logs.actor_id', 'left')
            ->orderBy('audit_logs.id', 'DESC')
            ->findAll($limit);
    }
}
