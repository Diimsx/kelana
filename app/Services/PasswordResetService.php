<?php

namespace App\Services;

use App\Models\PasswordResetModel;
use CodeIgniter\I18n\Time;
use CodeIgniter\Shield\Authentication\Authenticators\Session;
use CodeIgniter\Shield\Authentication\Passwords;
use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Shield\Models\RememberModel;
use CodeIgniter\Shield\Models\UserIdentityModel;
use CodeIgniter\Shield\Models\UserModel;
use Config\Database;
use Config\Services;

class PasswordResetService
{
    public const TOKEN_BYTES            = 32;
    public const TOKEN_TTL_MINUTES      = 30;
    public const PASSWORD_MIN_LENGTH    = 10;
    public const MAX_REQUESTS_PER_HOUR  = 5;
    private const MIN_RESPONSE_TIME_US  = 250_000;

    protected PasswordResetModel $resetModel;

    public function __construct(?PasswordResetModel $resetModel = null)
    {
        $this->resetModel = $resetModel ?? new PasswordResetModel();
    }

    /**
     * Enforce strict 5 requests/hour per IP AND per normalized email.
     */
    public function allowResetRequest(string $email, string $ipAddress): bool
    {
        $throttler       = Services::throttler();
        $normalizedEmail = strtolower(trim($email));

        $ipKey    = 'pw_reset_ip_' . sha1($ipAddress);
        $emailKey = 'pw_reset_email_' . hash('sha256', $normalizedEmail);

        $ipAllowed    = $throttler->check($ipKey, self::MAX_REQUESTS_PER_HOUR, HOUR);
        $emailAllowed = $throttler->check($emailKey, self::MAX_REQUESTS_PER_HOUR, HOUR);

        return $ipAllowed && $emailAllowed;
    }

    /**
     * Process a password reset link request in constant-like time without leaking account existence.
     */
    public function requestReset(string $email, string $ipAddress): void
    {
        $startedAt       = hrtime(true);
        $normalizedEmail = strtolower(trim($email));

        // Always perform CSPRNG + SHA-256 work so non-existent emails have matching work profile
        $rawToken  = bin2hex(random_bytes(self::TOKEN_BYTES));
        $tokenHash = hash('sha256', $rawToken);
        $expiresAt = Time::now()->addMinutes(self::TOKEN_TTL_MINUTES)->toDateTimeString();

        $users = model(UserModel::class);
        $user  = $users->findByCredentials(['email' => $normalizedEmail]);

        if ($user instanceof User && $user->active) {
            // Immediately invalidate prior unconsumed tokens so only the latest link remains valid
            $this->resetModel->invalidateActiveTokens((int) $user->id, $normalizedEmail);
            $this->resetModel->createResetRecord(
                (int) $user->id,
                $normalizedEmail,
                $tokenHash,
                $expiresAt,
                $ipAddress,
            );

            $this->sendResetLinkEmail($user, $normalizedEmail, $rawToken);
        }

        // Pad remaining execution time outside tests to reduce timing side channels
        if (ENVIRONMENT !== 'testing') {
            $elapsedUs = (int) ((hrtime(true) - $startedAt) / 1000);
            if ($elapsedUs < self::MIN_RESPONSE_TIME_US) {
                usleep(self::MIN_RESPONSE_TIME_US - $elapsedUs);
            }
        }
    }

