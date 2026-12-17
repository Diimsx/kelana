<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

// Public / Guest Routes
$routes->get('/', 'Home::index');
$routes->get('/terms', 'Home::terms');
$routes->get('/privacy', 'Home::privacy');
$routes->get('/explore', 'ExploreController::index');
$routes->get('/explore/(:segment)', 'ExploreController::show/$1');
$routes->get('/destinations/(:segment)', 'ExploreController::show/$1');
$routes->get('/trips/(:num)/public', 'TripController::publicView/$1');
$routes->get('/trips/share/(:segment)', 'TripController::shareView/$1');

// Shield Auth Routes (register, login, logout, etc.)
service('auth')->routes($routes, ['except' => ['magic-link']]);
$routes->get('login/magic-link', 'Auth\MagicLinkController::loginView', ['as' => 'magic-link']);
$routes->post('login/magic-link', 'Auth\MagicLinkController::loginAction');
$routes->get('login/verify-magic-link', 'Auth\MagicLinkController::verify', ['as' => 'verify-magic-link']);

// Password Reset Flow (reset link via email -> verify CSPRNG token -> reset password & revoke sessions -> redirect login)
$routes->get('forgot-password', 'Auth\PasswordResetController::showForgotForm', ['as' => 'forgot-password']);
$routes->post('forgot-password', 'Auth\PasswordResetController::sendResetLink', ['filter' => 'csrf']);
$routes->get('reset-password', 'Auth\PasswordResetController::showResetForm', ['as' => 'reset-password']);
$routes->post('reset-password', 'Auth\PasswordResetController::resetPassword', ['filter' => 'csrf']);

// Google OAuth 2.0 Single Sign-On
$routes->get('/auth/google', 'GoogleAuthController::redirect');
$routes->get('/auth/google/callback', 'GoogleAuthController::callback');

// Static Uploads Serving
$routes->get('/uploads/posts/(:segment)', 'PostController::photo/$1');
$routes->get('/uploads/avatars/(:segment)', 'ProfileController::avatar/$1');
$routes->get('/stories/photo/(:segment)', 'StoryController::photo/$1');
$routes->get('/messages/attachment/(:segment)', 'MessageController::attachment/$1');

// Sanction & Appeals (Accessible even if suspended)
$routes->group('', ['filter' => 'session'], static function ($routes) {
    $routes->get('/sanctioned', 'AppealController::sanctioned');
    $routes->post('/appeals', 'AppealController::submit');
});

