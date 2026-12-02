<?php

namespace App\Models;

use CodeIgniter\I18n\Time;
use CodeIgniter\Model;

class PasswordResetModel extends Model
{
    protected $table            = 'password_resets';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $useTimestamps    = false;
    protected $allowedFields    = [
        'user_id',
        'email',
        'token_hash',
        'expires_at',
        'used_at',
        'requested_ip',
        'created_at',
    ];

    /**
     * Invalidate all unused reset tokens for a user or email before issuing a new one.
     */
    public function invalidateActiveTokens(int $userId, string $email): void
    {
        $now = Time::now()->toDateTimeString();

        $this->groupStart()
                ->where('user_id', $userId)
                ->orWhere('email', strtolower(trim($email)))
             ->groupEnd()
             ->where('used_at', null)
             ->set(['used_at' => $now])
             ->update();
    }

    /**
     * Persist a newly hashed password reset token record.
     */
    public function createResetRecord(
        int $userId,
        string $email,
        string $tokenHash,
        string $expiresAt,
        ?string $requestedIp = null,
    ): int {
        $this->insert([
            'user_id'      => $userId,
            'email'        => strtolower(trim($email)),
            'token_hash'   => $tokenHash,
            'expires_at'   => $expiresAt,
            'used_at'      => null,
            'requested_ip' => $requestedIp,
            'created_at'   => Time::now()->toDateTimeString(),
        ]);

        return (int) $this->getInsertID();
    }

    /**
     * Fetch a reset record by SHA-256 token hash.
     */
    public function findByTokenHash(string $tokenHash): ?array
    {
        $row = $this->where('token_hash', $tokenHash)->first();

        return is_array($row) ? $row : null;
    }

    /**
     * Mark a specific token record as consumed (single-use enforcement).
     */
    public function markConsumed(int $id): void
    {
        $this->update($id, [
            'used_at' => Time::now()->toDateTimeString(),
        ]);
    }
}
