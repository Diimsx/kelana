<?php

namespace App\Controllers\Auth;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\I18n\Time;
use CodeIgniter\Shield\Authentication\Authenticators\Session;
use CodeIgniter\Shield\Authentication\Passwords;
use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Shield\Models\UserIdentityModel;
use CodeIgniter\Shield\Models\UserModel;
use CodeIgniter\Shield\Validation\ValidationRules;

class PasswordResetController extends BaseController
{
    use AuthDeliveryTrait;

    public const ID_TYPE_PASSWORD_RESET = 'password_reset';
    public const RESET_CODE_TTL_MINUTES = 15;
    public const MAX_VERIFY_ATTEMPTS    = 5;

    /**
     * Display the Forgot Password email request form.
     *
     * @return RedirectResponse|string
     */
    public function showForgotForm()
    {
        if (auth()->loggedIn()) {
            return redirect()->to(config('Auth')->loginRedirect());
        }

        return view('auth/forgot_password');
    }

    /**
     * Handle Forgot Password submission: generate and email a 6-digit reset code,
     * or redirect registered Gmail accounts to Google OAuth when SMTP is unconfigured.
     */
    public function sendResetCode(): RedirectResponse
    {
        if (auth()->loggedIn()) {
            return redirect()->to(config('Auth')->loginRedirect());
        }

        $rules = [
            'email' => config('Auth')->emailValidationRules,
        ];

        if (! $this->validateData($this->request->getPost(), $rules, [], config('Auth')->DBGroup)) {
            return redirect()->route('forgot-password')
                ->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        $email = strtolower(trim((string) $this->request->getPost('email')));
        $users = model(UserModel::class);
        $user  = $users->findByCredentials(['email' => $email]);

        if ($user === null) {
            return redirect()->route('forgot-password')
                ->withInput()
                ->with('error', lang('Auth.invalidEmail', [$email]));
        }

        if (! $this->isEmailDeliveryConfigured()) {
            if ($this->canConnectWithGoogle($email)) {
                return redirect()->to($this->googleLoginHintUrl($email));
            }

            return redirect()->route('forgot-password')
                ->withInput()
                ->with('error', lang('Auth.unableSendEmailToUser', [$email]));
        }

        $code          = $this->generateResetCode();
        $identityModel = model(UserIdentityModel::class);

        $identityModel->deleteIdentitiesByType($user, self::ID_TYPE_PASSWORD_RESET);
        $identityModel->insert([
            'user_id' => $user->id,
            'type'    => self::ID_TYPE_PASSWORD_RESET,
            'name'    => $email,
            'secret'  => $this->hashResetCode($email, $code),
            'secret2' => '0',
            'expires' => Time::now()->addMinutes(self::RESET_CODE_TTL_MINUTES)->toDateTimeString(),
        ]);

        if (! $this->dispatchResetCodeEmail($user, $email, $code)) {
            $identityModel->deleteIdentitiesByType($user, self::ID_TYPE_PASSWORD_RESET);

            return redirect()->route('forgot-password')
                ->withInput()
                ->with('error', lang('Auth.unableSendEmailToUser', [$email]));
        }

        return redirect()->to(site_url('/reset-password') . '?email=' . urlencode($email))
            ->with('message', lang('Auth.passwordResetCodeSent', [$email]));
    }

    /**
     * Display the Reset Password form (email, 6-digit code, new password).
     *
     * @return RedirectResponse|string
     */
    public function showResetForm()
    {
        if (auth()->loggedIn()) {
            return redirect()->to(config('Auth')->loginRedirect());
        }

        $email = strtolower(trim((string) ($this->request->getGet('email') ?? old('email', ''))));
        $code  = trim((string) ($this->request->getGet('code') ?? old('code', '')));

        return view('auth/reset_password', [
            'prefillEmail' => $email,
            'prefillCode'  => $code,
        ]);
    }

    /**
     * Verify the reset code, update the user's password, and redirect to login.
     */
    public function resetPassword(): RedirectResponse
    {
        if (auth()->loggedIn()) {
            return redirect()->to(config('Auth')->loginRedirect());
        }

        $validationRules = new ValidationRules();
        $rules           = [
            'email' => config('Auth')->emailValidationRules,
            'code'  => [
                'label'  => 'Auth.resetCode',
                'rules'  => 'required|regex_match[/^\d{6}$/]',
                'errors' => [
                    'regex_match' => lang('Auth.passwordResetCodeFormat'),
                ],
            ],
            'password'         => $validationRules->getPasswordRules(),
            'password_confirm' => $validationRules->getPasswordConfirmRules(),
        ];

        $postData         = $this->request->getPost();
        $postData['code'] = preg_replace('/\s+/', '', (string) ($postData['code'] ?? ''));

        if (! $this->validateData($postData, $rules, [], config('Auth')->DBGroup)) {
            return redirect()->to(site_url('/reset-password') . '?email=' . urlencode(strtolower(trim((string) ($postData['email'] ?? '')))))
                ->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        $email       = strtolower(trim((string) $postData['email']));
        $code        = (string) $postData['code'];
        $newPassword = (string) $postData['password'];
        $redirectUrl = site_url('/reset-password') . '?email=' . urlencode($email);

        $users = model(UserModel::class);
        $user  = $users->findByCredentials(['email' => $email]);

        if ($user === null) {
            return redirect()->to($redirectUrl)
                ->withInput()
                ->with('error', lang('Auth.passwordResetInvalidCode'));
        }

        /** @var Passwords $passwords */
        $passwords     = service('passwords');
        $strengthCheck = $passwords->check($newPassword, $user);
        if (! $strengthCheck->isOK()) {
            return redirect()->to($redirectUrl)
                ->withInput()
                ->with('error', $strengthCheck->reason());
        }

        $identityModel = model(UserIdentityModel::class);
        $resetIdentity = $identityModel->getIdentityByType($user, self::ID_TYPE_PASSWORD_RESET);

        if ($resetIdentity === null) {
            return redirect()->to($redirectUrl)
                ->withInput()
                ->with('error', lang('Auth.passwordResetInvalidCode'));
        }

        if ($resetIdentity->expires !== null && Time::now()->isAfter($resetIdentity->expires)) {
            $identityModel->delete($resetIdentity->id);

            return redirect()->route('forgot-password')
                ->withInput()
                ->with('error', lang('Auth.passwordResetCodeExpired'));
        }

        $expectedHash = $this->hashResetCode($email, $code);
        if (! hash_equals((string) $resetIdentity->secret, $expectedHash)) {
            $attempts = ((int) $resetIdentity->secret2) + 1;
            if ($attempts >= self::MAX_VERIFY_ATTEMPTS) {
                $identityModel->delete($resetIdentity->id);

                return redirect()->route('forgot-password')
                    ->withInput()
                    ->with('error', lang('Auth.passwordResetTooManyAttempts'));
            }

            $identityModel->update($resetIdentity->id, ['secret2' => (string) $attempts]);

            return redirect()->to($redirectUrl)
                ->withInput()
                ->with('error', lang('Auth.passwordResetInvalidCode'));
        }

        // Update or create the user's email_password identity with the newly hashed password.
        $passwordHash  = $passwords->hash($newPassword);
        $emailIdentity = $identityModel->getIdentityByType($user, Session::ID_TYPE_EMAIL_PASSWORD);

        if ($emailIdentity !== null) {
            $identityModel->update($emailIdentity->id, [
                'secret2'     => $passwordHash,
                'force_reset' => 0,
            ]);
        } else {
            $identityModel->insert([
                'user_id' => $user->id,
                'type'    => Session::ID_TYPE_EMAIL_PASSWORD,
                'secret'  => $email,
                'secret2' => $passwordHash,
            ]);
        }

        // Consume all reset codes for this user so the code cannot be reused.
        $identityModel->deleteIdentitiesByType($user, self::ID_TYPE_PASSWORD_RESET);

        return redirect()->route('login')
            ->with('message', lang('Auth.passwordResetSuccess'));
    }

    /**
     * Send the 6-digit password reset code email.
     */
    protected function dispatchResetCodeEmail(User $user, string $email, string $code): bool
    {
        helper('email');

        $mailer = emailer(['mailType' => 'html'])
            ->setFrom(
                setting('Email.fromEmail') ?: 'noreply@kelana.up.railway.app',
                setting('Email.fromName') ?: 'KELANA',
            );

        $mailer->setTo($email);
        $mailer->setSubject(lang('Auth.passwordResetSubject'));
        $mailer->setMessage(view('auth/reset_password_email', [
            'user'           => $user,
            'email'          => $email,
            'code'           => $code,
            'expiresMinutes' => self::RESET_CODE_TTL_MINUTES,
            'resetUrl'       => site_url('/reset-password') . '?email=' . urlencode($email) . '&code=' . urlencode($code),
        ], ['debug' => false]));

        $sent = $mailer->send(false);
        if (! $sent) {
            log_message('error', $mailer->printDebugger(['headers']));
        }

        $mailer->clear();

        return (bool) $sent;
    }

    protected function generateResetCode(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    protected function hashResetCode(string $email, string $code): string
    {
        return hash('sha256', strtolower(trim($email)) . '|' . trim($code));
    }
}
