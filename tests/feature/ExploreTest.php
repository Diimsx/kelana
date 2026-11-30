<?php

namespace Tests\Feature;

use App\Models\DestinationModel;
use App\Models\ReviewModel;
use App\Models\ReviewVoteModel;
use CodeIgniter\Shield\Models\UserModel;
use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

class ExploreTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;
    use AuthenticationTesting;

    protected $migrate = false;

    public function testGuestCanAccessExploreIndex()
    {
        $result = $this->get('/explore');

        $result->assertStatus(200);
        $result->assertSee('Jelajah Destinasi Wisata Indonesia');
        $result->assertSee('Bali');
        $result->assertSee('Yogyakarta');
        $result->assertSee('Raja Ampat');
    }

    public function testExploreFiltersByRegionAndCategory()
    {
        // Filter by region 'Jawa'
        $result = $this->get('/explore?region=Jawa');
        $result->assertStatus(200);
        $result->assertSee('Yogyakarta');

        // Filter by category 'Bahari'
        $resultCat = $this->get('/explore?category=Bahari');
        $resultCat->assertStatus(200);
        $resultCat->assertSee('Raja Ampat');
    }

    public function testGuestCanViewDestinationGuideDetail()
    {
        $result = $this->get('/explore/bali');

        $result->assertStatus(200);
        $result->assertSee('Bali (Pulau Dewata)');
        $result->assertSee('Sekilas Tentang Bali');
        $result->assertSee('Pura Ulun Danu Beratan');
        $result->assertSee('Ulasan Komunitas Traveler');
        $result->assertSee('Rancang Liburan AI');
    }

    public function testDestinationNotFoundReturns404()
    {
        try {
            $this->get('/explore/non-existent-destination-xyz');
            $this->fail('Harus melempar PageNotFoundException');
        } catch (\CodeIgniter\Exceptions\PageNotFoundException $e) {
            $this->assertStringContainsString('tidak ditemukan', $e->getMessage());
        }
    }

    public function testAuthenticatedUserCanSubmitReview()
    {
        $userModel = model(UserModel::class);
        $user = $userModel->findByCredentials(['email' => 'dimas@kelana.test']);

        $postData = [
            'rating'     => 5,
            'title'      => 'Pantai Sanur dan Kopi Pagi',
            'body'       => 'Suasana pagi di Sanur sangat damai, sewa sepeda santai keliling pantai sangat direkomendasikan.',
            'visit_date' => 'November 2026',
        ];

        $result = $this->actingAs($user)
            ->withSession()
            ->post('/explore/bali/reviews', $postData);

        $result->assertStatus(302);
        $result->assertRedirectTo(site_url('/explore/bali#reviews'));

        // Verify review exists in DB
        $reviewModel = new ReviewModel();
        $review = $reviewModel->where('user_id', $user->id)
            ->where('destination_slug', 'bali')
            ->first();

        $this->assertNotNull($review);
        $this->assertSame('Pantai Sanur dan Kopi Pagi', $review['title']);
        $this->assertEquals(5, (int) $review['rating']);
    }

    public function testAuthenticatedUserCanVoteReviewHelpful()
    {
        $userModel = model(UserModel::class);
        $user = $userModel->findByCredentials(['email' => 'nisa@kelana.test']);

        $reviewModel = new ReviewModel();
        $voteModel = new ReviewVoteModel();
        $review = $reviewModel->where('destination_slug', 'bali')->first();
        $this->assertNotNull($review);

        // Ensure clean vote state for test
        $voteModel->where('review_id', $review['id'])->where('user_id', $user->id)->delete();
        $review = $reviewModel->find($review['id']);
        $initialHelpful = (int) $review['helpful_count'];

        // Toggle vote (logged in as user)
        $this->actingAs($user)
            ->withSession()
            ->post("/reviews/{$review['id']}/vote");

        $updatedReview = $reviewModel->find($review['id']);
        $this->assertEquals($initialHelpful + 1, (int) $updatedReview['helpful_count']);

        // Toggle unvote (same session, just post again)
        $this->post("/reviews/{$review['id']}/vote");

        $revertedReview = $reviewModel->find($review['id']);
        $this->assertEquals($initialHelpful, (int) $revertedReview['helpful_count']);
    }

    public function testExploreShowDisplaysConsistentCommunityReviewCount()
    {
        $reviewModel = new ReviewModel();
        $breakdown = $reviewModel->getRatingBreakdown('bali');
        $expectedCount = (int) $breakdown['total'];

        $res = $this->get('/explore/bali');
        $res->assertStatus(200);
        $res->assertSee("Berdasarkan {$expectedCount} ulasan komunitas");
    }
}
