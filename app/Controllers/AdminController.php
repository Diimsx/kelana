<?php

namespace App\Controllers;

use App\Libraries\Llm\GeminiProvider;
use App\Models\AppealModel;
use App\Models\AuditLogModel;
use App\Models\LlmLogModel;
use App\Models\ReportModel;
use App\Models\SanctionModel;
use App\Models\TripModel;
use CodeIgniter\Shield\Models\UserModel;
use Exception;

class AdminController extends BaseController
{
    protected AuditLogModel $auditLog;
    protected SanctionModel $sanctionModel;
    protected AppealModel $appealModel;
    protected UserModel $userModel;

    public function __construct()
    {
        $this->auditLog      = new AuditLogModel();
        $this->sanctionModel = new SanctionModel();
        $this->appealModel   = new AppealModel();
        $this->userModel     = model(UserModel::class);
    }

    /**
     * Super Admin Dashboard.
     */
    public function dashboard()
    {
        $tripModel = new TripModel();
        $reportModel = new ReportModel();
        $llmLogModel = new LlmLogModel();

        $totalUsers = $this->userModel->countAllResults();
        $totalTrips = $tripModel->countAllResults();
        $openReports = $reportModel->whereIn('status', ['open', 'escalated'])->countAllResults();
        $totalLlmCalls = $llmLogModel->countAllResults();
        $recentLlmCalls = $llmLogModel->orderBy('id', 'DESC')->findAll(6);

        $db = \Config\Database::connect();
        $modeRow = $db->table('settings')->where('class', 'Kelana')->where('key', 'llm_mode')->get()->getRow();
        $quotaRow = $db->table('settings')->where('class', 'Kelana')->where('key', 'daily_quota')->get()->getRow();

        $llmMode = $modeRow ? $modeRow->value : 'gemini';
        $dailyQuota = $quotaRow ? (int) $quotaRow->value : 5;
        $pendingAppealsCount = $this->appealModel->where('status', 'pending')->countAllResults();

        return view('admin/dashboard', [
            'title'               => 'Super Admin Dashboard - KELANA',
            'totalUsers'          => $totalUsers,
            'totalTrips'          => $totalTrips,
            'openReports'         => $openReports,
            'totalLlmCalls'       => $totalLlmCalls,
            'recentLlmCalls'      => $recentLlmCalls,
            'llmMode'             => $llmMode,
            'dailyQuota'          => $dailyQuota,
            'pendingAppealsCount' => $pendingAppealsCount,
        ]);
    }

    /**
     * Settings Page.
     */
    public function settings()
    {
        $db = \Config\Database::connect();
        $modeRow = $db->table('settings')->where('class', 'Kelana')->where('key', 'llm_mode')->get()->getRow();
        $quotaRow = $db->table('settings')->where('class', 'Kelana')->where('key', 'daily_quota')->get()->getRow();

        $apiKey = (string) (getenv('llm.gemini.apiKey') ?: '');
        $hasKey = ! empty(trim($apiKey));
        $model = (string) (getenv('llm.gemini.model') ?: 'gemini-1.5-flash');

        return view('admin/settings', [
            'title'      => 'Pengaturan Sistem - KELANA Super Admin',
            'llmMode'    => $modeRow ? $modeRow->value : 'gemini',
            'dailyQuota' => $quotaRow ? (int) $quotaRow->value : 5,
            'hasKey'     => $hasKey,
            'model'      => $model,
        ]);
    }

    /**
     * Update settings.
     */
    public function updateSettings()
    {
        $adminId = auth()->id();
        $mode = $this->request->getPost('llm_mode') === 'mock' ? 'mock' : 'gemini';
        $quota = min(50, max(0, (int) $this->request->getPost('daily_quota')));

        $db = \Config\Database::connect();
        $settingsTable = $db->table('settings');

        // Update llm_mode
        $settingsTable->where('class', 'Kelana')->where('key', 'llm_mode')->set(['value' => $mode, 'updated_at' => date('Y-m-d H:i:s')])->update();

        // Update daily_quota
        $settingsTable->where('class', 'Kelana')->where('key', 'daily_quota')->set(['value' => (string) $quota, 'updated_at' => date('Y-m-d H:i:s')])->update();

        $this->auditLog->record($adminId, 'UPDATE_SETTINGS', 'settings', null, "LLM Mode: {$mode}, Daily Quota: {$quota}");

        return redirect()->to('/admin/settings')->with('message', 'Pengaturan sistem berhasil diperbarui.');
    }

    /**
     * Manage Users & Roles.
     */
    public function users()
    {
        $users = $this->userModel->orderBy('id', 'DESC')->paginate(15);

        return view('admin/users', [
            'title' => 'Kelola Pengguna & Peran - KELANA',
            'users' => $users,
            'pager' => $this->userModel->pager,
        ]);
    }

