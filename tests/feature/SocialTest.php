<?php

namespace Tests\Feature;

use App\Models\BlockModel;
use App\Models\FollowModel;
use App\Models\LikeModel;
use App\Models\PostModel;
use App\Models\ProfileModel;
use App\Models\TripModel;
use CodeIgniter\Shield\Models\UserModel;
use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

class SocialTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;
    use AuthenticationTesting;

    protected $migrate = false;

    public function testSocialFlowAndCopyItineraryWithoutLlm()
    {
        $userModel = model(UserModel::class);
        $userA = $userModel->findByCredentials(['email' => 'dimas@kelana.test']);
        $userB = $userModel->findByCredentials(['email' => 'nisa@kelana.test']);

        $tripModel = new TripModel();
        $postModel = new PostModel();
        $likeModel = new LikeModel();
        $followModel = new FollowModel();
        $blockModel = new BlockModel();
        $profileModel = new ProfileModel();

        // 1. Create a trip with a snapshot for User A
        $tripId = $tripModel->insert([
            'user_id'      => $userA->id,
            'destination'  => 'Bali Sunset Trip',
            'start_date'   => '2026-12-10',
            'end_date'     => '2026-12-13',
            'start_time'   => '08:00',
            'end_time'     => '21:00',
            'budget'       => 4000000,
            'currency'     => 'IDR',
            'people_count' => 2,
            'filters'      => json_encode(['style' => ['Pantai']]),
            'status'       => 'done',
        ]);

        $snapshotData = [
            'trip' => [
                'destination'  => 'Bali Sunset Trip',
                'start_date'   => '2026-12-10',
                'end_date'     => '2026-12-13',
                'budget'       => 4000000,
                'currency'     => 'IDR',
                'people_count' => 2,
            ],
            'version' => [
                'summary' => 'Liburan pantai terbaik di Bali',
                'model'   => 'mock-kelana-v1',
            ],
            'itinerary' => [
                [
                    'day'            => 1,
                    'time'           => '10:00',
                    'title'          => 'Pantai Kuta',
                    'location'       => 'Kuta',
                    'category'       => 'attraction',
                    'estimated_cost' => 15000,
                    'notes'          => 'Santai',
                ],
                [
                    'day'            => 1,
                    'time'           => '17:30',
                    'title'          => 'Sunset di Tanah Lot',
                    'location'       => 'Tanah Lot',
                    'category'       => 'attraction',
                    'estimated_cost' => 50000,
                    'notes'          => 'Pemandangan indah',
                ],
            ],
            'worst_cases' => [
                ['scenario' => 'Hujan', 'impact' => 'Basah', 'backup_plan' => 'Ke kafe'],
            ],
            'packing' => [
                ['category' => 'Pakaian', 'item_name' => 'Kacamata hitam'],
            ],
            'spending' => [
                ['category' => 'attraction', 'total_amount' => 65000],
            ],
        ];

        // 2. User A shares trip to Feed
        $postId = $postModel->insert([
            'user_id'       => $userA->id,
            'caption'       => 'Rencana liburan pantai Bali kami minggu depan!',
            'trip_snapshot' => json_encode($snapshotData),
            'hide_budget'   => 0,
            'hide_dates'    => 0,
        ]);

        // 3. User B views the post
        $postRes = $this->actingAs($userB)->get("/posts/{$postId}");
        $postRes->assertStatus(200);
        $postRes->assertSee('Bali Sunset Trip');

        // 4. US-06 / F-12: User B copies itinerary from post -> creates new trip in User B account WITHOUT LLM!
        $copyRes = $this->actingAs($userB)->post("/posts/{$postId}/copy");
        $copyRes->assertStatus(302);

        $copiedTrip = $tripModel->where('user_id', $userB->id)->like('destination', 'Bali Sunset Trip')->first();
        $this->assertNotNull($copiedTrip);
        $this->assertSame('done', $copiedTrip['status']);
        $this->assertSame($userB->id, (int)$copiedTrip['user_id']);

        // 5. User B likes the post
        $likeRes = $this->actingAs($userB)->post("/posts/{$postId}/like");
        $likeRes->assertStatus(200);
        $likeJson = json_decode($likeRes->getJSON(), true);
        $this->assertTrue($likeJson['liked']);
        $this->assertSame(1, $likeJson['likes_count']);

        // 6. User B comments on the post
        $commentRes = $this->actingAs($userB)->post("/posts/{$postId}/comment", ['body' => 'Keren banget rencananya!']);
        $commentRes->assertStatus(302);

        // 7. User B follows User A (Public account -> instant accepted)
        $followRes = $this->actingAs($userB)->post("/u/{$userA->username}/follow");
        $followRes->assertStatus(302);
        $this->assertTrue($followModel->isFollowing($userB->id, $userA->id));

        // 8. User A blocks User B -> 2-way unfollow and block record created
        $blockRes = $this->actingAs($userA)->post("/u/{$userB->username}/block");
        $blockRes->assertStatus(302);
        $this->assertTrue($blockModel->isBlocked($userA->id, $userB->id));
        $this->assertFalse($followModel->isFollowing($userB->id, $userA->id)); // Follow broken!

        // Cleanup
        $tripModel->delete($tripId, true);
        $tripModel->delete($copiedTrip['id'], true);
        $postModel->delete($postId);
        $blockModel->where('blocker_id', $userA->id)->delete();
    }

    public function testFeedSearchAndTabFiltering()
    {
        $userModel = model(UserModel::class);
        $userA = $userModel->findByCredentials(['email' => 'dimas@kelana.test']);
        $this->assertNotNull($userA);

        // 1. Visit feed without search -> sees posts & search bar
        $res = $this->actingAs($userA)->get('/feed');
        $res->assertStatus(200);
        $res->assertSee('Feed Komunitas');
        $res->assertSee('Semua Cerita');
        $res->assertSee('Cari cerita liburan');

        // 2. Search for 'Bali'
        $searchRes = $this->actingAs($userA)->get('/feed?q=Bali');
        $searchRes->assertStatus(200);
        $searchRes->assertSee('Bali');
        $searchRes->assertSee('Hasil untuk:');

        // 3. Search for non-existent term -> shows empty search state
        $emptyRes = $this->actingAs($userA)->get('/feed?q=xyznonexistentterm123');
        $emptyRes->assertStatus(200);
        $emptyRes->assertSee('Tidak Ada Cerita');
    }

    public function testFeedUserSearchAndDiscovery()
    {
        $userModel = model(UserModel::class);
        $userA = $userModel->findByCredentials(['email' => 'dimas@kelana.test']);
        $this->assertNotNull($userA);

        // 1. Search for a user username/name in main feed
        $res = $this->actingAs($userA)->get('/feed?q=bayu');
        $res->assertStatus(200);
        $res->assertSee('Traveler Ditemukan');
        $res->assertSee('bayu_travels');

        // 2. Visit Traveler discovery tab
        $tabRes = $this->actingAs($userA)->get('/feed?tab=users');
        $tabRes->assertStatus(200);
        $tabRes->assertSee('Traveler');
        $tabRes->assertSee('Jelajahi Traveler Nusantara');

        // 3. Search specifically on Traveler tab
        $tabSearchRes = $this->actingAs($userA)->get('/feed?tab=users&q=clarissa');
        $tabSearchRes->assertStatus(200);
        $tabSearchRes->assertSee('clarissa_wander');
        $tabSearchRes->assertSee('Clarissa Putri');

        // 4. Test real-time JSON search endpoint
        $jsonRes = $this->actingAs($userA)->get('/feed/search-users?q=bayu');
        $jsonRes->assertStatus(200);
        $data = json_decode($jsonRes->getJSON(), true);
        $this->assertEquals('success', $data['status']);
        $this->assertNotEmpty($data['users']);
        $this->assertEquals('bayu_travels', $data['users'][0]['username']);
    }

    public function testStoryViewersAndClickableAccountProfile()
    {
        $userModel = model(UserModel::class);
        $userA = $userModel->findByCredentials(['email' => 'dimas@kelana.test']);
        $userB = $userModel->findByCredentials(['email' => 'nisa@kelana.test']);
        $this->assertNotNull($userA);
        $this->assertNotNull($userB);

        $storyModel = new \App\Models\StoryModel();
        $storyId = $storyModel->insert([
            'user_id'    => $userA->id,
            'photo'      => 'bali.jpg',
            'media_type' => 'image',
            'caption'    => 'Test story viewer tracking',
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        // 1. User B views User A's story
        $viewRes = $this->actingAs($userB)->post("/stories/{$storyId}/view");
        $viewRes->assertStatus(200);
        $viewJson = json_decode($viewRes->getJSON(), true);
        $this->assertTrue($viewJson['success']);
        $this->assertSame(1, $viewJson['views_count']);

        // 2. Duplicate view from User B does not double-count
        $viewRes2 = $this->actingAs($userB)->post("/stories/{$storyId}/view");
        $viewRes2->assertStatus(200);
        $viewJson2 = json_decode($viewRes2->getJSON(), true);
        $this->assertSame(1, $viewJson2['views_count']);

        // 3. Non-author User B cannot inspect User A's viewer list
        $forbiddenRes = $this->actingAs($userB)->get("/stories/{$storyId}/viewers");
        $forbiddenRes->assertStatus(403);

        // 4. Author User A fetches viewer list with clickable profile URL
        $viewersRes = $this->actingAs($userA)->get("/stories/{$storyId}/viewers");
        $viewersRes->assertStatus(200);
        $viewersJson = json_decode($viewersRes->getJSON(), true);
        $this->assertTrue($viewersJson['success']);
        $this->assertSame(1, $viewersJson['views_count']);
        $this->assertCount(1, $viewersJson['viewers']);
        $this->assertSame((int) $userB->id, $viewersJson['viewers'][0]['user_id']);
        $this->assertSame($userB->username, $viewersJson['viewers'][0]['username']);
        $this->assertNotEmpty($viewersJson['viewers'][0]['profile_url']);

        // 5. User A clicks viewer account via ID route
        $profileRes = $this->actingAs($userA)->get("/u/id/{$userB->id}");
        $profileRes->assertStatus(200);
        $profileRes->assertSee('@' . $userB->username);

        // Cleanup
        db_connect()->table('story_views')->where('story_id', $storyId)->delete();
        $storyModel->delete($storyId);
    }
}
