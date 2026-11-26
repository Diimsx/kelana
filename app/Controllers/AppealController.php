<?php

namespace App\Controllers;

use App\Models\AppealModel;
use App\Models\NotificationModel;
use App\Models\SanctionModel;

class AppealController extends BaseController
{
    public function sanctioned()
    {
        $userId = auth()->id();
        $sanctionModel = new SanctionModel();
        $activeSanction = $sanctionModel->getActiveSanction($userId);

        if (! $activeSanction) {
            return redirect()->to('/dashboard');
        }

        $appealModel = new AppealModel();
        $existingAppeal = $appealModel->where('sanction_id', $activeSanction['id'])->first();

        return view('sanctions/index', [
            'title'          => 'Status Akun Dibatasi - KELANA',
            'sanction'       => $activeSanction,
            'existingAppeal' => $existingAppeal,
        ]);
    }

    public function submit()
    {
        $userId = auth()->id();
        $sanctionModel = new SanctionModel();
        $activeSanction = $sanctionModel->getActiveSanction($userId);

        if (! $activeSanction) {
            return redirect()->to('/dashboard');
        }

        $reason = trim((string) $this->request->getPost('reason'));
        if (empty($reason)) {
            return redirect()->back()->with('error', 'Alasan pengajuan banding harus diisi.');
        }

        $appealModel = new AppealModel();
        $existing = $appealModel->where('sanction_id', $activeSanction['id'])->first();

        if ($existing) {
            return redirect()->back()->with('error', 'Anda hanya dapat mengajukan 1 kali banding per sanksi.');
        }

        $appealId = $appealModel->insert([
            'user_id'     => $userId,
            'sanction_id' => $activeSanction['id'],
            'reason'      => $reason,
            'status'      => 'pending',
        ]);

        // Send notification to all superadmins
        try {
            $notifModel = new NotificationModel();
            $db = \Config\Database::connect();
            $superadmins = $db->table('auth_groups_users')->where('group', 'superadmin')->get()->getResultArray();
            $username = auth()->user()->username ?? 'Pengguna';
            foreach ($superadmins as $sa) {
                $notifModel->notify(
                    (int) $sa['user_id'],
                    'appeal_submitted',
                    "Pengguna @{$username} mengajukan permohonan banding atas sanksi akun.",
                    ['url' => site_url('/admin/appeals'), 'appeal_id' => $appealId]
                );
            }
        } catch (\Throwable $e) {
            log_message('error', 'Gagal kirim notif banding ke superadmin: ' . $e->getMessage());
        }

        return redirect()->back()->with('message', 'Permohonan banding Anda telah diajukan kepada Super Admin.');
    }
}
