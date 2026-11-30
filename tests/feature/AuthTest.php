<?php

namespace Tests\Feature;

use App\Models\ProfileModel;
use App\Models\SanctionModel;
use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Shield\Models\UserModel;
use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

class AuthTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;
    use AuthenticationTesting;

    protected $migrate = false; // We already have migrations run

    public function testGuestCanAccessLandingPage()
    {
        $result = $this->get('/');
        $result->assertStatus(200);
        $result->assertSee('KELANA');
        $result->assertSee('Liburan');
    }

    public function testAuthenticatedUserIsRedirectedToDashboardFromLandingPage()
    {
        $users = model(UserModel::class);
        $dimas = $users->findByCredentials(['email' => 'dimas@kelana.test']);
        $this->assertNotNull($dimas);

        $result = $this->actingAs($dimas)->get('/');
        $result->assertRedirectTo('/dashboard');
    }

    public function testRegistrationCreatesUserAndProfile()
    {
        $users = model(UserModel::class);
        $uniqueUsername = 'user_' . time();
        $uniqueEmail    = "{$uniqueUsername}@kelana.test";

        $user = new User([
            'username' => $uniqueUsername,
            'email'    => $uniqueEmail,
            'password' => 'SecurePass123!',
        ]);
        $users->save($user);
        $createdUser = $users->findById($users->getInsertID());
        $createdUser->activate();

        // Trigger event
        \CodeIgniter\Events\Events::trigger('register', $createdUser);

        $profileModel = new ProfileModel();
        $profile = $profileModel->getByUserId($createdUser->id);

        $this->assertNotNull($profile);
        $this->assertSame($uniqueUsername, $profile['display_name']);
    }

    public function testSanctionedUserIsRedirectedToSanctionedPage()
    {
        $users = model(UserModel::class);
        $tempUser = new User([
            'username' => 'suspended_user_' . time(),
            'email'    => 'suspended_' . time() . '@kelana.test',
            'password' => 'SecurePass123!',
        ]);
        $users->save($tempUser);
        $testUser = $users->findById($users->getInsertID());
        $testUser->activate();

        // Apply a temporary suspension
        $sanctionModel = new SanctionModel();
        $sanctionId = $sanctionModel->insert([
            'user_id'   => $testUser->id,
            'report_id' => null,
            'type'      => 'suspend',
            'days'      => 3,
            'reason'    => 'Uji sanksi tes otomatis',
            'issued_by' => 1,
            'end_at'    => date('Y-m-d H:i:s', strtotime('+3 days')),
        ]);

        $result = $this->actingAs($testUser)->get('/dashboard');
        $result->assertRedirectTo('/sanctioned');

        // Cleanup
        $sanctionModel->delete($sanctionId);
        $users->delete($testUser->id, true);
    }

    public function testMagicLinkShowsGoogleFallbackAndIndonesianErrorWhenSmtpUnconfigured()
    {
        auth()->logout();

        $viewRes = $this->get('/login/magic-link');
        $viewRes->assertStatus(200);
        $viewRes->assertSee('Lanjutkan dengan Google');

        $postRes = $this->post('/login/magic-link', ['email' => 'dimas@kelana.test']);
        $postRes->assertStatus(302);
        $postRes->assertSessionHas('error');
        $this->assertStringContainsString('SMTP', (string) session('error'));
    }

    public function testMagicLinkRedirectsRegisteredGmailToGoogleOauthWhenSmtpUnconfigured()
    {
        auth()->logout();

        $users = model(UserModel::class);
        $gmail = 'kelana_forgot_' . time() . '@gmail.com';
        $tempUser = new User([
            'username' => 'kelana_forgot_' . time(),
            'email'    => $gmail,
            'password' => 'KelanaPass99!',
        ]);
        $users->save($tempUser);
        $created = $users->findById($users->getInsertID());
        $created->activate();

        $postRes = $this->post('/login/magic-link', ['email' => $gmail]);
        $postRes->assertStatus(302);

        $location = $postRes->getRedirectUrl();
        $this->assertStringContainsString('/auth/google', $location);
        $this->assertStringContainsString('login_hint=' . urlencode($gmail), $location);

        // Cleanup
        $users->delete($created->id, true);
    }

    public function testDuplicateEmailRegistrationShowsIndonesianMessage()
    {
        auth()->logout();

        $res = $this->post('/register', [
            'username'         => 'unique_tester_' . time(),
            'email'            => 'dimas@kelana.test',
            'password'         => 'KelanaPass99!',
            'password_confirm' => 'KelanaPass99!',
        ]);

        $res->assertStatus(302);
        $errors = session('errors');
        $this->assertIsArray($errors);
        $this->assertStringContainsString('sudah terdaftar', implode(' ', $errors));
    }
}
