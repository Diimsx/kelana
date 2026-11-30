<?php

namespace App\Controllers\Auth;

trait AuthDeliveryTrait
{
    /**
     * Check whether outbound email delivery (SMTP or local sendmail) is available.
     */
    protected function isEmailDeliveryConfigured(): bool
    {
        $protocol = strtolower((string) (setting('Email.protocol') ?? 'mail'));

        if ($protocol === 'smtp') {
            return ! empty(setting('Email.SMTPHost')) && ! empty(setting('Email.SMTPUser'));
        }

        if ($protocol === 'sendmail') {
            $path = (string) (setting('Email.mailPath') ?? '/usr/sbin/sendmail');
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

    /**
     * Build the Google OAuth URL pre-filled with the user's email address.
     */
    protected function googleLoginHintUrl(string $email): string
    {
        return site_url('/auth/google') . '?login_hint=' . urlencode($email);
    }
}
