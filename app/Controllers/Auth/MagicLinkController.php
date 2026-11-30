<?php

namespace App\Controllers\Auth;

use CodeIgniter\Shield\Controllers\MagicLinkController as ShieldMagicLinkController;

class MagicLinkController extends ShieldMagicLinkController
{
    /**
     * Check whether outbound email delivery (SMTP or local sendmail) is available.
     */
    protected function isEmailDeliveryConfigured(): bool
    {
        $emailConfig = config('Email');
        $protocol    = strtolower((string) ($emailConfig->protocol ?? 'mail'));

        if ($protocol === 'smtp') {
            return ! empty($emailConfig->SMTPHost) && ! empty($emailConfig->SMTPUser);
        }

        if ($protocol === 'sendmail') {
            $path = (string) ($emailConfig->mailPath ?? '/usr/sbin/sendmail');
            return is_executable($path);
        }

        return ! empty(ini_get('sendmail_path')) && is_executable((string) strtok((string) ini_get('sendmail_path'), ' '));
    }

    /**
     * Check whether an email belongs to Google/Gmail and Google OAuth is configured.
     */
    protected function canConnectWithGoogle(string $email): bool
    {
        $googleConfig = config('Google');
        if (empty($googleConfig->clientId) || empty($googleConfig->clientSecret)) {
            return false;
        }

        $domain = strtolower((string) substr(strrchr($email, '@') ?: '', 1));
        return in_array($domain, ['gmail.com', 'googlemail.com'], true);
    }

    public function loginView()
    {
        if (auth()->loggedIn()) {
            return redirect()->to(config('Auth')->loginRedirect());
        }

        return $this->view(setting('Auth.views')['magic-link-login'], [
            'smtpConfigured' => $this->isEmailDeliveryConfigured(),
        ]);
    }

    public function loginAction()
    {
        if (! setting('Auth.allowMagicLinkLogins')) {
            return redirect()->route('login')->with('error', lang('Auth.magicLinkDisabled'));
        }

        $rules = $this->getValidationRules();
        if (! $this->validateData($this->request->getPost(), $rules, [], config('Auth')->DBGroup)) {
            return redirect()->route('magic-link')->withInput()->with('errors', $this->validator->getErrors());
        }

        $email = strtolower(trim((string) $this->request->getPost('email')));
        $user  = $this->provider->findByCredentials(['email' => $email]);

        if ($user === null) {
            return redirect()->route('magic-link')->withInput()->with('error', lang('Auth.invalidEmail', [$email]));
        }

        // If SMTP is not configured and the registered email is a Google/Gmail account,
        // redirect directly to Google OAuth pre-filled with that email.
        if (! $this->isEmailDeliveryConfigured()) {
            if ($this->canConnectWithGoogle($email)) {
                return redirect()->to(site_url('/auth/google') . '?login_hint=' . urlencode($email));
            }

            return redirect()->route('magic-link')
                ->withInput()
                ->with('error', lang('Auth.unableSendEmailToUser', [$email]));
        }

        return parent::loginAction();
    }
}
