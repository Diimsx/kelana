<?php

namespace Tests\Feature;

use App\Models\TripCollaboratorModel;
use App\Models\TripModel;
use App\Models\TripVersionModel;
use CodeIgniter\Shield\Models\UserModel;
use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

class CollaborationTest extends CIUnitTestCase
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

    /**
     * Helper to create a test trip for a user.
     */
    private function createTestTrip(int $userId, string $destination = 'Lombok Trip'): int
    {
        $tripModel = new TripModel();
        $versionModel = new TripVersionModel();

        $tripId = $tripModel->insert([
            'user_id'      => $userId,
            'destination'  => $destination,
            'start_date'   => date('Y-m-d', strtotime('+3 days')),
            'end_date'     => date('Y-m-d', strtotime('+6 days')),
            'start_time'   => '08:00',
            'end_time'     => '20:00',
            'budget'       => 5000000,
            'currency'     => 'IDR',
            'people_count' => 2,
            'status'       => 'done',
            'is_public'    => 0,
        ]);

        $versionModel->insert([
            'trip_id'    => $tripId,
            'version_no' => 1,
            'summary'    => 'Rencana liburan Lombok terkurasi.',
            'source'     => 'test',
            'model'      => 'test-model',
        ]);

        return $tripId;
    }

    public function testInviteCollaboratorByUsernameAndNotification()
    {
        $userModel = model(UserModel::class);
        $userOwner = $userModel->findByCredentials(['email' => 'dimas@kelana.test']);
        $userCollab = $userModel->findByCredentials(['email' => 'nisa@kelana.test']);

        $this->assertNotNull($userOwner);
        $this->assertNotNull($userCollab);

        $tripId = $this->createTestTrip($userOwner->id, 'Lombok Collab ' . time());

        // 1. Owner invites userCollab as editor
        $res = $this->actingAs($userOwner)->post("/trips/{$tripId}/collaborators/invite", [
            'username' => $userCollab->username,
            'role'     => 'editor',
        ]);

        $res->assertStatus(302);

        // 2. Verify in database
        $collabModel = new TripCollaboratorModel();
        $record = $collabModel->where('trip_id', $tripId)->where('user_id', $userCollab->id)->first();
        $this->assertNotNull($record);
        $this->assertEquals('editor', $record['role']);
        $this->assertEquals('pending', $record['status']);

        // 3. Verify notification received by userCollab
        $db = \Config\Database::connect();
        $notif = $db->table('notifications')
            ->where('user_id', $userCollab->id)
            ->where('type', 'collab_invite')
            ->orderBy('id', 'DESC')
            ->get()->getRowArray();

        $this->assertNotNull($notif);
        $this->assertStringContainsString('diundang', $notif['message']);
    }

    public function testCannotInviteSelf()
    {
        $userModel = model(UserModel::class);
        $userOwner = $userModel->findByCredentials(['email' => 'dimas@kelana.test']);

        $tripId = $this->createTestTrip($userOwner->id, 'Self Invite ' . time());

        $res = $this->actingAs($userOwner)->post("/trips/{$tripId}/collaborators/invite", [
            'username' => $userOwner->username,
            'role'     => 'viewer',
        ]);

        $res->assertStatus(302);
        $res->assertSessionHas('error');
    }

    public function testAcceptCollaborationInviteAllowsTripAccess()
    {
        $userModel = model(UserModel::class);
        $userOwner = $userModel->findByCredentials(['email' => 'dimas@kelana.test']);
        $userCollab = $userModel->findByCredentials(['email' => 'nisa@kelana.test']);

        $tripId = $this->createTestTrip($userOwner->id, 'Accept Collab ' . time());

        // Owner invites
        $collabModel = new TripCollaboratorModel();
        $collabId = $collabModel->invite($tripId, $userCollab->id, $userOwner->id, 'editor');
        $this->assertIsInt($collabId);

        auth()->logout();
        $_SESSION = [];

        // Collab accepts invite
        $res = $this->actingAs($userCollab)->post("/collaborators/{$collabId}/accept");
        $res->assertStatus(302);

        // Check status updated to accepted
        $updated = $collabModel->find($collabId);
        $this->assertEquals('accepted', $updated['status']);

        // Collab views trip
        $tripRes = $this->actingAs($userCollab)->get("/trips/{$tripId}");
        $tripRes->assertStatus(200);
        $tripRes->assertSee('Editor Kolaborasi');
    }

    public function testEditorCanAddManualActivity()
    {
        $userModel = model(UserModel::class);
        $userOwner = $userModel->findByCredentials(['email' => 'dimas@kelana.test']);
        $userCollab = $userModel->findByCredentials(['email' => 'nisa@kelana.test']);

        $tripId = $this->createTestTrip($userOwner->id, 'Editor Activity ' . time());

        $collabModel = new TripCollaboratorModel();
        $collabId = $collabModel->invite($tripId, $userCollab->id, $userOwner->id, 'editor');
        $collabModel->acceptInvite($collabId, $userCollab->id);

        auth()->logout();
        $_SESSION = [];

        // Editor adds a manual activity
        $actTitle = 'Snorkeling Gili Trawangan ' . time();
        $res = $this->actingAs($userCollab)->post("/trips/{$tripId}/itinerary/add", [
            'day'            => 1,
            'time'           => '14:00',
            'title'          => $actTitle,
            'location'       => 'Pantai Gili Trawangan',
            'category'       => 'activity',
            'estimated_cost' => 150000,
            'notes'          => 'Sewa alat snorkeling & perahu',
        ]);

        $res->assertStatus(302);

        // Verify activity created
        $db = \Config\Database::connect();
        $item = $db->table('itinerary_items')->where('title', $actTitle)->get()->getRowArray();
        $this->assertNotNull($item);
        $this->assertEquals(150000, (int) $item['estimated_cost']);
        $this->assertEquals(1, (int) $item['is_manual']);
    }

    public function testViewerCannotEditOrReorder()
    {
        $userModel = model(UserModel::class);
        $userOwner = $userModel->findByCredentials(['email' => 'dimas@kelana.test']);
        $userCollab = $userModel->findByCredentials(['email' => 'nisa@kelana.test']);

        $tripId = $this->createTestTrip($userOwner->id, 'Viewer Readonly ' . time());

        $collabModel = new TripCollaboratorModel();
        $collabId = $collabModel->invite($tripId, $userCollab->id, $userOwner->id, 'viewer');
        $collabModel->acceptInvite($collabId, $userCollab->id);

        auth()->logout();
        $_SESSION = [];

        // Viewer tries to reorder -> 403 Forbidden
        $res = $this->actingAs($userCollab)->post("/trips/{$tripId}/reorder", [
            'items' => [['id' => 1, 'day' => 1, 'sort_order' => 0]],
        ]);

        $res->assertStatus(403);
    }

    public function testOwnerCanUpdateRoleAndRemoveCollaborator()
    {
        $userModel = model(UserModel::class);
        $userOwner = $userModel->findByCredentials(['email' => 'dimas@kelana.test']);
        $userCollab = $userModel->findByCredentials(['email' => 'nisa@kelana.test']);

        $tripId = $this->createTestTrip($userOwner->id, 'Role & Remove ' . time());

        $collabModel = new TripCollaboratorModel();
        $collabId = $collabModel->invite($tripId, $userCollab->id, $userOwner->id, 'editor');
        $collabModel->acceptInvite($collabId, $userCollab->id);

        // 1. Owner changes role to viewer
        $res = $this->actingAs($userOwner)->post("/trips/{$tripId}/collaborators/{$collabId}/role", [
            'role' => 'viewer',
        ]);
        $res->assertStatus(302);

        $updated = $collabModel->find($collabId);
        $this->assertEquals('viewer', $updated['role']);

        // 2. Owner removes collaborator
        $resRemove = $this->actingAs($userOwner)->post("/trips/{$tripId}/collaborators/{$userCollab->id}/remove");
        $resRemove->assertStatus(302);

        $removed = $collabModel->find($collabId);
        $this->assertNull($removed);
    }
}
