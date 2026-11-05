<?php

namespace App\Controllers;

use App\Models\NotificationModel;
use App\Models\TripCollaboratorModel;
use App\Models\TripModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class CollaborationController extends BaseController
{
    protected TripCollaboratorModel $collabModel;
    protected TripModel $tripModel;
    protected NotificationModel $notifModel;

    public function __construct()
    {
        $this->collabModel = new TripCollaboratorModel();
        $this->tripModel   = new TripModel();
        $this->notifModel  = new NotificationModel();
    }

    /**
     * Show collaborators panel for a trip (AJAX partial or full page).
     */
    public function index(int $tripId)
    {
        $userId = auth()->id();
        $trip = $this->tripModel->findForUser($tripId, $userId);

        if (!$trip) {
            throw PageNotFoundException::forPageNotFound('Trip tidak ditemukan.');
        }

        $collaborators = $this->collabModel->getCollaborators($tripId);

        if ($this->request->isAJAX()) {
            return $this->response->setJSON([
                'collaborators' => $collaborators,
                'trip_id'       => $tripId,
            ]);
        }

        return view('collaboration/index', [
            'title'         => 'Kolaborator - ' . esc($trip['destination']),
            'trip'          => $trip,
            'collaborators' => $collaborators,
        ]);
    }

    /**
     * Invite a user to collaborate on a trip.
     */
    public function invite(int $tripId)
    {
        $userId = auth()->id();
        $trip = $this->tripModel->findForUser($tripId, $userId);

        if (!$trip) {
            throw PageNotFoundException::forPageNotFound('Trip tidak ditemukan.');
        }

        $usernameOrEmail = trim((string) $this->request->getPost('username'));
        $role = $this->request->getPost('role') ?? 'viewer';

        if (empty($usernameOrEmail)) {
            return $this->respondBack('Username tidak boleh kosong.', 'error');
        }

        if (!in_array($role, ['viewer', 'editor'])) {
            $role = 'viewer';
        }

        // Find user by username
        $db = \Config\Database::connect();
        $targetUser = $db->table('users')
            ->where('username', $usernameOrEmail)
            ->get()->getRowArray();

        if (!$targetUser) {
            // Try by email
            $identity = $db->table('auth_identities')
                ->where('secret', $usernameOrEmail)
                ->where('type', 'email_password')
                ->get()->getRowArray();

            if ($identity) {
                $targetUser = $db->table('users')
                    ->where('id', $identity['user_id'])
                    ->get()->getRowArray();
            }
        }

        if (!$targetUser) {
            return $this->respondBack('Pengguna dengan username/email tersebut tidak ditemukan.', 'error');
        }

        if ((int) $targetUser['id'] === $userId) {
            return $this->respondBack('Anda tidak bisa mengundang diri sendiri.', 'error');
        }

        $result = $this->collabModel->invite($tripId, (int) $targetUser['id'], $userId, $role);

        if ($result === false) {
            return $this->respondBack('Pengguna sudah diundang atau sedang berkolaborasi di trip ini.', 'error');
        }

        // Send notification to the invited user
        $roleLabel = $role === 'editor' ? 'Editor' : 'Viewer';
        $this->notifModel->notify(
            (int) $targetUser['id'],
            'collab_invite',
            "Anda diundang untuk berkolaborasi sebagai {$roleLabel} di trip {$trip['destination']}.",
            [
                'trip_id'         => $tripId,
                'collaborator_id' => $result,
                'invited_by'      => $userId,
                'destination'     => $trip['destination'],
                'role'            => $role,
            ]
        );

        return $this->respondBack("Undangan berhasil dikirim ke @{$targetUser['username']} sebagai {$roleLabel}!", 'message');
    }

    /**
     * Accept a collaboration invitation.
     */
    public function accept(int $collaboratorId)
    {
        $userId = auth()->id();

        $success = $this->collabModel->acceptInvite($collaboratorId, $userId);

        if (!$success) {
            return $this->respondBack('Undangan tidak ditemukan atau sudah diproses.', 'error');
        }

        // Get the collaboration details for notification
        $collab = $this->collabModel->find($collaboratorId);
        if ($collab) {
            $trip = $this->tripModel->find($collab['trip_id']);
            if ($trip) {
                $user = \Config\Database::connect()->table('users')
                    ->where('id', $userId)->get()->getRowArray();
                $username = $user['username'] ?? 'Traveler';

                $this->notifModel->notify(
                    $collab['invited_by'],
                    'collab_accepted',
                    "@{$username} menerima undangan kolaborasi di trip {$trip['destination']}.",
                    [
                        'trip_id'         => $collab['trip_id'],
                        'collaborator_id' => $collaboratorId,
                        'accepted_by'     => $userId,
                    ]
                );
            }
        }

        if ($this->request->isAJAX()) {
            return $this->response->setJSON(['success' => true, 'message' => 'Undangan diterima!']);
        }

        return redirect()->to(site_url("/trips/{$collab['trip_id']}"))->with('message', 'Anda berhasil bergabung sebagai kolaborator!');
    }

    /**
     * Reject a collaboration invitation.
     */
    public function reject(int $collaboratorId)
    {
        $userId = auth()->id();

        $success = $this->collabModel->rejectInvite($collaboratorId, $userId);

        if (!$success) {
            return $this->respondBack('Undangan tidak ditemukan atau sudah diproses.', 'error');
        }

        if ($this->request->isAJAX()) {
            return $this->response->setJSON(['success' => true, 'message' => 'Undangan ditolak.']);
        }

        return redirect()->to(site_url('/notifications'))->with('message', 'Undangan kolaborasi ditolak.');
    }

    /**
     * Remove a collaborator from a trip (owner only).
     */
    public function remove(int $tripId, int $collaboratorUserId)
    {
        $userId = auth()->id();
        $trip = $this->tripModel->findForUser($tripId, $userId);

        if (!$trip) {
            throw PageNotFoundException::forPageNotFound('Trip tidak ditemukan.');
        }

        $this->collabModel->removeCollaborator($tripId, $collaboratorUserId);

        // Notify removed user
        $this->notifModel->notify(
            $collaboratorUserId,
            'collab_removed',
            "Anda telah dikeluarkan dari kolaborasi trip {$trip['destination']}.",
            ['trip_id' => $tripId]
        );

        return $this->respondBack('Kolaborator berhasil dikeluarkan.', 'message');
    }

    /**
     * Update collaborator role (owner only).
     */
    public function updateRole(int $tripId, int $collaboratorId)
    {
        $userId = auth()->id();
        $trip = $this->tripModel->findForUser($tripId, $userId);

        if (!$trip) {
            throw PageNotFoundException::forPageNotFound('Trip tidak ditemukan.');
        }

        $newRole = $this->request->getPost('role');
        if (!in_array($newRole, ['viewer', 'editor'])) {
            return $this->respondBack('Role tidak valid.', 'error');
        }

        $collab = $this->collabModel->find($collaboratorId);
        if (!$collab || (int) $collab['trip_id'] !== $tripId) {
            return $this->respondBack('Kolaborator tidak ditemukan.', 'error');
        }

        $this->collabModel->updateRole($collaboratorId, $newRole);

        $roleLabel = $newRole === 'editor' ? 'Editor' : 'Viewer';

        // Notify user about role change
        $this->notifModel->notify(
            (int) $collab['user_id'],
            'collab_role_changed',
            "Role Anda di trip {$trip['destination']} diubah menjadi {$roleLabel}.",
            ['trip_id' => $tripId, 'new_role' => $newRole]
        );

        return $this->respondBack("Role kolaborator berhasil diubah menjadi {$roleLabel}.", 'message');
    }

    /**
     * Leave a collaboration (collaborator removes self).
     */
    public function leave(int $tripId)
    {
        $userId = auth()->id();

        $collab = $this->collabModel->where('trip_id', $tripId)
            ->where('user_id', $userId)
            ->where('status', 'accepted')
            ->first();

        if (!$collab) {
            return $this->respondBack('Anda bukan kolaborator di trip ini.', 'error');
        }

        $this->collabModel->removeCollaborator($tripId, $userId);

        $trip = $this->tripModel->find($tripId);
        if ($trip) {
            $user = \Config\Database::connect()->table('users')
                ->where('id', $userId)->get()->getRowArray();
            $username = $user['username'] ?? 'Traveler';

            $this->notifModel->notify(
                (int) $trip['user_id'],
                'collab_left',
                "@{$username} telah keluar dari kolaborasi trip {$trip['destination']}.",
                ['trip_id' => $tripId, 'user_id' => $userId]
            );
        }

        return redirect()->to(site_url('/trips'))->with('message', 'Anda telah keluar dari trip kolaborasi.');
    }

    /**
     * Helper to respond with redirect back + flash message.
     */
    private function respondBack(string $msg, string $type): \CodeIgniter\HTTP\RedirectResponse
    {
        return redirect()->back()->with($type, $msg);
    }
}
