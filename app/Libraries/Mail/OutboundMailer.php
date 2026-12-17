<?php

namespace App\Libraries\Mail;

use CodeIgniter\Events\Events;
use Config\Services;

/**
 * Unified transactional email dispatcher supporting HTTPS Email APIs
 * (Brevo & Resend on port 443 for PaaS hosts blocking outbound SMTP ports)
 * as well as CodeIgniter's standard emailer()/SMTP transport.
 */
class OutboundMailer
{
    /** @var callable|null */
    protected $httpSender;

    public function __construct(?callable $httpSender = null)
    {
        $this->httpSender = $httpSender;
    }

    /**
     * Determine whether any valid delivery channel (HTTPS API, SMTP, or Sendmail) is configured.
     */
    public static function isConfigured(): bool
    {
        if (self::getBrevoApiKey() !== '' || self::getResendApiKey() !== '') {
            return true;
        }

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
     * Send an HTML email via Brevo HTTPS API, Resend HTTPS API, or CodeIgniter emailer().
     */
    public function send(string $toEmail, string $subject, string $htmlBody, ?string $fromEmail = null, ?string $fromName = null): bool
    {
        $fromEmail = trim((string) ($fromEmail ?: setting('Email.fromEmail') ?: 'noreply@kelana.up.railway.app'));
        $fromName  = trim((string) ($fromName ?: setting('Email.fromName') ?: 'KELANA'));

        $brevoKey = self::getBrevoApiKey();
        if ($brevoKey !== '') {
            return $this->sendViaBrevo($brevoKey, $fromEmail, $fromName, $toEmail, $subject, $htmlBody);
        }

        $resendKey = self::getResendApiKey();
        if ($resendKey !== '') {
            return $this->sendViaResend($resendKey, $fromEmail, $fromName, $toEmail, $subject, $htmlBody);
        }

        return $this->sendViaCiEmailer($fromEmail, $fromName, $toEmail, $subject, $htmlBody);
    }

    protected static function getBrevoApiKey(): string
    {
        return trim((string) (env('email.brevoApiKey') ?: getenv('BREVO_API_KEY') ?: env('BREVO_API_KEY') ?: ''));
    }

    protected static function getResendApiKey(): string
    {
        return trim((string) (env('email.resendApiKey') ?: getenv('RESEND_API_KEY') ?: env('RESEND_API_KEY') ?: ''));
    }

    protected function sendViaBrevo(string $apiKey, string $fromEmail, string $fromName, string $toEmail, string $subject, string $htmlBody): bool
    {
        try {
            $payload = [
                'sender'      => ['name' => $fromName, 'email' => $fromEmail],
                'to'          => [['email' => $toEmail]],
                'subject'     => $subject,
                'htmlContent' => $htmlBody,
            ];
            [$code, $body] = $this->postJson('https://api.brevo.com/v3/smtp/email', [
                'Accept'       => 'application/json',
                'Content-Type' => 'application/json',
                'api-key'      => $apiKey,
            ], $payload);

            if ($code >= 200 && $code < 300) {
                Events::trigger('email', ['to' => [$toEmail], 'subject' => $subject, 'body' => $htmlBody, 'transport' => 'brevo']);
                return true;
            }

            log_message('warning', 'Brevo email API failed ({code}): {body}', [
                'code' => $code,
                'body' => substr($body, 0, 200),
            ]);
            return false;
        } catch (\Throwable $e) {
            log_message('warning', 'Brevo email API exception: {msg}', ['msg' => $e->getMessage()]);
            return false;
        }
    }

    protected function sendViaResend(string $apiKey, string $fromEmail, string $fromName, string $toEmail, string $subject, string $htmlBody): bool
    {
        try {
            $payload = [
                'from'    => "{$fromName} <{$fromEmail}>",
                'to'      => [$toEmail],
                'subject' => $subject,
                'html'    => $htmlBody,
            ];
            [$code, $body] = $this->postJson('https://api.resend.com/emails', [
                'Accept'        => 'application/json',
                'Content-Type'  => 'application/json',
                'Authorization' => 'Bearer ' . $apiKey,
            ], $payload);

            if ($code >= 200 && $code < 300) {
                Events::trigger('email', ['to' => [$toEmail], 'subject' => $subject, 'body' => $htmlBody, 'transport' => 'resend']);
                return true;
            }

            log_message('warning', 'Resend email API failed ({code}): {body}', [
                'code' => $code,
                'body' => substr($body, 0, 200),
            ]);
            return false;
        } catch (\Throwable $e) {
            log_message('warning', 'Resend email API exception: {msg}', ['msg' => $e->getMessage()]);
            return false;
        }
    }

    protected function sendViaCiEmailer(string $fromEmail, string $fromName, string $toEmail, string $subject, string $htmlBody): bool
    {
        helper('email');

        $mailer = emailer(['mailType' => 'html'])->setFrom($fromEmail, $fromName);
        $mailer->setTo($toEmail);
        $mailer->setSubject($subject);
        $mailer->setMessage($htmlBody);

        $sent = $mailer->send(false);
        if (! $sent) {
            log_message('warning', 'SMTP/Emailer dispatch failed: {debug}', [
                'debug' => substr(strip_tags((string) $mailer->printDebugger(['headers'])), 0, 300),
            ]);
        }

        $mailer->clear();

        return $sent;
    }

    /**
     * Execute HTTPS POST JSON call (injectable for deterministic unit testing).
     *
     * @return array{0:int, 1:string}
     */
    protected function postJson(string $url, array $headers, array $payload): array
    {
        if ($this->httpSender !== null) {
            return ($this->httpSender)($url, $headers, $payload);
        }

        $client = Services::curlrequest([
            'timeout' => 12,
            'headers' => $headers,
        ]);

        $response = $client->post($url, [
            'json'        => $payload,
            'http_errors' => false,
        ]);

        return [(int) $response->getStatusCode(), (string) $response->getBody()];
    }
}
