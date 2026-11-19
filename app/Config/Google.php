<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class Google extends BaseConfig
{
    /**
     * Google OAuth 2.0 Client ID
     */
    public string $clientId = '';

    /**
     * Google OAuth 2.0 Client Secret
     */
    public string $clientSecret = '';

    /**
     * Callback Redirect URI
     * If left empty, will dynamically default to base_url('/auth/google/callback')
     */
    public string $redirectUri = '';

    public function __construct()
    {
        parent::__construct();

        $this->clientId     = env('google.clientId', env('GOOGLE_CLIENT_ID', $this->clientId));
        $this->clientSecret = env('google.clientSecret', env('GOOGLE_CLIENT_SECRET', $this->clientSecret));
        $this->redirectUri  = env('google.redirectUri', env('GOOGLE_REDIRECT_URI', $this->redirectUri));

        if (empty($this->redirectUri)) {
            $this->redirectUri = rtrim(base_url('/auth/google/callback'), '/');
        }
    }
}
