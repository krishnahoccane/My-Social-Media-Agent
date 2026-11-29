<?php

namespace App\Services\Publishing\Adapters;

use App\Enums\SocialPlatform;
use App\Models\SocialAccount;
use App\Models\SocialPlatformAppSetting;
use App\Services\Publishing\Contracts\SocialPlatformAdapterInterface;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use RuntimeException;

class InstagramBusinessAdapter implements SocialPlatformAdapterInterface
{
    public function platform(): SocialPlatform
    {
        return SocialPlatform::Instagram;
    }

    public function capabilities(): array
    {
        return [
            'text_post' => false,
            'single_image' => true,
            'carousel' => true,
            'video' => true,
            'short_video' => true,
            'story' => true,
            'native_scheduling' => false,
            'status_polling' => true,
            'webhook_support' => true,
            'requires_https_media_url' => true,
            'max_caption_length' => 2200,
            'supported_formats' => ['single_image', 'carousel', 'reel', 'short_video'],
            'api_version' => 'v21.0',
            'notes' => 'Instagram Graph API requires a Business/Creator account linked to a Facebook Page and a public HTTPS media URL. Text-only posts are not supported.',
        ];
    }

    public function buildAuthorizationUrl(SocialPlatformAppSetting $app, string $state, string $redirectUri, ?string $codeChallenge = null): string
    {
        $ver = $app->api_version ?: 'v21.0';
        $scopes = implode(',', $app->default_scopes ?: ['instagram_basic', 'instagram_content_publish', 'pages_show_list']);

        return "https://www.facebook.com/{$ver}/dialog/oauth?" . http_build_query([
            'client_id' => $app->client_id,
            'redirect_uri' => $redirectUri,
            'state' => $state,
            'scope' => $scopes,
            'response_type' => 'code',
        ]);
    }

    public function exchangeCode(SocialPlatformAppSetting $app, string $code, string $redirectUri, ?string $codeVerifier = null): array
    {
        $ver = $app->api_version ?: 'v21.0';
        $res = Http::get("https://graph.facebook.com/{$ver}/oauth/access_token", [
            'client_id' => $app->client_id,
            'client_secret' => $app->client_secret,
            'redirect_uri' => $redirectUri,
            'code' => $code,
        ]);

        if (! $res->successful()) {
            throw new RuntimeException('Instagram OAuth exchange failed: HTTP ' . $res->status());
        }

        return [
            'access_token' => (string) ($res->json('access_token') ?? ''),
            'refresh_token' => null,
            'expires_in' => (int) ($res->json('expires_in') ?? 5184000),
            'scopes' => $app->default_scopes ?: ['instagram_basic', 'instagram_content_publish', 'pages_show_list'],
        ];
    }

    public function refreshToken(SocialPlatformAppSetting $app, string $refreshToken): array
    {
        throw new RuntimeException('Instagram Graph API tokens require OAuth reconnection.');
    }

    public function fetchAccountProfile(SocialPlatformAppSetting $app, string $accessToken): array
    {
        $ver = $app->api_version ?: 'v21.0';
        $res = Http::get("https://graph.facebook.com/{$ver}/me/accounts", [
            'access_token' => $accessToken,
            'fields' => 'id,name,instagram_business_account{id,username,name,profile_picture_url}',
        ]);

        if (! $res->successful()) {
            throw new RuntimeException('Failed to fetch Instagram Business account: HTTP ' . $res->status());
        }

        $ig = $res->json('data.0.instagram_business_account');
        if (! $ig) {
            throw new RuntimeException('No Instagram Business account linked to an authorized Facebook Page.');
        }

        return [
            'platform_account_id' => (string) $ig['id'],
            'account_name' => (string) ($ig['name'] ?? $ig['username'] ?? 'Instagram Business'),
            'handle' => $ig['username'] ?? null,
            'profile_url' => ! empty($ig['username']) ? "https://instagram.com/{$ig['username']}" : null,
            'avatar_url' => $ig['profile_picture_url'] ?? null,
            'metadata' => ['ig_user_id' => $ig['id']],
        ];
    }

    public function validatePayload(array $payload, array $mediaUrls = []): void
    {
        if (empty($mediaUrls)) {
            throw new InvalidArgumentException('Instagram Graph API requires at least one image or video URL; text-only posts are unsupported.');
        }
        $caption = (string) ($payload['caption'] ?? '');
        if (mb_strlen($caption) > 2200) {
            throw new InvalidArgumentException('Instagram caption exceeds 2,200 characters.');
        }
    }

    public function publish(SocialAccount $account, SocialPlatformAppSetting $app, array $payload, array $mediaUrls = []): array
    {
        $this->validatePayload($payload, $mediaUrls);
        $ver = $app->api_version ?: 'v21.0';
        $igId = $account->platform_account_id;
        $token = $account->access_token;

        $containerRes = Http::post("https://graph.facebook.com/{$ver}/{$igId}/media", [
            'image_url' => $mediaUrls[0]['signed_url'] ?? $mediaUrls[0]['url'] ?? '',
            'caption' => (string) ($payload['caption'] ?? ''),
            'access_token' => $token,
        ]);

        if (! $containerRes->successful() || empty($containerRes->json('id'))) {
            throw new RuntimeException('Instagram container creation failed: HTTP ' . $containerRes->status());
        }

        $containerId = (string) $containerRes->json('id');

        $publishRes = Http::post("https://graph.facebook.com/{$ver}/{$igId}/media_publish", [
            'creation_id' => $containerId,
            'access_token' => $token,
        ]);

        if (! $publishRes->successful()) {
            return [
                'status' => 'awaiting_platform_processing',
                'platform_post_id' => null,
                'platform_permalink' => null,
                'remote_container_id' => $containerId,
                'http_status' => $publishRes->status(),
                'sanitized_response' => ['creation_id' => $containerId],
            ];
        }

        $postId = (string) $publishRes->json('id');

        return [
            'status' => 'published',
            'platform_post_id' => $postId,
            'platform_permalink' => "https://www.instagram.com/p/{$postId}/",
            'remote_container_id' => $containerId,
            'http_status' => $publishRes->status(),
            'sanitized_response' => ['id' => $postId, 'creation_id' => $containerId],
        ];
    }

    public function checkPublishingStatus(SocialAccount $account, SocialPlatformAppSetting $app, string $remoteContainerId): array
    {
        $ver = $app->api_version ?: 'v21.0';
        $res = Http::get("https://graph.facebook.com/{$ver}/{$remoteContainerId}", [
            'fields' => 'status_code',
            'access_token' => $account->access_token,
        ]);

        $code = $res->json('status_code');
        if ($code === 'FINISHED') {
            $pub = Http::post("https://graph.facebook.com/{$ver}/{$account->platform_account_id}/media_publish", [
                'creation_id' => $remoteContainerId,
                'access_token' => $account->access_token,
            ]);
            if ($pub->successful() && $pub->json('id')) {
                $id = (string) $pub->json('id');

                return [
                    'status' => 'published',
                    'platform_post_id' => $id,
                    'platform_permalink' => "https://www.instagram.com/p/{$id}/",
                    'sanitized_response' => ['id' => $id],
                ];
            }
        }

        return [
            'status' => $code === 'ERROR' ? 'failed' : 'awaiting_platform_processing',
            'platform_post_id' => null,
            'platform_permalink' => null,
            'sanitized_response' => ['status_code' => $code],
        ];
    }
}
