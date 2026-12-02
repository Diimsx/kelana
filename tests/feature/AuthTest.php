<?php

namespace Tests\Feature;

use App\Controllers\Auth\PasswordResetController;
use App\Models\ProfileModel;
use App\Models\SanctionModel;
use CodeIgniter\I18n\Time;
use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Shield\Models\UserIdentityModel;
use CodeIgniter\Shield\Models\UserModel;
use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use CodeIgniter\Test\Mock\MockEmail;
use Config\Services;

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

        $termsRes = $this->get('/terms');
        $termsRes->assertStatus(200);
        $termsRes->assertSee('Syarat dan Ketentuan Layanan');

        $privacyRes = $this->get('/privacy');
        $privacyRes->assertStatus(200);
        $privacyRes->assertSee('Kebijakan Privasi');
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

    public function testForgotPasswordPageAccessibleAndLoginLinksToIt()
    {
        auth()->logout();

        $loginRes = $this->get('/login');
        $loginRes->assertStatus(200);
        $loginRes->assertSee('Lupa password?');
        $loginRes->assertSee('/forgot-password');

        $forgotRes = $this->get('/forgot-password');
        $forgotRes->assertStatus(200);
        $forgotRes->assertSee('Lupa Password?');
        $forgotRes->assertSee('Kirim Kode Reset Password');
        $forgotRes->assertSee('Lanjutkan dengan Google');
        $forgotRes->assertDontSee('sistem akan langsung mengarahkan');
    }

    public function testForgotPasswordRedirectsRegisteredGmailToGoogleOauthWhenSmtpUnconfigured()
    {
        auth()->logout();

        $users = model(UserModel::class);
        $gmail = 'kelana_pwreset_' . time() . '@gmail.com';
        $tempUser = new User([
            'username' => 'kelana_pwreset_' . time(),
            'email'    => $gmail,
            'password' => 'KelanaPass99!',
        ]);
        $users->save($tempUser);
        $created = $users->findById($users->getInsertID());
        $created->activate();

        try {
            $postRes = $this->post('/forgot-password', ['email' => $gmail]);
            $postRes->assertStatus(302);

            $location = $postRes->getRedirectUrl();
            $this->assertStringContainsString('/auth/google', $location);
            $this->assertStringContainsString('login_hint=' . urlencode($gmail), $location);
        } finally {
            $users->delete($created->id, true);
        }
    }

    public function testForgotPasswordShowsSmtpErrorForNonGmailWhenSmtpUnconfigured()
    {
        auth()->logout();

        $postRes = $this->post('/forgot-password', ['email' => 'dimas@kelana.test']);
        $postRes->assertStatus(302);
        $postRes->assertSessionHas('error');
        $this->assertStringContainsString('SMTP', (string) session('error'));
    }

    public function testPasswordResetEndToEndSendsCodeResetsPasswordAndLogsInWithNewPassword()
    {
        auth()->logout();

        $users      = model(UserModel::class);
        $uniqueName = 'pwreset_e2e_' . time();
        $email      = "{$uniqueName}@kelana.test";
        $tempUser   = new User([
            'username' => $uniqueName,
            'email'    => $email,
            'password' => 'OldKelanaPass99!',
        ]);
        $users->save($tempUser);
        $user = $users->findById($users->getInsertID());
        $user->activate();

        $settings = service('settings');
        $settings->set('Email.protocol', 'smtp');
        $settings->set('Email.SMTPHost', 'smtp.kelana.test');
        $settings->set('Email.SMTPUser', 'noreply@kelana.test');

        $mockEmail = new MockEmail(config('Email'));
        Services::injectMock('email', $mockEmail);

        try {
            // 1. Request reset code
            $sendRes = $this->post('/forgot-password', ['email' => $email]);
            $sendRes->assertStatus(302);
            $this->assertStringContainsString('/reset-password', $sendRes->getRedirectUrl());
            $sendRes->assertSessionHas('message');

            $archive = $mockEmail->archive;
            $this->assertNotEmpty($archive['body'] ?? '');
            $this->assertMatchesRegularExpression('/\b(\d{6})\b/', strip_tags((string) $archive['body']));
            preg_match('/\b(\d{6})\b/', strip_tags((string) $archive['body']), $matches);
            $code = $matches[1];

            // 2. Wrong code is rejected and preserves old password
            $wrongRes = $this->post('/reset-password', [
                'email'            => $email,
                'code'             => $code === '000000' ? '111111' : '000000',
                'password'         => 'NewKelanaPass88!',
                'password_confirm' => 'NewKelanaPass88!',
            ]);
            $wrongRes->assertStatus(302);
            $wrongRes->assertSessionHas('error');

            // 3. Valid code updates password and redirects to login (not auto logged in)
            $resetRes = $this->post('/reset-password', [
                'email'            => $email,
                'code'             => $code,
                'password'         => 'NewKelanaPass88!',
                'password_confirm' => 'NewKelanaPass88!',
            ]);
            $resetRes->assertRedirectTo(site_url('/login'));
            $resetRes->assertSessionHas('message');
            $this->assertFalse(auth()->loggedIn());

            // 4. Reused code fails
            $reuseRes = $this->post('/reset-password', [
                'email'            => $email,
                'code'             => $code,
                'password'         => 'AnotherPass77!',
                'password_confirm' => 'AnotherPass77!',
            ]);
            $reuseRes->assertStatus(302);
            $reuseRes->assertSessionHas('error');

            // 5. User can log in using the new password (and not the old one)
            $oldAttempt = auth()->attempt(['email' => $email, 'password' => 'OldKelanaPass99!']);
            $this->assertFalse($oldAttempt->isOK());

            $newAttempt = auth()->attempt(['email' => $email, 'password' => 'NewKelanaPass88!']);
            $this->assertTrue($newAttempt->isOK());
            auth()->logout();
        } finally {
            $settings->forget('Email.protocol');
            $settings->forget('Email.SMTPHost');
            $settings->forget('Email.SMTPUser');
            Services::resetSingle('email');
            $users->delete($user->id, true);
        }
    }

    public function testExpiredResetCodeIsRejected()
    {
        auth()->logout();

        $users      = model(UserModel::class);
        $uniqueName = 'pwreset_exp_' . time();
        $email      = "{$uniqueName}@kelana.test";
        $tempUser   = new User([
            'username' => $uniqueName,
            'email'    => $email,
            'password' => 'KelanaPass99!',
        ]);
        $users->save($tempUser);
        $user = $users->findById($users->getInsertID());
        $user->activate();

        $identityModel = model(UserIdentityModel::class);
        $code          = '654321';
        $identityModel->insert([
            'user_id' => $user->id,
            'type'    => PasswordResetController::ID_TYPE_PASSWORD_RESET,
            'name'    => $email,
            'secret'  => hash('sha256', $email . '|' . $code),
            'secret2' => '0',
            'expires' => Time::now()->subMinutes(1)->toDateTimeString(),
        ]);

        try {
            $res = $this->post('/reset-password', [
                'email'            => $email,
                'code'             => $code,
                'password'         => 'UpdatedPass88!',
                'password_confirm' => 'UpdatedPass88!',
            ]);

            $res->assertRedirectTo(site_url('/forgot-password'));
            $res->assertSessionHas('error');
            $this->assertStringContainsString('kedaluwarsa', (string) session('error'));
        } finally {
            $users->delete($user->id, true);
        }
    }
}