    /**
     * Toggle Moderator Role or Apply Permanent Ban.
     */
    public function updateUserStatus(int $userId)
    {
        $adminId = auth()->id();
        $user = $this->userModel->findById($userId);

        if (! $user) {
            return redirect()->back()->with('error', 'Pengguna tidak ditemukan.');
        }

        $action = $this->request->getPost('action'); // toggle_moderator, permanent_ban, lift_sanction
        $reason = trim((string) $this->request->getPost('reason'));

        if ($action === 'toggle_moderator') {
            if ($user->inGroup('moderator')) {
                $user->removeGroup('moderator');
                $this->auditLog->record($adminId, 'REVOKE_MODERATOR', 'user', $userId, 'Mencabut peran moderator');
                return redirect()->back()->with('message', 'Peran moderator dicabut dari @' . $user->username);
            } else {
                $user->addGroup('moderator');
                $this->auditLog->record($adminId, 'GRANT_MODERATOR', 'user', $userId, 'Memberikan peran moderator');
                return redirect()->back()->with('message', 'Peran moderator diberikan kepada @' . $user->username);
            }
        } elseif ($action === 'permanent_ban') {
            if (empty($reason)) {
                return redirect()->back()->with('error', 'Alasan ban permanen harus diisi.');
            }

            // Level 3 Sanction
            $this->sanctionModel->insert([
                'user_id'   => $userId,
                'report_id' => null,
                'type'      => 'ban',
                'days'      => null,
                'reason'    => $reason,
                'issued_by' => $adminId,
                'end_at'    => null,
            ]);

            $this->auditLog->record($adminId, 'SANCTION_LEVEL_3_PERMANENT_BAN', 'user', $userId, $reason);

            return redirect()->back()->with('message', 'Pengguna @' . $user->username . ' telah diban permanen.');
        } elseif ($action === 'lift_sanction') {
            // Delete active sanctions
            $this->sanctionModel->where('user_id', $userId)->delete();
            $this->auditLog->record($adminId, 'LIFT_SANCTIONS', 'user', $userId, 'Memulihkan akun pengguna');

            return redirect()->back()->with('message', 'Seluruh sanksi aktif pada pengguna telah dicabut.');
        }

        return redirect()->back();
    }

    /**
     * Escalations & Appeals.
     */
    public function appeals()
    {
        $pendingAppeals = $this->appealModel->getPendingAppeals();

        return view('admin/appeals', [
            'title'   => 'Eskalasi & Banding - KELANA Super Admin',
            'appeals' => $pendingAppeals,
        ]);
    }

    /**
     * Decide Appeal.
     */
    public function decideAppeal(int $id)
    {
        $adminId = auth()->id();
        $appeal = $this->appealModel->find($id);

        if (! $appeal) {
            return redirect()->back()->with('error', 'Banding tidak ditemukan.');
        }

        $decision = $this->request->getPost('decision'); // approve, reject
        $note = trim((string) $this->request->getPost('decision_note'));

        if (empty($note)) {
            return redirect()->back()->with('error', 'Catatan pertimbangan keputusan wajib diisi.');
        }

        $db = \Config\Database::connect();
        $db->transStart();

        if ($decision === 'approve') {
            $this->appealModel->update($id, [
                'status'        => 'approved',
                'decision_note' => $note,
                'decided_by'    => $adminId,
            ]);

            // Revoke the sanction
            $this->sanctionModel->delete($appeal['sanction_id']);
            $this->auditLog->record($adminId, 'APPROVE_APPEAL', 'appeal', $id, "Banding disetujui, sanksi dicabut: {$note}");
        } else {
            $this->appealModel->update($id, [
                'status'        => 'rejected',
                'decision_note' => $note,
                'decided_by'    => $adminId,
            ]);
            $this->auditLog->record($adminId, 'REJECT_APPEAL', 'appeal', $id, "Banding ditolak: {$note}");
        }

        $db->transComplete();

        try {
            $notif = new \App\Models\NotificationModel();
            if ($decision === 'approve') {
                $notif->notify((int)$appeal['user_id'], 'appeal_approved', "Permohonan banding Anda disetujui! Sanksi telah dicabut: {$note}", ['url' => site_url('/feed')]);
            } else {
                $notif->notify((int)$appeal['user_id'], 'appeal_rejected', "Permohonan banding Anda ditolak: {$note}", ['url' => site_url('/dashboard')]);
            }
        } catch (\Throwable $e) {}

        return redirect()->to('/admin/appeals')->with('message', 'Keputusan banding berhasil disimpan.');
    }

    /**
     * Immutable Audit Logs & LLM Logs.
     */
    public function logs()
    {
        $auditLogs = $this->auditLog->getLogs(50);
        $llmLogModel = new LlmLogModel();
        $llmLogs = $llmLogModel->orderBy('id', 'DESC')->findAll(50);

        return view('admin/logs', [
            'title'     => 'Audit Log & LLM Logs - KELANA Super Admin',
            'auditLogs' => $auditLogs,
            'llmLogs'   => $llmLogs,
        ]);
    }
}
