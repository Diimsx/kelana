<?php

namespace App\Controllers;

use App\Models\PostModel;
use App\Models\ProfileModel;
use App\Models\StoryModel;

class FeedController extends BaseController
{
    public function index()
    {
        $userId = auth()->id();
        $postModel = new PostModel();
        $profileModel = new ProfileModel();
        $storyModel = new StoryModel();

        $search = $this->request->getGet('q');
        $tab = $this->request->getGet('tab') ?? 'all';
        if (! in_array($tab, ['all', 'following'])) {
            $tab = 'all';
        }

        $posts = $postModel->getFeed($userId, 10, $search, $tab);
        $profile = $profileModel->getByUserId($userId);
        $storyGroups = $storyModel->getActiveStories($userId);

        $db = \Config\Database::connect();
        $suggestedUsers = $db->table('users')
            ->select('users.id, users.username, profiles.display_name, profiles.avatar')
            ->join('profiles', 'profiles.user_id = users.id', 'left')
            ->where('users.id !=', $userId)
            ->whereNotIn('users.id', static function($builder) use ($userId) {
                return $builder->select('following_id')->from('follows')->where('follower_id', $userId);
            })
            ->limit(4)
            ->get()
            ->getResultArray();

        $destConfig = new \Config\Destinations();
        $trendingDests = array_slice($destConfig->list, 0, 4);

        $tripModel = new \App\Models\TripModel();
        $trendingTrips = $tripModel->getPublicTrips(3);

        return view('feed/index', [
            'title'          => 'Feed Komunitas - KELANA',
            'posts'          => $posts,
            'pager'          => $postModel->pager,
            'profile'        => $profile,
            'storyGroups'    => $storyGroups,
            'suggestedUsers' => $suggestedUsers,
            'trendingDests'  => $trendingDests,
            'trendingTrips'  => $trendingTrips,
            'search'         => $search,
            'tab'            => $tab,
        ]);
    }
}
