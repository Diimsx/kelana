<?php

namespace App\Controllers;

use App\Libraries\Export\ExcelExporter;
use App\Libraries\Export\PdfExporter;
use App\Libraries\Llm\LlmService;
use App\Models\ItineraryItemModel;
use App\Models\PackingItemModel;
use App\Models\SpendingItemModel;
use App\Models\TripModel;
use App\Models\TripVersionModel;
use App\Models\WorstCaseModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use Exception;

class TripController extends BaseController
{
    protected TripModel $tripModel;
    protected TripVersionModel $versionModel;
    protected ItineraryItemModel $itineraryModel;
    protected WorstCaseModel $worstCaseModel;
    protected PackingItemModel $packingModel;
    protected SpendingItemModel $spendingModel;
    protected LlmService $llmService;

    public function __construct()
    {
        $this->tripModel      = new TripModel();
        $this->versionModel   = new TripVersionModel();
        $this->itineraryModel = new ItineraryItemModel();
        $this->worstCaseModel = new WorstCaseModel();
        $this->packingModel   = new PackingItemModel();
        $this->spendingModel  = new SpendingItemModel();
        $this->llmService     = new LlmService();
    }

    /**
     * Get trip if user is owner or has 'editor' collaborator role.
     */
    protected function getEditableTrip(int $tripId, int $userId): ?array
    {
        $trip = $this->tripModel->findForUserOrCollaborator($tripId, $userId);
        if (! $trip) {
            return null;
        }

        if (in_array($trip['user_role'] ?? 'owner', ['owner', 'editor'])) {
            return $trip;
        }

        return null;
    }

    /**
     * History of trips for the current user.
     */
    public function index()
    {
        $userId = auth()->id();
        $search = $this->request->getGet('q');
        $status = $this->request->getGet('status');

        $trips = $this->tripModel->getForUser($userId, $search, $status, 9);

        $collabModel = new \App\Models\TripCollaboratorModel();
        $collabTrips = $collabModel->getCollaboratedTrips($userId);
        $pendingInvites = $collabModel->getPendingInvites($userId);

        return view('trips/index', [
            'title'          => 'Riwayat Rencana Liburan - KELANA',
            'trips'          => $trips,
            'collabTrips'    => $collabTrips,
            'pendingInvites' => $pendingInvites,
            'pager'          => $this->tripModel->pager,
            'search'         => $search,
            'status'         => $status,
        ]);
    }

    /**
     * Step-by-step Wizard form.
     */
    public function new()
    {
        $userId = auth()->id();
        $quotaStatus = $this->llmService->getQuotaStatus($userId);

        return view('trips/new', [
            'title'       => 'Buat Rencana Liburan Baru - KELANA',
            'quotaStatus' => $quotaStatus,
        ]);
    }

    /**
     * Create trip in 'pending' status from wizard submission.
     */
    public function create()
    {
        $userId = auth()->id();

        $quota = $this->llmService->getQuotaStatus($userId);
        if ($quota['remaining'] <= 0) {
            return redirect()->back()->withInput()->with('error', "Kuota harian Anda habis ({$quota['used']}/{$quota['quota_limit']}). Reset kuota pada {$quota['resets_at']}.");
        }

        $rules = [
            'destination'  => 'required|min_length[2]|max_length[100]',
            'start_date'   => 'required|valid_date[Y-m-d]',
            'end_date'     => 'required|valid_date[Y-m-d]',
            'budget'       => 'required|is_natural_no_zero|less_than_equal_to[1000000000]',
            'currency'     => 'required|in_list[IDR,USD,EUR,SGD,MYR,JPY]',
            'people_count' => 'required|is_natural_no_zero|less_than_equal_to[10]',
            'notes'        => 'permit_empty|max_length[300]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', 'Validasi gagal: ' . implode(' ', $this->validator->getErrors()));
        }

        $startDate = $this->request->getPost('start_date');
        $endDate   = $this->request->getPost('end_date');

        // Check date logic
        $startTs = strtotime($startDate);
        $endTs   = strtotime($endDate);

        if ($endTs < $startTs) {
            return redirect()->back()->withInput()->with('error', 'Tanggal pulang tidak boleh sebelum tanggal pergi.');
        }

        $diffDays = (int) round(($endTs - $startTs) / 86400) + 1;
        if ($diffDays > 7) {
            return redirect()->back()->withInput()->with('error', 'Maksimal durasi liburan adalah 7 hari.');
        }

        $filters = [
            'style'   => (array) $this->request->getPost('style'),
            'pace'    => (string) $this->request->getPost('pace'),
            'dietary' => (array) $this->request->getPost('dietary'),
        ];

        $peopleCount = (int) $this->request->getPost('people_count');
        $rawBudget   = (int) $this->request->getPost('budget');
        $budgetMode  = (string) ($this->request->getPost('budget_mode') ?? 'total');
        $finalBudget = ($budgetMode === 'per_person') ? ($rawBudget * $peopleCount) : $rawBudget;

        $tripId = $this->tripModel->insert([
            'user_id'      => $userId,
            'destination'  => trim((string) $this->request->getPost('destination')),
            'start_date'   => $startDate,
            'end_date'     => $endDate,
            'start_time'   => $this->request->getPost('start_time') ?: '08:00',
            'end_time'     => $this->request->getPost('end_time') ?: '21:00',
            'budget'       => $finalBudget,
            'currency'     => $this->request->getPost('currency'),
            'people_count' => $peopleCount,
            'filters'      => json_encode($filters),
            'notes'        => trim((string) $this->request->getPost('notes')),
            'status'       => 'pending',
        ]);

