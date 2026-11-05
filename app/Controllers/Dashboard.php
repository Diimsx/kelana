<?php

namespace App\Controllers;

use App\Libraries\Llm\LlmService;
use App\Models\PostModel;
use App\Models\ProfileModel;
use App\Models\TripModel;

class Dashboard extends BaseController
{
    public function index()
    {
        $userId = auth()->id();
        $tripModel = new TripModel();
        $profileModel = new ProfileModel();
        $postModel = new PostModel();
        $llmService = new LlmService();

        $profile = $profileModel->getByUserId($userId);
        $recentTrips = $tripModel->where('user_id', $userId)
            ->orderBy('id', 'DESC')
            ->findAll(6);

        $totalTrips = $tripModel->where('user_id', $userId)->countAllResults();
        $quotaStatus = $llmService->getQuotaStatus($userId);

        $db = \Config\Database::connect();
        $modeSetting = $db->table('settings')->where('class', 'Kelana')->where('key', 'llm_mode')->get()->getRow();
        $llmMode = $modeSetting ? $modeSetting->value : 'gemini';

        return view('dashboard/index', [
            'title'       => 'Dashboard - KELANA',
            'profile'     => $profile,
            'recentTrips' => $recentTrips,
            'totalTrips'  => $totalTrips,
            'quotaStatus' => $quotaStatus,
            'llmMode'     => $llmMode,
        ]);
    }
}
