<?php

namespace App\Controllers\Auth;

use App\Libraries\Mail\OutboundMailer;
use CodeIgniter\I18n\Time;
use CodeIgniter\Shield\Authentication\Authenticators\Session;
use CodeIgniter\Shield\Controllers\MagicLinkController as ShieldMagicLinkController;
use CodeIgniter\Shield\Models\UserIdentityModel;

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

        // If no outbound email channel is configured and the registered email is a Google/Gmail account,
        // redirect directly to Google OAuth pre-filled with that email.
        if (! $this->isEmailDeliveryConfigured()) {
            if ($this->canConnectWithGoogle($email)) {
                return redirect()->to($this->googleLoginHintUrl($email));
            }

            return redirect()->route('magic-link')
                ->withInput()
                ->with('error', lang('Auth.unableSendEmailToUser', [$email]));
        }

        $identityModel = model(UserIdentityModel::class);
        $identityModel->deleteIdentitiesByType($user, Session::ID_TYPE_MAGIC_LINK);

        helper('text');
        $token = random_string('crypto', 20);

        $identityModel->insert([
            'user_id' => $user->id,
            'type'    => Session::ID_TYPE_MAGIC_LINK,
            'secret'  => $token,
            'expires' => Time::now()->addSeconds(setting('Auth.magicLinkLifetime')),
        ]);

        $ipAddress = $this->request->getIPAddress();
        $userAgent = (string) $this->request->getUserAgent();
        $date      = Time::now()->toDateTimeString();

        $htmlBody = $this->view(
            setting('Auth.views')['magic-link-email'],
            ['token' => $token, 'user' => $user, 'ipAddress' => $ipAddress, 'userAgent' => $userAgent, 'date' => $date],
            ['debug' => false],
        );

        if (! (new OutboundMailer())->send((string) $user->email, lang('Auth.magicLinkSubject'), $htmlBody)) {
            return redirect()->route('magic-link')
                ->withInput()
                ->with('error', lang('Auth.unableSendEmailToUser', [$user->email]));
        }

        return $this->displayMessage();
    }
}
