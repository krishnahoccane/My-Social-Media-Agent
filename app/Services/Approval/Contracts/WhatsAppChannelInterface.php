<?php

namespace App\Services\Approval\Contracts;

interface WhatsAppChannelInterface
{
    public function isConfigured(): bool;

    public function send(string $recipient, string $message): void;
}
