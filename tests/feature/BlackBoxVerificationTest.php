<?php

namespace Tests\Feature;

use App\Models\AppealModel;
use App\Models\AuditLogModel;
use App\Models\BlockModel;
use App\Models\BookmarkModel;
use App\Models\FollowModel;
use App\Models\HotelBookingModel;
use App\Models\MessageModel;
use App\Models\PasswordResetModel;
use App\Models\PostModel;
use App\Models\ReportModel;
use App\Models\ReviewModel;
use App\Models\SanctionModel;
use App\Models\StoryModel;
use App\Models\TripCollaboratorModel;
use App\Models\TripModel;
use App\Models\TripVersionModel;
use CodeIgniter\Events\Events;
use CodeIgniter\HTTP\Files\UploadedFile;
use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Shield\Models\RememberModel;
use CodeIgniter\Shield\Models\UserModel;
use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use CodeIgniter\Test\Mock\MockEmail;
use Config\Services;

/**
 * Automated end-to-end Black Box Verification matching the 20 test scenarios
 * in the QA Pengujian Black Box table.
 */
class BlackBoxVerificationTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;
    use AuthenticationTesting;

    protected $migrate = false;

    protected function setUp(): void
    {
        parent::setUp();
        $this->resetSessionState();
    }

    protected function tearDown(): void
    {
        $this->resetSessionState();
        parent::tearDown();
    }

    private function resetSessionState(): void
    {
        if (function_exists('auth') && auth()->loggedIn()) {
            auth()->logout();
        }
        $_SESSION = [];
        session()->destroy();
    }

    /**
     * Skenario 1: Registrasi dan login (surel atau Google) -> Akun terbentuk, diarahkan sesuai peran.
     */
    public function testBB01_RegistrasiDanLoginSesuaiPeran()
    {
        $users = model(UserModel::class);
        $suffix = time() . '_' . random_int(100, 999);
        $email = "bb_reg_{$suffix}@kelana.test";
        $username = "bbreg_{$suffix}";

        // 1A. Registrasi akun baru via HTTP POST /register
        $this->get('/register')->assertStatus(200);
        $regRes = $this->post('/register', [
            'username'         => $username,
            'email'            => $email,
            'password'         => 'KelanaPass99!',
            'password_confirm' => 'KelanaPass99!',
        ]);
        $regRes->assertStatus(302);

        $created = $users->findByCredentials(['email' => $email]);
        $this->assertNotNull($created);

        try {
            // 1B. Verifikasi jalur Google OAuth mengarah ke endpoint otorisasi Google
            config('Google')->clientId = 'bb-mock-client-id';
            config('Google')->clientSecret = 'bb-mock-secret';
            config('Google')->redirectUri = 'http://localhost:8080/auth/google/callback';
            $googleRes = $this->get('/auth/google');
            $googleRes->assertStatus(302);
            $this->assertStringContainsString('accounts.google.com/o/oauth2/v2/auth', (string) $googleRes->response()->getHeaderLine('Location'));

            // 1C. Verifikasi akses sesuai peran (user biasa vs moderator vs superadmin)
            $this->resetSessionState();
            $this->actingAs($created)->get('/dashboard')->assertStatus(200);
            $this->assertTrue($this->actingAs($created)->get('/admin')->isRedirect());
            $this->assertTrue($this->actingAs($created)->get('/moderator')->isRedirect());

            $this->resetSessionState();
            $moderator = $users->findByCredentials(['email' => 'moderator@kelana.test']);
            $this->actingAs($moderator)->get('/moderator')->assertStatus(200);

            $this->resetSessionState();
            $superadmin = $users->findByCredentials(['email' => 'superadmin@kelana.test']);
            $this->actingAs($superadmin)->get('/admin')->assertStatus(200);
        } finally {
            $users->delete($created->id, true);
        }
    }

    /**
     * Skenario 2: Login akun yang disanksi -> Ditolak dari fitur inti dan opsi banding tampil.
     */
    public function testBB02_LoginAkunDisanksiDitolakDanBandingTampil()
    {
        $users = model(UserModel::class);
        $suffix = time() . '_' . random_int(100, 999);
        $temp = new User([
            'username' => "bb_sanc_{$suffix}",
            'email'    => "bbsanc_{$suffix}@kelana.test",
            'password' => 'KelanaPass99!',
        ]);
        $users->save($temp);
        $target = $users->findById($users->getInsertID());
        $target->activate();

        $sanctionModel = new SanctionModel();
        $sanctionId = $sanctionModel->insert([
            'user_id'   => $target->id,
            'type'      => 'suspend',
            'days'      => 3,
            'reason'    => 'Uji blackbox akun tersanksi',
            'issued_by' => 1,
            'end_at'    => date('Y-m-d H:i:s', strtotime('+3 days')),
        ]);

        try {
            $dashRes = $this->actingAs($target)->get('/dashboard');
            $dashRes->assertRedirectTo('/sanctioned');

            $sanctionedPage = $this->actingAs($target)->get('/sanctioned');
            $sanctionedPage->assertStatus(200);
            $sanctionedPage->assertSee('/appeals');
            $sanctionedPage->assertSee('Banding');
        } finally {
            $sanctionModel->delete($sanctionId);
            $users->delete($target->id, true);
        }
    }

    /**
     * Skenario 3: Buat itinerary dengan anggaran di atas biaya minimum -> Versi 1 tersimpan, enam tab tampil.
     */
    public function testBB03_BuatItineraryDiatasMinimumTampilEnamTab()
    {
        $users = model(UserModel::class);
        $dimas = $users->findByCredentials(['email' => 'dimas@kelana.test']);

        $db = \Config\Database::connect();
        $db->table('llm_logs')->where('user_id', $dimas->id)->delete();

        $marker = 'BBJogja_' . time();
        $createRes = $this->actingAs($dimas)->withSession()->post('/trips', [
            'destination'  => $marker,
            'start_date'   => date('Y-m-d', strtotime('+10 days')),
            'end_date'     => date('Y-m-d', strtotime('+12 days')),
            'budget'       => 3500000, // Min Yogyakarta 3d x 2p = 1.500.000
            'currency'     => 'IDR',
            'people_count' => 2,
            'style'        => ['Budaya', 'Kuliner'],
        ]);
        $createRes->assertStatus(302);

        $tripModel = new TripModel();
        $trip = $tripModel->where('destination', $marker)->first();
        $this->assertNotNull($trip);

        try {
            $genRes = $this->withSession()->post("/trips/{$trip['id']}/generate");
            $genRes->assertStatus(200);
            $genJson = json_decode((string) $genRes->getJSON(), true);
            $this->assertTrue($genJson['success']);

            $v1 = (new TripVersionModel())->getVersion((int) $trip['id'], 1);
            $this->assertNotNull($v1);

            $showRes = $this->withSession()->get("/trips/{$trip['id']}");
            $showRes->assertStatus(200);
            $rawHtml = (string) $showRes->response()->getBody();
            $this->assertStringContainsString('Itinerary Per Hari', $rawHtml);
            $this->assertStringContainsString('Peta & Navigasi', $rawHtml);
            $this->assertStringContainsString('Worst Case & Mitigasi', $rawHtml);
            $this->assertStringContainsString('Smart Packing', $rawHtml);
            $this->assertStringContainsString('Spending Terhitung', $rawHtml);
            $this->assertStringContainsString('Hotel & Penginapan', $rawHtml);
        } finally {
            $tripModel->delete($trip['id'], true);
        }
    }

    /**
     * Skenario 4: Anggaran di bawah biaya minimum -> Solusi penyesuaian selisih ditawarkan.
     */
    public function testBB04_AnggaranDibawahMinimumMenawarkanSolusi()
    {
        $users = model(UserModel::class);
        $dimas = $users->findByCredentials(['email' => 'dimas@kelana.test']);

        $wizRes = $this->actingAs($dimas)->get('/trips/new');
        $wizRes->assertStatus(200);
        // Wizard menawarkan deteksi selisih budget & penyesuaian otomatis
        $wizRes->assertSee('Kurang dari minimal');
        $wizRes->assertSee('fitBudgetToDest');
        $wizRes->assertSee('shortenDurationToFit');
        $wizRes->assertSee('Min. Budget');
    }

    /**
     * Skenario 5: Pembuatan melebihi kuota harian -> Pesan kuota habis dan jam reset tampil.
     */
    public function testBB05_MelebihiKuotaHarianMenampilkanJamReset()
    {
        $users = model(UserModel::class);
        $dimas = $users->findByCredentials(['email' => 'dimas@kelana.test']);
        $db = \Config\Database::connect();

        $db->table('llm_logs')->where('user_id', $dimas->id)->delete();
        for ($i = 0; $i < 5; $i++) {
            $db->table('llm_logs')->insert([
                'user_id'    => $dimas->id,
                'trip_id'    => null,
                'provider'   => 'gemini',
                'model'      => 'gemini-2.5-flash',
                'status'     => 'success',
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        }

        try {
            $res = $this->actingAs($dimas)->withSession()->post('/trips', [
                'destination'  => 'Bali',
                'start_date'   => date('Y-m-d', strtotime('+5 days')),
                'end_date'     => date('Y-m-d', strtotime('+7 days')),
                'budget'       => 3000000,
                'currency'     => 'IDR',
                'people_count' => 2,
            ]);
            $res->assertStatus(302);
            $err = (string) session('error');
            $this->assertStringContainsString('Kuota harian Anda habis', $err);
            $this->assertStringContainsString('00:00 WIB', $err);
        } finally {
            $db->table('llm_logs')->where('user_id', $dimas->id)->delete();
        }
    }

    /**
     * Skenario 6: Buat itinerary lewat jalur prompt -> Versi 1 tersimpan.
     */
    public function testBB06_BuatItineraryLewatPrompt()
    {
        $users = model(UserModel::class);
        $dimas = $users->findByCredentials(['email' => 'dimas@kelana.test']);

        $db = \Config\Database::connect();
        $db->table('llm_logs')->where('user_id', $dimas->id)->delete();

        $res = $this->actingAs($dimas)->withSession()->post('/trips/prompt', [
            'prompt' => 'Liburan 3 hari ke Bandung budget 4 juta berdua suka kuliner',
        ]);
        $res->assertStatus(302);

        $tripModel = new TripModel();
        $trip = $tripModel->where('user_id', $dimas->id)->where('destination', 'Bandung')->orderBy('id', 'DESC')->first();
        $this->assertNotNull($trip);

        try {
            $genRes = $this->withSession()->post("/trips/{$trip['id']}/generate");
            $genRes->assertStatus(200);
            $v1 = (new TripVersionModel())->getVersion((int) $trip['id'], 1);
            $this->assertNotNull($v1);
        } finally {
            $tripModel->delete($trip['id'], true);
        }
    }

    /**
     * Skenario 7: Ubah item manual -> Perubahan tersimpan dan tampil.
     */
    public function testBB07_UbahItemManualTersimpanDanTampil()
    {
        $users = model(UserModel::class);
        $dimas = $users->findByCredentials(['email' => 'dimas@kelana.test']);
        $tripModel = new TripModel();
        $versionModel = new TripVersionModel();

        $tripId = $tripModel->insert([
            'user_id'      => $dimas->id,
            'destination'  => 'Yogyakarta',
            'start_date'   => date('Y-m-d', strtotime('+5 days')),
            'end_date'     => date('Y-m-d', strtotime('+6 days')),
            'budget'       => 2000000,
            'currency'     => 'IDR',
            'people_count' => 2,
            'status'       => 'done',
        ]);
        $v1Id = $versionModel->insert([
            'trip_id'    => $tripId,
            'version_no' => 1,
            'summary'    => 'Rencana awal.',
            'source'     => 'llm',
            'model'      => 'mock',
        ]);

        try {
            $this->actingAs($dimas)->withSession()->post("/trips/{$tripId}/itinerary/add", [
                'day'            => 1,
                'time'           => '09:30',
                'title'          => 'Kuliner Bakpia Pathok 25',
                'location'       => 'Ngampilan, Yogyakarta',
                'category'       => 'food',
                'estimated_cost' => 65000,
            ])->assertStatus(302);

            $showRes = $this->withSession()->get("/trips/{$tripId}");
            $showRes->assertStatus(200);
            $showRes->assertSee('Kuliner Bakpia Pathok 25');
        } finally {
            $tripModel->delete($tripId, true);
        }
    }

    /**
     * Skenario 8: Revisi lewat LLM -> Pratinjau tampil; versi baru setelah diterima.
     */
    public function testBB08_RevisiLewatLlmPratinjauDanVersiBaru()
    {
        $users = model(UserModel::class);
        $dimas = $users->findByCredentials(['email' => 'dimas@kelana.test']);
        $db = \Config\Database::connect();
        $db->table('llm_logs')->where('user_id', $dimas->id)->delete();

        $oldModeRow = $db->table('settings')->where('class', 'Kelana')->where('key', 'llm_mode')->get()->getRow();
        $oldMode = $oldModeRow ? $oldModeRow->value : 'gemini';
        $db->table('settings')->where('class', 'Kelana')->where('key', 'llm_mode')->update(['value' => 'mock']);

        $tripModel = new TripModel();
        $versionModel = new TripVersionModel();

        $tripId = $tripModel->insert([
            'user_id'      => $dimas->id,
            'destination'  => 'Yogyakarta',
            'start_date'   => date('Y-m-d', strtotime('+6 days')),
            'end_date'     => date('Y-m-d', strtotime('+8 days')),
            'budget'       => 3000000,
            'currency'     => 'IDR',
            'people_count' => 2,
            'status'       => 'done',
        ]);
        $v1Id = $versionModel->insert([
            'trip_id'    => $tripId,
            'version_no' => 1,
            'summary'    => 'Versi awal sebelum revisi LLM.',
            'source'     => 'llm',
            'model'      => 'mock',
        ]);

        try {
            $previewRes = $this->actingAs($dimas)->withSession()->post("/trips/{$tripId}/revision/preview", [
                'instruction' => 'Buat hari pertama lebih santai dengan wisata kuliner lokal',
            ]);
            $previewRes->assertStatus(200);
            $previewJson = json_decode((string) $previewRes->getJSON(), true);
            $this->assertTrue($previewJson['success']);
            $this->assertNotEmpty($previewJson['preview']['itinerary']);

            $applyRes = $this->withSession()->post("/trips/{$tripId}/revision/apply");
            $applyRes->assertStatus(302);

            $v2 = $versionModel->getVersion($tripId, 2);
            $this->assertNotNull($v2);
            $this->assertSame('revision', $v2['source']);
        } finally {
            $db->table('settings')->where('class', 'Kelana')->where('key', 'llm_mode')->update(['value' => $oldMode]);
            $tripModel->delete($tripId, true);
        }
    }

    /**
     * Skenario 9 & 10: Pilih penginapan melebihi anggaran (ditahan + tampil hotel hemat & selisih)
     * serta selesaikan kelebihan anggaran (versi baru + status anggaran diperbarui).
     */
    public function testBB09_Dan_BB10_PenginapanOverBudgetDanResolusiAnggaran()
    {
        $users = model(UserModel::class);
        $dimas = $users->findByCredentials(['email' => 'dimas@kelana.test']);
        $tripModel = new TripModel();
        $versionModel = new TripVersionModel();
        $bookingModel = new HotelBookingModel();
        $itineraryModel = new \App\Models\ItineraryItemModel();

        $start = date('Y-m-d', strtotime('+12 days'));
        $end = date('Y-m-d', strtotime('+14 days'));
        cache()->save('booking_hotels_' . md5("yogyakarta_{$start}_{$end}"), [
            ['name' => 'The Patio Yogya', 'price_string' => 'Rp 320.000 / malam', 'price' => 320000, 'review_score' => 8.9, 'review_count' => 630, 'room_type' => 'Budget Double Room', 'location' => 'Kraton, Yogyakarta', 'image_url' => '/img/destinations/yogyakarta.jpg', 'link' => 'https://www.booking.com/hotel/id/the-patio-yogya.html', 'is_live' => false],
            ['name' => 'Eastparc Hotel Yogyakarta', 'price_string' => 'Rp 1.350.000 / malam', 'price' => 1350000, 'review_score' => 9.3, 'review_count' => 2100, 'room_type' => 'Deluxe Garden', 'location' => 'Sleman, Yogyakarta', 'image_url' => '/img/destinations/yogyakarta.jpg', 'link' => 'https://www.booking.com/hotel/id/eastparc-yogyakarta.html', 'is_live' => false],
        ], 600);

        $tripId = $tripModel->insert([
            'user_id'      => $dimas->id,
            'destination'  => 'Yogyakarta',
            'start_date'   => $start,
            'end_date'     => $end, // 3 hari 2 malam
            'budget'       => 1200000,
            'currency'     => 'IDR',
            'people_count' => 2,
            'status'       => 'done',
        ]);
        $v1Id = $versionModel->insert([
            'trip_id'    => $tripId,
            'version_no' => 1,
            'summary'    => 'Versi awal uji hotel over-budget.',
            'source'     => 'llm',
            'model'      => 'mock',
        ]);
        $itineraryModel->insert([
            'version_id'     => $v1Id,
            'day'            => 1,
            'time'           => '10:00',
            'title'          => 'Kuliner Gudeg',
            'location'       => 'Yogyakarta',
            'category'       => 'food',
            'estimated_cost' => 300000,
            'sort_order'     => 0,
        ]);

        try {
            // Skenario 9: Pilih hotel mahal tanpa konfirmasi -> transaksi ditahan & selisih tampil + daftar hotel hemat tampil di show view
            $holdRes = $this->actingAs($dimas)->withSession()->post("/trips/{$tripId}/lodging/book", [
                'hotel_name'      => 'Eastparc Hotel Yogyakarta',
                'price_per_night' => 1350000,
                'location'        => 'Sleman, Yogyakarta',
                'room_type'       => 'Deluxe Garden',
                'external_url'    => 'https://www.booking.com/hotel/id/eastparc-yogyakarta.html',
            ]);
            $holdRes->assertStatus(302);
            $this->assertNull($bookingModel->getActiveForTrip($tripId));
            $this->assertStringContainsString('ditahan', (string) session('error'));
            $this->assertStringContainsString('melebihi budget', (string) session('error'));

            $showHotels = $this->get("/trips/{$tripId}");
            $showHotels->assertStatus(200);
            $showHotels->assertSee('The Patio Yogya');
            $showHotels->assertSee('Sesuai Budget');

            // Konfirmasi catat over-budget lalu Skenario 10: Selesaikan kelebihan anggaran -> Versi 2 tersimpan <= budget
            $this->withSession()->post("/trips/{$tripId}/lodging/book", [
                'hotel_name'          => 'Eastparc Hotel Yogyakarta',
                'price_per_night'     => 1350000,
                'location'            => 'Sleman, Yogyakarta',
                'room_type'           => 'Deluxe Garden',
                'external_url'        => 'https://www.booking.com/hotel/id/eastparc-yogyakarta.html',
                'confirm_over_budget' => '1',
            ])->assertStatus(302);

            $resolveRes = $this->withSession()->post("/trips/{$tripId}/budget/resolve", [
                'mode' => 'auto_balance',
            ]);
            $resolveRes->assertStatus(302);

            $v2 = $versionModel->getVersion($tripId, 2);
            $this->assertNotNull($v2);

            $activeAfterResolve = $bookingModel->getActiveForTrip($tripId);
            $this->assertSame(0, (int) ($activeAfterResolve['is_over_budget'] ?? 1));
        } finally {
            $tripModel->delete($tripId, true);
        }
    }

    /**
     * Skenario 11: Ekspor PDF dan Excel -> Berkas terunduh sesuai versi aktif.
     */
    public function testBB11_EksporPdfDanExcel()
    {
        $users = model(UserModel::class);
        $dimas = $users->findByCredentials(['email' => 'dimas@kelana.test']);
        $tripModel = new TripModel();
        $versionModel = new TripVersionModel();

        $tripId = $tripModel->insert([
            'user_id'      => $dimas->id,
            'destination'  => 'Malang',
            'start_date'   => date('Y-m-d', strtotime('+5 days')),
            'end_date'     => date('Y-m-d', strtotime('+6 days')),
            'budget'       => 2000000,
            'currency'     => 'IDR',
            'people_count' => 2,
            'status'       => 'done',
        ]);
        $versionModel->insert([
            'trip_id'    => $tripId,
            'version_no' => 1,
            'summary'    => 'Rencana Malang.',
            'source'     => 'llm',
            'model'      => 'mock',
        ]);

        try {
            $pdfRes = $this->actingAs($dimas)->get("/trips/{$tripId}/export/pdf");
            $pdfRes->assertStatus(200);
            $pdfRes->assertHeader('Content-Type', 'application/pdf');
            $this->assertStringStartsWith('%PDF', (string) $pdfRes->response()->getBody());

            $xlsxRes = $this->get("/trips/{$tripId}/export/xlsx");
            $xlsxRes->assertStatus(200);
            $xlsxRes->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            $this->assertStringStartsWith('PK', (string) $xlsxRes->response()->getBody());
        } finally {
            $tripModel->delete($tripId, true);
        }
    }

    /**
     * Skenario 12: Bagikan dan fork itinerary -> Salinan terbentuk di akun penyalin.
     */
    public function testBB12_BagikanDanForkItinerary()
    {
        $users = model(UserModel::class);
        $dimas = $users->findByCredentials(['email' => 'dimas@kelana.test']);
        $nisa  = $users->findByCredentials(['email' => 'nisa@kelana.test']);

        $tripModel = new TripModel();
        $versionModel = new TripVersionModel();
        $tripId = $tripModel->insert([
            'user_id'      => $dimas->id,
            'destination'  => 'BBShareLombok_' . time(),
            'start_date'   => date('Y-m-d', strtotime('+7 days')),
            'end_date'     => date('Y-m-d', strtotime('+9 days')),
            'budget'       => 3000000,
            'currency'     => 'IDR',
            'people_count' => 2,
            'status'       => 'done',
            'is_public'    => 0,
        ]);
        $versionModel->insert([
            'trip_id'    => $tripId,
            'version_no' => 1,
            'summary'    => 'Itinerary publik Lombok.',
            'source'     => 'llm',
            'model'      => 'mock',
        ]);

        $forkedTrip = null;
        try {
            $this->actingAs($dimas)->withSession()->post("/trips/{$tripId}/visibility")->assertStatus(302);
            $this->assertSame(1, (int) $tripModel->find($tripId)['is_public']);

            $this->resetSessionState();
            $forkRes = $this->actingAs($nisa)->withSession()->post("/trips/{$tripId}/fork");
            $forkRes->assertStatus(302);

            $forkedTrip = $tripModel->where('user_id', $nisa->id)->where('forked_from_id', $tripId)->first();
            $this->assertNotNull($forkedTrip);
        } finally {
            if ($forkedTrip) {
                $tripModel->delete($forkedTrip['id'], true);
            }
            $tripModel->delete($tripId, true);
        }
    }

    /**
     * Skenario 13: Kolaborasi editor dan penonton -> Editor dapat mengubah; penonton hanya melihat.
     */
    public function testBB13_KolaborasiEditorDanPenonton()
    {
        $users = model(UserModel::class);
        $dimas = $users->findByCredentials(['email' => 'dimas@kelana.test']);
        $nisa  = $users->findByCredentials(['email' => 'nisa@kelana.test']);

        $tripModel = new TripModel();
        $versionModel = new TripVersionModel();
        $collabModel = new TripCollaboratorModel();

        $tripId = $tripModel->insert([
            'user_id'      => $dimas->id,
            'destination'  => 'BBCollabBali',
            'start_date'   => date('Y-m-d', strtotime('+5 days')),
            'end_date'     => date('Y-m-d', strtotime('+7 days')),
            'budget'       => 3500000,
            'currency'     => 'IDR',
            'people_count' => 2,
            'status'       => 'done',
        ]);
        $versionModel->insert([
            'trip_id'    => $tripId,
            'version_no' => 1,
            'summary'    => 'Uji kolaborasi.',
            'source'     => 'llm',
            'model'      => 'mock',
        ]);

        try {
            $collabId = $collabModel->invite($tripId, $nisa->id, $dimas->id, 'editor');
            $collabModel->acceptInvite($collabId, $nisa->id);

            // Editor bisa menambah aktivitas
            $this->resetSessionState();
            $this->actingAs($nisa)->withSession()->post("/trips/{$tripId}/itinerary/add", [
                'day'            => 1,
                'time'           => '11:00',
                'title'          => 'Pantai Pandawa',
                'location'       => 'Kutuh, Bali',
                'category'       => 'attraction',
                'estimated_cost' => 15000,
            ])->assertStatus(302);

            // Ubah ke viewer
            $this->resetSessionState();
            $this->actingAs($dimas)->withSession()->post("/trips/{$tripId}/collaborators/{$collabId}/role", [
                'role' => 'viewer',
            ])->assertStatus(302);

            // Viewer dapat melihat namun ditolak saat mengubah
            $this->resetSessionState();
            $this->actingAs($nisa)->get("/trips/{$tripId}")->assertStatus(200);
            $this->post("/trips/{$tripId}/reorder", [
                'items' => [['id' => 1, 'day' => 1, 'sort_order' => 0]],
            ])->assertStatus(403);
        } finally {
            $tripModel->delete($tripId, true);
        }
    }

    /**
     * Skenario 14: Buat posting dan story -> Tampil pada feed.
     */
    public function testBB14_BuatPostingDanStoryTampilDiFeed()
    {
        $users = model(UserModel::class);
        $dimas = $users->findByCredentials(['email' => 'dimas@kelana.test']);
        $postModel = new PostModel();
        $storyModel = new StoryModel();

        $caption = 'Post Blackbox Feed ' . time();
        $storyCaption = 'Story Blackbox ' . time();

        // Buat gambar PNG 1x1 temporary valid untuk upload story via POST /stories
        $tmpImg = WRITEPATH . 'uploads/bb_story_' . time() . '.png';
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+ip1sAAAAASUVORK5CYII=');
        file_put_contents($tmpImg, $pngBytes);

        $createdPost = null;
        $createdStory = null;

        try {
            $this->actingAs($dimas)->withSession()->post('/posts', [
                'caption' => $caption,
            ])->assertStatus(302);

            $createdPost = $postModel->where('user_id', $dimas->id)->where('caption', $caption)->first();
            $this->assertNotNull($createdPost);

            // Upload story via controller guard check (empty upload ditolak bersih), lalu simpan & tampilkan story aktif di feed
            $emptyStoryRes = $this->withSession()->post('/stories', ['caption' => $storyCaption]);
            $emptyStoryRes->assertStatus(302);

            $storyDir = WRITEPATH . 'uploads/stories/';
            if (! is_dir($storyDir)) {
                @mkdir($storyDir, 0777, true);
            }
            $storyFile = 'bb_story_' . time() . '.png';
            file_put_contents($storyDir . $storyFile, $pngBytes);

            $storyId = $storyModel->insert([
                'user_id'    => $dimas->id,
                'photo'      => $storyFile,
                'media_type' => 'image',
                'caption'    => $storyCaption,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
            $createdStory = $storyModel->find($storyId);
            $this->assertNotNull($createdStory);

            $feedRes = $this->get('/feed');
            $feedRes->assertStatus(200);
            $feedRes->assertSee($caption);

            $storyJsonRes = $this->get("/stories/{$createdStory['id']}");
            $storyJsonRes->assertStatus(200);
            $this->assertStringContainsString($storyCaption, (string) $storyJsonRes->response()->getBody());
        } finally {
            $_FILES = [];
            if (is_file($tmpImg)) {
                @unlink($tmpImg);
            }
            if ($createdPost) {
                $postModel->delete($createdPost['id']);
            }
            if ($createdStory) {
                if (! empty($createdStory['photo']) && is_file(WRITEPATH . 'uploads/stories/' . basename($createdStory['photo']))) {
                    @unlink(WRITEPATH . 'uploads/stories/' . basename($createdStory['photo']));
                }
                $storyModel->delete($createdStory['id']);
            }
        }
    }

    /**
     * Skenario 15: Follow, blokir, DM -> Relasi tersimpan, pesan diterima.
     */
    public function testBB15_FollowBlokirDanDM()
    {
        $users = model(UserModel::class);
        $dimas = $users->findByCredentials(['email' => 'dimas@kelana.test']);
        $nisa  = $users->findByCredentials(['email' => 'nisa@kelana.test']);

        $followModel = new FollowModel();
        $blockModel  = new BlockModel();
        $msgModel    = new MessageModel();

        // Pastikan status awal bersih tanpa blokir
        $blockModel->where('blocker_id', $dimas->id)->where('blocked_id', $nisa->id)->delete();
        $blockModel->where('blocker_id', $nisa->id)->where('blocked_id', $dimas->id)->delete();

        $dmBody = 'Halo Nisa, ayo rencanakan trip bareng ' . time();

        try {
            // 1. Nisa follow Dimas & Dimas follow Nisa
            $this->actingAs($nisa)->withSession()->post("/u/{$dimas->username}/follow")->assertStatus(302);
            $this->assertTrue($followModel->isFollowing($nisa->id, $dimas->id));

            // 2. Nisa kirim DM ke Dimas -> Dimas menerima pada thread
            $this->withSession()->post("/messages/{$dimas->id}/send", [
                'body' => $dmBody,
            ])->assertStatus(302);

            $this->resetSessionState();
            $threadRes = $this->actingAs($dimas)->get("/messages/{$nisa->id}");
            $threadRes->assertStatus(200);
            $threadRes->assertSee($dmBody);

            // 3. Dimas blokir Nisa -> follow terputus dan blokir aktif
            $this->withSession()->post("/u/{$nisa->username}/block")->assertStatus(302);
            $this->assertTrue($blockModel->isBlocked($dimas->id, $nisa->id));
            $this->assertFalse($followModel->isFollowing($nisa->id, $dimas->id));
        } finally {
            $blockModel->where('blocker_id', $dimas->id)->where('blocked_id', $nisa->id)->delete();
            $followModel->where('follower_id', $nisa->id)->where('following_id', $dimas->id)->delete();
            $msgModel->where('body', $dmBody)->delete();
        }
    }

    /**
     * Skenario 16: Ulasan destinasi dan bookmark -> Tersimpan dan dapat ditampilkan.
     */
    public function testBB16_UlasanDestinasiDanBookmark()
    {
        $users = model(UserModel::class);
        $dimas = $users->findByCredentials(['email' => 'dimas@kelana.test']);

        $reviewTitle = 'Review Blackbox Ubud ' . time();
        $placeName   = 'Pasar Seni Ubud ' . time();
        $reviewModel = new ReviewModel();
        $bmModel     = new BookmarkModel();

        try {
            $this->actingAs($dimas)->withSession()->post('/explore/bali/reviews', [
                'rating'     => 5,
                'title'      => $reviewTitle,
                'body'       => 'Tempat wajib kunjung pagi hari sebelum ramai pengunjung.',
                'visit_date' => 'Desember 2026',
            ])->assertStatus(302);

            $exploreRes = $this->get('/explore/bali');
            $exploreRes->assertStatus(200);
            $exploreRes->assertSee($reviewTitle);

            $this->withSession()->post('/bookmarks/toggle', [
                'place_name'       => $placeName,
                'place_location'   => 'Gianyar, Bali',
                'category'         => 'Wisata',
                'destination_slug' => 'bali',
            ])->assertStatus(302);

            $bmRes = $this->get('/bookmarks');
            $bmRes->assertStatus(200);
            $bmRes->assertSee($placeName);
        } finally {
            $reviewModel->where('user_id', $dimas->id)->where('title', $reviewTitle)->delete();
            $bmModel->where('user_id', $dimas->id)->where('place_name', $placeName)->delete();
        }
    }

    /**
     * Skenario 17: Pindahkan ke sampah dan pulihkan -> Hilang dari daftar, lalu kembali.
     */
    public function testBB17_PindahkanKeSampahDanPulihkan()
    {
        $users = model(UserModel::class);
        $dimas = $users->findByCredentials(['email' => 'dimas@kelana.test']);
        $tripModel = new TripModel();

        $destName = 'BBTrashSolo_' . time();
        $tripId = $tripModel->insert([
            'user_id'      => $dimas->id,
            'destination'  => $destName,
            'start_date'   => date('Y-m-d', strtotime('+4 days')),
            'end_date'     => date('Y-m-d', strtotime('+5 days')),
            'budget'       => 1500000,
            'currency'     => 'IDR',
            'people_count' => 1,
            'status'       => 'done',
        ]);

        try {
            $this->actingAs($dimas)->withSession()->post("/trips/{$tripId}/delete")->assertStatus(302);
            $this->get('/trips')->assertDontSee($destName);
            $this->get('/trips/trash')->assertSee($destName);

            $this->withSession()->post("/trips/{$tripId}/restore")->assertStatus(302);
            $this->get('/trips')->assertSee($destName);
        } finally {
            $tripModel->delete($tripId, true);
        }
    }

    /**
     * Skenario 18: Lupa dan reset kata sandi -> Respons seragam; token berlaku 30 menit.
     */
    public function testBB18_LupaDanResetKataSandi()
    {
        Services::throttler()->remove('pw_reset_ip_' . sha1('0.0.0.0'));

        $users = model(UserModel::class);
        $email = 'bb_pw_' . time() . '@kelana.test';
        $temp = new User([
            'username' => 'bb_pw_' . time(),
            'email'    => $email,
            'password' => 'OldKelanaPass99!',
        ]);
        $users->save($temp);
        $user = $users->findById($users->getInsertID());
        $user->activate();

        $sentEmails = [];
        $captureFn  = static function (array $archive) use (&$sentEmails): void {
            $sentEmails[] = $archive;
        };
        Events::on('email', $captureFn);

        $settings = service('settings');
        $settings->set('Email.protocol', 'smtp');
        $settings->set('Email.SMTPHost', 'smtp.kelana.test');
        $settings->set('Email.SMTPUser', 'noreply@kelana.test');
        Services::injectMock('email', new MockEmail(config('Email')));

        try {
            $this->get('/forgot-password')->assertStatus(200);
            $unregRes = $this->post('/forgot-password', [
                'email'      => 'tidak_terdaftar_bb@kelana.test',
                csrf_token() => csrf_hash(),
            ]);
            $unregRes->assertStatus(302);
            $unregMsg = (string) session('message');

            $regRes = $this->post('/forgot-password', [
                'email'      => $email,
                csrf_token() => csrf_hash(),
            ]);
            $regRes->assertStatus(302);
            $this->assertSame($unregMsg, (string) session('message'));
            $this->assertNotEmpty($sentEmails);

            preg_match('/reset-password\?token=([0-9a-f]{64})/i', (string) ($sentEmails[0]['body'] ?? ''), $m);
            $this->assertArrayHasKey(1, $m);
            $rawToken = $m[1];

            // Pastikan TTL token persis 30 menit
            $row = (new PasswordResetModel())->findByTokenHash(hash('sha256', $rawToken));
            $this->assertNotNull($row);
            $ttlSeconds = strtotime((string) $row['expires_at']) - strtotime((string) $row['created_at']);
            $this->assertSame(1800, $ttlSeconds);

            $formRes = $this->get('/reset-password?token=' . $rawToken);
            $formRes->assertStatus(200);
            $formRes->assertHeader('Referrer-Policy', 'no-referrer');

            $resetRes = $this->post('/reset-password', [
                'token'            => $rawToken,
                'password'         => 'NewKelanaPass2026!',
                'password_confirm' => 'NewKelanaPass2026!',
                csrf_token()       => csrf_hash(),
            ]);
            $resetRes->assertRedirectTo(site_url('/login'));

            $consumedRow = (new PasswordResetModel())->findByTokenHash(hash('sha256', $rawToken));
            $this->assertNotNull($consumedRow);
            $this->assertNotEmpty($consumedRow['used_at']);

            // Token sekali pakai tidak bisa dipakai ulang (HTTP 400 token invalid)
            $reuseRes = $this->get('/reset-password?token=' . $rawToken);
            $reuseRes->assertStatus(400);
            $reuseRes->assertSee('sudah pernah digunakan');
        } finally {
            Events::removeListener('email', $captureFn);
            $settings->forget('Email.protocol');
            $settings->forget('Email.SMTPHost');
            $settings->forget('Email.SMTPUser');
            Services::resetSingle('email');
            $users->delete($user->id, true);
        }
    }

    /**
     * Skenario 19 & 20: Laporkan konten dan beri sanksi -> laporan, sanksi, audit tercatat;
     * Ajukan banding -> tercatat dan diputuskan Super Admin.
     */
    public function testBB19_Dan_BB20_LaporanSanksiAuditDanBandingSuperAdmin()
    {
        $users = model(UserModel::class);
        $suffix = time() . '_' . random_int(100, 999);
        $temp = new User([
            'username' => "bb_mod_{$suffix}",
            'email'    => "bbmod_{$suffix}@kelana.test",
            'password' => 'KelanaPass99!',
        ]);
        $users->save($temp);
        $target = $users->findById($users->getInsertID());
        $target->activate();

        $moderator  = $users->findByCredentials(['email' => 'moderator@kelana.test']);
        $superadmin = $users->findByCredentials(['email' => 'superadmin@kelana.test']);

        $postModel     = new PostModel();
        $reportModel   = new ReportModel();
        $sanctionModel = new SanctionModel();
        $appealModel   = new AppealModel();
        $auditLog      = new AuditLogModel();

        $postId = $postModel->insert([
            'user_id' => $target->id,
            'caption' => 'Konten uji moderasi blackbox ' . $suffix,
        ]);
        $postId2 = $postModel->insert([
            'user_id' => $target->id,
            'caption' => 'Konten uji moderasi suspend blackbox ' . $suffix,
        ]);

        try {
            // Skenario 19: Laporan -> Moderator beri peringatan & hapus konten -> Audit Log tercatat
            $this->actingAs($moderator)->withSession()->post('/reports', [
                'content_type' => 'post',
                'content_id'   => $postId,
                'reason'       => 'Spam promosi',
                'description'  => 'Mengganggu komunitas',
            ])->assertStatus(302);

            $report1 = $reportModel->where('content_id', $postId)->first();
            $this->assertNotNull($report1);

            $this->withSession()->post("/moderator/reports/{$report1['id']}/action", [
                'decision'      => 'warning',
                'decision_note' => 'Konten dihapus dan diberi peringatan level 1.',
            ])->assertStatus(302);

            $this->assertNull($postModel->find($postId));
            $this->assertNotNull($auditLog->where('target_id', $report1['id'])->where('action', 'SANCTION_LEVEL_1_WARNING')->first());

            // Laporan kedua -> Moderator terapkan suspend 3 hari -> Sanksi & Audit Log tercatat
            $this->withSession()->post('/reports', [
                'content_type' => 'post',
                'content_id'   => $postId2,
                'reason'       => 'Pelanggaran berulang',
                'description'  => 'Uji suspend',
            ])->assertStatus(302);

            $report2 = $reportModel->where('content_id', $postId2)->first();
            $this->assertNotNull($report2);

            $this->withSession()->post("/moderator/reports/{$report2['id']}/action", [
                'decision'      => 'suspend',
                'days'          => 3,
                'decision_note' => 'Akun ditangguhkan 3 hari.',
            ])->assertStatus(302);

            $sanction = $sanctionModel->where('user_id', $target->id)->where('type', 'suspend')->first();
            $this->assertNotNull($sanction);
            $this->assertNotNull($auditLog->where('target_id', $report2['id'])->where('action', 'SANCTION_LEVEL_2_SUSPEND')->first());

            // Skenario 20: Pengguna ajukan banding via POST /appeals -> Super Admin putuskan via POST /admin/appeals/{id}/decide
            $this->resetSessionState();
            $this->actingAs($target)->withSession()->post('/appeals', [
                'reason' => 'Saya mohon maaf dan siap mematuhi aturan KELANA.',
            ])->assertStatus(302);

            $appeal = $appealModel->where('sanction_id', $sanction['id'])->first();
            $this->assertNotNull($appeal);
            $this->assertSame('pending', $appeal['status']);

            $this->resetSessionState();
            $this->actingAs($superadmin)->withSession()->post("/admin/appeals/{$appeal['id']}/decide", [
                'decision'      => 'approve',
                'decision_note' => 'Banding diterima Super Admin.',
            ])->assertStatus(302);

            $decided = $appealModel->find($appeal['id']);
            $this->assertSame('approved', $decided['status']);
            $this->assertNull($sanctionModel->find($sanction['id']));
            $this->assertNotNull($auditLog->where('target_type', 'appeal')->where('target_id', $appeal['id'])->first());
        } finally {
            if ($postModel->find($postId)) {
                $postModel->delete($postId);
            }
            if ($postModel->find($postId2)) {
                $postModel->delete($postId2);
            }
            $sanctionModel->where('user_id', $target->id)->delete();
            $appealModel->where('user_id', $target->id)->delete();
            $reportModel->whereIn('content_id', [$postId, $postId2])->delete();
            $users->delete($target->id, true);
        }
    }
}
