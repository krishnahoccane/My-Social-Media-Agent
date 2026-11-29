<?php

namespace App\Services\Installation;

use Symfony\Component\Mailer\Mailer;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Throwable;

class SMTPConfigurationService
{
    /**
     * @param  array{
     *   host: string,
     *   port: int|string,
     *   encryption: ?string,
     *   username: ?string,
     *   password: ?string,
     *   from_address: string,
     *   from_name: string
     * }  $config
     * @return array{success: bool, message: string}
     */
    public function sendTestEmail(array $config, string $recipientEmail): array
    {
        try {
            $encryption = strtolower((string) ($config['encryption'] ?? 'tls'));
            $tls = $encryption === 'ssl' ? true : null;

            $transport = new EsmtpTransport(
                (string) $config['host'],
                (int) $config['port'],
                $tls
            );

            if (! empty($config['username'])) {
                $transport->setUsername((string) $config['username']);
            }
            if (! empty($config['password'])) {
                $transport->setPassword((string) $config['password']);
            }

            $mailer = new Mailer($transport);
            $email = (new Email())
                ->from(new Address((string) $config['from_address'], (string) ($config['from_name'] ?: config('app.name'))))
                ->to($recipientEmail)
                ->subject('AI Social Media Manager — SMTP Test Email')
                ->text('This is a test email confirming your SMTP configuration is working.');

            $mailer->send($email);

            return [
                'success' => true,
                'message' => "Test email sent successfully to {$recipientEmail}.",
            ];
        } catch (Throwable $e) {
            return [
                'success' => false,
                'message' => 'SMTP test failed: ' . $e->getMessage(),
            ];
        }
    }
}
