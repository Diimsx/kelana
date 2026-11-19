<?php

namespace Tests\Feature;

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

class GoogleAuthTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $migrate = false;

    public function testGoogleRedirectWithoutConfigShowsError()
    {
        // When client ID is empty
        config('Google')->clientId = '';
        config('Google')->clientSecret = '';

        $result = $this->get('/auth/google');
        $result->assertRedirectTo('/login');
    }

    public function testGoogleRedirectWithConfigGeneratesStateAndRedirectsToGoogle()
    {
        config('Google')->clientId = 'mock-google-client-id';
        config('Google')->clientSecret = 'mock-google-client-secret';
        config('Google')->redirectUri = 'http://localhost:8080/auth/google/callback';

        $result = $this->get('/auth/google');
        $result->assertStatus(302);
        
        $location = $result->response()->getHeaderLine('Location');
        $this->assertStringContainsString('accounts.google.com/o/oauth2/v2/auth', $location);
        $this->assertStringContainsString('client_id=mock-google-client-id', $location);
        $this->assertNotEmpty(session()->get('google_oauth_state'));
    }

    public function testGoogleCallbackRejectsInvalidState()
    {
        session()->set('google_oauth_state', 'valid-state-12345');

        $result = $this->get('/auth/google/callback?state=wrong-state&code=4/0Abc123');
        $result->assertRedirectTo('/login');
    }

    public function testGoogleCallbackHandlesUserCancel()
    {
        $result = $this->get('/auth/google/callback?error=access_denied');
        $result->assertRedirectTo('/login');
    }
}
