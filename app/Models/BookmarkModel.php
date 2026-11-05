<?php

namespace App\Models;

use CodeIgniter\Model;

class BookmarkModel extends Model
{
    protected $table            = 'bookmarks';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'user_id',
        'place_name',
        'place_location',
        'category',
        'notes',
        'destination_slug',
        'created_at',
        'updated_at',
    ];
    protected $useTimestamps = true;

    /**
     * Check if a specific place is bookmarked by user.
     */
    public function isBookmarked(int $userId, string $placeName, ?string $destSlug = null): bool
    {
        $builder = $this->where('user_id', $userId)->where('place_name', $placeName);
        if ($destSlug !== null) {
            $builder->where('destination_slug', $destSlug);
        }

        return $builder->countAllResults() > 0;
    }

    /**
     * Toggle bookmark (save if not exists, delete if exists).
     */
    public function toggle(int $userId, array $data): array
    {
        $placeName = trim((string) ($data['place_name'] ?? ''));
        if ($placeName === '') {
            return ['bookmarked' => false, 'id' => null, 'message' => 'Nama tempat tidak boleh kosong'];
        }

        $existing = $this->where('user_id', $userId)
            ->where('place_name', $placeName)
            ->first();

        if ($existing) {
            $this->delete($existing['id']);
            return ['bookmarked' => false, 'id' => null, 'message' => 'Tempat dihapus dari koleksi tersimpan'];
        }

        $insertData = [
            'user_id'          => $userId,
            'place_name'       => $placeName,
            'place_location'   => $data['place_location'] ?? null,
            'category'         => !empty($data['category']) ? $data['category'] : 'Wisata',
            'notes'            => $data['notes'] ?? null,
            'destination_slug' => $data['destination_slug'] ?? null,
        ];

        $newId = $this->insert($insertData, true);

        return ['bookmarked' => true, 'id' => $newId, 'message' => 'Tempat berhasil disimpan ke koleksimu!'];
    }

    /**
     * Get user bookmarks with optional search and category filters.
     */
    public function getUserBookmarks(int $userId, ?string $search = null, ?string $category = null, int $perPage = 12): array
    {
        $builder = $this->where('user_id', $userId);

        if (!empty($search)) {
            $builder->groupStart()
                ->like('place_name', $search)
                ->orLike('place_location', $search)
                ->orLike('notes', $search)
                ->groupEnd();
        }

        if (!empty($category) && $category !== 'Semua') {
            $builder->where('category', $category);
        }

        return $builder->orderBy('created_at', 'DESC')->paginate($perPage);
    }
}
