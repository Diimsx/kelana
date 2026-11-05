<?php

namespace App\Controllers;

use App\Models\AuditLogModel;
use App\Models\CommentModel;
use App\Models\PostModel;
use App\Models\ReportModel;

class ReportController extends BaseController
{
    public function create()
    {
        $reporterId = auth()->id();
        $contentType = $this->request->getPost('content_type');
        $contentId = (int) $this->request->getPost('content_id');
        $reason = trim((string) $this->request->getPost('reason'));
        $description = trim((string) $this->request->getPost('description'));

        if (empty($reason)) {
            return redirect()->back()->with('error', 'Alasan laporan harus diisi.');
        }

        $reportModel = new ReportModel();
        if ($reportModel->hasReported($reporterId, $contentType, $contentId)) {
            return redirect()->back()->with('error', 'Anda sudah pernah melaporkan konten ini sebelumnya.');
        }

        $reportedUserId = null;
        $snapshot = null;

        if ($contentType === 'post') {
            $postModel = new PostModel();
            $post = $postModel->find($contentId);
            if ($post) {
                $reportedUserId = $post['user_id'];
                $snapshot = json_encode($post);
            }
        } elseif ($contentType === 'comment') {
            $commentModel = new CommentModel();
            $comment = $commentModel->find($contentId);
            if ($comment) {
                $reportedUserId = $comment['user_id'];
                $snapshot = json_encode($comment);
            }
        }

        $reportModel->insert([
            'reporter_id'      => $reporterId,
            'reported_user_id' => $reportedUserId,
            'content_type'     => $contentType,
            'content_id'       => $contentId,
            'reason'           => $reason,
            'description'      => $description,
            'content_snapshot' => $snapshot,
            'status'           => 'open',
        ]);

        return redirect()->back()->with('message', 'Laporan Anda telah diterima dan akan ditinjau oleh tim moderasi.');
    }
}
