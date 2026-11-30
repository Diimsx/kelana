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
        if (! $this->isEmailDeliveryConfigured()) {
            $emailInput = trim((string) $this->request->getPost('email'));
            return redirect()->route('magic-link')
                ->withInput()
                ->with('error', lang('Auth.unableSendEmailToUser', [$emailInput ?: 'email Anda']));
        }

        return parent::loginAction();
    }
}
