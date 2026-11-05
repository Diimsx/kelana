<?php

namespace App\Models;

use CodeIgniter\Model;

class TripCollaboratorModel extends Model
{
    protected $table            = 'trip_collaborators';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'trip_id',
        'user_id',
        'invited_by',
        'role',
        'status',
        'invited_at',
        'accepted_at',
        'created_at',
        'updated_at',
    ];
    protected $useTimestamps = true;

    /**
     * Invite a user to collaborate on a trip.
     */
    public function invite(int $tripId, int $userId, int $invitedBy, string $role = 'viewer'): int|false
    {
        // Check if already invited
        $existing = $this->where('trip_id', $tripId)
            ->where('user_id', $userId)
            ->first();

        if ($existing) {
            // If rejected before, allow re-invite
            if ($existing['status'] === 'rejected') {
                $this->update($existing['id'], [
                    'role'       => $role,
                    'status'     => 'pending',
                    'invited_by' => $invitedBy,
                    'invited_at' => date('Y-m-d H:i:s'),
                ]);
                return (int) $existing['id'];
            }
            return false; // Already pending or accepted
        }

        return (int) $this->insert([
            'trip_id'    => $tripId,
            'user_id'    => $userId,
            'invited_by' => $invitedBy,
            'role'       => $role,
            'status'     => 'pending',
            'invited_at' => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Accept an invitation.
     */
    public function acceptInvite(int $collaboratorId, int $userId): bool
    {
        $collab = $this->where('id', $collaboratorId)
            ->where('user_id', $userId)
            ->where('status', 'pending')
            ->first();

        if (!$collab) {
            return false;
        }

        return $this->update($collaboratorId, [
            'status'      => 'accepted',
            'accepted_at' => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Reject an invitation.
     */
    public function rejectInvite(int $collaboratorId, int $userId): bool
    {
        $collab = $this->where('id', $collaboratorId)
            ->where('user_id', $userId)
            ->where('status', 'pending')
            ->first();

        if (!$collab) {
            return false;
        }

        return $this->update($collaboratorId, [
            'status' => 'rejected',
        ]);
    }

    /**
     * Get all collaborators for a trip (with user info).
     */
    public function getCollaborators(int $tripId): array
    {
        return $this->select('trip_collaborators.*, users.username, profiles.display_name, profiles.avatar')
            ->join('users', 'users.id = trip_collaborators.user_id')
            ->join('profiles', 'profiles.user_id = trip_collaborators.user_id', 'left')
            ->where('trip_collaborators.trip_id', $tripId)
            ->findAll();
    }

    /**
     * Get active (accepted) collaborators for a trip.
     */
    public function getActiveCollaborators(int $tripId): array
    {
        return $this->select('trip_collaborators.*, users.username, profiles.display_name, profiles.avatar')
            ->join('users', 'users.id = trip_collaborators.user_id')
            ->join('profiles', 'profiles.user_id = trip_collaborators.user_id', 'left')
            ->where('trip_collaborators.trip_id', $tripId)
            ->where('trip_collaborators.status', 'accepted')
            ->findAll();
    }

    /**
     * Check if user has access to trip (owner or accepted collaborator).
     */
    public function hasAccess(int $tripId, int $userId): bool
    {
        $collab = $this->where('trip_id', $tripId)
            ->where('user_id', $userId)
            ->where('status', 'accepted')
            ->first();

        return $collab !== null;
    }

    /**
     * Check if user can edit trip (owner or editor role).
     */
    public function canEdit(int $tripId, int $userId): bool
    {
        $collab = $this->where('trip_id', $tripId)
            ->where('user_id', $userId)
            ->where('status', 'accepted')
            ->where('role', 'editor')
            ->first();

        return $collab !== null;
    }

    /**
     * Get pending invitations for a user.
     */
    public function getPendingInvites(int $userId): array
    {
        return $this->select('trip_collaborators.*, trips.destination, trips.start_date, trips.end_date, inviter.username as inviter_username, inviter_profile.display_name as inviter_name')
            ->join('trips', 'trips.id = trip_collaborators.trip_id')
            ->join('users as inviter', 'inviter.id = trip_collaborators.invited_by')
            ->join('profiles as inviter_profile', 'inviter_profile.user_id = trip_collaborators.invited_by', 'left')
            ->where('trip_collaborators.user_id', $userId)
            ->where('trip_collaborators.status', 'pending')
            ->orderBy('trip_collaborators.invited_at', 'DESC')
            ->findAll();
    }

    /**
     * Get trips where user is a collaborator (accepted).
     */
    public function getCollaboratedTrips(int $userId): array
    {
        return $this->select('trips.*, trip_collaborators.role, owner.username as owner_username, owner_profile.display_name as owner_name, owner_profile.avatar as owner_avatar')
            ->join('trips', 'trips.id = trip_collaborators.trip_id')
            ->join('users as owner', 'owner.id = trips.user_id')
            ->join('profiles as owner_profile', 'owner_profile.user_id = trips.user_id', 'left')
            ->where('trip_collaborators.user_id', $userId)
            ->where('trip_collaborators.status', 'accepted')
            ->where('trips.deleted_at', null)
            ->orderBy('trips.start_date', 'ASC')
            ->findAll();
    }

    /**
     * Remove a collaborator from a trip.
     */
    public function removeCollaborator(int $tripId, int $userId): bool
    {
        return $this->where('trip_id', $tripId)
            ->where('user_id', $userId)
            ->delete();
    }

    /**
     * Update collaborator role.
     */
    public function updateRole(int $collaboratorId, string $role): bool
    {
        return $this->update($collaboratorId, ['role' => $role]);
    }
}
