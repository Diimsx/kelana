<?php

namespace App\Controllers;

use App\Libraries\Google\GooglePlacesService;
use App\Models\DestinationModel;
use App\Models\PostModel;
use App\Models\ReviewModel;
use App\Models\ReviewVoteModel;
use App\Models\TripModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class ExploreController extends BaseController
{
    protected DestinationModel $destModel;
    protected ReviewModel $reviewModel;
    protected ReviewVoteModel $voteModel;
    protected GooglePlacesService $placesService;

    public function __construct()
    {
        $this->destModel     = new DestinationModel();
        $this->reviewModel   = new ReviewModel();
        $this->voteModel     = new ReviewVoteModel();
        $this->placesService = new GooglePlacesService();
    }

    /**
     * Browse & Discover Indonesian Destinations (Wanderlog & TripAdvisor style)
     */
    public function index()
    {
        $search    = trim((string) $this->request->getGet('q'));
        $region    = (string) ($this->request->getGet('region') ?? 'Semua');
        $category  = (string) ($this->request->getGet('category') ?? 'Semua');
        $placeType = (string) ($this->request->getGet('type') ?? 'Semua');
        $sort      = (string) ($this->request->getGet('sort') ?? 'popular');

        $destinations = $this->destModel->getFiltered($search, $region, $category, $sort, 9);

        // Enrich destinations with live Google Places API data (ratings, reviews, address, verified link)
        $enrichedDestinations = [];
        foreach ($destinations as $dest) {
            $enrichedDestinations[] = $this->placesService->enrichDestination($dest);
        }

        // Live Google Places Search Results (when searching or filtering by specific place type)
        $liveGooglePlaces = [];
        if (!empty($search)) {
            $searchTarget = $search;
            if ($placeType === 'hotel') {
                $searchTarget = 'hotel di ' . $search;
            } elseif ($placeType === 'kuliner') {
                $searchTarget = 'kuliner di ' . $search;
            } elseif ($placeType === 'wisata') {
                $searchTarget = 'tempat wisata di ' . $search;
            }
            $liveGooglePlaces = $this->placesService->searchPlaces($searchTarget, 6);
        } elseif ($placeType !== 'Semua') {
            $typeQuery = match($placeType) {
                'hotel'   => 'hotel penginapan terbaik di Indonesia',
                'kuliner' => 'kuliner khas makanan legendaris indonesia',
                'wisata'  => 'tempat wisata populer indonesia',
                default   => 'destinasi wisata populer indonesia'
            };
            $liveGooglePlaces = $this->placesService->searchPlaces($typeQuery, 6);
        }

        $regions = [
            'Semua',
            'Jawa',
            'Bali & Nusa Tenggara',
            'Sumatera',
            'Kalimantan',
            'Sulawesi',
            'Maluku & Papua',
        ];

        $categories = [
            'Semua',
            'Bahari',
            'Budaya',
            'Pegunungan',
            'Alam',
            'Kuliner',
        ];

        $placeTypes = [
            'Semua'   => 'Semua Tipe',
            'wisata'  => 'Tempat Wisata',
            'hotel'   => 'Hotel & Penginapan',
            'kuliner' => 'Kuliner Khas',
            'kota'    => 'Kota / Kawasan',
        ];

        $db = \Config\Database::connect();
        $totalDests = $this->destModel->countAllResults();
        $totalReviews = $this->reviewModel->countAllResults();

        return view('explore/index', [
            'title'              => 'Jelajah Destinasi Wisata Indonesia - KELANA',
            'destinations'       => $enrichedDestinations,
            'liveGooglePlaces'   => $liveGooglePlaces,
            'pager'              => $this->destModel->pager,
            'search'             => $search,
            'region'             => $region,
            'category'           => $category,
            'placeType'          => $placeType,
            'placeTypes'         => $placeTypes,
            'sort'               => $sort,
            'regions'            => $regions,
            'categories'         => $categories,
            'totalDests'         => $totalDests,
            'totalReviews'       => $totalReviews,
        ]);
    }

    /**
     * Destination Travel Guide & Reviews Detail (TripAdvisor & Wanderlog Guide)
     */
    public function show(string $slug)
    {
        $destination = $this->destModel->getBySlug($slug);
        if (!$destination) {
            throw PageNotFoundException::forPageNotFound("Destinasi '{$slug}' tidak ditemukan.");
        }

        $destination = $this->placesService->enrichDestination($destination);

        // Fetch live verified Google Places for top Wisata, Hotel, and Kuliner in this destination
        $topWisata  = $this->placesService->searchPlaces('tempat wisata terbaik di ' . $destination['name'], 4);
        $topHotels  = $this->placesService->searchPlaces('hotel resort penginapan di ' . $destination['name'], 4);
        $topKuliner = $this->placesService->searchPlaces('kuliner restoran makanan khas ' . $destination['name'], 4);

        $viewerId = auth()->id() ?? 0;
        $reviews = $this->reviewModel->getForDestination($slug, 20, $viewerId);
        $breakdown = $this->reviewModel->getRatingBreakdown($slug);

        // Check if user already reviewed
        $userReview = null;
        if ($viewerId > 0) {
            $userReview = $this->reviewModel
                ->where('user_id', $viewerId)
                ->where('destination_slug', $slug)
                ->first();
        }

        // Community Feed Posts related to this destination
        $db = \Config\Database::connect();
        $relatedPosts = $db->table('posts')
            ->select('posts.*, users.username, profiles.display_name, profiles.avatar')
            ->join('users', 'users.id = posts.user_id')
            ->join('profiles', 'profiles.user_id = posts.user_id', 'left')
            ->like('posts.caption', $destination['name'])
            ->orLike('posts.trip_snapshot', $destination['name'])
            ->orderBy('posts.created_at', 'DESC')
            ->limit(4)
            ->get()->getResultArray();

        // Related other destinations in the same region
        $otherDests = $this->destModel
            ->where('region', $destination['region'])
            ->where('slug !=', $slug)
            ->orderBy('avg_rating', 'DESC')
            ->limit(3)
            ->find();

        return view('explore/show', [
            'title'        => "Panduan Liburan ke {$destination['name']} - KELANA",
            'destination'  => $destination,
            'topWisata'    => $topWisata,
            'topHotels'    => $topHotels,
            'topKuliner'   => $topKuliner,
            'reviews'      => $reviews,
            'breakdown'    => $breakdown,
            'userReview'   => $userReview,
            'relatedPosts' => $relatedPosts,
            'otherDests'   => $otherDests,
        ]);
    }

    /**
     * Submit user review for destination
     */
    public function review(string $slug)
    {
        if (!auth()->loggedIn()) {
            return redirect()->to(site_url('/login'))->with('error', 'Silakan masuk untuk menulis ulasan destinasi.');
        }

        $destination = $this->destModel->where('slug', $slug)->first();
        if (!$destination) {
            throw PageNotFoundException::forPageNotFound("Destinasi tidak ditemukan.");
        }

        $userId = auth()->id();

        $rules = [
            'rating'     => 'required|in_list[1,2,3,4,5]',
            'title'      => 'permit_empty|max_length[150]',
            'body'       => 'required|min_length[10]|max_length[2000]',
            'visit_date' => 'permit_empty|max_length[50]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $data = [
            'user_id'          => $userId,
            'destination_slug' => $slug,
            'rating'           => (int) $this->request->getPost('rating'),
            'title'            => trim((string) $this->request->getPost('title')),
            'body'             => trim((string) $this->request->getPost('body')),
            'visit_date'       => trim((string) $this->request->getPost('visit_date')) ?: date('F Y'),
        ];

        // Check if user already reviewed
        $existing = $this->reviewModel
            ->where('user_id', $userId)
            ->where('destination_slug', $slug)
            ->first();

        if ($existing) {
            $this->reviewModel->update($existing['id'], $data);
            $msg = 'Ulasan Anda berhasil diperbarui!';
        } else {
            $this->reviewModel->insert($data);
            $msg = 'Terima kasih! Ulasan Anda berhasil diterbitkan.';
        }

        // Recalculate average rating & review count
        $this->destModel->recalculateRating($slug);

        return redirect()->to(site_url("/explore/{$slug}#reviews"))->with('message', $msg);
    }

    /**
     * Helpful vote toggle on a review
     */
    public function vote(int $reviewId)
    {
        if (!auth()->loggedIn()) {
            if ($this->request->isAJAX()) {
                return $this->response->setJSON(['status' => 'error', 'message' => 'Silakan masuk']);
            }
            return redirect()->to(site_url('/login'));
        }

        $userId = auth()->id();
        $result = $this->voteModel->toggleVote($reviewId, $userId);

        if ($this->request->isAJAX() || $this->request->hasHeader('HX-Request')) {
            $hasVoted = ($result['action'] ?? '') === 'voted';
            $count = $result['helpful_count'] ?? 0;
            // Return HTMX friendly badge
            return $this->response->setBody(
                '<button type="button" hx-post="' . site_url("/reviews/{$reviewId}/vote") . '" hx-swap="outerHTML" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold transition ' . ($hasVoted ? 'bg-brand-500 text-white' : 'bg-surface border border-line text-ink-soft hover:bg-brand-50') . '">' .
                '<i class="fa-' . ($hasVoted ? 'solid' : 'regular') . ' fa-thumbs-up"></i>' .
                '<span>Membantu (' . $count . ')</span>' .
                '</button>'
            );
        }

        return redirect()->back();
    }
}
