<?php

namespace App\Models;

use CodeIgniter\Model;

class NotificationModel extends Model
{
    protected $table            = 'notifications';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'user_id',
        'type',
        'message',
        'data',
        'is_read',
        'created_at',
        'updated_at',
    ];
    protected $useTimestamps = true;

    public function notify(int $userId, string $type, string $message, ?array $data = null): int
    {
        return (int) $this->insert([
            'user_id'    => $userId,
            'type'       => $type,
            'message'    => $message,
            'data'       => $data ? json_encode($data) : null,
            'is_read'    => 0,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public function getUnreadCount(int $userId): int
    {
        return $this->where('user_id', $userId)->where('is_read', 0)->countAllResults();
    }
}
