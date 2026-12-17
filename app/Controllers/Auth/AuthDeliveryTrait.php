<?php

namespace App\Controllers\Auth;

use App\Libraries\Mail\OutboundMailer;

trait AuthDeliveryTrait
{
    /**
     * Check whether outbound email delivery (HTTPS API, SMTP, or local sendmail) is available.
     */
    protected function isEmailDeliveryConfigured(): bool
    {
        return OutboundMailer::isConfigured();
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
