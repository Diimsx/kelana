<?php

namespace App\Models;

use CodeIgniter\Model;

class ReportModel extends Model
{
    protected $table            = 'reports';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'reporter_id',
        'reported_user_id',
        'content_type',
        'content_id',
        'reason',
        'description',
        'content_snapshot',
        'status',
        'handled_by',
        'decision_note',
        'created_at',
        'updated_at',
    ];
    protected $useTimestamps = true;

    /**
     * Check if user has already reported this exact content.
     */
    public function hasReported(int $reporterId, string $contentType, int $contentId): bool
    {
        return $this->where('reporter_id', $reporterId)
            ->where('content_type', $contentType)
            ->where('content_id', $contentId)
            ->countAllResults() > 0;
    }

    public function getOpenReports(): array
    {
        return $this->select('reports.*, reporter.username as reporter_username, reported.username as reported_username')
            ->join('users as reporter', 'reporter.id = reports.reporter_id')
            ->join('users as reported', 'reported.id = reports.reported_user_id', 'left')
            ->whereIn('reports.status', ['open', 'escalated'])
            ->orderBy('reports.id', 'DESC')
            ->findAll();
    }
}
