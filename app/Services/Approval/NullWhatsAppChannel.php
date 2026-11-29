<?php

namespace App\Services\Approval;

use App\Services\Approval\Contracts\WhatsAppChannelInterface;

class NullWhatsAppChannel implements WhatsAppChannelInterface
{
    public function isConfigured(): bool
    {
        return false;
    }

    public function send(string $recipient, string $message): void
    {
        // Intentionally no-op when no WhatsApp provider is configured.
    }
}
