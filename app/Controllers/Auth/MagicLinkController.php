<?php

namespace App\Controllers\Auth;

use CodeIgniter\Shield\Controllers\MagicLinkController as ShieldMagicLinkController;

class MagicLinkController extends ShieldMagicLinkController
{
    use AuthDeliveryTrait;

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
                return redirect()->to($this->googleLoginHintUrl($email));
            }

            return redirect()->route('magic-link')
                ->withInput()
                ->with('error', lang('Auth.unableSendEmailToUser', [$email]));
        }

        return parent::loginAction();
    }
}