    /**
     * Verify a raw reset token using SHA-256 lookup and constant-time comparison.
     *
     * @return array{valid: bool, reason: ?string, record: ?array, user: ?User}
     */
    public function verifyResetToken(string $rawToken): array
    {
        $rawToken = trim($rawToken);

        // Expect exact 64 lowercase/uppercase hex chars representing 32 random bytes
        if ($rawToken === '' || preg_match('/^[0-9a-fA-F]{64}$/', $rawToken) !== 1) {
            return ['valid' => false, 'reason' => lang('Auth.resetTokenInvalid'), 'record' => null, 'user' => null];
        }

        $tokenHash = hash('sha256', strtolower($rawToken));
        $record    = $this->resetModel->findByTokenHash($tokenHash);

        if ($record === null || ! hash_equals((string) $record['token_hash'], $tokenHash)) {
            return ['valid' => false, 'reason' => lang('Auth.resetTokenInvalid'), 'record' => null, 'user' => null];
        }

        if (! empty($record['used_at'])) {
            return ['valid' => false, 'reason' => lang('Auth.resetTokenUsed'), 'record' => $record, 'user' => null];
        }

        if (Time::now()->isAfter($record['expires_at'])) {
            return ['valid' => false, 'reason' => lang('Auth.resetTokenExpired'), 'record' => $record, 'user' => null];
        }

        $user = model(UserModel::class)->findById((int) $record['user_id']);
        if ($user === null || ! $user->active) {
            return ['valid' => false, 'reason' => lang('Auth.resetTokenInvalid'), 'record' => null, 'user' => null];
        }

        return ['valid' => true, 'reason' => null, 'record' => $record, 'user' => $user];
    }

    /**
     * Validate and apply the new password, revoke all active sessions/tokens, and notify the user.
     *
     * @return array{success: bool, error: ?string}
     */
    public function completeReset(string $rawToken, string $newPassword, string $ipAddress): array
    {
        $check = $this->verifyResetToken($rawToken);
        if (! $check['valid'] || ! $check['user'] instanceof User || ! is_array($check['record'])) {
            return ['success' => false, 'error' => $check['reason'] ?? lang('Auth.resetTokenInvalid')];
        }

        $user   = $check['user'];
        $record = $check['record'];
        $email  = (string) $record['email'];

        if (mb_strlen($newPassword) < self::PASSWORD_MIN_LENGTH) {
            return [
                'success' => false,
                'error'   => lang('Auth.errorPasswordLength', [self::PASSWORD_MIN_LENGTH]),
            ];
        }

        /** @var Passwords $passwords */
        $passwords     = service('passwords');
        $identityModel = model(UserIdentityModel::class);
        $emailIdentity = $identityModel->getIdentityByType($user, Session::ID_TYPE_EMAIL_PASSWORD);

        // Reject reusing the previous password
        if ($emailIdentity !== null && ! empty($emailIdentity->secret2)) {
            if ($passwords->verify($newPassword, (string) $emailIdentity->secret2)) {
                return ['success' => false, 'error' => lang('Auth.resetPasswordSameAsOld')];
            }
        }

        $strength = $passwords->check($newPassword, $user);
        if (! $strength->isOK()) {
            return ['success' => false, 'error' => $strength->reason()];
        }

        $newHash = $passwords->hash($newPassword);
        $nowStr  = Time::now()->toDateTimeString();

        $db = Database::connect(config('Auth')->DBGroup);
        $db->transStart();

        // Single-use enforcement: mark consumed and invalidate any remaining reset tokens
        $this->resetModel->markConsumed((int) $record['id']);
        $this->resetModel->invalidateActiveTokens((int) $user->id, $email);

        if ($emailIdentity !== null) {
            $identityModel->update($emailIdentity->id, [
                'secret2'     => $newHash,
                'force_reset' => 0,
            ]);
        } else {
            $identityModel->insert([
                'user_id' => $user->id,
                'type'    => Session::ID_TYPE_EMAIL_PASSWORD,
                'secret'  => $email,
                'secret2' => $newHash,
            ]);
        }

        $db->table(config('Auth')->tables['users'])
            ->where('id', $user->id)
            ->update(['password_changed_at' => $nowStr]);

        $this->invalidateAllSessionsForUser($user);

        $db->transComplete();

        if (! $db->transStatus()) {
            log_message('error', 'Password reset transaction failed for user_id={id}', ['id' => $user->id]);

            return ['success' => false, 'error' => lang('Auth.resetUnexpectedError')];
        }

        // Send non-blocking notification email confirming password update (no secrets in body or log)
        $this->sendPasswordChangedEmail($user, $email, $ipAddress, $nowStr);

        log_message('info', 'Password reset completed for user_id={id}', ['id' => $user->id]);

        return ['success' => true, 'error' => null];
    }

