<?php

namespace App\Controllers;

use App\Models\AuditLogModel;
use App\Models\CommentModel;
use App\Models\NotificationModel;
use App\Models\PostModel;
use App\Models\ReportModel;
use App\Models\SanctionModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\Shield\Models\UserModel;

class ModeratorController extends BaseController
{
    protected ReportModel $reportModel;
    protected SanctionModel $sanctionModel;
    protected AuditLogModel $auditLog;

    public function __construct()
    {
        $this->reportModel   = new ReportModel();
        $this->sanctionModel = new SanctionModel();
        $this->auditLog      = new AuditLogModel();
    }

    public function index()
    {
        $reports = $this->reportModel->getOpenReports();

        $historyReports = $this->reportModel
            ->select('reports.*, reporter.username as reporter_username, reported.username as reported_username, handler.username as handler_username')
            ->join('users as reporter', 'reporter.id = reports.reporter_id')
            ->join('users as reported', 'reported.id = reports.reported_user_id', 'left')
            ->join('users as handler', 'handler.id = reports.handled_by', 'left')
            ->whereIn('reports.status', ['handled', 'dismissed'])
            ->orderBy('reports.updated_at', 'DESC')
            ->findAll(30);

        $sanctions = $this->sanctionModel
            ->select('sanctions.*, users.username as sanctioned_username, issuer.username as issuer_username')
            ->join('users', 'users.id = sanctions.user_id')
            ->join('users as issuer', 'issuer.id = sanctions.issued_by', 'left')
            ->orderBy('sanctions.id', 'DESC')
            ->findAll(30);

        return view('moderator/index', [
            'title'          => 'Panel Moderasi Komunitas - KELANA',
            'reports'        => $reports,
            'historyReports' => $historyReports,
            'sanctions'      => $sanctions,
        ]);
    }

    public function handleAction(int $id)
    {
        $moderatorId = auth()->id();
        $report = $this->reportModel->find($id);

        if (! $report) {
            throw PageNotFoundException::forPageNotFound('Laporan tidak ditemukan.');
        }

        $decision = $this->request->getPost('decision'); // dismiss, warning, suspend, escalate
        $decisionNote = trim((string) $this->request->getPost('decision_note'));

        if (empty($decisionNote)) {
            return redirect()->back()->with('error', 'Catatan keputusan wajib diisi untuk keperluan audit log.');
        }

        $userModel = model(UserModel::class);
        $reportedUser = $report['reported_user_id'] ? $userModel->findById($report['reported_user_id']) : null;

        // Check authority: Moderator cannot sanction Moderator or Super Admin
        if ($reportedUser && in_array($decision, ['warning', 'suspend'], true)) {
            if ($reportedUser->inGroup('moderator', 'superadmin') && ! auth()->user()->inGroup('superadmin')) {
                return redirect()->back()->with('error', 'Moderator tidak berwenang memberikan sanksi kepada sesama Moderator atau Super Admin. Silakan eskalasikan.');
            }
        }

        $db = \Config\Database::connect();
        $db->transStart();

        if ($decision === 'dismiss') {
            $this->reportModel->update($id, [
                'status'        => 'dismissed',
                'handled_by'    => $moderatorId,
                'decision_note' => $decisionNote,
            ]);
            $this->auditLog->record($moderatorId, 'DISMISS_REPORT', 'report', $id, $decisionNote);

        } elseif ($decision === 'escalate') {
            $this->reportModel->update($id, [
                'status'        => 'escalated',
                'handled_by'    => $moderatorId,
                'decision_note' => $decisionNote,
            ]);
            $this->auditLog->record($moderatorId, 'ESCALATE_REPORT', 'report', $id, $decisionNote);

        } elseif ($decision === 'warning') {
            // Level 1: Delete content & issue warning
            if ($report['content_type'] === 'post') {
                $postModel = new PostModel();
                $postModel->delete($report['content_id']);
            } elseif ($report['content_type'] === 'comment') {
                $commentModel = new CommentModel();
                $commentModel->delete($report['content_id']);
            }

            if ($report['reported_user_id']) {
                $this->sanctionModel->insert([
                    'user_id'   => $report['reported_user_id'],
                    'report_id' => $id,
                    'type'      => 'warning',
                    'days'      => null,
                    'reason'    => $decisionNote,
                    'issued_by' => $moderatorId,
                    'end_at'    => null,
                ]);

                $notif = new NotificationModel();
                $notif->notify($report['reported_user_id'], 'warning', 'Peringatan Moderasi: Konten Anda dihapus karena melanggar pedoman komunitas: ' . $decisionNote);
            }

            $this->reportModel->update($id, [
                'status'        => 'handled',
                'handled_by'    => $moderatorId,
                'decision_note' => $decisionNote,
            ]);
            $this->auditLog->record($moderatorId, 'SANCTION_LEVEL_1_WARNING', 'report', $id, $decisionNote);

        } elseif ($decision === 'suspend') {
            // Level 2: Suspend 1-30 days
            $days = min(30, max(1, (int) $this->request->getPost('days')));
            $endAt = date('Y-m-d H:i:s', strtotime("+{$days} days"));

            if ($report['reported_user_id']) {
                $this->sanctionModel->insert([
                    'user_id'   => $report['reported_user_id'],
                    'report_id' => $id,
                    'type'      => 'suspend',
                    'days'      => $days,
                    'reason'    => $decisionNote,
                    'issued_by' => $moderatorId,
                    'end_at'    => $endAt,
                ]);
            }

            $this->reportModel->update($id, [
                'status'        => 'handled',
                'handled_by'    => $moderatorId,
                'decision_note' => "Suspend {$days} hari: {$decisionNote}",
            ]);
            $this->auditLog->record($moderatorId, 'SANCTION_LEVEL_2_SUSPEND', 'report', $id, "Suspend {$days} hari: {$decisionNote}");
        }

        $db->transComplete();

        return redirect()->to('/moderator')->with('message', 'Tindakan moderasi berhasil diterapkan dan dicatat di audit log.');
    }

    /**
     * Cancel / Lift a sanction (batalkan suspend / cabut sanksi).
     */
    public function cancelSanction(int $id)
    {
        $moderatorId = auth()->id();
        $sanction = $this->sanctionModel->find($id);

        if (! $sanction) {
            return redirect()->to('/moderator')->with('error', 'Sanksi tidak ditemukan.');
        }

        $reason = trim((string) $this->request->getPost('cancel_reason')) ?: 'Dibatalkan oleh moderator';

        $db = \Config\Database::connect();
        $db->transStart();

        // Delete the sanction to restore user access immediately
        $this->sanctionModel->delete($id);

        // Record in audit log
        $this->auditLog->record(
            $moderatorId,
            'CANCEL_SANCTION',
            'sanction',
            $id,
            "Sanksi {$sanction['type']} untuk user #{$sanction['user_id']} dibatalkan: {$reason}"
        );

        // Notify the user that their sanction has been lifted
        try {
            $notif = new NotificationModel();
            $notif->notify(
                (int) $sanction['user_id'],
                'sanction_lifted',
                "Sanksi akun Anda telah dicabut oleh moderator: {$reason}",
                ['url' => site_url('/feed')]
            );
        } catch (\Throwable $e) {}

        $db->transComplete();

        return redirect()->to('/moderator')->with('message', 'Sanksi berhasil dibatalkan. Pengguna telah dapat beraktivitas kembali.');
    }
}