        return redirect()->to("/trips/{$tripId}/loading");
    }

    /**
     * Create trip directly from a single natural language prompt.
     */
    public function createFromPrompt()
    {
        $userId = auth()->id();

        $quota = $this->llmService->getQuotaStatus($userId);
        if ($quota['remaining'] <= 0) {
            return redirect()->back()->withInput()->with('error', "Kuota harian Anda habis ({$quota['used']}/{$quota['quota_limit']}). Reset kuota pada {$quota['resets_at']}.");
        }

        $prompt = trim((string) $this->request->getPost('prompt'));
        if (strlen($prompt) < 3) {
            return redirect()->back()->withInput()->with('error', 'Silakan ketik rencana liburan Anda dalam prompt (minimal 3 karakter).');
        }

        $parser = new \App\Libraries\Llm\QuickPromptParser();
        $parsed = $parser->parse($prompt);

        $filters = [
            'style'   => $parsed['style'],
            'pace'    => 'Sedang',
            'dietary' => [],
        ];

        $tripId = $this->tripModel->insert([
            'user_id'      => $userId,
            'destination'  => $parsed['destination'],
            'start_date'   => $parsed['start_date'],
            'end_date'     => $parsed['end_date'],
            'start_time'   => '08:00',
            'end_time'     => '21:00',
            'budget'       => $parsed['budget'],
            'currency'     => 'IDR',
            'people_count' => $parsed['people_count'],
            'filters'      => json_encode($filters),
            'notes'        => $parsed['notes'],
            'status'       => 'pending',
        ]);

        return redirect()->to("/trips/{$tripId}/loading");
    }

    /**
     * Loading page that polls /trips/{id}/status.
     */
    public function loading(int $id)
    {
        $userId = auth()->id();
        $trip = $this->tripModel->findForUser($id, $userId);

        if (! $trip) {
            throw PageNotFoundException::forPageNotFound('Trip tidak ditemukan.');
        }

        if ($trip['status'] === 'done') {
            return redirect()->to("/trips/{$id}");
        }

        return view('trips/loading', [
            'title' => 'Menyusun Rencana Liburan - KELANA',
            'trip'  => $trip,
        ]);
    }

    /**
     * AJAX/POST endpoint to claim 'generating' and execute LLM service.
     */
    public function generate(int $id)
    {
        $userId = auth()->id();
        $trip = $this->tripModel->findForUser($id, $userId);

        if (! $trip) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Trip tidak ditemukan']);
        }

        // Atomically claim status
        $this->tripModel->update($id, ['status' => 'generating']);

        $durationDays = (int) round((strtotime($trip['end_date']) - strtotime($trip['start_date'])) / 86400) + 1;
        $tripData = $trip;
        $tripData['duration_days'] = $durationDays;

        $result = $this->llmService->generate($tripData, $userId, $id);

        if (! $result['success']) {
            $this->tripModel->update($id, ['status' => 'failed']);
            return $this->response->setJSON([
                'success' => false,
                'error'   => $result['error'] ?? 'Gagal membuat itinerary.',
            ]);
        }

        $db = \Config\Database::connect();
        $db->transStart();

        $versionId = $this->versionModel->insert([
            'trip_id'    => $id,
            'version_no' => 1,
            'summary'    => $result['data']['summary'] ?? 'Itinerary terkurasi.',
            'source'     => $result['is_fallback'] ? 'mock' : 'llm',
            'model'      => $result['model'],
        ]);

        if (! empty($result['data']['itinerary'])) {
            foreach ($result['data']['itinerary'] as $item) {
                $this->itineraryModel->insert([
                    'version_id'     => $versionId,
                    'day'            => (int) $item['day'],
                    'time'           => $item['time'],
                    'title'          => $item['title'],
                    'location'       => $item['location'],
                    'category'       => $item['category'],
                    'estimated_cost' => (int) $item['estimated_cost'],
                    'notes'          => $item['notes'] ?? null,
                ]);
            }
        }

        if (! empty($result['data']['worst_cases'])) {
            foreach ($result['data']['worst_cases'] as $wc) {
                $this->worstCaseModel->insert([
                    'version_id'  => $versionId,
                    'scenario'    => $wc['scenario'],
                    'impact'      => $wc['impact'],
                    'backup_plan' => $wc['backup_plan'],
                ]);
            }
        }

        if (! empty($result['data']['packing'])) {
            foreach ($result['data']['packing'] as $pi) {
                $this->packingModel->insert([
                    'version_id' => $versionId,
                    'category'   => $pi['category'],
                    'item_name'  => $pi['item_name'],
                ]);
            }
        }

        if (! empty($result['spending']['categories'])) {
            foreach ($result['spending']['categories'] as $cat => $total) {
                $this->spendingModel->insert([
                    'version_id'   => $versionId,
                    'category'     => $cat,
                    'total_amount' => $total,
                ]);
            }
        }

        $this->tripModel->update($id, ['status' => 'done']);

        $db->transComplete();

        if ($db->transStatus() === false) {
            $this->tripModel->update($id, ['status' => 'failed']);
            return $this->response->setJSON(['success' => false, 'error' => 'Gagal menyimpan versi itinerary ke database.']);
        }

        return $this->response->setJSON([
            'success'      => true,
            'redirect_url' => site_url("/trips/{$id}"),
        ]);
    }

    /**
     * Polling endpoint returning trip status.
     */
    public function status(int $id)
    {
        $userId = auth()->id();
        $trip = $this->tripModel->findForUser($id, $userId);

        if (! $trip) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Trip tidak ditemukan']);
        }

        return $this->response->setJSON([
            'status'       => $trip['status'],
            'redirect_url' => $trip['status'] === 'done' ? site_url("/trips/{$id}") : null,
        ]);
    }

    /**
     * Show Trip Result Page (4 Tabs).
     */
    public function show(int $id)
    {
        $userId = auth()->id() ?? 0;
        $trip = $this->tripModel->findForUserOrCollaborator($id, $userId);

        if (! $trip) {
            // Check if trip is public and can be viewed
            $publicTrip = $this->tripModel->findPublic($id);
            if ($publicTrip) {
                return redirect()->to(site_url("/trips/{$id}/public"));
            }
            throw PageNotFoundException::forPageNotFound('Trip tidak ditemukan.');
        }

        $allVersions = $this->versionModel->getAllVersions($id);
        $reqVersionNo = $this->request->getGet('v');

        if ($reqVersionNo !== null) {
            $version = $this->versionModel->getVersion($id, (int) $reqVersionNo);
        } else {
            $version = $this->versionModel->getLatestVersion($id);
        }

        if (! $version && ! empty($allVersions)) {
            $version = $allVersions[0];
        }

        $itinerary = $version ? $this->itineraryModel->getByVersion($version['id']) : [];
        $worstCases = $version ? $this->worstCaseModel->getByVersion($version['id']) : [];
        $packing = $version ? $this->packingModel->getByVersion($version['id']) : [];
        $spending = $version ? $this->spendingModel->getByVersion($version['id']) : [];

        // Enrich itinerary with Google Places info (rating, review count, open status, maps link)
        $gplacesService = new \App\Libraries\Google\GooglePlacesService();
        $itinerary = $gplacesService->enrichItinerary($itinerary, $trip['destination']);

        // Group itinerary by day
        $itineraryByDay = [];
        foreach ($itinerary as $item) {
            $itineraryByDay[$item['day']][] = $item;
        }
        ksort($itineraryByDay);

        // Group packing by category (keep full item array for id, name, category)
        $packingByCategory = [];
        foreach ($packing as $item) {
            $cat = ! empty($item['category']) ? $item['category'] : 'Umum';
            $packingByCategory[$cat][] = $item;
        }

        // BMKG Weather Forecast
        $durationDays = (int) round((strtotime($trip['end_date']) - strtotime($trip['start_date'])) / 86400) + 1;
        if ($durationDays < 1) $durationDays = 1;
        if ($durationDays > 7) $durationDays = 7;

        $bmkgService = new \App\Libraries\Bmkg\BmkgWeatherService();
        $weatherForecast = $bmkgService->getForecast($trip['destination'], $durationDays, $trip['start_date']);

        // Booking.com Live Hotel Recommendations
        $bookingService = new \App\Libraries\Booking\BookingService();
        $hotels = $bookingService->getHotels($trip['destination'], $trip['start_date'], $trip['end_date'], 6);

        // User bookmarks for quick place matching
        $bookmarkedPlaces = [];
        if ($userId > 0) {
            $bmModel = new \App\Models\BookmarkModel();
            $userBms = $bmModel->where('user_id', $userId)->findAll();
            $bookmarkedPlaces = array_column($userBms, 'place_name');
        }

        $collabModel = new \App\Models\TripCollaboratorModel();
        $collaborators = $collabModel->getCollaborators($id);

        return view('trips/show', [
            'title'             => esc($trip['destination']) . ' - KELANA',
            'trip'              => $trip,
            'version'           => $version,
            'allVersions'       => $allVersions,
            'itinerary'         => $itinerary,
            'itineraryByDay'    => $itineraryByDay,
            'worstCases'        => $worstCases,
            'packing'           => $packing,
            'packingByCategory' => $packingByCategory,
            'spending'          => $spending,
            'weatherForecast'   => $weatherForecast,
            'hotels'            => $hotels,
            'bookmarkedPlaces'  => $bookmarkedPlaces,
            'userRole'          => $trip['user_role'] ?? 'owner',
            'collaborators'     => $collaborators,
        ]);
    }

    /**
     * Apply Worst-Case Backup Plan to Itinerary (Creates new Version).
     */
    public function applyWorstCase(int $tripId, int $worstCaseId)
    {
        $userId = auth()->id();
        $trip = $this->getEditableTrip($tripId, $userId);

        if (! $trip) {
            throw PageNotFoundException::forPageNotFound('Trip tidak ditemukan atau Anda tidak memiliki izin edit.');
        }

        $wc = $this->worstCaseModel->find($worstCaseId);
        if (! $wc) {
            return redirect()->back()->with('error', 'Skenario worst-case tidak ditemukan.');
        }

        $latestVersion = $this->versionModel->getLatestVersion($tripId);
        if (! $latestVersion) {
            return redirect()->back()->with('error', 'Trip belum memiliki versi.');
        }

        $db = \Config\Database::connect();
        $db->transStart();

        $newVersionNo = $latestVersion['version_no'] + 1;
        $summary = "Penyesuaian Darurat (Worst-Case): " . substr($wc['backup_plan'], 0, 180);

        $newVersionId = $this->versionModel->insert([
            'trip_id'    => $tripId,
            'version_no' => $newVersionNo,
            'summary'    => $summary,
            'source'     => 'manual',
            'model'      => 'worst-case-backup',
        ]);

        // Copy Itinerary items with the backup plan replacing the first outdoor attraction or appending
        $oldItems = $this->itineraryModel->getByVersion($latestVersion['id']);
        $replaced = false;

        foreach ($oldItems as $item) {
            if (!$replaced && in_array($item['category'], ['attraction', 'activity'])) {
                $this->itineraryModel->insert([
                    'version_id'     => $newVersionId,
                    'day'            => $item['day'],
                    'time'           => $item['time'],
                    'title'          => 'Rencana Cadangan: ' . (strlen($wc['backup_plan']) > 60 ? substr($wc['backup_plan'], 0, 57) . '...' : $wc['backup_plan']),
                    'location'       => 'Alternatif Indoor / Aman',
                    'category'       => 'attraction',
                    'estimated_cost' => $item['estimated_cost'],
                    'notes'          => 'Diterapkan dari Skenario: ' . $wc['scenario'] . '. Rencana cadangan: ' . $wc['backup_plan'],
                ]);
                $replaced = true;
            } else {
                $this->itineraryModel->insert([
                    'version_id'     => $newVersionId,
                    'day'            => $item['day'],
                    'time'           => $item['time'],
                    'title'          => $item['title'],
                    'location'       => $item['location'],
                    'category'       => $item['category'],
                    'estimated_cost' => $item['estimated_cost'],
                    'notes'          => $item['notes'],
                ]);
            }
        }

        // Copy worst cases
        $oldWcs = $this->worstCaseModel->getByVersion($latestVersion['id']);
        foreach ($oldWcs as $oldWc) {
            $this->worstCaseModel->insert([
                'version_id'  => $newVersionId,
                'scenario'    => $oldWc['scenario'],
                'impact'      => $oldWc['impact'],
                'backup_plan' => $oldWc['backup_plan'],
            ]);
        }

        // Copy packing items
        $oldPacking = $this->packingModel->getByVersion($latestVersion['id']);
        foreach ($oldPacking as $p) {
            $this->packingModel->insert([
                'version_id' => $newVersionId,
                'category'   => $p['category'],
                'item_name'  => $p['item_name'],
            ]);
        }

        // Copy spending items
        $oldSpending = $this->spendingModel->getByVersion($latestVersion['id']);
        foreach ($oldSpending as $s) {
            $this->spendingModel->insert([
                'version_id'   => $newVersionId,
                'category'     => $s['category'],
                'total_amount' => $s['total_amount'],
            ]);
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->back()->with('error', 'Gagal menerapkan rencana cadangan ke database.');
        }

        return redirect()->to(site_url("/trips/{$tripId}?v={$newVersionNo}#itinerary"))
            ->with('message', "Rencana cadangan worst-case berhasil diterapkan! Versi {$newVersionNo} kini aktif di jadwal Anda.");
    }

    /**
     * Add single packing item.
     */
    public function addPackingItem(int $tripId)
    {
        $userId = auth()->id();
        $trip = $this->getEditableTrip($tripId, $userId);
        if (! $trip) {
            throw PageNotFoundException::forPageNotFound('Trip tidak ditemukan atau Anda tidak memiliki izin edit.');
        }

        $latestVersion = $this->versionModel->getLatestVersion($tripId);
        if (! $latestVersion) {
            return redirect()->back()->with('error', 'Trip belum memiliki versi.');
        }

        $itemName = trim((string) $this->request->getPost('item_name'));
        $category = trim((string) $this->request->getPost('category')) ?: 'Umum';

        if (empty($itemName)) {
            return redirect()->back()->with('error', 'Nama barang tidak boleh kosong.');
        }

        $this->packingModel->insert([
            'version_id' => $latestVersion['id'],
            'category'   => $category,
            'item_name'  => $itemName,
        ]);

        return redirect()->to(site_url("/trips/{$tripId}#packing"))
            ->with('message', "Barang '{$itemName}' berhasil ditambahkan ke daftar bawaan.");
    }

    /**
     * Update packing item name.
     */
    public function updatePackingItem(int $tripId, int $itemId)
    {
        $userId = auth()->id();
        $trip = $this->getEditableTrip($tripId, $userId);
        if (! $trip) {
            throw PageNotFoundException::forPageNotFound('Trip tidak ditemukan atau Anda tidak memiliki izin edit.');
        }

        $item = $this->packingModel->find($itemId);
        if (! $item) {
            return redirect()->back()->with('error', 'Barang tidak ditemukan.');
        }

        $itemName = trim((string) $this->request->getPost('item_name'));
        $category = trim((string) $this->request->getPost('category')) ?: $item['category'];

        if (empty($itemName)) {
            return redirect()->back()->with('error', 'Nama barang tidak boleh kosong.');
        }

        $this->packingModel->update($itemId, [
            'item_name' => $itemName,
            'category'  => $category,
        ]);

        return redirect()->to(site_url("/trips/{$tripId}#packing"))
            ->with('message', 'Daftar bawaan berhasil diperbarui.');
    }

    /**
     * Delete packing item.
     */
    public function deletePackingItem(int $tripId, int $itemId)
    {
        $userId = auth()->id();
        $trip = $this->getEditableTrip($tripId, $userId);
        if (! $trip) {
            throw PageNotFoundException::forPageNotFound('Trip tidak ditemukan atau Anda tidak memiliki izin edit.');
        }

        $item = $this->packingModel->find($itemId);
        if (! $item) {
            return redirect()->back()->with('error', 'Barang tidak ditemukan.');
        }

        $this->packingModel->delete($itemId);

        return redirect()->to(site_url("/trips/{$tripId}#packing"))
            ->with('message', 'Barang berhasil dihapus dari daftar bawaan.');
    }

    /**
     * Public View of a Trip (Wanderlog & Rhyme style shareable itinerary)
     */
    public function publicView(int $id)
    {
        $trip = $this->tripModel->find($id);
        $viewerId = auth()->id() ?? 0;

        if (! $trip || (! $trip['is_public'] && $trip['user_id'] !== $viewerId)) {
            throw PageNotFoundException::forPageNotFound('Trip ini bersifat privat atau tidak ditemukan.');
        }

        // Get creator info
        $db = \Config\Database::connect();
        $creator = $db->table('users')
            ->select('users.id, users.username, profiles.display_name, profiles.avatar, profiles.bio')
            ->join('profiles', 'profiles.user_id = users.id', 'left')
            ->where('users.id', $trip['user_id'])
            ->get()->getRowArray();

        $version = $this->versionModel->getLatestVersion($id);
        $itinerary = $version ? $this->itineraryModel->getByVersion($version['id']) : [];
        $worstCases = $version ? $this->worstCaseModel->getByVersion($version['id']) : [];
        $packing = $version ? $this->packingModel->getByVersion($version['id']) : [];
        $spending = $version ? $this->spendingModel->getByVersion($version['id']) : [];

        // Enrich itinerary with Google Places info (rating, review count, open status, maps link)
        $gplacesService = new \App\Libraries\Google\GooglePlacesService();
        $itinerary = $gplacesService->enrichItinerary($itinerary, $trip['destination']);

        // Group itinerary by day
        $itineraryByDay = [];
        foreach ($itinerary as $item) {
            $itineraryByDay[$item['day']][] = $item;
        }
        ksort($itineraryByDay);

        // Group packing by category
        $packingByCategory = [];
        foreach ($packing as $item) {
            $cat = ! empty($item['category']) ? $item['category'] : 'Umum';
            $packingByCategory[$cat][] = $item;
        }

        // BMKG Weather Forecast
        $durationDays = (int) round((strtotime($trip['end_date']) - strtotime($trip['start_date'])) / 86400) + 1;
        if ($durationDays < 1) $durationDays = 1;
        if ($durationDays > 7) $durationDays = 7;

        $bmkgService = new \App\Libraries\Bmkg\BmkgWeatherService();
        $weatherForecast = $bmkgService->getForecast($trip['destination'], $durationDays, $trip['start_date']);

        // Booking.com Live Hotel Recommendations
        $bookingService = new \App\Libraries\Booking\BookingService();
        $hotels = $bookingService->getHotels($trip['destination'], $trip['start_date'], $trip['end_date'], 6);

        // Check user bookmarks if logged in
        $bookmarkedPlaces = [];
        if ($viewerId > 0) {
            $bookmarkModel = new \App\Models\BookmarkModel();
            $userBms = $bookmarkModel->where('user_id', $viewerId)->findAll();
            $bookmarkedPlaces = array_column($userBms, 'place_name');
        }

        return view('trips/public', [
            'title'             => 'Rencana Perjalanan ' . esc($trip['destination']) . ' oleh ' . esc($creator['display_name'] ?? $creator['username'] ?? 'Traveler') . ' - KELANA',
            'trip'              => $trip,
            'creator'           => $creator,
            'version'           => $version,
            'itinerary'         => $itinerary,
            'itineraryByDay'    => $itineraryByDay,
            'worstCases'        => $worstCases,
            'packing'           => $packing,
            'packingByCategory' => $packingByCategory,
            'spending'          => $spending,
            'weatherForecast'   => $weatherForecast,
            'hotels'            => $hotels,
            'isOwner'           => ($trip['user_id'] === $viewerId),
            'bookmarkedPlaces'  => $bookmarkedPlaces,
        ]);
    }

    /**
     * Share View via Token (e.g. /trips/share/{token})
     */
    public function shareView(string $token)
    {
        $trip = $this->tripModel->findByShareToken($token);
        if (! $trip) {
            throw PageNotFoundException::forPageNotFound('Tautan trip tidak valid atau telah kedaluwarsa.');
        }

        return $this->publicView($trip['id']);
    }

    /**
     * Toggle public/private visibility of trip
     */
    public function toggleVisibility(int $id)
    {
        $userId = auth()->id();
        $trip = $this->tripModel->findForUser($id, $userId);
        if (! $trip) {
            throw PageNotFoundException::forPageNotFound('Trip tidak ditemukan.');
        }

        $newPublic = $trip['is_public'] ? 0 : 1;
        $shareToken = $trip['share_token'];
        if ($newPublic && empty($shareToken)) {
            $shareToken = bin2hex(random_bytes(16));
        }

        $this->tripModel->update($id, [
            'is_public'   => $newPublic,
            'share_token' => $shareToken,
        ]);

        if ($this->request->isAJAX() || $this->request->getHeaderLine('HX-Request') !== '') {
            return $this->response->setJSON([
                'is_public'  => $newPublic,
                'share_url'  => site_url("/trips/{$id}/public"),
                'token_url'  => $shareToken ? site_url("/trips/share/{$shareToken}") : null,
                'message'    => $newPublic ? 'Trip Anda kini dapat dilihat oleh publik!' : 'Trip sekarang bersifat privat.',
            ]);
        }

        $msg = $newPublic ? 'Trip Anda kini publik dan dapat dibagikan kepada teman!' : 'Trip berhasil diubah menjadi privat.';
        return redirect()->to(site_url("/trips/{$id}"))->with('message', $msg);
    }

    /**
     * Fork / Duplicate Trip to User's Account (Wanderlog & Rhyme style)
     */
    public function fork(int $id)
    {
        $userId = auth()->id();
        if (! $userId) {
            return redirect()->to(site_url('/login'))->with('error', 'Silakan masuk untuk menyalin trip ini.');
        }

        $sourceTrip = $this->tripModel->find($id);
        if (! $sourceTrip || (! $sourceTrip['is_public'] && $sourceTrip['user_id'] !== $userId)) {
            throw PageNotFoundException::forPageNotFound('Trip tidak dapat disalin.');
        }

        $sourceVersion = $this->versionModel->getLatestVersion($id);
        if (! $sourceVersion) {
            return redirect()->back()->with('error', 'Trip sumber belum memiliki rancangan itinerary.');
        }

        $db = \Config\Database::connect();
        $db->transStart();

        $newTripId = $this->tripModel->insert([
            'user_id'        => $userId,
            'destination'    => $sourceTrip['destination'],
            'start_date'     => $sourceTrip['start_date'],
            'end_date'       => $sourceTrip['end_date'],
            'start_time'     => $sourceTrip['start_time'],
            'end_time'       => $sourceTrip['end_time'],
            'budget'         => $sourceTrip['budget'],
            'currency'       => $sourceTrip['currency'],
            'people_count'   => $sourceTrip['people_count'],
            'filters'        => $sourceTrip['filters'],
            'notes'          => 'Salinan dari trip ' . $sourceTrip['destination'],
            'status'         => 'done',
            'is_public'      => 0,
            'forked_from_id' => $id,
        ]);

        $newVersionId = $this->versionModel->insert([
            'trip_id'    => $newTripId,
            'version_no' => 1,
            'summary'    => $sourceVersion['summary'] ?? ('Salinan kurasi ' . $sourceTrip['destination']),
            'source'     => 'fork',
            'model'      => $sourceVersion['model'] ?? 'system',
        ]);

        $sourceItinerary = $this->itineraryModel->getByVersion($sourceVersion['id']);
        foreach ($sourceItinerary as $item) {
            $this->itineraryModel->insert([
                'version_id'     => $newVersionId,
                'day'            => $item['day'],
                'time'           => $item['time'],
                'title'          => $item['title'],
                'location'       => $item['location'],
                'category'       => $item['category'],
                'estimated_cost' => $item['estimated_cost'],
                'notes'          => $item['notes'],
                'sort_order'     => $item['sort_order'] ?? 0,
                'is_manual'      => $item['is_manual'] ?? 0,
            ]);
        }

        $sourceWorstCases = $this->worstCaseModel->getByVersion($sourceVersion['id']);
        foreach ($sourceWorstCases as $wc) {
            $this->worstCaseModel->insert([
                'version_id'  => $newVersionId,
                'scenario'    => $wc['scenario'],
                'impact'      => $wc['impact'],
                'backup_plan' => $wc['backup_plan'],
            ]);
        }

        $sourcePacking = $this->packingModel->getByVersion($sourceVersion['id']);
        foreach ($sourcePacking as $pi) {
            $this->packingModel->insert([
                'version_id' => $newVersionId,
                'category'   => $pi['category'],
                'item_name'  => $pi['item_name'],
            ]);
        }

        $sourceSpending = $this->spendingModel->getByVersion($sourceVersion['id']);
        foreach ($sourceSpending as $sp) {
            $this->spendingModel->insert([
                'version_id'   => $newVersionId,
                'category'     => $sp['category'],
                'total_amount' => $sp['total_amount'],
            ]);
        }

        $this->tripModel->builder()->where('id', $id)->increment('fork_count', 1);

        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->back()->with('error', 'Gagal menyalin trip ke akun Anda.');
        }

        return redirect()->to(site_url("/trips/{$newTripId}"))
            ->with('message', '🎉 Trip berhasil disalin ke akunmu! Kamu sekarang bisa bebas mengedit jadwal dan daftar bawaan.');
    }

    /**
     * Reorder Itinerary Activities via Drag & Drop (SortableJS / Wanderlog style)
     */
    public function reorderItinerary(int $id)
    {
        $userId = auth()->id();
        $trip = $this->getEditableTrip($id, $userId);
        if (! $trip) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Akses ditolak: Anda tidak memiliki izin edit']);
        }

        $latestVersion = $this->versionModel->getLatestVersion($id);
        if (! $latestVersion) {
            return $this->response->setStatusCode(400)->setJSON(['error' => 'Trip belum memiliki versi aktif']);
        }

        $json = $this->request->getJSON(true);
        $items = $json['items'] ?? $this->request->getPost('items');

        if (! is_array($items) || empty($items)) {
            return $this->response->setStatusCode(400)->setJSON(['error' => 'Data urutan tidak valid']);
        }

        $db = \Config\Database::connect();
        $db->transStart();

        foreach ($items as $index => $itemData) {
            $itemId = (int) ($itemData['id'] ?? 0);
            $day    = (int) ($itemData['day'] ?? 1);
            $sort   = (int) ($itemData['sort_order'] ?? $index);

            if ($itemId > 0) {
                $this->itineraryModel->builder()
                    ->where('id', $itemId)
                    ->where('version_id', $latestVersion['id'])
                    ->update([
                        'day'        => $day,
                        'sort_order' => $sort,
                        'updated_at' => date('Y-m-d H:i:s'),
                    ]);
            }
        }

        $db->transComplete();

        return $this->response->setJSON([
            'status'  => 'success',
            'message' => 'Urutan aktivitas berhasil diperbarui.',
        ]);
    }

    /**
     * Add Custom/Manual Itinerary Item to a Day
     */
    public function addItineraryItem(int $tripId)
    {
        $userId = auth()->id();
        $trip = $this->getEditableTrip($tripId, $userId);
        if (! $trip) {
            throw PageNotFoundException::forPageNotFound('Trip tidak ditemukan atau Anda tidak memiliki izin edit.');
        }

        $latestVersion = $this->versionModel->getLatestVersion($tripId);
        if (! $latestVersion) {
            return redirect()->back()->with('error', 'Trip belum memiliki versi.');
        }

        $day           = (int) $this->request->getPost('day');
        $time          = trim((string) $this->request->getPost('time')) ?: '10:00';
        $title         = trim((string) $this->request->getPost('title'));
        $location      = trim((string) $this->request->getPost('location')) ?: $trip['destination'];
        $category      = trim((string) $this->request->getPost('category')) ?: 'activity';
        $estimatedCost = (int) $this->request->getPost('estimated_cost');
        $notes         = trim((string) $this->request->getPost('notes'));

        if ($title === '') {
            return redirect()->back()->with('error', 'Nama aktivitas tidak boleh kosong.');
        }

        if ($day < 1) $day = 1;

        // Determine correct sort order based on chronological time
        $existingItems = $this->itineraryModel
            ->where('version_id', $latestVersion['id'])
            ->where('day', $day)
            ->orderBy('sort_order', 'ASC')
            ->findAll();

        $targetSort = count($existingItems);
        foreach ($existingItems as $idx => $existing) {
            $exTime = trim((string) ($existing['time'] ?? '00:00'));
            if (strcmp($time, $exTime) < 0) {
                $targetSort = (int) ($existing['sort_order'] ?? $idx);
                break;
            }
        }

        if ($targetSort < count($existingItems)) {
            $this->itineraryModel->builder()
                ->where('version_id', $latestVersion['id'])
                ->where('day', $day)
                ->where('sort_order >=', $targetSort)
                ->increment('sort_order', 1);
        }

        $this->itineraryModel->insert([
            'version_id'     => $latestVersion['id'],
            'day'            => $day,
            'time'           => $time,
            'title'          => $title,
            'location'       => $location,
            'category'       => $category,
            'estimated_cost' => $estimatedCost,
            'notes'          => $notes,
            'sort_order'     => $targetSort,
            'is_manual'      => 1,
        ]);

        return redirect()->to(site_url("/trips/{$tripId}#itinerary"))
            ->with('message', "Aktivitas '{$title}' berhasil ditambahkan ke Hari {$day}!");
    }

    /**
     * Update Itinerary Item (Custom or AI-generated)
     */
    public function updateItineraryItem(int $tripId, int $itemId)
    {
        $userId = auth()->id();
        $trip = $this->getEditableTrip($tripId, $userId);
        if (! $trip) {
            throw PageNotFoundException::forPageNotFound('Trip tidak ditemukan atau Anda tidak memiliki izin edit.');
        }

        $latestVersion = $this->versionModel->getLatestVersion($tripId);
        if (! $latestVersion) {
            return redirect()->back()->with('error', 'Trip belum memiliki versi.');
        }

        $item = $this->itineraryModel->where('id', $itemId)
            ->where('version_id', $latestVersion['id'])
            ->first();

        if (! $item) {
            return redirect()->back()->with('error', 'Aktivitas tidak ditemukan.');
        }

        $title         = trim((string) $this->request->getPost('title'));
        $time          = trim((string) $this->request->getPost('time')) ?: $item['time'];
        $location      = trim((string) $this->request->getPost('location')) ?: $item['location'];
        $category      = trim((string) $this->request->getPost('category')) ?: $item['category'];
        $estimatedCost = (int) $this->request->getPost('estimated_cost');
        $notes         = trim((string) $this->request->getPost('notes'));

        if ($title === '') {
            return redirect()->back()->with('error', 'Nama aktivitas tidak boleh kosong.');
        }

        $this->itineraryModel->update($itemId, [
            'title'          => $title,
            'time'           => $time,
            'location'       => $location,
            'category'       => $category,
            'estimated_cost' => $estimatedCost,
            'notes'          => $notes,
            'is_manual'      => 1,
        ]);

        return redirect()->to(site_url("/trips/{$tripId}#itinerary"))
            ->with('message', "Aktivitas '{$title}' berhasil diperbarui.");
    }

    /**
     * Delete Itinerary Item
     */
    public function deleteItineraryItem(int $tripId, int $itemId)
    {
        $userId = auth()->id();
        $trip = $this->getEditableTrip($tripId, $userId);
        if (! $trip) {
            throw PageNotFoundException::forPageNotFound('Trip tidak ditemukan atau Anda tidak memiliki izin edit.');
        }

        $latestVersion = $this->versionModel->getLatestVersion($tripId);
        if (! $latestVersion) {
            return redirect()->back()->with('error', 'Trip belum memiliki versi.');
        }

        $item = $this->itineraryModel->where('id', $itemId)
            ->where('version_id', $latestVersion['id'])
            ->first();

        if (! $item) {
            return redirect()->back()->with('error', 'Aktivitas tidak ditemukan.');
        }

        $this->itineraryModel->delete($itemId);

        if ($this->request->isAJAX() || $this->request->getHeaderLine('HX-Request') !== '') {
            return $this->response->setJSON(['deleted' => true, 'id' => $itemId]);
        }

        return redirect()->to(site_url("/trips/{$tripId}#itinerary"))
            ->with('message', 'Aktivitas berhasil dihapus dari jadwal.');
    }

    /**
     * Edit Manual form.
     */
    public function edit(int $id)
    {
        $userId = auth()->id();
        $trip = $this->getEditableTrip($id, $userId);

        if (! $trip) {
            throw PageNotFoundException::forPageNotFound('Trip tidak ditemukan atau Anda tidak memiliki izin edit.');
        }

        $latestVersion = $this->versionModel->getLatestVersion($id);
        if (! $latestVersion) {
            return redirect()->to("/trips/{$id}")->with('error', 'Trip belum memiliki versi.');
        }

        $itinerary = $this->itineraryModel->getByVersion($latestVersion['id']);
        $worstCases = $this->worstCaseModel->getByVersion($latestVersion['id']);
        $packing = $this->packingModel->getByVersion($latestVersion['id']);

        return view('trips/edit', [
            'title'         => 'Edit Itinerary: ' . esc($trip['destination']),
            'trip'          => $trip,
            'version'       => $latestVersion,
            'itinerary'     => $itinerary,
            'worstCases'    => $worstCases,
            'packing'       => $packing,
        ]);
    }

    /**
     * Save manual edit as a new version.
     */
    public function update(int $id)
    {
        $userId = auth()->id();
        $trip = $this->getEditableTrip($id, $userId);

        if (! $trip) {
            throw PageNotFoundException::forPageNotFound('Trip tidak ditemukan atau Anda tidak memiliki izin edit.');
        }

        $latestVersion = $this->versionModel->getLatestVersion($id);
        $newVersionNo = $latestVersion ? ($latestVersion['version_no'] + 1) : 1;

        $summary = $this->request->getPost('summary') ?: 'Perubahan manual pengguna.';
        $items = (array) $this->request->getPost('items');

        usort($items, static function ($a, $b) {
            $dayA = (int) ($a['day'] ?? 1);
            $dayB = (int) ($b['day'] ?? 1);
            if ($dayA !== $dayB) {
                return $dayA <=> $dayB;
            }
            $timeA = trim((string) ($a['time'] ?? '00:00'));
            $timeB = trim((string) ($b['time'] ?? '00:00'));
            return strcmp($timeA, $timeB);
        });

        $db = \Config\Database::connect();
        $db->transStart();

        $versionId = $this->versionModel->insert([
            'trip_id'    => $id,
            'version_no' => $newVersionNo,
            'summary'    => $summary,
            'source'     => 'manual',
            'model'      => 'manual',
        ]);

        $itineraryToCalculate = [];
        $currentDay = null;
        $daySortOrder = 0;
        foreach ($items as $item) {
            if (empty($item['title'])) continue;
            $day = (int) ($item['day'] ?? 1);
            if ($currentDay !== $day) {
                $currentDay = $day;
                $daySortOrder = 0;
            }
            $cost = isset($item['estimated_cost']) ? (int) $item['estimated_cost'] : 0;
            $row = [
                'version_id'     => $versionId,
                'day'            => $day,
                'time'           => $item['time'] ?? '09:00',
                'title'          => $item['title'],
                'location'       => $item['location'] ?? '-',
                'category'       => $item['category'] ?? 'activity',
                'estimated_cost' => $cost,
                'notes'          => $item['notes'] ?? null,
                'sort_order'     => $daySortOrder++,
            ];
            $this->itineraryModel->insert($row);
            $itineraryToCalculate[] = $row;
        }

        // Copy worst cases and packing from latest version if not provided
        if ($latestVersion) {
            $prevWc = $this->worstCaseModel->getByVersion($latestVersion['id']);
            foreach ($prevWc as $wc) {
                $this->worstCaseModel->insert([
                    'version_id'  => $versionId,
                    'scenario'    => $wc['scenario'],
                    'impact'      => $wc['impact'],
                    'backup_plan' => $wc['backup_plan'],
                ]);
            }

            $prevPack = $this->packingModel->getByVersion($latestVersion['id']);
            foreach ($prevPack as $pi) {
                $this->packingModel->insert([
                    'version_id' => $versionId,
                    'category'   => $pi['category'],
                    'item_name'  => $pi['item_name'],
                ]);
            }
        }

        // Recalculate spending with PHP
        $calc = new \App\Libraries\SpendingCalculator();
        $spendingResult = $calc->calculate($itineraryToCalculate);
        foreach ($spendingResult['categories'] as $cat => $total) {
            $this->spendingModel->insert([
                'version_id'   => $versionId,
                'category'     => $cat,
                'total_amount' => $total,
            ]);
        }

        // Prune older versions if count > 10
        $this->versionModel->pruneOldVersions($id, 10);

        $db->transComplete();

        return redirect()->to("/trips/{$id}")->with('message', "Versi baru ({$newVersionNo}) berhasil disimpan.");
    }

    /**
     * Restore version N (copy forward).
     */
    public function restoreVersion(int $id, int $versionNo)
    {
        $userId = auth()->id();
        $trip = $this->tripModel->findForUser($id, $userId);

        if (! $trip) {
            throw PageNotFoundException::forPageNotFound('Trip tidak ditemukan.');
        }

        $targetVersion = $this->versionModel->getVersion($id, $versionNo);
        if (! $targetVersion) {
            return redirect()->to("/trips/{$id}")->with('error', 'Versi yang ingin dipulihkan tidak ditemukan.');
        }

        $latestVersion = $this->versionModel->getLatestVersion($id);
        $newVersionNo = $latestVersion ? ($latestVersion['version_no'] + 1) : 1;

        $db = \Config\Database::connect();
        $db->transStart();

        $newVersionId = $this->versionModel->insert([
            'trip_id'    => $id,
            'version_no' => $newVersionNo,
            'summary'    => "Salinan pemulihan dari Versi {$versionNo}: " . $targetVersion['summary'],
            'source'     => 'restore',
            'model'      => $targetVersion['model'],
        ]);

        // Copy all items
        $items = $this->itineraryModel->getByVersion($targetVersion['id']);
        foreach ($items as $item) {
            unset($item['id'], $item['created_at'], $item['updated_at']);
            $item['version_id'] = $newVersionId;
            $this->itineraryModel->insert($item);
        }

        $worstCases = $this->worstCaseModel->getByVersion($targetVersion['id']);
        foreach ($worstCases as $wc) {
            unset($wc['id'], $wc['created_at'], $wc['updated_at']);
            $wc['version_id'] = $newVersionId;
            $this->worstCaseModel->insert($wc);
        }

        $packings = $this->packingModel->getByVersion($targetVersion['id']);
        foreach ($packings as $pi) {
            unset($pi['id'], $pi['created_at'], $pi['updated_at']);
            $pi['version_id'] = $newVersionId;
            $this->packingModel->insert($pi);
        }

        $spendings = $this->spendingModel->getByVersion($targetVersion['id']);
        foreach ($spendings as $sp) {
            unset($sp['id'], $sp['created_at'], $sp['updated_at']);
            $sp['version_id'] = $newVersionId;
            $this->spendingModel->insert($sp);
        }

        $this->versionModel->pruneOldVersions($id, 10);

        $db->transComplete();

        return redirect()->to("/trips/{$id}")->with('message', "Versi {$versionNo} berhasil dipulihkan sebagai Versi {$newVersionNo}.");
    }

    /**
     * Preview LLM Revision (AJAX).
     */
    public function previewRevision(int $id)
    {
        $userId = auth()->id();
        $trip = $this->tripModel->findForUser($id, $userId);

        if (! $trip) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Trip tidak ditemukan']);
        }

        $instruction = $this->request->getPost('instruction');
        if (empty(trim((string) $instruction))) {
            return $this->response->setStatusCode(400)->setJSON(['error' => 'Instruksi revisi tidak boleh kosong.']);
        }

        $latestVersion = $this->versionModel->getLatestVersion($id);
        $itinerary = $this->itineraryModel->getByVersion($latestVersion['id']);
        $worstCases = $this->worstCaseModel->getByVersion($latestVersion['id']);
        $packing = $this->packingModel->getByVersion($latestVersion['id']);

        $currentData = [
            'summary'     => $latestVersion['summary'],
            'itinerary'   => $itinerary,
            'worst_cases' => $worstCases,
            'packing'     => $packing,
        ];

        $res = $this->llmService->generateRevision($currentData, (string) $instruction, $userId, $id);

        if (! $res['success']) {
            return $this->response->setJSON(['success' => false, 'error' => $res['error']]);
        }

        // Store temporary revision in session for acceptance
        session()->set('pending_revision_' . $id, $res);

        return $this->response->setJSON([
            'success'  => true,
            'preview'  => $res['data'],
            'spending' => $res['spending'],
            'provider' => $res['provider'],
            'model'    => $res['model'],
        ]);
    }

    /**
     * Apply and save accepted revision as a new version.
     */
    public function applyRevision(int $id)
    {
        $userId = auth()->id();
        $trip = $this->tripModel->findForUser($id, $userId);

        if (! $trip) {
            return redirect()->to('/trips')->with('error', 'Trip tidak ditemukan.');
        }

        $pending = session()->get('pending_revision_' . $id);
        if (! $pending || empty($pending['data'])) {
            return redirect()->to("/trips/{$id}")->with('error', 'Tidak ada pratinjau revisi aktif.');
        }

        session()->remove('pending_revision_' . $id);

        $latestVersion = $this->versionModel->getLatestVersion($id);
        $newVersionNo = $latestVersion ? ($latestVersion['version_no'] + 1) : 1;

        $db = \Config\Database::connect();
        $db->transStart();

        $versionId = $this->versionModel->insert([
            'trip_id'    => $id,
            'version_no' => $newVersionNo,
            'summary'    => $pending['data']['summary'] ?? 'Hasil revisi AI.',
            'source'     => 'revision',
            'model'      => $pending['model'] ?? 'gemini-1.5-flash',
        ]);

        foreach ($pending['data']['itinerary'] as $item) {
            $this->itineraryModel->insert([
                'version_id'     => $versionId,
                'day'            => (int) $item['day'],
                'time'           => $item['time'],
                'title'          => $item['title'],
                'location'       => $item['location'],
                'category'       => $item['category'],
                'estimated_cost' => (int) $item['estimated_cost'],
                'notes'          => $item['notes'] ?? null,
            ]);
        }

        foreach ($pending['data']['worst_cases'] as $wc) {
            $this->worstCaseModel->insert([
                'version_id'  => $versionId,
                'scenario'    => $wc['scenario'],
                'impact'      => $wc['impact'],
                'backup_plan' => $wc['backup_plan'],
            ]);
        }

        foreach ($pending['data']['packing'] as $pi) {
            $this->packingModel->insert([
                'version_id' => $versionId,
                'category'   => $pi['category'],
                'item_name'  => $pi['item_name'],
            ]);
        }

        foreach ($pending['spending']['categories'] as $cat => $total) {
            $this->spendingModel->insert([
                'version_id'   => $versionId,
                'category'     => $cat,
                'total_amount' => $total,
            ]);
        }

        $this->versionModel->pruneOldVersions($id, 10);

        $db->transComplete();

        return redirect()->to("/trips/{$id}")->with('message', "Revisi AI berhasil disimpan sebagai Versi {$newVersionNo}.");
    }

    /**
     * Soft delete trip to Trash.
     */
    public function delete(int $id)
    {
        $userId = auth()->id();
        $trip = $this->tripModel->findForUser($id, $userId);

        if (! $trip) {
            throw PageNotFoundException::forPageNotFound('Trip tidak ditemukan.');
        }

        $this->tripModel->delete($id);

        return redirect()->to('/trips')->with('message', 'Trip dipindahkan ke Tempat Sampah.');
    }

    /**
     * Trash list view.
     */
    public function trash()
    {
        $userId = auth()->id();
        $trashedTrips = $this->tripModel->getTrashForUser($userId, 10);

        return view('trips/trash', [
            'title' => 'Tempat Sampah Trip - KELANA',
            'trips' => $trashedTrips,
            'pager' => $this->tripModel->pager,
        ]);
    }

    /**
     * Restore soft deleted trip.
     */
    public function restore(int $id)
    {
        $userId = auth()->id();
        $trip = $this->tripModel->onlyDeleted()->findForUser($id, $userId);

        if (! $trip) {
            throw PageNotFoundException::forPageNotFound('Trip di sampah tidak ditemukan.');
        }

        $this->tripModel->update($id, ['deleted_at' => null]);

        return redirect()->to('/trips/trash')->with('message', 'Trip berhasil dipulihkan dari sampah.');
    }

    /**
     * Permanent delete trip from Trash.
     */
    public function purge(int $id)
    {
        $userId = auth()->id();
        $trip = $this->tripModel->onlyDeleted()->findForUser($id, $userId);

        if (! $trip) {
            throw PageNotFoundException::forPageNotFound('Trip di sampah tidak ditemukan.');
        }

        $this->tripModel->delete($id, true); // true = purge

        return redirect()->to('/trips/trash')->with('message', 'Trip berhasil dihapus permanen.');
    }

    /**
     * Export to PDF.
     */
    public function exportPdf(int $id)
    {
        $userId = auth()->id();
        $trip = $this->tripModel->findForUser($id, $userId);

        if (! $trip) {
            throw PageNotFoundException::forPageNotFound('Trip tidak ditemukan.');
        }

        $version = $this->versionModel->getLatestVersion($id);
        if (! $version) {
            return redirect()->to("/trips/{$id}")->with('error', 'Versi trip tidak ditemukan.');
        }

        $itinerary = $this->itineraryModel->getByVersion($version['id']);
        $worstCases = $this->worstCaseModel->getByVersion($version['id']);
        $packing = $this->packingModel->getByVersion($version['id']);
        $spending = $this->spendingModel->getByVersion($version['id']);

        $exporter = new PdfExporter();
        $pdfContent = $exporter->generate($trip, $version, $itinerary, $worstCases, $packing, $spending);

        $filename = 'KELANA_' . preg_replace('/[^a-zA-Z0-9_\-]/', '_', $trip['destination']) . '_v' . $version['version_no'] . '.pdf';

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->setBody($pdfContent);
    }

    /**
     * Export to XLSX.
     */
    public function exportXlsx(int $id)
    {
        $userId = auth()->id();
        $trip = $this->tripModel->findForUser($id, $userId);

        if (! $trip) {
            throw PageNotFoundException::forPageNotFound('Trip tidak ditemukan.');
        }

        $version = $this->versionModel->getLatestVersion($id);
        if (! $version) {
            return redirect()->to("/trips/{$id}")->with('error', 'Versi trip tidak ditemukan.');
        }

        $itinerary = $this->itineraryModel->getByVersion($version['id']);
        $worstCases = $this->worstCaseModel->getByVersion($version['id']);
        $packing = $this->packingModel->getByVersion($version['id']);
        $spending = $this->spendingModel->getByVersion($version['id']);

        $exporter = new ExcelExporter();
        $xlsxContent = $exporter->generate($trip, $version, $itinerary, $worstCases, $packing, $spending);

        $filename = 'KELANA_' . preg_replace('/[^a-zA-Z0-9_\-]/', '_', $trip['destination']) . '_v' . $version['version_no'] . '.xlsx';

        return $this->response
            ->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->setBody($xlsxContent);
    }
}
