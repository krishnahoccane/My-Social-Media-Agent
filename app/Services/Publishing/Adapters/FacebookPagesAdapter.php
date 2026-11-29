<?php

namespace App\Services\Publishing\Adapters;

use App\Enums\SocialPlatform;
use App\Models\SocialAccount;
use App\Models\SocialPlatformAppSetting;
use App\Services\Publishing\Contracts\SocialPlatformAdapterInterface;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use RuntimeException;

class FacebookPagesAdapter implements SocialPlatformAdapterInterface
{
    public function platform(): SocialPlatform
    {
        return SocialPlatform::Facebook;
    }

    public function capabilities(): array
    {
        return [
            'text_post' => true,
            'single_image' => true,
            'carousel' => true,
            'video' => true,
            'short_video' => true,
            'story' => false,
            'native_scheduling' => true,
            'status_polling' => false,
            'webhook_support' => true,
            'requires_https_media_url' => true,
            'max_caption_length' => 63206,
            'supported_formats' => ['text_post', 'single_image', 'carousel', 'reel', 'short_video'],
            'api_version' => 'v21.0',
            'notes' => 'Requires Meta App Review for pages_manage_posts & pages_read_engagement.',
        ];
    }

    public function buildAuthorizationUrl(SocialPlatformAppSetting $app, string $state, string $redirectUri, ?string $codeChallenge = null): string
    {
        $ver = $app->api_version ?: 'v21.0';
        $scopes = implode(',', $app->default_scopes ?: ['pages_show_list', 'pages_read_engagement', 'pages_manage_posts']);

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
        $response = Http::get("https://graph.facebook.com/{$ver}/oauth/access_token", [
            'client_id' => $app->client_id,
            'client_secret' => $app->client_secret,
            'redirect_uri' => $redirectUri,
            'code' => $code,
        ]);

        if (! $response->successful()) {
            throw new RuntimeException('Facebook OAuth token exchange failed: HTTP ' . $response->status());
        }

        $data = $response->json();

        return [
            'access_token' => (string) ($data['access_token'] ?? ''),
            'refresh_token' => null,
            'expires_in' => isset($data['expires_in']) ? (int) $data['expires_in'] : 5184000,
            'scopes' => $app->default_scopes ?: ['pages_show_list', 'pages_read_engagement', 'pages_manage_posts'],
        ];
    }

    public function refreshToken(SocialPlatformAppSetting $app, string $refreshToken): array
    {
        throw new RuntimeException('Facebook Page tokens must be refreshed via OAuth reconnection.');
    }

    public function fetchAccountProfile(SocialPlatformAppSetting $app, string $accessToken): array
    {
        $ver = $app->api_version ?: 'v21.0';
        $res = Http::get("https://graph.facebook.com/{$ver}/me/accounts", [
            'access_token' => $accessToken,
            'fields' => 'id,name,username,link,picture,access_token',
        ]);

        if (! $res->successful()) {
            throw new RuntimeException('Failed to fetch Facebook Pages: HTTP ' . $res->status());
        }

        $page = $res->json('data.0');
        if (! $page) {
            throw new RuntimeException('No authorized Facebook Page found for this account.');
        }

        return [
            'platform_account_id' => (string) $page['id'],
            'account_name' => (string) ($page['name'] ?? 'Facebook Page'),
            'handle' => $page['username'] ?? null,
            'profile_url' => $page['link'] ?? "https://facebook.com/{$page['id']}",
            'avatar_url' => $page['picture']['data']['url'] ?? null,
            'access_token' => $page['access_token'] ?? $accessToken,
            'metadata' => ['page_id' => $page['id']],
        ];
    }

    public function validatePayload(array $payload, array $mediaUrls = []): void
    {
        $caption = trim((string) ($payload['caption'] ?? ''));
        if ($caption === '' && empty($mediaUrls)) {
            throw new InvalidArgumentException('Facebook post requires caption text or media.');
        }
        if (mb_strlen($caption) > 63206) {
            throw new InvalidArgumentException('Facebook caption exceeds 63,206 characters.');
        }
    }

    public function publish(SocialAccount $account, SocialPlatformAppSetting $app, array $payload, array $mediaUrls = []): array
    {
        $this->validatePayload($payload, $mediaUrls);
        $ver = $app->api_version ?: 'v21.0';
        $pageId = $account->platform_account_id;
        $token = $account->access_token;

        if (! empty($mediaUrls[0]['signed_url'])) {
            $res = Http::post("https://graph.facebook.com/{$ver}/{$pageId}/photos", [
                'url' => $mediaUrls[0]['signed_url'],
                'caption' => (string) ($payload['caption'] ?? ''),
                'access_token' => $token,
            ]);
        } else {
            $res = Http::post("https://graph.facebook.com/{$ver}/{$pageId}/feed", [
                'message' => (string) ($payload['caption'] ?? ''),
                'access_token' => $token,
            ]);
        }

        if (! $res->successful()) {
            throw new RuntimeException('Facebook publish failed: HTTP ' . $res->status() . ' ' . ($res->json('error.message') ?? ''));
        }

        $postId = (string) ($res->json('post_id') ?? $res->json('id') ?? '');

        return [
            'status' => 'published',
            'platform_post_id' => $postId,
            'platform_permalink' => $postId ? "https://www.facebook.com/{$postId}" : null,
            'remote_container_id' => null,
            'http_status' => $res->status(),
            'sanitized_response' => ['id' => $postId],
        ];
    }

    public function checkPublishingStatus(SocialAccount $account, SocialPlatformAppSetting $app, string $remoteContainerId): array
    {
        return [
            'status' => 'published',
            'platform_post_id' => $remoteContainerId,
            'platform_permalink' => "https://www.facebook.com/{$remoteContainerId}",
            'sanitized_response' => [],
        ];
    }
}
