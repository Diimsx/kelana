<?php

namespace App\Models;

use CodeIgniter\Model;

class LlmLogModel extends Model
{
    protected $table            = 'llm_logs';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'user_id',
        'trip_id',
        'provider',
        'model',
        'status',
        'prompt_tokens',
        'completion_tokens',
        'duration_ms',
        'error_message',
        'created_at',
    ];
    protected $useTimestamps = false;
}
