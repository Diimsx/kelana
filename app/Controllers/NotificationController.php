<?php

namespace App\Controllers;

use App\Models\FollowModel;
use App\Models\NotificationModel;

class NotificationController extends BaseController
{
    protected NotificationModel $notifModel;
    protected FollowModel $followModel;

    public function __construct()
    {
        $this->notifModel  = new NotificationModel();
        $this->followModel = new FollowModel();
    }

    public function index()
    {
        $userId = auth()->id();
        $notifications = $this->notifModel->where('user_id', $userId)
            ->orderBy('id', 'DESC')
            ->findAll(30);

        $pendingRequests = $this->followModel->getPendingRequests($userId);

        // Mark all as read
        $this->notifModel->where('user_id', $userId)->where('is_read', 0)->set(['is_read' => 1])->update();

        return view('notifications/index', [
            'title'           => 'Notifikasi - KELANA',
            'notifications'   => $notifications,
            'pendingRequests' => $pendingRequests,
        ]);
    }

    public function accept(int $followId)
    {
        $userId = auth()->id();
        $follow = $this->followModel->where('id', $followId)->where('following_id', $userId)->first();

        if ($follow) {
            $this->followModel->update($followId, ['status' => 'accepted']);

            $this->notifModel->notify(
                $follow['follower_id'],
                'follow_accepted',
                auth()->user()->username . ' menerima permintaan mengikuti Anda.'
            );
        }

        return redirect()->back()->with('message', 'Permintaan mengikuti diterima.');
    }

    public function reject(int $followId)
    {
        $userId = auth()->id();
        $this->followModel->where('id', $followId)->where('following_id', $userId)->delete();

        return redirect()->back()->with('message', 'Permintaan mengikuti ditolak.');
    }
}
