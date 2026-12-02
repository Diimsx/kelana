<?php

namespace App\Controllers\Auth;

use App\Controllers\BaseController;
use App\Services\PasswordResetService;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Shield\Validation\ValidationRules;

class PasswordResetController extends BaseController
{
    protected PasswordResetService $resetService;

    public function __construct()
    {
        $this->resetService = new PasswordResetService();
    }

    /**
     * Display the Forgot Password email submission form.
     *
     * @return RedirectResponse|ResponseInterface
     */
    public function showForgotForm()
    {
        if (auth()->loggedIn()) {
            return redirect()->to(config('Auth')->loginRedirect());
        }

        $this->applySecurityHeaders();

        return $this->response->setBody(view('auth/forgot_password'));
    }

    /**
     * Handle Forgot Password request with rate limiting, CSPRNG token generation, and generic response.
     *
     * @return RedirectResponse|ResponseInterface
     */
    public function sendResetLink()
    {
        if (auth()->loggedIn()) {
            return redirect()->to(config('Auth')->loginRedirect());
        }

        $this->applySecurityHeaders();

        $rules = [
            'email' => config('Auth')->emailValidationRules,
        ];

        if (! $this->validateData($this->request->getPost(), $rules, [], config('Auth')->DBGroup)) {
            return redirect()->route('forgot-password')
                ->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        $email     = strtolower(trim((string) $this->request->getPost('email')));
        $ipAddress = $this->request->getIPAddress();

        if (! $this->resetService->allowResetRequest($email, $ipAddress)) {
            return $this->response
                ->setStatusCode(429)
                ->setBody(view('auth/forgot_password', [
                    'rateLimitError' => lang('Auth.passwordResetRateLimited'),
                ]));
        }

        $this->resetService->requestReset($email, $ipAddress);

        // Always return an identical message whether the email exists or not to prevent enumeration
        return redirect()->route('forgot-password')
            ->with('message', lang('Auth.passwordResetGenericSent'));
    }

    /**
     * Display the Reset Password form validated against a single-use query token.
     * Sets Referrer-Policy: no-referrer so the token never leaks via Referer headers.
     *
     * @return RedirectResponse|ResponseInterface
     */
    public function showResetForm()
    {
        $this->applySecurityHeaders();

        $rawToken = trim((string) ($this->request->getGet('token') ?? ''));
        $check    = $this->resetService->verifyResetToken($rawToken);

        if (! $check['valid']) {
            return $this->response
                ->setStatusCode(400)
                ->setBody(view('auth/reset_password', [
                    'token'      => '',
                    'tokenValid' => false,
                    'tokenError' => $check['reason'] ?? lang('Auth.resetTokenInvalid'),
                ]));
        }

        return $this->response->setBody(view('auth/reset_password', [
            'token'      => $rawToken,
            'tokenValid' => true,
            'tokenError' => null,
        ]));
    }

    /**
     * Verify token, enforce password strength and non-reuse rules, update hash,
     * terminate all older sessions, and send a confirmation notification email.
     *
     * @return RedirectResponse|ResponseInterface
     */
    public function resetPassword()
    {
        $this->applySecurityHeaders();

        $rawToken = trim((string) ($this->request->getPost('token') ?? ''));
        $check    = $this->resetService->verifyResetToken($rawToken);

        if (! $check['valid']) {
            return $this->response
                ->setStatusCode(400)
                ->setBody(view('auth/reset_password', [
                    'token'      => '',
                    'tokenValid' => false,
                    'tokenError' => $check['reason'] ?? lang('Auth.resetTokenInvalid'),
                ]));
        }

        $validationRules = new ValidationRules();
        $passwordRules   = $validationRules->getPasswordRules();
        $passwordRules['rules'][] = 'min_length[' . PasswordResetService::PASSWORD_MIN_LENGTH . ']';

        $rules = [
            'password'         => $passwordRules,
            'password_confirm' => $validationRules->getPasswordConfirmRules(),
        ];

        $postData = $this->request->getPost();
        if (! $this->validateData($postData, $rules, [], config('Auth')->DBGroup)) {
            return $this->response
                ->setStatusCode(422)
                ->setBody(view('auth/reset_password', [
                    'token'      => $rawToken,
                    'tokenValid' => true,
                    'tokenError' => null,
                    'formErrors' => $this->validator->getErrors(),
                ]));
        }

        $newPassword = (string) ($postData['password'] ?? '');
        $result      = $this->resetService->completeReset($rawToken, $newPassword, $this->request->getIPAddress());

        if (! $result['success']) {
            return $this->response
                ->setStatusCode(422)
                ->setBody(view('auth/reset_password', [
                    'token'      => $rawToken,
                    'tokenValid' => true,
                    'tokenError' => null,
                    'formError'  => $result['error'],
                ]));
        }

        // Rotate browser session ID after password reset and redirect to login
        if (session_status() === PHP_SESSION_ACTIVE) {
            session()->regenerate(true);
        }

        return redirect()->route('login')
            ->with('message', lang('Auth.passwordResetSuccess'));
    }

    /**
     * Prevent token leakage via Referer header and disallow browser/proxy caching of reset pages.
     */
    protected function applySecurityHeaders(): void
    {
        $this->response
            ->setHeader('Referrer-Policy', 'no-referrer')
            ->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->setHeader('Pragma', 'no-cache');
    }
}
