<?php

namespace App\Models;

use CodeIgniter\Model;

class HotelBookingModel extends Model
{
    protected $table            = 'hotel_bookings';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = true;

    protected $allowedFields = [
        'trip_id',
        'version_id',
        'user_id',
        'booking_reference',
        'hotel_name',
        'location',
        'room_type',
        'checkin_date',
        'checkout_date',
        'nights',
        'price_per_night',
        'total_price',
        'status',
        'is_over_budget',
        'payment_method',
        'guest_name',
        'guest_email',
        'paid_at',
        'external_url',
        'notes',
    ];

    /**
     * Get currently active lodging booking for a trip (pending payment, planned, paid, or confirmed).
     */
    public function getActiveForTrip(int $tripId): ?array
    {
        if (! $this->db->tableExists($this->table)) {
            return null;
        }

        return $this->where('trip_id', $tripId)
            ->whereIn('status', ['pending_payment', 'planned', 'paid', 'confirmed'])
            ->orderBy('id', 'DESC')
            ->first();
    }

    /**
     * Get full booking transaction history for a trip.
     */
    public function getHistoryForTrip(int $tripId): array
    {
        if (! $this->db->tableExists($this->table)) {
            return [];
        }

        return $this->where('trip_id', $tripId)
            ->orderBy('id', 'DESC')
            ->findAll();
    }

    /**
     * Generate unique booking reference code.
     */
    public function generateReference(int $tripId): string
    {
        return sprintf('KLN-HTL-%d-%s', $tripId, strtoupper(substr(bin2hex(random_bytes(3)), 0, 6)));
    }
}