// Authenticated Routes (Protected by session and sanction filter)
$routes->group('', ['filter' => ['session', 'sanction']], static function ($routes) {

    // Dashboard
    $routes->get('/dashboard', 'Dashboard::index');

    // Explore Reviews & Votes
    $routes->post('/explore/(:segment)/reviews', 'ExploreController::review/$1');
    $routes->post('/reviews/(:num)/vote', 'ExploreController::vote/$1');

    // Trips (Wizard, Loading, Polling, Show, Edit, Versioning, Export, Trash)
    $routes->get('/trips', 'TripController::index');
    $routes->get('/trips/new', 'TripController::new');
    $routes->post('/trips', 'TripController::create');
    $routes->post('/trips/prompt', 'TripController::createFromPrompt');
    $routes->get('/trips/trash', 'TripController::trash');
    $routes->get('/trips/(:num)/loading', 'TripController::loading/$1');
    $routes->post('/trips/(:num)/generate', 'TripController::generate/$1');
    $routes->get('/trips/(:num)/status', 'TripController::status/$1');
    $routes->get('/trips/(:num)', 'TripController::show/$1');
    $routes->get('/trips/(:num)/edit', 'TripController::edit/$1');
    $routes->post('/trips/(:num)/edit', 'TripController::update/$1');
    $routes->post('/trips/(:num)/visibility', 'TripController::toggleVisibility/$1');
    $routes->post('/trips/(:num)/fork', 'TripController::fork/$1');
    $routes->post('/trips/(:num)/reorder', 'TripController::reorderItinerary/$1');
    $routes->post('/trips/(:num)/itinerary/add', 'TripController::addItineraryItem/$1');
    $routes->post('/trips/(:num)/itinerary/(:num)/update', 'TripController::updateItineraryItem/$1/$2');
    $routes->post('/trips/(:num)/itinerary/(:num)/delete', 'TripController::deleteItineraryItem/$1/$2');
    $routes->post('/trips/(:num)/packing', 'TripController::addPackingItem/$1');
    $routes->post('/trips/(:num)/packing/(:num)/update', 'TripController::updatePackingItem/$1/$2');
    $routes->post('/trips/(:num)/packing/(:num)/delete', 'TripController::deletePackingItem/$1/$2');
    $routes->post('/trips/(:num)/worst-case/(:num)/apply', 'TripController::applyWorstCase/$1/$2');
    $routes->get('/trips/(:num)/lodging', 'TripController::lodgingDashboard/$1');
    $routes->post('/trips/(:num)/lodging/book', 'TripController::bookLodging/$1');
    $routes->post('/trips/(:num)/lodging/pay', 'TripController::payLodging/$1');
    $routes->post('/trips/(:num)/lodging/cancel', 'TripController::cancelLodging/$1');
    $routes->post('/trips/(:num)/budget/resolve', 'TripController::resolveOverBudget/$1');
    $routes->post('/trips/(:num)/versions/(:num)/restore', 'TripController::restoreVersion/$1/$2');
    $routes->post('/trips/(:num)/revision/preview', 'TripController::previewRevision/$1');
    $routes->post('/trips/(:num)/revision/apply', 'TripController::applyRevision/$1');
    $routes->post('/trips/(:num)/delete', 'TripController::delete/$1');
    $routes->post('/trips/(:num)/restore', 'TripController::restore/$1');
    $routes->post('/trips/(:num)/purge', 'TripController::purge/$1');
    $routes->get('/trips/(:num)/export/pdf', 'TripController::exportPdf/$1');
    $routes->get('/trips/(:num)/export/xlsx', 'TripController::exportXlsx/$1');

    // Bookmarks / Saved Places (Rhyme & TripAdvisor style)
    $routes->get('/bookmarks', 'BookmarkController::index');
    $routes->post('/bookmarks/toggle', 'BookmarkController::toggle');
    $routes->post('/bookmarks/(:num)/update', 'BookmarkController::update/$1');
    $routes->post('/bookmarks/(:num)/delete', 'BookmarkController::delete/$1');

    // Trip Collaboration (Multi-User Planning - Wanderlog style)
    $routes->get('/trips/(:num)/collaborators', 'CollaborationController::index/$1');
    $routes->post('/trips/(:num)/collaborators/invite', 'CollaborationController::invite/$1');
    $routes->post('/trips/(:num)/collaborators/(:num)/remove', 'CollaborationController::remove/$1/$2');
    $routes->post('/trips/(:num)/collaborators/(:num)/role', 'CollaborationController::updateRole/$1/$2');
    $routes->post('/trips/(:num)/collaborators/leave', 'CollaborationController::leave/$1');
    $routes->post('/collaborators/(:num)/accept', 'CollaborationController::accept/$1');
    $routes->post('/collaborators/(:num)/reject', 'CollaborationController::reject/$1');

    // Community Feed & Posts
    $routes->get('/feed', 'FeedController::index');
    $routes->get('/feed/search-users', 'FeedController::searchUsersJson');
    $routes->post('/posts', 'PostController::create');
    $routes->get('/posts/(:num)', 'PostController::show/$1');
    $routes->post('/posts/(:num)/like', 'PostController::like/$1');
    $routes->post('/posts/(:num)/comment', 'PostController::comment/$1');
    $routes->post('/posts/(:num)/copy', 'PostController::copy/$1');
    $routes->post('/posts/(:num)/delete', 'PostController::delete/$1');
    $routes->post('/comments/(:num)/delete', 'PostController::deleteComment/$1');

    // Profile & Social Follow/Block
    $routes->get('/u/id/(:num)', 'ProfileController::showById/$1');
    $routes->post('/u/id/(:num)/follow', 'ProfileController::followById/$1');
    $routes->post('/u/id/(:num)/unfollow', 'ProfileController::unfollowById/$1');
    $routes->post('/u/id/(:num)/block', 'ProfileController::blockById/$1');
    $routes->get('/u/(:segment)', 'ProfileController::show/$1');
    $routes->post('/u/(:segment)/follow', 'ProfileController::follow/$1');
    $routes->post('/u/(:segment)/unfollow', 'ProfileController::unfollow/$1');
    $routes->post('/u/(:segment)/block', 'ProfileController::block/$1');
    $routes->post('/profile/unblock/(:num)', 'ProfileController::unblock/$1');
    $routes->get('/profile/edit', 'ProfileController::edit');
    $routes->post('/profile/edit', 'ProfileController::update');
    $routes->get('/profile/blocks', 'ProfileController::blocks');
    $routes->post('/profile/delete-account', 'ProfileController::deleteAccount');

    // Notifications
    $routes->get('/notifications', 'NotificationController::index');
    $routes->post('/notifications/accept/(:num)', 'NotificationController::accept/$1');
    $routes->post('/notifications/reject/(:num)', 'NotificationController::reject/$1');

    // Reports
    $routes->post('/reports', 'ReportController::create');

    // Stories (M2b)
    $routes->post('/stories', 'StoryController::create');
    $routes->get('/stories/(:num)', 'StoryController::show/$1');
    $routes->get('/stories/(:num)/viewers', 'StoryController::viewers/$1');
    $routes->post('/stories/(:num)/view', 'StoryController::recordView/$1');
    $routes->post('/stories/(:num)/delete', 'StoryController::delete/$1');

    // Direct Messages (M2b)
    $routes->get('/messages', 'MessageController::index');
    $routes->get('/messages/(:num)', 'MessageController::thread/$1');
    $routes->post('/messages/(:num)/send', 'MessageController::send/$1');
    $routes->get('/messages/(:num)/poll', 'MessageController::poll/$1');
});

// Moderator Routes
$routes->group('moderator', ['filter' => ['session', 'group:moderator,superadmin']], static function ($routes) {
    $routes->get('/', 'ModeratorController::index');
    $routes->post('reports/(:num)/action', 'ModeratorController::handleAction/$1');
    $routes->post('sanctions/(:num)/cancel', 'ModeratorController::cancelSanction/$1');
});

// Super Admin Routes
$routes->group('admin', ['filter' => ['session', 'group:superadmin']], static function ($routes) {
    $routes->get('/', 'AdminController::dashboard');
    $routes->get('settings', 'AdminController::settings');
    $routes->post('settings', 'AdminController::updateSettings');
    $routes->get('users', 'AdminController::users');
    $routes->post('users/(:num)/status', 'AdminController::updateUserStatus/$1');
    $routes->get('appeals', 'AdminController::appeals');
    $routes->post('appeals/(:num)/decide', 'AdminController::decideAppeal/$1');
    $routes->get('logs', 'AdminController::logs');
});
