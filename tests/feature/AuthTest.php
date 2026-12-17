<?php

namespace Tests\Feature;

use App\Models\PasswordResetModel;
use App\Models\ProfileModel;
use App\Models\SanctionModel;
use CodeIgniter\Events\Events;
use CodeIgniter\I18n\Time;
use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Shield\Models\RememberModel;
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
        $settings = service('settings');
        $settings->set('Email.protocol', 'mail');
        $settings->set('Email.SMTPHost', '');
        $settings->set('Email.SMTPUser', '');

        try {
            $viewRes = $this->get('/login/magic-link');
            $viewRes->assertStatus(200);
            $viewRes->assertSee('Lanjutkan dengan Google');

            $postRes = $this->post('/login/magic-link', ['email' => 'dimas@kelana.test']);
            $postRes->assertStatus(302);
            $postRes->assertSessionHas('error');
            $this->assertStringContainsString('SMTP', (string) session('error'));
        } finally {
            $settings->forget('Email.protocol');
            $settings->forget('Email.SMTPHost');
            $settings->forget('Email.SMTPUser');
        }
    }

    public function testMagicLinkRedirectsRegisteredGmailToGoogleOauthWhenSmtpUnconfigured()
    {
        auth()->logout();
        $settings = service('settings');
        $settings->set('Email.protocol', 'mail');
        $settings->set('Email.SMTPHost', '');
        $settings->set('Email.SMTPUser', '');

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

        try {
            $postRes = $this->post('/login/magic-link', ['email' => $gmail]);
            $postRes->assertStatus(302);

            $location = $postRes->getRedirectUrl();
            $this->assertStringContainsString('/auth/google', $location);
            $this->assertStringContainsString('login_hint=' . urlencode($gmail), $location);
        } finally {
            $settings->forget('Email.protocol');
            $settings->forget('Email.SMTPHost');
            $settings->forget('Email.SMTPUser');
            $users->delete($created->id, true);
        }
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
        $forgotRes->assertSee('Kirim Tautan Reset Password');
        $forgotRes->assertSee('Lanjutkan dengan Google');
        $forgotRes->assertHeader('Referrer-Policy', 'no-referrer');
    }

    public function testForgotPasswordReturnsIdenticalGenericResponseForRegisteredAndUnregisteredEmail()
    {
        auth()->logout();
        Services::throttler()->remove('pw_reset_ip_' . sha1('0.0.0.0'));

        // Unregistered email
        $this->get('/forgot-password');
        $unregRes = $this->post('/forgot-password', [
            'email'        => 'tidak_terdaftar_' . time() . '@kelana.test',
            csrf_token()   => csrf_hash(),
        ]);
        $unregRes->assertStatus(302);
        $unregRes->assertSessionHas('message');
        $unregMessage = (string) session('message');

        // Registered email
        $users = model(UserModel::class);
        $gmail = 'kelana_generic_' . time() . '@gmail.com';
        $user  = new User([
            'username' => 'kelana_generic_' . time(),
            'email'    => $gmail,
            'password' => 'KelanaPass99!',
        ]);
        $users->save($user);
        $created = $users->findById($users->getInsertID());
        $created->activate();

        try {
            $this->get('/forgot-password');
            $regRes = $this->post('/forgot-password', [
                'email'      => $gmail,
                csrf_token() => csrf_hash(),
            ]);
            $regRes->assertStatus(302);
            $regRes->assertSessionHas('message');
            $this->assertSame($unregMessage, (string) session('message'));
        } finally {
            $users->delete($created->id, true);
        }
    }

    public function testPasswordResetEndToEndEnforcesSecurityHeadersInvalidatesOldSessionsAndSendsNotification()
    {
        auth()->logout();
        Services::throttler()->remove('pw_reset_ip_' . sha1('0.0.0.0'));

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

        // Create an active remember-me token to verify invalidation upon password reset
        $rememberModel = model(RememberModel::class);
        $rememberModel->rememberUser($user, 'selector_' . time(), hash('sha256', 'validator'), Time::now()->addDays(7)->toDateTimeString());

        $sentEmails = [];
        $captureFn  = static function (array $archive) use (&$sentEmails): void {
            $sentEmails[] = $archive;
        };
        Events::on('email', $captureFn);

        $settings = service('settings');
        $settings->set('Email.protocol', 'smtp');
        $settings->set('Email.SMTPHost', 'smtp.kelana.test');
        $settings->set('Email.SMTPUser', 'noreply@kelana.test');

        $mockEmail = new MockEmail(config('Email'));
        Services::injectMock('email', $mockEmail);

        try {
            // 1. Request reset link
            $this->get('/forgot-password');
            $sendRes = $this->post('/forgot-password', [
                'email'      => $email,
                csrf_token() => csrf_hash(),
            ]);
            $sendRes->assertRedirectTo(site_url('/forgot-password'));
            $this->assertCount(1, $sentEmails);

            // Extract 64-hex CSPRNG raw token from link
            $resetEmailBody = (string) ($sentEmails[0]['body'] ?? '');
            $this->assertMatchesRegularExpression('/reset-password\?token=([0-9a-f]{64})/i', $resetEmailBody);
            preg_match('/reset-password\?token=([0-9a-f]{64})/i', $resetEmailBody, $matches);
            $rawToken = $matches[1];

            // Verify only SHA-256 hash is stored in password_resets, never raw token
            $resetModel = new PasswordResetModel();
            $storedRow  = $resetModel->findByTokenHash(hash('sha256', $rawToken));
            $this->assertNotNull($storedRow);
            $this->assertNotSame($rawToken, $storedRow['token_hash']);
            $this->assertSame(hash('sha256', $rawToken), $storedRow['token_hash']);

            // 2. GET reset page enforces Referrer-Policy: no-referrer & no-store headers
            $formRes = $this->get('/reset-password?token=' . $rawToken);
            $formRes->assertStatus(200);
            $formRes->assertHeader('Referrer-Policy', 'no-referrer');
            $this->assertStringContainsString('no-store', (string) $formRes->response()->getHeaderLine('Cache-Control'));

            // 3. Reject reusing the old password
            $samePassRes = $this->post('/reset-password', [
                'token'            => $rawToken,
                'password'         => 'OldKelanaPass99!',
                'password_confirm' => 'OldKelanaPass99!',
                csrf_token()       => csrf_hash(),
            ]);
            $samePassRes->assertStatus(422);
            $samePassRes->assertSee('Password baru tidak boleh sama dengan password lama');

            // 4. Reject password under minimum 10 chars
            $shortPassRes = $this->post('/reset-password', [
                'token'            => $rawToken,
                'password'         => 'Abc123!@',
                'password_confirm' => 'Abc123!@',
                csrf_token()       => csrf_hash(),
            ]);
            $shortPassRes->assertStatus(422);

            // 5. Valid reset succeeds, redirects to /login, consumes token, purges remember tokens, sends notification email
            $resetRes = $this->post('/reset-password', [
                'token'            => $rawToken,
                'password'         => 'NewKelanaPass88!',
                'password_confirm' => 'NewKelanaPass88!',
                csrf_token()       => csrf_hash(),
            ]);
            $resetRes->assertRedirectTo(site_url('/login'));
            $resetRes->assertSessionHas('message');
            $this->assertFalse(auth()->loggedIn());
            $this->assertCount(2, $sentEmails);
            $this->assertStringContainsString('Password Anda Berhasil Diubah', (string) ($sentEmails[1]['body'] ?? ''));

            // Old remember tokens removed
            $this->assertEmpty($rememberModel->where('user_id', $user->id)->findAll());

            // Token cannot be reused
            $reuseRes = $this->post('/reset-password', [
                'token'            => $rawToken,
                'password'         => 'AnotherPass77!',
                'password_confirm' => 'AnotherPass77!',
                csrf_token()       => csrf_hash(),
            ]);
            $reuseRes->assertStatus(400);
            $reuseRes->assertSee('sudah pernah digunakan');

            // Old password fails, new password works
            $this->assertFalse(auth()->attempt(['email' => $email, 'password' => 'OldKelanaPass99!'])->isOK());
            $this->assertTrue(auth()->attempt(['email' => $email, 'password' => 'NewKelanaPass88!'])->isOK());
            auth()->logout();
        } finally {
            Events::removeListener('email', $captureFn);
            $settings->forget('Email.protocol');
            $settings->forget('Email.SMTPHost');
            $settings->forget('Email.SMTPUser');
            Services::resetSingle('email');
            $users->delete($user->id, true);
        }
    }

    public function testOldResetTokenInvalidatedOnNewRequestAndExpiredTokenRejected()
    {
        auth()->logout();
        Services::throttler()->remove('pw_reset_ip_' . sha1('0.0.0.0'));

        $users      = model(UserModel::class);
        $uniqueName = 'pwreset_rot_' . time();
        $email      = "{$uniqueName}@kelana.test";
        $tempUser   = new User([
            'username' => $uniqueName,
            'email'    => $email,
            'password' => 'KelanaPass99!',
        ]);
        $users->save($tempUser);
        $user = $users->findById($users->getInsertID());
        $user->activate();

        $resetModel   = new PasswordResetModel();
        $firstToken   = bin2hex(random_bytes(32));
        $expiredToken = bin2hex(random_bytes(32));

        try {
            // Seed expired token & verify rejection
            $resetModel->createResetRecord(
                (int) $user->id,
                $email,
                hash('sha256', $expiredToken),
                Time::now()->subMinutes(1)->toDateTimeString(),
                '127.0.0.1',
            );

            $expRes = $this->get('/reset-password?token=' . $expiredToken);
            $expRes->assertStatus(400);
            $expRes->assertSee('kedaluwarsa');

            // Create valid first token, then request another reset -> first token must become invalidated
            $resetModel->createResetRecord(
                (int) $user->id,
                $email,
                hash('sha256', $firstToken),
                Time::now()->addMinutes(30)->toDateTimeString(),
                '127.0.0.1',
            );

            $this->get('/forgot-password');
            $this->post('/forgot-password', [
                'email'      => $email,
                csrf_token() => csrf_hash(),
            ])->assertStatus(302);

            $oldCheckRes = $this->get('/reset-password?token=' . $firstToken);
            $oldCheckRes->assertStatus(400);
            $oldCheckRes->assertSee('sudah pernah digunakan');
        } finally {
            $users->delete($user->id, true);
        }
    }

    public function testForgotPasswordRateLimitsFiveRequestsPerHour()
    {
        auth()->logout();
        $testEmail = 'ratelimit_' . time() . '@kelana.test';
        Services::throttler()->remove('pw_reset_ip_' . sha1('0.0.0.0'));
        Services::throttler()->remove('pw_reset_email_' . hash('sha256', $testEmail));

        for ($i = 0; $i < 5; $i++) {
            $this->get('/forgot-password');
            $res = $this->post('/forgot-password', [
                'email'      => $testEmail,
                csrf_token() => csrf_hash(),
            ]);
            $res->assertStatus(302);
        }

        // 6th request within 1 hour must be rejected with HTTP 429
        $this->get('/forgot-password');
        $blocked = $this->post('/forgot-password', [
            'email'      => $testEmail,
            csrf_token() => csrf_hash(),
        ]);
        $blocked->assertStatus(429);
        $blocked->assertSee('Terlalu banyak permintaan');

        Services::throttler()->remove('pw_reset_ip_' . sha1('0.0.0.0'));
        Services::throttler()->remove('pw_reset_email_' . hash('sha256', $testEmail));
    }

    public function testOlderActiveSessionIsInvalidatedAfterPasswordReset()
    {
        auth()->logout();

        $users      = model(UserModel::class);
        $uniqueName = 'pwreset_sess_' . time();
        $email      = "{$uniqueName}@kelana.test";
        $tempUser   = new User([
            'username' => $uniqueName,
            'email'    => $email,
            'password' => 'OldSessionPass99!',
        ]);
        $users->save($tempUser);
        $user = $users->findById($users->getInsertID());
        $user->activate();

        try {
            // Simulate an older active session from before password reset
            $this->actingAs($user);
            session()->set('auth_login_ts', time() - 60);

            \Config\Database::connect(config('Auth')->DBGroup)
                ->table(config('Auth')->tables['users'])
                ->where('id', $user->id)
                ->update(['password_changed_at' => Time::now()->toDateTimeString()]);

            $res = $this->get('/dashboard');
            $res->assertRedirectTo(site_url('/login'));
            $this->assertFalse(auth()->loggedIn());
        } finally {
            $users->delete($user->id, true);
        }
    }

    public function testOutboundMailerSupportsBrevoAndResendHttpsApis()
    {
        $captured = [];
        $mailer = new \App\Libraries\Mail\OutboundMailer(static function (string $url, array $headers, array $payload) use (&$captured): array {
            $captured = ['url' => $url, 'headers' => $headers, 'payload' => $payload];
            return [201, '{"messageId":"mock-123"}'];
        });

        putenv('BREVO_API_KEY=xkeysib-test-123');
        $this->assertTrue(\App\Libraries\Mail\OutboundMailer::isConfigured());
        $okBrevo = $mailer->send('dimasml476@gmail.com', 'Reset Sandi KELANA', '<p>Halo</p>', 'dimasml476@gmail.com', 'KELANA');
        $this->assertTrue($okBrevo);
        $this->assertSame('https://api.brevo.com/v3/smtp/email', $captured['url'] ?? '');
        $this->assertSame('xkeysib-test-123', $captured['headers']['api-key'] ?? '');
        $this->assertSame('dimasml476@gmail.com', $captured['payload']['to'][0]['email'] ?? '');
        putenv('BREVO_API_KEY=');

        putenv('RESEND_API_KEY=re_test_456');
        $this->assertTrue(\App\Libraries\Mail\OutboundMailer::isConfigured());
        $okResend = $mailer->send('dimasml476@gmail.com', 'Reset Sandi KELANA', '<p>Halo</p>', 'dimasml476@gmail.com', 'KELANA');
        $this->assertTrue($okResend);
        $this->assertSame('https://api.resend.com/emails', $captured['url'] ?? '');
        $this->assertSame('Bearer re_test_456', $captured['headers']['Authorization'] ?? '');
        putenv('RESEND_API_KEY=');
    }
}
