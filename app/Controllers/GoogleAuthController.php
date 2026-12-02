<?php

namespace App\Controllers;

use App\Models\ProfileModel;
use CodeIgniter\Events\Events;
use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Shield\Models\UserModel;
use Config\Google as GoogleConfig;
use Config\Services;

class GoogleAuthController extends BaseController
{
    protected GoogleConfig $googleConfig;

    public function __construct()
    {
        $this->googleConfig = config('Google');
    }

    /**
     * Redirect user to Google OAuth 2.0 authorization screen.
     */
    public function redirect()
    {
        if (empty($this->googleConfig->clientId) || empty($this->googleConfig->clientSecret)) {
            return redirect()->to('/login')->with('error', 'Login Google belum dikonfigurasi. Hubungi admin untuk melengkapi Google Client ID & Client Secret di server.');
        }

        // Generate CSRF state token
        $state = bin2hex(random_bytes(16));
        session()->set('google_oauth_state', $state);

        $params = [
            'client_id'     => $this->googleConfig->clientId,
            'redirect_uri'  => $this->googleConfig->redirectUri,
            'response_type' => 'code',
            'scope'         => 'openid profile email',
            'state'         => $state,
            'access_type'   => 'online',
            'prompt'        => 'select_account',
        ];

        $loginHint = trim((string) $this->request->getGet('login_hint'));
        if ($loginHint !== '' && filter_var($loginHint, FILTER_VALIDATE_EMAIL)) {
            $params['login_hint'] = $loginHint;
        }

        $authUrl = 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params);

        return redirect()->to($authUrl);
    }

    /**
     * Handle callback from Google OAuth 2.0.
     */
    public function callback()
    {
        // 1. Check if user canceled or Google returned an error
        if ($error = $this->request->getGet('error')) {
            return redirect()->to('/login')->with('error', 'Login Google dibatalkan atau terjadi kesalahan: ' . esc($error));
        }

        // 2. Validate CSRF state token
        $state = $this->request->getGet('state');
        $sessionState = session()->get('google_oauth_state');
        session()->remove('google_oauth_state');

        if (! $state || ! $sessionState || ! hash_equals($sessionState, $state)) {
            return redirect()->to('/login')->with('error', 'Autentikasi tidak valid atau sesi kadaluarsa. Silakan coba kembali.');
        }

        // 3. Check authorization code
        $code = $this->request->getGet('code');
        if (! $code) {
            return redirect()->to('/login')->with('error', 'Kode otorisasi Google tidak ditemukan.');
        }

        // 4. Exchange code for access token
        $client = Services::curlrequest([
            'timeout' => 15,
        ]);

        try {
            $tokenResponse = $client->post('https://oauth2.googleapis.com/token', [
                'form_params' => [
                    'code'          => $code,
                    'client_id'     => $this->googleConfig->clientId,
                    'client_secret' => $this->googleConfig->clientSecret,
                    'redirect_uri'  => $this->googleConfig->redirectUri,
                    'grant_type'    => 'authorization_code',
                ],
                'http_errors' => false,
            ]);
        } catch (\Throwable $e) {
            return redirect()->to('/login')->with('error', 'Gagal menghubungi server Google: ' . $e->getMessage());
        }

        $tokenData = json_decode($tokenResponse->getBody(), true);
        if (empty($tokenData['access_token'])) {
            $errDetail = $tokenData['error_description'] ?? 'Gagal memperoleh access token dari Google.';
            return redirect()->to('/login')->with('error', $errDetail);
        }

        // 5. Fetch user profile from Google UserInfo endpoint
        try {
            $userResponse = $client->get('https://www.googleapis.com/oauth2/v3/userinfo', [
                'headers' => [
                    'Authorization' => 'Bearer ' . $tokenData['access_token'],
                    'Accept'        => 'application/json',
                ],
                'http_errors' => false,
            ]);
        } catch (\Throwable $e) {
            return redirect()->to('/login')->with('error', 'Gagal mengambil data profil Google: ' . $e->getMessage());
        }

        $googleUser = json_decode($userResponse->getBody(), true);
        if (empty($googleUser['email'])) {
            return redirect()->to('/login')->with('error', 'Tidak dapat mengambil alamat email dari akun Google Anda.');
        }

        $email         = strtolower(trim($googleUser['email']));
        $googleName    = trim($googleUser['name'] ?? ($googleUser['given_name'] ?? ''));
        $googlePicture = trim($googleUser['picture'] ?? '');
        $users         = model(UserModel::class);

        // 6. Find or create user
        $user = $users->findByCredentials(['email' => $email]);

        if (! $user) {
            // Generate clean unique username
            $baseUsername = strtolower(preg_replace('/[^a-zA-Z0-9_]/', '', explode('@', $email)[0]));
            if (strlen($baseUsername) < 3) {
                $baseUsername = 'traveler_' . substr(md5($email), 0, 6);
            }

            $username = $baseUsername;
            $counter  = 1;
            while ($users->where('username', $username)->countAllResults() > 0) {
                $username = $baseUsername . '_' . $counter;
                $counter++;
            }

            $newUser = new User([
                'username' => $username,
                'email'    => $email,
                'password' => bin2hex(random_bytes(16)) . '!K1',
            ]);
            $users->save($newUser);

            $user = $users->findById($users->getInsertID());
            $user->activate();
            $user->addGroup('user');

            // Trigger register event to initialize core profile
            Events::trigger('register', $user);

            // Update display name with real Google name & picture
            $profileModel = model(ProfileModel::class);
            $profileData = [
                'display_name' => $googleName ?: $username,
            ];
            if (! empty($googlePicture)) {
                $profileData['avatar'] = $googlePicture;
            }
            $profileModel->where('user_id', $user->id)->set($profileData)->update();
        } else {
            // If existing user has generic display name or empty avatar, update with Google data
            $profileModel = model(ProfileModel::class);
            $existingProfile = $profileModel->getByUserId($user->id);
            $updateData = [];

            if ($existingProfile) {
                if ((empty($existingProfile['display_name']) || $existingProfile['display_name'] === $user->username) && ! empty($googleName)) {
                    $updateData['display_name'] = $googleName;
                }
                if (empty($existingProfile['avatar']) && ! empty($googlePicture)) {
                    $updateData['avatar'] = $googlePicture;
                }
                if (! empty($updateData)) {
                    $profileModel->where('user_id', $user->id)->set($updateData)->update();
                }
            }
        }

        // 7. Log in user via Shield
        auth()->login($user);
        session()->set('auth_login_ts', time());

        $displayName = $googleName ?: ($user->username ?? 'Traveler');
        return redirect()->to('/dashboard')->with('message', 'Selamat datang di Kelana, ' . esc($displayName) . '!');
    }
}
