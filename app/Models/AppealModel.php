<?php

namespace App\Models;

use CodeIgniter\Model;

class AppealModel extends Model
{
    protected $table            = 'appeals';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'user_id',
        'sanction_id',
        'reason',
        'status',
        'decision_note',
        'decided_by',
        'created_at',
        'updated_at',
    ];
    protected $useTimestamps = true;

    public function getPendingAppeals(): array
    {
        return $this->select('appeals.*, users.username, auth_identities.secret as email, sanctions.type as sanction_type, sanctions.reason as sanction_reason')
            ->join('users', 'users.id = appeals.user_id')
            ->join('auth_identities', 'auth_identities.user_id = users.id AND auth_identities.type = \'email_password\'', 'left')
            ->join('sanctions', 'sanctions.id = appeals.sanction_id')
            ->where('appeals.status', 'pending')
            ->orderBy('appeals.id', 'DESC')
            ->findAll();
    }
}