    /**
     * Revoke remember-me tokens, access/HMAC tokens, magic links, and existing PHP session files.
     */
    public function invalidateAllSessionsForUser(User $user): void
    {
        model(RememberModel::class)->purgeRememberTokens($user);

        $identityModel = model(UserIdentityModel::class);
        $identityModel->revokeAllAccessTokens($user);
        $identityModel->revokeAllHmacTokens($user);
        $identityModel->deleteIdentitiesByType($user, Session::ID_TYPE_MAGIC_LINK);

        $this->purgeUserSessionFiles((int) $user->id);

        if (auth()->loggedIn() && (int) auth()->id() === (int) $user->id) {
            auth()->logout();
        }
    }

    /**
     * Remove serialized file-based sessions belonging to the user across devices.
     */
    protected function purgeUserSessionFiles(int $userId): void
    {
        $sessionConfig = config('Session');
        $savePath      = (string) ($sessionConfig->savePath ?? '');

        if ($savePath === '' || ! is_dir($savePath)) {
            return;
        }

        $prefix = (string) ($sessionConfig->cookieName ?? 'ci_session');
        $needle = 's:2:"id";i:' . $userId . ';';

        foreach (glob(rtrim($savePath, '/\\') . DIRECTORY_SEPARATOR . $prefix . '*') ?: [] as $file) {
            if (! is_file($file)) {
                continue;
            }
            $contents = @file_get_contents($file);
            if ($contents !== false && str_contains($contents, $needle)) {
                @unlink($file);
            }
        }
    }

    protected function sendResetLinkEmail(User $user, string $email, string $rawToken): void
    {
        try {
            helper('email');

            $resetUrl = site_url('/reset-password') . '?token=' . urlencode($rawToken);
            $mailer   = emailer(['mailType' => 'html'])
                ->setFrom(
                    setting('Email.fromEmail') ?: 'noreply@kelana.up.railway.app',
                    setting('Email.fromName') ?: 'KELANA',
                );

            $mailer->setTo($email);
            $mailer->setSubject(lang('Auth.passwordResetSubject'));
            $mailer->setMessage(view('auth/reset_password_email', [
                'user'           => $user,
                'email'          => $email,
                'resetUrl'       => $resetUrl,
                'expiresMinutes' => self::TOKEN_TTL_MINUTES,
            ], ['debug' => false]));

            $sent = $mailer->send(false);
            if (! $sent) {
                log_message('warning', 'Reset email dispatch failed for user_id={id}', ['id' => $user->id]);
            }

            $mailer->clear();
        } catch (\Throwable $e) {
            log_message('warning', 'Reset email exception for user_id={id}: {msg}', [
                'id'  => $user->id,
                'msg' => $e->getMessage(),
            ]);
        }
    }

    protected function sendPasswordChangedEmail(User $user, string $email, string $ipAddress, string $changedAt): void
    {
        try {
            helper('email');

            $mailer = emailer(['mailType' => 'html'])
                ->setFrom(
                    setting('Email.fromEmail') ?: 'noreply@kelana.up.railway.app',
                    setting('Email.fromName') ?: 'KELANA',
                );

            $mailer->setTo($email);
            $mailer->setSubject(lang('Auth.passwordChangedSubject'));
            $mailer->setMessage(view('auth/password_changed_email', [
                'user'      => $user,
                'email'     => $email,
                'ipAddress' => $ipAddress,
                'changedAt' => $changedAt,
                'loginUrl'  => site_url('/login'),
            ], ['debug' => false]));

            $sent = $mailer->send(false);
            if (! $sent) {
                log_message('warning', 'Password-changed notice failed for user_id={id}', ['id' => $user->id]);
            }

            $mailer->clear();
        } catch (\Throwable $e) {
            log_message('warning', 'Password-changed notice exception for user_id={id}: {msg}', [
                'id'  => $user->id,
                'msg' => $e->getMessage(),
            ]);
        }
    }
}
