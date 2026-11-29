<?php

namespace App\Services\Publishing\Adapters;

use App\Enums\SocialPlatform;
use App\Models\SocialAccount;
use App\Models\SocialPlatformAppSetting;
use App\Services\Publishing\Contracts\SocialPlatformAdapterInterface;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use RuntimeException;

class TikTokAdapter implements SocialPlatformAdapterInterface
{
    public function platform(): SocialPlatform
    {
        return SocialPlatform::TikTok;
    }

    public function capabilities(): array
    {
        return [
            'text_post' => false,
            'single_image' => false,
            'carousel' => true,
            'video' => true,
            'short_video' => true,
            'story' => false,
            'native_scheduling' => false,
            'status_polling' => true,
            'webhook_support' => true,
            'requires_https_media_url' => true,
            'max_caption_length' => 2200,
            'supported_formats' => ['reel', 'short_video', 'carousel'],
            'api_version' => 'v2',
            'notes' => 'TikTok Content Posting API v2 requires TikTok App Review for public Direct Post (video.publish).',
        ];
    }

    public function buildAuthorizationUrl(SocialPlatformAppSetting $app, string $state, string $redirectUri, ?string $codeChallenge = null): string
    {
        $scopes = implode(',', $app->default_scopes ?: ['user.info.basic', 'video.publish']);

        return 'https://www.tiktok.com/v2/auth/authorize/?' . http_build_query([
            'client_key' => $app->client_id,
            'scope' => $scopes,
            'response_type' => 'code',
            'redirect_uri' => $redirectUri,
            'state' => $state,
        ]);
    }

    public function exchangeCode(SocialPlatformAppSetting $app, string $code, string $redirectUri, ?string $codeVerifier = null): array
    {
        $res = Http::asForm()->post('https://open.tiktokapis.com/v2/oauth/token/', [
            'client_key' => $app->client_id,
            'client_secret' => $app->client_secret,
            'code' => $code,
            'grant_type' => 'authorization_code',
            'redirect_uri' => $redirectUri,
        ]);

        if (! $res->successful()) {
            throw new RuntimeException('TikTok OAuth exchange failed: HTTP ' . $res->status());
        }

        $data = $res->json();

        return [
            'access_token' => (string) ($data['access_token'] ?? ''),
            'refresh_token' => $data['refresh_token'] ?? null,
            'expires_in' => isset($data['expires_in']) ? (int) $data['expires_in'] : 86400,
            'scopes' => $app->default_scopes ?: ['user.info.basic', 'video.publish'],
        ];
    }

    public function refreshToken(SocialPlatformAppSetting $app, string $refreshToken): array
    {
        $res = Http::asForm()->post('https://open.tiktokapis.com/v2/oauth/token/', [
            'client_key' => $app->client_id,
            'client_secret' => $app->client_secret,
            'grant_type' => 'refresh_token',
            'refresh_token' => $refreshToken,
        ]);

        if (! $res->successful()) {
            throw new RuntimeException('TikTok token refresh failed: HTTP ' . $res->status());
        }

        return [
            'access_token' => (string) $res->json('access_token'),
            'refresh_token' => $res->json('refresh_token') ?? $refreshToken,
            'expires_in' => (int) ($res->json('expires_in') ?? 86400),
        ];
    }

    public function fetchAccountProfile(SocialPlatformAppSetting $app, string $accessToken): array
    {
        $res = Http::withToken($accessToken)->get('https://open.tiktokapis.com/v2/user/info/', [
            'fields' => 'open_id,display_name,avatar_url,username',
        ]);

        if (! $res->successful()) {
            throw new RuntimeException('Failed to fetch TikTok profile: HTTP ' . $res->status());
        }

        $user = $res->json('data.user') ?? [];

        return [
            'platform_account_id' => (string) ($user['open_id'] ?? ''),
            'account_name' => (string) ($user['display_name'] ?? 'TikTok Creator'),
            'handle' => $user['username'] ?? null,
            'profile_url' => ! empty($user['username']) ? "https://www.tiktok.com/@{$user['username']}" : null,
            'avatar_url' => $user['avatar_url'] ?? null,
            'metadata' => ['open_id' => $user['open_id'] ?? null],
        ];
    }

    public function validatePayload(array $payload, array $mediaUrls = []): void
    {
        if (empty($mediaUrls)) {
            throw new InvalidArgumentException('TikTok requires video or photo carousel media.');
        }
    }

    public function publish(SocialAccount $account, SocialPlatformAppSetting $app, array $payload, array $mediaUrls = []): array
    {
        $this->validatePayload($payload, $mediaUrls);

        $res = Http::withToken($account->access_token)
            ->post('https://open.tiktokapis.com/v2/post/publish/video/init/', [
                'post_info' => [
                    'title' => mb_substr((string) ($payload['caption'] ?? ''), 0, 2200),
                    'privacy_level' => 'PUBLIC_TO_EVERYONE',
                ],
                'source_info' => [
                    'source' => 'PULL_FROM_URL',
                    'video_url' => $mediaUrls[0]['signed_url'] ?? '',
                ],
            ]);

        if (! $res->successful() || empty($res->json('data.publish_id'))) {
            throw new RuntimeException('TikTok publish init failed: HTTP ' . $res->status());
        }

        $publishId = (string) $res->json('data.publish_id');

        return [
            'status' => 'awaiting_platform_processing',
            'platform_post_id' => null,
            'platform_permalink' => null,
            'remote_container_id' => $publishId,
            'http_status' => $res->status(),
            'sanitized_response' => ['publish_id' => $publishId],
        ];
    }

    public function checkPublishingStatus(SocialAccount $account, SocialPlatformAppSetting $app, string $remoteContainerId): array
    {
        $res = Http::withToken($account->access_token)
            ->post('https://open.tiktokapis.com/v2/post/publish/status/fetch/', [
                'publish_id' => $remoteContainerId,
            ]);

        $status = $res->json('data.status');
        if ($status === 'PUBLISH_COMPLETE') {
            return [
                'status' => 'published',
                'platform_post_id' => $remoteContainerId,
                'platform_permalink' => null,
                'sanitized_response' => ['status' => $status],
            ];
        }

        return [
            'status' => $status === 'FAILED' ? 'failed' : 'awaiting_platform_processing',
            'platform_post_id' => null,
            'platform_permalink' => null,
            'sanitized_response' => ['status' => $status],
        ];
    }
}
