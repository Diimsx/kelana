<?php

namespace App\Controllers;

use App\Models\BookmarkModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class BookmarkController extends BaseController
{
    protected BookmarkModel $bookmarkModel;

    public function __construct()
    {
        $this->bookmarkModel = new BookmarkModel();
    }

    /**
     * List user's saved/bookmarked places (Rhyme & TripAdvisor style)
     */
    public function index()
    {
        $userId = auth()->id();
        $search = trim((string) $this->request->getGet('q'));
        $category = (string) ($this->request->getGet('category') ?? 'Semua');

        $bookmarks = $this->bookmarkModel->getUserBookmarks($userId, $search, $category, 12);

        $categories = [
            'Semua',
            'Wisata',
            'Kuliner',
            'Penginapan',
            'Belanja',
            'Aktivitas',
        ];

        return view('bookmarks/index', [
            'title'      => 'Tempat Tersimpan - KELANA',
            'bookmarks'  => $bookmarks,
            'pager'      => $this->bookmarkModel->pager,
            'search'     => $search,
            'category'   => $category,
            'categories' => $categories,
            'totalCount' => $this->bookmarkModel->where('user_id', $userId)->countAllResults(),
        ]);
    }

    /**
     * Toggle bookmark (save or unsave a place) via AJAX/HTMX or normal POST
     */
    public function toggle()
    {
        $userId = auth()->id();
        if (!$userId) {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'Silakan masuk terlebih dahulu']);
        }

        $placeName       = trim((string) $this->request->getPost('place_name'));
        $placeLocation   = trim((string) $this->request->getPost('place_location'));
        $category        = trim((string) $this->request->getPost('category'));
        $notes           = trim((string) $this->request->getPost('notes'));
        $destinationSlug = trim((string) $this->request->getPost('destination_slug'));

        if ($placeName === '') {
            return $this->response->setStatusCode(400)->setJSON(['error' => 'Nama tempat tidak boleh kosong']);
        }

        $result = $this->bookmarkModel->toggle($userId, [
            'place_name'       => $placeName,
            'place_location'   => $placeLocation,
            'category'         => $category ?: 'Wisata',
            'notes'            => $notes,
            'destination_slug' => $destinationSlug,
        ]);

        if ($this->request->isAJAX() || $this->request->getHeaderLine('HX-Request') !== '') {
            return $this->response->setJSON($result);
        }

        return redirect()->back()->with('message', $result['message']);
    }

    /**
     * Update bookmark notes or category
     */
    public function update(int $id)
    {
        $userId = auth()->id();
        $bookmark = $this->bookmarkModel->where('id', $id)->where('user_id', $userId)->first();
        if (!$bookmark) {
            throw PageNotFoundException::forPageNotFound('Bookmark tidak ditemukan.');
        }

        $notes = trim((string) $this->request->getPost('notes'));
        $category = trim((string) $this->request->getPost('category'));

        $this->bookmarkModel->update($id, [
            'notes'    => $notes,
            'category' => $category ?: $bookmark['category'],
        ]);

        return redirect()->to(site_url('/bookmarks'))->with('message', 'Catatan tempat berhasil diperbarui.');
    }

    /**
     * Delete bookmark
     */
    public function delete(int $id)
    {
        $userId = auth()->id();
        $bookmark = $this->bookmarkModel->where('id', $id)->where('user_id', $userId)->first();
        if (!$bookmark) {
            throw PageNotFoundException::forPageNotFound('Bookmark tidak ditemukan.');
        }

        $this->bookmarkModel->delete($id);

        if ($this->request->isAJAX() || $this->request->getHeaderLine('HX-Request') !== '') {
            return $this->response->setJSON(['deleted' => true, 'id' => $id]);
        }

        return redirect()->to(site_url('/bookmarks'))->with('message', 'Tempat berhasil dihapus dari koleksi.');
    }
}
