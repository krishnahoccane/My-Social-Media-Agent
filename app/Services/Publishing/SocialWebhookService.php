<?php

namespace App\Services\Publishing;

use App\Enums\SocialPlatform;
use App\Models\SocialPlatformAppSetting;
use App\Models\SocialPlatformWebhookEvent;

class SocialWebhookService
{
    public function verifySignature(SocialPlatform $platform, string $rawBody, ?string $signatureHeader): bool
    {
        $setting = SocialPlatformAppSetting::where('platform', $platform->value)->first();
        $secret = $setting?->webhook_secret;
        if (! $secret || ! $signatureHeader) {
            return false;
        }

        $expected = 'sha256=' . hash_hmac('sha256', $rawBody, $secret);

        return hash_equals($expected, $signatureHeader)
            || hash_equals(hash_hmac('sha256', $rawBody, $secret), $signatureHeader);
    }

    /**
     * Record webhook event idempotently, preventing replay/duplicate processing.
     *
     * @param  array<string, mixed>  $payload
     */
    public function recordEvent(
        SocialPlatform $platform,
        string $eventId,
        ?string $eventType,
        ?string $platformAccountId,
        array $payload
    ): ?SocialPlatformWebhookEvent {
        $exists = SocialPlatformWebhookEvent::where('platform', $platform->value)
            ->where('event_id', $eventId)
            ->exists();

        if ($exists) {
            return null;
        }

        return SocialPlatformWebhookEvent::create([
            'platform' => $platform->value,
            'event_id' => $eventId,
            'event_type' => $eventType,
            'platform_account_id' => $platformAccountId,
            'payload_json' => $payload,
            'status' => 'received',
        ]);
    }
}
