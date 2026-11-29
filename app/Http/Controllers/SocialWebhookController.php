<?php

namespace App\Http\Controllers;

use App\Enums\SocialPlatform;
use App\Services\Publishing\SocialWebhookService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SocialWebhookController extends Controller
{
    public function handle(Request $request, string $platform, SocialWebhookService $webhookService): JsonResponse
    {
        $platformEnum = SocialPlatform::tryFrom($platform);
        if (! $platformEnum) {
            return response()->json(['error' => 'Unsupported platform'], 404);
        }

        $rawBody = $request->getContent();
        $signature = $request->header('X-Hub-Signature-256') ?? $request->header('X-Signature');

        if (! $webhookService->verifySignature($platformEnum, $rawBody, $signature)) {
            return response()->json(['error' => 'Invalid webhook signature'], 403);
        }

        $payload = $request->all();
        $eventId = (string) ($payload['id'] ?? $payload['event_id'] ?? hash('sha256', $rawBody));

        $event = $webhookService->recordEvent(
            $platformEnum,
            $eventId,
            $payload['event_type'] ?? $payload['object'] ?? null,
            $payload['account_id'] ?? null,
            $payload
        );

        if (! $event) {
            return response()->json(['status' => 'duplicate_ignored'], 200);
        }

        return response()->json(['status' => 'accepted', 'event_id' => $event->id], 202);
    }
}
