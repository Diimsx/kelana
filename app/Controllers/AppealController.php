<?php

namespace App\Controllers;

use App\Models\AppealModel;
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

        $appealModel->insert([
            'user_id'     => $userId,
            'sanction_id' => $activeSanction['id'],
            'reason'      => $reason,
            'status'      => 'pending',
        ]);

        return redirect()->back()->with('message', 'Permohonan banding Anda telah diajukan kepada Super Admin.');
    }
}
