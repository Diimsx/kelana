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
        if (! in_array($tab, ['all', 'following', 'users'])) {
            $tab = 'all';
        }

        $matchedUsers = [];
        $posts = [];
        $pager = null;

        if ($tab === 'users') {
            if (! empty($search)) {
                $matchedUsers = $profileModel->searchUsers($search, $userId, 30);
            } else {
                $matchedUsers = $profileModel->getDiscoverUsers($userId, 30);
            }
        } else {
            $posts = $postModel->getFeed($userId, 10, $search, $tab);
            $pager = $postModel->pager;
            if (! empty($search)) {
                $matchedUsers = $profileModel->searchUsers($search, $userId, 6);
            }

            if (! empty($posts)) {
                $postMediaModel = new \App\Models\PostMediaModel();
                $postIds = array_column($posts, 'id');
                $mediaMap = $postMediaModel->getMediaGroupedByPosts($postIds);
                foreach ($posts as &$post) {
                    $pid = (int) $post['id'];
                    if (isset($mediaMap[$pid]) && ! empty($mediaMap[$pid])) {
                        $post['media'] = $mediaMap[$pid];
                    } elseif (! empty($post['photo'])) {
                        $ext = strtolower(pathinfo($post['photo'], PATHINFO_EXTENSION));
                        $type = in_array($ext, ['mp4', 'webm', 'mov', 'm4v'], true) ? 'video' : 'image';
                        $post['media'] = [
                            [
                                'media_type' => $type,
                                'media_path' => $post['photo'],
                                'sort_order' => 0,
                            ],
                        ];
                    } else {
                        $post['media'] = [];
                    }
                }
                unset($post);
            }
        }

        $profile = $profileModel->getByUserId($userId);
        $storyGroups = $storyModel->getActiveStories($userId);

        $db = db_connect();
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
            'pager'          => $pager,
            'profile'        => $profile,
            'storyGroups'    => $storyGroups,
            'suggestedUsers' => $suggestedUsers,
            'trendingDests'  => $trendingDests,
            'trendingTrips'  => $trendingTrips,
            'search'         => $search,
            'tab'            => $tab,
            'matchedUsers'   => $matchedUsers,
        ]);
    }

    /**
     * AJAX endpoint to search users in real-time.
     */
    public function searchUsersJson()
    {
        $userId = auth()->id() ?? 0;
        $query = (string) ($this->request->getGet('q') ?? '');
        $profileModel = new ProfileModel();
        $users = $profileModel->searchUsers($query, $userId, 8);

        return $this->response->setJSON([
            'status' => 'success',
            'query'  => $query,
            'users'  => $users,
        ]);
    }
}
