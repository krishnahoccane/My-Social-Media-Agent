<?php

namespace App\Services\Publishing\Adapters;

use App\Enums\SocialPlatform;
use App\Models\SocialAccount;
use App\Models\SocialPlatformAppSetting;
use App\Services\Publishing\Contracts\SocialPlatformAdapterInterface;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use RuntimeException;

class YouTubeAdapter implements SocialPlatformAdapterInterface
{
    public function platform(): SocialPlatform
    {
        return SocialPlatform::YouTube;
    }

    public function capabilities(): array
    {
        return [
            'text_post' => false,
            'single_image' => false,
            'carousel' => false,
            'video' => true,
            'short_video' => true,
            'story' => false,
            'native_scheduling' => true,
            'status_polling' => true,
            'webhook_support' => false,
            'requires_https_media_url' => false,
            'max_caption_length' => 5000,
            'supported_formats' => ['reel', 'short_video'],
            'api_version' => 'v3',
            'notes' => 'YouTube Data API v3 supports video & Shorts uploads only. Requires Google OAuth verification for public uploads.',
        ];
    }

    public function buildAuthorizationUrl(SocialPlatformAppSetting $app, string $state, string $redirectUri, ?string $codeChallenge = null): string
    {
        $scopes = implode(' ', $app->default_scopes ?: [
            'https://www.googleapis.com/auth/youtube.upload',
            'https://www.googleapis.com/auth/youtube.readonly',
        ]);

        return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
            'client_id' => $app->client_id,
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => $scopes,
            'access_type' => 'offline',
            'prompt' => 'consent',
            'state' => $state,
        ]);
    }

    public function exchangeCode(SocialPlatformAppSetting $app, string $code, string $redirectUri, ?string $codeVerifier = null): array
    {
        $res = Http::asForm()->post('https://oauth2.googleapis.com/token', [
            'code' => $code,
            'client_id' => $app->client_id,
            'client_secret' => $app->client_secret,
            'redirect_uri' => $redirectUri,
            'grant_type' => 'authorization_code',
        ]);

        if (! $res->successful()) {
            throw new RuntimeException('YouTube OAuth exchange failed: HTTP ' . $res->status());
        }

        $data = $res->json();

        return [
            'access_token' => (string) ($data['access_token'] ?? ''),
            'refresh_token' => $data['refresh_token'] ?? null,
            'expires_in' => isset($data['expires_in']) ? (int) $data['expires_in'] : 3600,
            'scopes' => $app->default_scopes ?: ['youtube.upload', 'youtube.readonly'],
        ];
    }

    public function refreshToken(SocialPlatformAppSetting $app, string $refreshToken): array
    {
        $res = Http::asForm()->post('https://oauth2.googleapis.com/token', [
            'refresh_token' => $refreshToken,
            'client_id' => $app->client_id,
            'client_secret' => $app->client_secret,
            'grant_type' => 'refresh_token',
        ]);

        if (! $res->successful()) {
            throw new RuntimeException('YouTube token refresh failed: HTTP ' . $res->status());
        }

        return [
            'access_token' => (string) $res->json('access_token'),
            'refresh_token' => $refreshToken,
            'expires_in' => (int) ($res->json('expires_in') ?? 3600),
        ];
    }

    public function fetchAccountProfile(SocialPlatformAppSetting $app, string $accessToken): array
    {
        $res = Http::withToken($accessToken)->get('https://www.googleapis.com/youtube/v3/channels', [
            'part' => 'snippet',
            'mine' => 'true',
        ]);

        if (! $res->successful()) {
            throw new RuntimeException('Failed to fetch YouTube channel: HTTP ' . $res->status());
        }

        $channel = $res->json('items.0');
        if (! $channel) {
            throw new RuntimeException('No YouTube channel found for this Google account.');
        }

        return [
            'platform_account_id' => (string) $channel['id'],
            'account_name' => (string) ($channel['snippet']['title'] ?? 'YouTube Channel'),
            'handle' => $channel['snippet']['customUrl'] ?? null,
            'profile_url' => "https://www.youtube.com/channel/{$channel['id']}",
            'avatar_url' => $channel['snippet']['thumbnails']['default']['url'] ?? null,
            'metadata' => ['channel_id' => $channel['id']],
        ];
    }

    public function validatePayload(array $payload, array $mediaUrls = []): void
    {
        if (empty($mediaUrls)) {
            throw new InvalidArgumentException('YouTube requires a video asset; text and static image posts are unsupported.');
        }
        $mime = (string) ($mediaUrls[0]['mime_type'] ?? '');
        if ($mime !== '' && ! str_starts_with($mime, 'video/')) {
            throw new InvalidArgumentException('YouTube requires a video/* MIME type.');
        }
    }

    public function publish(SocialAccount $account, SocialPlatformAppSetting $app, array $payload, array $mediaUrls = []): array
    {
        $this->validatePayload($payload, $mediaUrls);
        throw new RuntimeException('YouTube resumable video upload requires a prepared video stream and verified YouTube Data API v3 quota.');
    }

    public function checkPublishingStatus(SocialAccount $account, SocialPlatformAppSetting $app, string $remoteContainerId): array
    {
        return [
            'status' => 'awaiting_platform_processing',
            'platform_post_id' => null,
            'platform_permalink' => null,
            'sanitized_response' => [],
        ];
    }
}
