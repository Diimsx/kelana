<?php

namespace Tests\Feature;

use App\Models\TripModel;
use App\Models\TripVersionModel;
use CodeIgniter\Shield\Models\UserModel;
use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

class TripTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;
    use AuthenticationTesting;

    protected $migrate = false;

    protected function tearDown(): void
    {
        parent::tearDown();
        if (function_exists('auth') && auth()->loggedIn()) {
            auth()->logout();
        }
        $_SESSION = [];
    }

    public function testWizardPageRendersCleanly()
    {
        $userModel = model(UserModel::class);
        $userA = $userModel->findByCredentials(['email' => 'dimas@kelana.test']);
        $this->assertNotNull($userA);

        $res = $this->actingAs($userA)->get('/trips/new');
        $res->assertStatus(200);
        $res->assertSee('Rancang Liburan Impian');
        $res->assertSee('Tentukan Anggaran Anda Dulu');
        $res->assertSee('Rekomendasi Tempat Sesuai Budget');
        $res->assertSee('x-data="tripWizard()"');
        $res->assertDontSee('0 && diff <= 7');
    }

    public function testFullTripLifecycleAndIdorProtection()
    {
        $userModel = model(UserModel::class);
        $userA = $userModel->findByCredentials(['email' => 'dimas@kelana.test']);
        $userB = $userModel->findByCredentials(['email' => 'nisa@kelana.test']);

        $this->assertNotNull($userA);
        $this->assertNotNull($userB);

        // Reset LLM logs for User A to ensure quota is available during test run
        $db = \Config\Database::connect();
        $db->table('llm_logs')->where('user_id', $userA->id)->delete();

        // 1. User A creates trip via wizard submission
        $uniqueDest = 'Jogja_' . time();
        $tripData = [
            'destination'  => $uniqueDest,
            'start_date'   => date('Y-m-d', strtotime('+5 days')),
            'end_date'     => date('Y-m-d', strtotime('+7 days')),
            'start_time'   => '08:00',
            'end_time'     => '21:00',
            'budget'       => 2500000,
            'currency'     => 'IDR',
            'people_count' => 2,
            'style'        => ['Kuliner', 'Budaya'],
            'pace'         => 'Sedang',
            'dietary'      => ['Halal'],
            'notes'        => 'Ingin mencoba kopi joss di stasiun tugu',
        ];

        $res = $this->actingAs($userA)->post('/trips', $tripData);
        $res->assertStatus(302);

        $tripModel = new TripModel();
        $trip = $tripModel->where('user_id', $userA->id)->where('destination', $uniqueDest)->first();
        $this->assertNotNull($trip);
        $this->assertSame('pending', $trip['status']);

        // 2. Poll status
        $statusRes = $this->actingAs($userA)->get("/trips/{$trip['id']}/status");
        $statusRes->assertStatus(200);
        $statusRes->assertJSONExact(['status' => 'pending', 'redirect_url' => null]);

        // 3. Generate trip (executes LLM service with mock/gemini fallback)
        $genRes = $this->actingAs($userA)->post("/trips/{$trip['id']}/generate");
        $genRes->assertStatus(200);
        $json = json_decode($genRes->getJSON(), true);
        $this->assertTrue($json['success']);

        // Check trip status updated to done
        $updatedTrip = $tripModel->find($trip['id']);
        $this->assertSame('done', $updatedTrip['status']);

        // Check Version 1 created
        $versionModel = new TripVersionModel();
        $v1 = $versionModel->getVersion($trip['id'], 1);
        $this->assertNotNull($v1);
        $this->assertSame(1, (int)$v1['version_no']);

        // 4. User A can view the trip (with Google Maps integration)
        $viewRes = $this->actingAs($userA)->get("/trips/{$trip['id']}");
        $viewRes->assertStatus(200);
        $viewRes->assertSee($uniqueDest);
        $viewRes->assertSee('Itinerary Per Hari');
        $viewRes->assertSee('Peta & Navigasi');
        $viewRes->assertSee('Google Maps');

        // 5. IDOR Protection: User B tries to access User A's trip -> MUST throw 404 PageNotFoundException
        try {
            $this->actingAs($userB)->get("/trips/{$trip['id']}");
            $this->fail('Harus gagal 404 untuk pelanggaran IDOR');
        } catch (\CodeIgniter\Exceptions\PageNotFoundException $e) {
            $this->assertSame('Trip tidak ditemukan.', $e->getMessage());
        }

        // 6. Manual edit creates Version 2
        $editData = [
            'summary' => 'Revisi manual jadwal Jogja.',
            'items'   => [
                [
                    'day'            => 1,
                    'time'           => '09:00',
                    'title'          => 'Sarapan Gudeg Wijilan',
                    'location'       => 'Wijilan',
                    'category'       => 'food',
                    'estimated_cost' => 45000,
                    'notes'          => 'Enak',
                ],
                [
                    'day'            => 1,
                    'time'           => '14:00',
                    'title'          => 'Taman Sari Water Castle',
                    'location'       => 'Taman Sari',
                    'category'       => 'attraction',
                    'estimated_cost' => 25000,
                    'notes'          => 'Banyak spot foto',
                ],
            ],
        ];

        $updateRes = $this->actingAs($userA)->post("/trips/{$trip['id']}/edit", $editData);
        $updateRes->assertStatus(302);

        $v2 = $versionModel->getVersion($trip['id'], 2);
        $this->assertNotNull($v2);
        $this->assertSame('manual', $v2['source']);

        // 7. Soft delete to Trash
        $delRes = $this->actingAs($userA)->post("/trips/{$trip['id']}/delete");
        $delRes->assertStatus(302);

        $this->assertNull($tripModel->find($trip['id'])); // Not in active trips
        $this->assertNotNull($tripModel->onlyDeleted()->find($trip['id'])); // In trash

        // 8. Restore from Trash
        $restoreRes = $this->actingAs($userA)->post("/trips/{$trip['id']}/restore");
        $restoreRes->assertStatus(302);
        $this->assertNotNull($tripModel->find($trip['id'])); // Back in active trips

        // 9. Export PDF & Excel
        $pdfRes = $this->actingAs($userA)->get("/trips/{$trip['id']}/export/pdf");
        $pdfRes->assertStatus(200);
        $pdfRes->assertHeader('Content-Type', 'application/pdf');

        $xlsxRes = $this->actingAs($userA)->get("/trips/{$trip['id']}/export/xlsx");
        $xlsxRes->assertStatus(200);
        $xlsxRes->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        // Cleanup
        $tripModel->delete($trip['id'], true);
    }

    public function testCreateTripFromQuickPrompt()
    {
        $userModel = model(UserModel::class);
        $user = $userModel->findByCredentials(['email' => 'dimas@kelana.test']);

        $promptText = 'Liburan 3 hari ke Bali budget 4 juta berdua, suka kuliner seafood jimbaran dan pantai';

        $res = $this->actingAs($user)
            ->withSession()
            ->post('/trips/prompt', ['prompt' => $promptText]);

        $res->assertStatus(302);

        $tripModel = new TripModel();
        $trip = $tripModel->where('user_id', $user->id)
            ->like('destination', 'Bali')
            ->orderBy('id', 'DESC')
            ->first();

        $this->assertNotNull($trip);
        $this->assertSame('Bali', $trip['destination']);
        $this->assertEquals(2, (int) $trip['people_count']);
        $this->assertEquals(4000000, (int) $trip['budget']);

        // Cleanup
        $tripModel->delete($trip['id'], true);
    }

    public function testCreateTripFromQuickPromptDepokNotBali()
    {
        $userModel = model(UserModel::class);
        $user = $userModel->findByCredentials(['email' => 'dimas@kelana.test']);

        $promptText = 'saya ingin pergi ke depok';

        $res = $this->actingAs($user)
            ->withSession()
            ->post('/trips/prompt', ['prompt' => $promptText]);

        $res->assertStatus(302);

        $tripModel = new TripModel();
        $trip = $tripModel->where('user_id', $user->id)
            ->orderBy('id', 'DESC')
            ->first();

        $this->assertNotNull($trip);
        $this->assertSame('Depok', $trip['destination']);
        $this->assertNotSame('Bali', $trip['destination']);

        // Generate itinerary
        $genRes = $this->post("/trips/{$trip['id']}/generate");
        $genRes->assertStatus(200);

        // Fetch trip again
        $updatedTrip = $tripModel->find($trip['id']);
        $this->assertSame('Depok', $updatedTrip['destination']);

        // Check show page
        $showRes = $this->get("/trips/{$trip['id']}");
        $showRes->assertStatus(200);
        $showRes->assertSee('Depok');
        $showRes->assertSee('Titik Maps');

        // Cleanup
        $tripModel->delete($trip['id'], true);
    }

    public function testCreateTripWithBudgetPerPerson()
    {
        $userModel = model(UserModel::class);
        $user = $userModel->findByCredentials(['email' => 'dimas@kelana.test']);

        $postData = [
            'destination'  => 'Lombok',
            'start_date'   => date('Y-m-d', strtotime('+5 days')),
            'end_date'     => date('Y-m-d', strtotime('+7 days')),
            'people_count' => 3,
            'budget'       => 1500000,
            'budget_mode'  => 'per_person',
            'currency'     => 'IDR',
            'start_time'   => '08:00',
            'end_time'     => '21:00',
        ];

        $res = $this->actingAs($user)
            ->withSession()
            ->post('/trips', $postData);

        $res->assertStatus(302);

        $tripModel = new TripModel();
        $trip = $tripModel->where('user_id', $user->id)
            ->where('destination', 'Lombok')
            ->orderBy('id', 'DESC')
            ->first();

        $this->assertNotNull($trip);
        // Total budget should be 1.500.000 * 3 = 4.500.000
        $this->assertEquals(4500000, (int) $trip['budget']);

        // Cleanup
        $tripModel->delete($trip['id'], true);
    }

    public function testPackingItemCrudAndWorstCaseApply()
    {
        $userModel = model(UserModel::class);
        $user = $userModel->findByCredentials(['email' => 'dimas@kelana.test']);
        $tripModel = new TripModel();
        $versionModel = new TripVersionModel();
        $packingModel = new \App\Models\PackingItemModel();
        $worstCaseModel = new \App\Models\WorstCaseModel();

        // Create test trip with version
        $tripId = $tripModel->insert([
            'user_id'      => $user->id,
            'destination'  => 'Bali',
            'start_date'   => '2026-11-20',
            'end_date'     => '2026-11-22',
            'budget'       => 3000000,
            'people_count' => 2,
            'status'       => 'done',
        ]);

        $versionId = $versionModel->insert([
            'trip_id'    => $tripId,
            'version_no' => 1,
            'summary'    => 'Trip uji coba kelengkapan.',
            'source'     => 'llm',
            'model'      => 'mock',
        ]);

        $wcId = $worstCaseModel->insert([
            'version_id'  => $versionId,
            'scenario'    => 'Hujan lebat di pantai',
            'impact'      => 'Tidak bisa snorkeling',
            'backup_plan' => 'Kunjungi Museum Blanco dan Art Gallery di Ubud',
        ]);

        // 1. Add Packing Item
        $addRes = $this->actingAs($user)->withSession()->post("/trips/{$tripId}/packing", [
            'item_name' => 'Kamera underwater Olympus TG-6',
            'category'  => 'Elektronik',
        ]);
        $addRes->assertStatus(302);

        $packingItem = $packingModel->where('version_id', $versionId)->where('item_name', 'Kamera underwater Olympus TG-6')->first();
        $this->assertNotNull($packingItem);

        // 2. Update Packing Item
        $updateRes = $this->post("/trips/{$tripId}/packing/{$packingItem['id']}/update", [
            'item_name' => 'Kamera underwater Olympus TG-6 + Baterai Cadangan',
            'category'  => 'Elektronik',
        ]);
        $updateRes->assertStatus(302);

        $updatedItem = $packingModel->find($packingItem['id']);
        $this->assertSame('Kamera underwater Olympus TG-6 + Baterai Cadangan', $updatedItem['item_name']);

        // 3. Delete Packing Item
        $delRes = $this->post("/trips/{$tripId}/packing/{$packingItem['id']}/delete");
        $delRes->assertStatus(302);
        $this->assertNull($packingModel->find($packingItem['id']));

        // 4. Apply Worst Case Scenario -> Creates Version 2
        $applyRes = $this->post("/trips/{$tripId}/worst-case/{$wcId}/apply");
        $applyRes->assertStatus(302);

        $v2 = $versionModel->getVersion($tripId, 2);
        $this->assertNotNull($v2);
        $this->assertStringContainsString('Penyesuaian Darurat', $v2['summary']);

        // 5. Check BMKG Weather rendered in show view
        $showRes = $this->get("/trips/{$tripId}");
        $showRes->assertStatus(200);
        $showRes->assertSee('Prakiraan Cuaca BMKG');
        $showRes->assertSee('BMKG');

        // Cleanup
        $tripModel->delete($tripId, true);
    }

    public function testTripPublicSharingAndFork()
    {
        $userModel = model(UserModel::class);
        $userA = $userModel->findByCredentials(['email' => 'dimas@kelana.test']);
        $userB = $userModel->findByCredentials(['email' => 'nisa@kelana.test']);

        $tripModel = new TripModel();
        $versionModel = new TripVersionModel();
        $itineraryModel = new \App\Models\ItineraryItemModel();
        $packingModel = new \App\Models\PackingItemModel();

        // 1. Create a trip for User A
        $tripId = $tripModel->insert([
            'user_id'      => $userA->id,
            'destination'  => 'Labuan Bajo Trip',
            'start_date'   => '2026-12-01',
            'end_date'     => '2026-12-03',
            'budget'       => 4500000,
            'currency'     => 'IDR',
            'people_count' => 2,
            'status'       => 'done',
            'is_public'    => 0,
        ]);

        $vId = $versionModel->insert([
            'trip_id'    => $tripId,
            'version_no' => 1,
            'summary'    => 'Petualangan Sailing Komodo.',
            'source'     => 'llm',
            'model'      => 'mock',
        ]);

        $itineraryModel->insert([
            'version_id'     => $vId,
            'day'            => 1,
            'time'           => '08:00',
            'title'          => 'Boarding Kapal Phinisi & Berlayar ke Pulau Kelor',
            'location'       => 'Pelabuhan Labuan Bajo',
            'category'       => 'activity',
            'estimated_cost' => 250000,
            'notes'          => 'Bawa drybag dan sunblock',
        ]);

        $packingModel->insert([
            'version_id' => $vId,
            'category'   => 'Perlengkapan',
            'item_name'  => 'Dry bag 20L & Kacamata Snorkel',
        ]);

        // 2. Before making public, non-owner/guest gets 404
        try {
            $this->get("/trips/{$tripId}/public");
            $this->fail('Expected PageNotFoundException was not thrown');
        } catch (\CodeIgniter\Exceptions\PageNotFoundException $e) {
            $this->assertStringContainsString('Trip ini bersifat privat', $e->getMessage());
        }

        // 3. User A toggles visibility to public
        $toggleRes = $this->actingAs($userA)->withSession()->post("/trips/{$tripId}/visibility");
        $toggleRes->assertStatus(302);

        $updatedTrip = $tripModel->find($tripId);
        $this->assertSame(1, (int) $updatedTrip['is_public']);
        $this->assertNotEmpty($updatedTrip['share_token']);

        // 4. Guest can now view the public trip
        auth()->logout();
        $_SESSION = [];
        $publicRes = $this->get("/trips/{$tripId}/public");
        $publicRes->assertStatus(200);
        $publicRes->assertSee('Labuan Bajo Trip');
        $publicRes->assertSee('Boarding Kapal Phinisi');
        $publicRes->assertSee('Salin Trip Ini');

        // 5. User B forks this public trip
        auth()->logout();
        $_SESSION = [];
        $forkRes = $this->actingAs($userB)->withSession()->post("/trips/{$tripId}/fork");
        $forkRes->assertStatus(302);

        // Verify fork count incremented on source trip
        $sourceAfterFork = $tripModel->find($tripId);
        $this->assertSame(1, (int) $sourceAfterFork['fork_count']);

        // Verify User B now owns a cloned trip
        $forkedTrip = $tripModel->where('user_id', $userB->id)
            ->where('forked_from_id', $tripId)
            ->first();
        $this->assertNotNull($forkedTrip);
        $this->assertSame('Labuan Bajo Trip', $forkedTrip['destination']);

        // Verify cloned version and itinerary items
        $forkedVersion = $versionModel->getLatestVersion($forkedTrip['id']);
        $this->assertNotNull($forkedVersion);
        $forkedItems = $itineraryModel->getByVersion($forkedVersion['id']);
        $this->assertCount(1, $forkedItems);
        $this->assertSame('Boarding Kapal Phinisi & Berlayar ke Pulau Kelor', $forkedItems[0]['title']);

        // Cleanup
        $tripModel->delete($forkedTrip['id'], true);
        $tripModel->delete($tripId, true);
    }

    public function testItineraryReorderingAndManualCrud()
    {
        auth()->logout();
        $_SESSION = [];

        $userModel = model(UserModel::class);
        $userA = $userModel->findByCredentials(['email' => 'dimas@kelana.test']);

        $tripModel = new TripModel();
        $versionModel = new TripVersionModel();
        $itineraryModel = new \App\Models\ItineraryItemModel();

        $tripId = $tripModel->insert([
            'user_id'      => $userA->id,
            'destination'  => 'Bandung Trip',
            'start_date'   => '2026-11-20',
            'end_date'     => '2026-11-22',
            'budget'       => 1500000,
            'currency'     => 'IDR',
            'people_count' => 1,
            'status'       => 'done',
        ]);

        $vId = $versionModel->insert([
            'trip_id'    => $tripId,
            'version_no' => 1,
            'summary'    => 'Kuliner dan alam Bandung.',
            'source'     => 'llm',
            'model'      => 'mock',
        ]);

        // 1. Add Manual Itinerary Item
        $addRes = $this->actingAs($userA)->withSession()->post("/trips/{$tripId}/itinerary/add", [
            'day'            => 1,
            'time'           => '14:00',
            'title'          => 'Ngopi Santai di Armor Kopi Dago Pakar',
            'location'       => 'Dago Pakar, Bandung',
            'category'       => 'food',
            'estimated_cost' => 60000,
            'notes'          => 'Pesan kopi robusta seduh manual dan cireng rujak',
        ]);
        $addRes->assertStatus(302);

        $newItem = $itineraryModel->where('version_id', $vId)->where('title', 'Ngopi Santai di Armor Kopi Dago Pakar')->first();
        $this->assertNotNull($newItem);
        $this->assertSame(1, (int) $newItem['is_manual']);

        // 2. Add Second Item
        $itineraryModel->insert([
            'version_id'     => $vId,
            'day'            => 1,
            'time'           => '17:00',
            'title'          => 'Menikmati Sunset Tebing Keraton',
            'location'       => 'Tebing Keraton',
            'category'       => 'wisata',
            'estimated_cost' => 20000,
            'sort_order'     => 1,
        ]);
        $secondItem = $itineraryModel->where('version_id', $vId)->where('title', 'Menikmati Sunset Tebing Keraton')->first();

        // 3. Reorder Items (swap sort order)
        $reorderRes = $this->withSession()->post("/trips/{$tripId}/reorder", [
            'items' => [
                ['id' => $secondItem['id'], 'day' => 1, 'sort_order' => 0],
                ['id' => $newItem['id'], 'day' => 1, 'sort_order' => 1],
            ],
        ]);
        $reorderRes->assertStatus(200);

        $reordered = $itineraryModel->getByVersion($vId);
        $this->assertSame($secondItem['id'], $reordered[0]['id']);

        // 4. Update Item
        $updateRes = $this->withSession()->post("/trips/{$tripId}/itinerary/{$newItem['id']}/update", [
            'title'          => 'Ngopi di Armor Kopi + Camilan Pisang Goreng',
            'time'           => '14:30',
            'location'       => 'Dago Pakar, Bandung',
            'category'       => 'food',
            'estimated_cost' => 85000,
            'notes'          => 'Tambah pisang goreng keju',
        ]);
        $updateRes->assertStatus(302);

        $updatedItem = $itineraryModel->find($newItem['id']);
        $this->assertSame('Ngopi di Armor Kopi + Camilan Pisang Goreng', $updatedItem['title']);
        $this->assertSame(85000, (int) $updatedItem['estimated_cost']);

        // 5. Delete Item
        $delRes = $this->withSession()->post("/trips/{$tripId}/itinerary/{$newItem['id']}/delete");
        $delRes->assertStatus(302);
        $this->assertNull($itineraryModel->find($newItem['id']));

        // Cleanup
        $tripModel->delete($tripId, true);
    }

    public function testBookmarkPlacesLifecycle()
    {
        auth()->logout();
        $_SESSION = [];

        $userModel = model(UserModel::class);
        $userA = $userModel->findByCredentials(['email' => 'dimas@kelana.test']);
        $bmModel = new \App\Models\BookmarkModel();

        // Clean up previous test bookmarks for userA
        $bmModel->where('user_id', $userA->id)->delete();

        // 1. Toggle Bookmark (Save place)
        $toggleRes = $this->actingAs($userA)->withSession()->post('/bookmarks/toggle', [
            'place_name'       => 'Warung Mak Beng Sanur',
            'place_location'   => 'Sanur, Bali',
            'category'         => 'Kuliner',
            'destination_slug' => 'bali',
            'notes'            => 'Sup kepala ikan legendaris',
        ]);
        $toggleRes->assertStatus(302);

        $bm = $bmModel->where('user_id', $userA->id)->where('place_name', 'Warung Mak Beng Sanur')->first();
        $this->assertNotNull($bm);
        $this->assertSame('Kuliner', $bm['category']);

        // 2. View Saved Places Page
        $listRes = $this->withSession()->get('/bookmarks');
        $listRes->assertStatus(200);
        $listRes->assertSee('Tempat Tersimpan');
        $listRes->assertSee('Warung Mak Beng Sanur');

        // 3. Update Bookmark Notes
        $updateRes = $this->withSession()->post("/bookmarks/{$bm['id']}/update", [
            'notes'    => 'Datang jam 11:30 sebelum antrean panjang',
            'category' => 'Kuliner',
        ]);
        $updateRes->assertStatus(302);

        $updatedBm = $bmModel->find($bm['id']);
        $this->assertSame('Datang jam 11:30 sebelum antrean panjang', $updatedBm['notes']);

        // 4. Toggle Bookmark Again (Unsave)
        $unBookmarkRes = $this->withSession()->post('/bookmarks/toggle', [
            'place_name' => 'Warung Mak Beng Sanur',
        ]);
        $unBookmarkRes->assertStatus(302);
        $this->assertNull($bmModel->find($bm['id']));
    }

    public function testLodgingTransactionAndOverBudgetResolution()
    {
        auth()->logout();
        $_SESSION = [];

        $userModel = model(UserModel::class);
        $user = $userModel->findByCredentials(['email' => 'dimas@kelana.test']);

        $tripModel = new TripModel();
        $versionModel = new TripVersionModel();
        $itineraryModel = new \App\Models\ItineraryItemModel();
        $spendingModel = new \App\Models\SpendingItemModel();
        $bookingModel = new \App\Models\HotelBookingModel();
        $worstCaseModel = new \App\Models\WorstCaseModel();

        $tripId = $tripModel->insert([
            'user_id'      => $user->id,
            'destination'  => 'Yogyakarta',
            'start_date'   => '2026-12-10',
            'end_date'     => '2026-12-12', // 3 days, 2 nights
            'budget'       => 2000000,
            'currency'     => 'IDR',
            'people_count' => 2,
            'status'       => 'done',
        ]);

        $v1Id = $versionModel->insert([
            'trip_id'    => $tripId,
            'version_no' => 1,
            'summary'    => 'Rencana awal Yogyakarta.',
            'source'     => 'llm',
            'model'      => 'mock',
        ]);

        $itineraryModel->insert([
            'version_id'     => $v1Id,
            'day'            => 1,
            'time'           => '09:00',
            'title'          => 'Kunjungan Prambanan',
            'location'       => 'Prambanan, Sleman',
            'category'       => 'attraction',
            'estimated_cost' => 300000,
            'sort_order'     => 0,
        ]);
        $itineraryModel->insert([
            'version_id'     => $v1Id,
            'day'            => 2,
            'time'           => '15:00',
            'title'          => 'Belanja Batik Malioboro',
            'location'       => 'Jl. Malioboro, Yogyakarta',
            'category'       => 'shopping',
            'estimated_cost' => 300000,
            'sort_order'     => 1,
        ]);

        // 0. Unverified / fictional hotel not listed on Booking.com must be rejected cleanly
        $fakeRes = $this->actingAs($user)->withSession()->post("/trips/{$tripId}/lodging/book", [
            'hotel_name'      => 'Hotel Fiktif Tidak Terdaftar',
            'price_per_night' => 400000,
            'location'        => 'Yogyakarta',
            'room_type'       => 'Standard',
            'external_url'    => 'https://www.booking.com/searchresults.html?ss=Lombok',
        ]);
        $fakeRes->assertStatus(302);
        $this->assertNull($bookingModel->getActiveForTrip($tripId));

        // 1. Unconfirmed over-budget verified Booking.com hotel (2 nights x 1.2M = 2.4M + 600k = 3M > 2M budget) must be guarded
        $guardRes = $this->withSession()->post("/trips/{$tripId}/lodging/book", [
            'hotel_name'      => 'Eastparc Hotel Yogyakarta',
            'price_per_night' => 1200000,
            'location'        => 'Depok, Sleman, Yogyakarta',
            'room_type'       => 'Deluxe Garden Room',
            'external_url'    => 'https://www.booking.com/hotel/id/eastparc-yogyakarta.html',
        ]);
        $guardRes->assertStatus(302);
        $this->assertNull($bookingModel->getActiveForTrip($tripId));

        // 2. Confirmed over-budget verified Booking.com lodging records transaction, updates spending & generates worst-case alert
        $confirmRes = $this->withSession()->post("/trips/{$tripId}/lodging/book", [
            'hotel_name'          => 'Eastparc Hotel Yogyakarta',
            'price_per_night'     => 1200000,
            'location'            => 'Depok, Sleman, Yogyakarta',
            'room_type'           => 'Deluxe Garden Room',
            'external_url'        => 'https://www.booking.com/hotel/id/eastparc-yogyakarta.html',
            'confirm_over_budget' => '1',
        ]);
        $confirmRes->assertStatus(302);
        $this->assertStringContainsString("/trips/{$tripId}", (string) $confirmRes->getRedirectUrl(), 'Redirect: ' . (string) $confirmRes->getRedirectUrl() . ' Error: ' . json_encode(session('error')));

        $activeBooking = $bookingModel->getActiveForTrip($tripId);
        $this->assertNotNull($activeBooking);
        $this->assertSame('Eastparc Hotel Yogyakarta', $activeBooking['hotel_name']);
        $this->assertStringStartsWith('https://www.booking.com/hotel/id/eastparc-yogyakarta.html?', (string) $activeBooking['external_url']);
        $this->assertEquals(2400000, (int) $activeBooking['total_price']);
        $this->assertSame(1, (int) $activeBooking['is_over_budget']);

        $wcs = $worstCaseModel->getByVersion($v1Id);
        $wcText = json_encode($wcs);
        $this->assertStringContainsString('Penginapan', $wcText);

        // Check show view displays over-budget alert & hotel transaction reference
        $showRes = $this->get("/trips/{$tripId}");
        $showRes->assertStatus(200);
        $showRes->assertSee('Melebihi Budget');
        $showRes->assertSee($activeBooking['booking_reference']);

        // 3. Auto-resolve over-budget -> creates Version 2 strictly <= 2.000.000
        $resolveRes = $this->withSession()->post("/trips/{$tripId}/budget/resolve", [
            'mode' => 'auto_balance',
        ]);
        $resolveRes->assertStatus(302);

        $v2 = $versionModel->getVersion($tripId, 2);
        $this->assertNotNull($v2);

        $v2Spending = $spendingModel->getByVersion($v2['id']);
        $v2Total = array_sum(array_column($v2Spending, 'total_amount'));
        $this->assertLessThanOrEqual(2000000, $v2Total);

        // 4. Cancel lodging transaction
        $cancelRes = $this->withSession()->post("/trips/{$tripId}/lodging/cancel");
        $cancelRes->assertStatus(302);
        $this->assertNull($bookingModel->getActiveForTrip($tripId));

        // Cleanup
        $tripModel->delete($tripId, true);
    }

    public function testDowngradeLodgingAndIncreaseBudgetModes()
    {
        auth()->logout();
        $_SESSION = [];

        $userModel = model(UserModel::class);
        $user = $userModel->findByCredentials(['email' => 'dimas@kelana.test']);

        $tripModel = new TripModel();
        $versionModel = new TripVersionModel();
        $itineraryModel = new \App\Models\ItineraryItemModel();
        $bookingModel = new \App\Models\HotelBookingModel();

        // Seed offline hotel cache for Yogyakarta with verified Booking.com URLs
        $futureStart = date('Y-m-d', strtotime('+10 days'));
        $futureEnd   = date('Y-m-d', strtotime('+12 days'));
        cache()->save('booking_hotels_' . md5("yogyakarta_{$futureStart}_{$futureEnd}"), [
            ['name' => 'The Patio Yogya', 'price_string' => 'Rp 210.000 / malam', 'price' => 210000, 'review_score' => 8.9, 'review_count' => 630, 'room_type' => 'Budget Double Room', 'location' => 'Kraton, Yogyakarta', 'image_url' => '/img/destinations/yogyakarta.jpg', 'link' => 'https://www.booking.com/hotel/id/the-patio-yogya.html', 'is_live' => false],
            ['name' => 'Eastparc Hotel Yogyakarta', 'price_string' => 'Rp 1.350.000 / malam', 'price' => 1350000, 'review_score' => 9.3, 'review_count' => 2100, 'room_type' => 'Deluxe Garden', 'location' => 'Depok, Sleman', 'image_url' => '/img/destinations/yogyakarta.jpg', 'link' => 'https://www.booking.com/hotel/id/eastparc-yogyakarta.html', 'is_live' => false],
        ], 600);

        $tripId = $tripModel->insert([
            'user_id'      => $user->id,
            'destination'  => 'Yogyakarta',
            'start_date'   => $futureStart,
            'end_date'     => $futureEnd, // 3 days, 2 nights
            'budget'       => 1000000,
            'currency'     => 'IDR',
            'people_count' => 2,
            'status'       => 'done',
        ]);

        $v1Id = $versionModel->insert([
            'trip_id'    => $tripId,
            'version_no' => 1,
            'summary'    => 'Rencana awal dengan hotel mahal.',
            'source'     => 'llm',
            'model'      => 'mock',
        ]);

        $itineraryModel->insert([
            'version_id'     => $v1Id,
            'day'            => 1,
            'time'           => '09:00',
            'title'          => 'Kuliner Jogja',
            'location'       => 'Jl. Wijilan, Yogyakarta',
            'category'       => 'food',
            'estimated_cost' => 300000,
            'sort_order'     => 0,
        ]);
        $itineraryModel->insert([
            'version_id'     => $v1Id,
            'day'            => 1,
            'time'           => '20:00',
            'title'          => 'Eastparc Hotel Yogyakarta',
            'location'       => 'Sleman, Yogyakarta',
            'category'       => 'lodging',
            'estimated_cost' => 2700000,
            'sort_order'     => 1,
        ]);

        // 1. Downgrade lodging picks cheapest (The Patio Yogya 210k x 2 nights = 420k + 300k food = 720k <= 1M budget)
        $downRes = $this->actingAs($user)->withSession()->post("/trips/{$tripId}/budget/resolve", [
            'mode' => 'downgrade_lodging',
        ]);
        $downRes->assertStatus(302);

        $v2 = $versionModel->getVersion($tripId, 2);
        $this->assertNotNull($v2);
        $this->assertStringContainsString('The Patio Yogya', $v2['summary']);

        $activeBooking = $bookingModel->getActiveForTrip($tripId);
        $this->assertNotNull($activeBooking);
        $this->assertSame('The Patio Yogya', $activeBooking['hotel_name']);
        $this->assertStringStartsWith('https://www.booking.com/hotel/id/the-patio-yogya.html?', (string) $activeBooking['external_url']);
        $this->assertSame(0, (int) $activeBooking['is_over_budget']);

        // 2. Add pricey manual activity -> triggers over-budget -> resolve via increase_budget
        $this->withSession()->post("/trips/{$tripId}/itinerary/add", [
            'day'            => 2,
            'time'           => '14:00',
            'title'          => 'Private Batik Workshop VIP',
            'location'       => 'Tirtodipuran, Yogyakarta',
            'category'       => 'activity',
            'estimated_cost' => 800000,
        ])->assertStatus(302);

        $incRes = $this->withSession()->post("/trips/{$tripId}/budget/resolve", [
            'mode' => 'increase_budget',
        ]);
        $incRes->assertStatus(302);

        $updatedTrip = $tripModel->find($tripId);
        $this->assertGreaterThanOrEqual(1520000, (int) $updatedTrip['budget']);

        // Cleanup
        $tripModel->delete($tripId, true);
    }

    public function testLodgingDashboardAndPaymentFlow()
    {
        auth()->logout();
        $_SESSION = [];

        $userModel = model(UserModel::class);
        $user = $userModel->findByCredentials(['email' => 'dimas@kelana.test']);

        $tripModel = new TripModel();
        $versionModel = new TripVersionModel();
        $itineraryModel = new \App\Models\ItineraryItemModel();
        $bookingModel = new \App\Models\HotelBookingModel();

        // Single-day trip: same start & end date must normalize Booking.com checkout to +1 day
        $singleDayStart = date('Y-m-d', strtotime('+14 days'));
        $singleDayCheckout = date('Y-m-d', strtotime('+15 days'));

        // Seed verified Booking.com cache for Lombok +14..+15 so testLodgingDashboardAndPaymentFlow runs hermetically
        cache()->save('booking_hotels_' . md5("lombok_{$singleDayStart}_{$singleDayCheckout}"), [
            ['name' => 'Sammy Cottage Senggigi', 'price_string' => 'Rp 301.320 / malam', 'price' => 301320, 'review_score' => 9.1, 'review_count' => 466, 'room_type' => 'Standard Double Room', 'location' => 'Mangsit, Senggigi, Lombok', 'image_url' => '/img/destinations/lombok.jpg', 'link' => 'https://www.booking.com/hotel/id/sammy-cottage-senggigi.html', 'is_live' => false],
        ], 600);

        $tripId = $tripModel->insert([
            'user_id'      => $user->id,
            'destination'  => 'Lombok',
            'start_date'   => $singleDayStart,
            'end_date'     => $singleDayStart,
            'budget'       => 1500000,
            'currency'     => 'IDR',
            'people_count' => 2,
            'status'       => 'done',
        ]);

        $v1Id = $versionModel->insert([
            'trip_id'    => $tripId,
            'version_no' => 1,
            'summary'    => 'Rencana singgah 1 malam di Lombok.',
            'source'     => 'llm',
            'model'      => 'mock',
        ]);

        $itineraryModel->insert([
            'version_id'     => $v1Id,
            'day'            => 1,
            'time'           => '10:00',
            'title'          => 'Pantai Kuta Mandalika',
            'location'       => 'Lombok Tengah',
            'category'       => 'activity',
            'estimated_cost' => 300000,
            'sort_order'     => 0,
        ]);

        // 1. Selecting a verified Booking.com hotel sets status=pending_payment, preserves direct /hotel/ URL, and redirects to dashboard
        $bookRes = $this->actingAs($user)->withSession()->post("/trips/{$tripId}/lodging/book", [
            'hotel_name'      => 'Sammy Cottage Senggigi',
            'price_per_night' => 301320,
            'location'        => 'Mangsit, Senggigi, Lombok',
            'room_type'       => 'Standard Double Room',
            'external_url'    => 'https://www.booking.com/hotel/id/sammy-cottage-senggigi.html',
        ]);
        $bookRes->assertStatus(302);
        $this->assertStringContainsString("/trips/{$tripId}/lodging", (string) $bookRes->getRedirectUrl());

        $pendingBooking = $bookingModel->getActiveForTrip($tripId);
        $this->assertNotNull($pendingBooking);
        $this->assertSame('pending_payment', $pendingBooking['status']);
        $this->assertSame($singleDayStart, $pendingBooking['checkin_date']);
        $this->assertSame($singleDayCheckout, $pendingBooking['checkout_date']);
        $this->assertStringStartsWith('https://www.booking.com/hotel/id/sammy-cottage-senggigi.html?', (string) $pendingBooking['external_url']);
        $this->assertStringContainsString("checkin={$singleDayStart}", (string) $pendingBooking['external_url']);
        $this->assertStringContainsString("checkout={$singleDayCheckout}", (string) $pendingBooking['external_url']);
        $this->assertStringContainsString('selected_currency=IDR', (string) $pendingBooking['external_url']);

        // 2. Trip show page links to both verified Booking.com property checkout & KELANA dashboard
        $showRes = $this->get("/trips/{$tripId}");
        $showRes->assertStatus(200);
        $showRes->assertSee('https://www.booking.com/hotel/id/sammy-cottage-senggigi.html');
        $showRes->assertSee('Lanjutkan Pembayaran di Booking.com');
        $showRes->assertSee("/trips/{$tripId}/lodging");

        // 3. Dedicated lodging dashboard renders Booking.com checkout handoff + confirmation form
        $dashRes = $this->get("/trips/{$tripId}/lodging");
        $dashRes->assertStatus(200);
        $dashRes->assertSee('Sammy Cottage Senggigi');
        $dashRes->assertSee('Menunggu Transaksi di Booking.com');
        $dashRes->assertSee('https://www.booking.com/hotel/id/sammy-cottage-senggigi.html');
        $dashRes->assertSee("checkin={$singleDayStart}");

        // 4. Recording completed Booking.com transaction inside KELANA marks booking paid & stores Booking.com PIN
        $payRes = $this->withSession()->post("/trips/{$tripId}/lodging/pay", [
            'payment_method'            => 'Booking.com - Kartu Kredit / Debit',
            'booking_confirmation_code' => '4829104821',
            'guest_name'                => 'Dimas Kelana',
            'guest_email'               => 'dimas@kelana.test',
            'checkin_notes'             => 'Tiba pukul 15:00 WITA',
        ]);
        $payRes->assertStatus(302);
        $this->assertStringContainsString("/trips/{$tripId}/lodging", (string) $payRes->getRedirectUrl());

        $paidBooking = $bookingModel->getActiveForTrip($tripId);
        $this->assertNotNull($paidBooking);
        $this->assertSame('paid', $paidBooking['status']);
        $this->assertSame('Booking.com - Kartu Kredit / Debit', $paidBooking['payment_method']);
        $this->assertStringContainsString('4829104821', (string) $paidBooking['notes']);
        $this->assertSame('Dimas Kelana', $paidBooking['guest_name']);
        $this->assertSame('dimas@kelana.test', $paidBooking['guest_email']);
        $this->assertNotEmpty($paidBooking['paid_at']);

        // 5. Re-visiting lodging dashboard shows Booking.com confirmation receipt details
        $voucherRes = $this->get("/trips/{$tripId}/lodging");
        $voucherRes->assertStatus(200);
        $voucherRes->assertSee('Bukti Pencatatan Transaksi Booking.com');
        $voucherRes->assertSee('Dimas Kelana');
        $voucherRes->assertSee('4829104821');

        // Cleanup
        $tripModel->delete($tripId, true);
    }

    public function testTripCreationRejectsPastAndOverYearHorizonDates()
    {
        auth()->logout();
        $_SESSION = [];

        $userModel = model(UserModel::class);
        $user = $userModel->findByCredentials(['email' => 'dimas@kelana.test']);

        $db = \Config\Database::connect();
        $db->table('llm_logs')->where('user_id', $user->id)->delete();

        $tripModel = new TripModel();

        // 1. Reject past departure date
        $pastRes = $this->actingAs($user)->withSession()->post('/trips', [
            'destination'  => 'Bandung',
            'start_date'   => date('Y-m-d', strtotime('-2 days')),
            'end_date'     => date('Y-m-d', strtotime('+1 day')),
            'budget'       => 2000000,
            'currency'     => 'IDR',
            'people_count' => 2,
        ]);
        $pastRes->assertStatus(302);
        $this->assertStringContainsString('masa lalu', (string) session('error'));

        // 2. Reject departure date beyond 12 months (e.g. 2 years ahead)
        $twoYearsMarker = 'BandungFar_' . time();
        $farRes = $this->withSession()->post('/trips', [
            'destination'  => $twoYearsMarker,
            'start_date'   => date('Y-m-d', strtotime('+730 days')),
            'end_date'     => date('Y-m-d', strtotime('+732 days')),
            'budget'       => 2000000,
            'currency'     => 'IDR',
            'people_count' => 2,
        ]);
        $farRes->assertStatus(302);
        $this->assertStringContainsString('12 bulan', (string) session('error'));
        $this->assertNull($tripModel->where('destination', $twoYearsMarker)->first());

        // 3. Accept departure within 12 months (e.g. +300 days)
        $validHorizonMarker = 'BandungYear_' . time();
        $okRes = $this->withSession()->post('/trips', [
            'destination'  => $validHorizonMarker,
            'start_date'   => date('Y-m-d', strtotime('+300 days')),
            'end_date'     => date('Y-m-d', strtotime('+302 days')),
            'budget'       => 2500000,
            'currency'     => 'IDR',
            'people_count' => 2,
        ]);
        $okRes->assertStatus(302);

        $created = $tripModel->where('destination', $validHorizonMarker)->first();
        $this->assertNotNull($created);
        $this->assertStringContainsString("/trips/{$created['id']}/loading", (string) $okRes->getRedirectUrl());

        $tripModel->delete($created['id'], true);
    }
}
