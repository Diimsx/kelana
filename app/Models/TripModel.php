<?php

namespace App\Models;

use CodeIgniter\Model;

class TripModel extends Model
{
    protected $table            = 'trips';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $allowedFields    = [
        'user_id',
        'destination',
        'start_date',
        'end_date',
        'start_time',
        'end_time',
        'budget',
        'currency',
        'people_count',
        'filters',
        'notes',
        'status',
        'is_public',
        'share_token',
        'forked_from_id',
        'fork_count',
        'created_at',
        'updated_at',
        'deleted_at',
    ];
    protected $useTimestamps = true;

    /**
     * IDOR-safe finder. Only returns trip if it belongs to $userId.
     */
    public function findForUser(int $id, int $userId): ?array
    {
        return $this->where('id', $id)->where('user_id', $userId)->first();
    }

    /**
     * Find trip for owner or accepted collaborator.
     * Attaches 'user_role' ('owner', 'editor', 'viewer') to trip array.
     */
    public function findForUserOrCollaborator(int $id, int $userId): ?array
    {
        $trip = $this->where('id', $id)->first();
        if (! $trip) {
            return null;
        }

        if ((int) $trip['user_id'] === $userId) {
            $trip['user_role'] = 'owner';
            return $trip;
        }

        $db = \Config\Database::connect();
        if ($db->tableExists('trip_collaborators')) {
            $collab = $db->table('trip_collaborators')
                ->where('trip_id', $id)
                ->where('user_id', $userId)
                ->where('status', 'accepted')
                ->get()->getRowArray();

            if ($collab) {
                $trip['user_role'] = $collab['role']; // 'editor' or 'viewer'
                $trip['collaborator_id'] = $collab['id'];
                return $trip;
            }
        }

        return null;
    }

    /**
     * Find a public trip by ID or share token.
     */
    public function findPublic(int $id): ?array
    {
        return $this->where('id', $id)->where('is_public', 1)->first();
    }

    /**
     * Find a trip by its unique share token.
     */
    public function findByShareToken(string $token): ?array
    {
        return $this->where('share_token', $token)->first();
    }

    /**
     * Get public trips for community exploration and inspiration.
     */
    public function getPublicTrips(int $limit = 6, ?string $destination = null): array
    {
        $builder = $this->select('trips.*, users.username, profiles.display_name, profiles.avatar')
            ->join('users', 'users.id = trips.user_id')
            ->join('profiles', 'profiles.user_id = trips.user_id', 'left')
            ->where('trips.is_public', 1)
            ->where('trips.status', 'done')
            ->where('trips.deleted_at', null);

        if (! empty($destination)) {
            $builder->like('trips.destination', $destination);
        }

        return $builder->orderBy('trips.fork_count', 'DESC')
            ->orderBy('trips.created_at', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();
    }

    /**
     * Get active trips for user with search and status filtering.
     */
    public function getForUser(int $userId, ?string $search = null, ?string $status = null, int $perPage = 10): array
    {
        $builder = $this->where('user_id', $userId);

        if (! empty($search)) {
            $builder->like('destination', $search);
        }

        if (! empty($status)) {
            $builder->where('status', $status);
        }

        return $builder->orderBy('id', 'DESC')->paginate($perPage);
    }

    /**
     * Get soft-deleted trips for user (Trash).
     */
    public function getTrashForUser(int $userId, int $perPage = 10): array
    {
        return $this->onlyDeleted()
            ->where('user_id', $userId)
            ->orderBy('deleted_at', 'DESC')
            ->paginate($perPage);
    }
}
