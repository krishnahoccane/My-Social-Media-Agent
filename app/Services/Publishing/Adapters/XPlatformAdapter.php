<?php

namespace App\Services\Publishing\Adapters;

use App\Enums\SocialPlatform;
use App\Models\SocialAccount;
use App\Models\SocialPlatformAppSetting;
use App\Services\Publishing\Contracts\SocialPlatformAdapterInterface;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use RuntimeException;

class XPlatformAdapter implements SocialPlatformAdapterInterface
{
    public function platform(): SocialPlatform
    {
        return SocialPlatform::X;
    }

    public function capabilities(): array
    {
        return [
            'text_post' => true,
            'single_image' => false,
            'carousel' => false,
            'video' => false,
            'short_video' => false,
            'story' => false,
            'native_scheduling' => false,
            'status_polling' => false,
            'webhook_support' => false,
            'requires_https_media_url' => false,
            'max_caption_length' => 280,
            'supported_formats' => ['text_post'],
            'api_version' => 'v2',
            'notes' => 'Uses X API v2 OAuth 2.0 PKCE (/2/tweets). Media upload requires v1.1 OAuth 1.0a or v2 media endpoint access.',
        ];
    }

    public function buildAuthorizationUrl(SocialPlatformAppSetting $app, string $state, string $redirectUri, ?string $codeChallenge = null): string
    {
        $scopes = implode(' ', $app->default_scopes ?: ['tweet.read', 'tweet.write', 'users.read', 'offline.access']);

        return 'https://twitter.com/i/oauth2/authorize?' . http_build_query([
            'response_type' => 'code',
            'client_id' => $app->client_id,
            'redirect_uri' => $redirectUri,
            'scope' => $scopes,
            'state' => $state,
            'code_challenge' => $codeChallenge ?: $state,
            'code_challenge_method' => $codeChallenge ? 'S256' : 'plain',
        ]);
    }

    public function exchangeCode(SocialPlatformAppSetting $app, string $code, string $redirectUri, ?string $codeVerifier = null): array
    {
        $res = Http::withBasicAuth((string) $app->client_id, (string) $app->client_secret)
            ->asForm()
            ->post('https://api.twitter.com/2/oauth2/token', [
                'code' => $code,
                'grant_type' => 'authorization_code',
                'redirect_uri' => $redirectUri,
                'code_verifier' => $codeVerifier ?: '',
            ]);

        if (! $res->successful()) {
            throw new RuntimeException('X OAuth token exchange failed: HTTP ' . $res->status());
        }

        $data = $res->json();

        return [
            'access_token' => (string) ($data['access_token'] ?? ''),
            'refresh_token' => $data['refresh_token'] ?? null,
            'expires_in' => isset($data['expires_in']) ? (int) $data['expires_in'] : 7200,
            'scopes' => $app->default_scopes ?: ['tweet.read', 'tweet.write', 'users.read', 'offline.access'],
        ];
    }

    public function refreshToken(SocialPlatformAppSetting $app, string $refreshToken): array
    {
        $res = Http::withBasicAuth((string) $app->client_id, (string) $app->client_secret)
            ->asForm()
            ->post('https://api.twitter.com/2/oauth2/token', [
                'refresh_token' => $refreshToken,
                'grant_type' => 'refresh_token',
            ]);

        if (! $res->successful()) {
            throw new RuntimeException('X token refresh failed: HTTP ' . $res->status());
        }

        return [
            'access_token' => (string) $res->json('access_token'),
            'refresh_token' => $res->json('refresh_token') ?? $refreshToken,
            'expires_in' => (int) ($res->json('expires_in') ?? 7200),
        ];
    }

    public function fetchAccountProfile(SocialPlatformAppSetting $app, string $accessToken): array
    {
        $res = Http::withToken($accessToken)->get('https://api.twitter.com/2/users/me', [
            'user.fields' => 'id,name,username,profile_image_url',
        ]);

        if (! $res->successful()) {
            throw new RuntimeException('Failed to fetch X user profile: HTTP ' . $res->status());
        }

        $user = $res->json('data');

        return [
            'platform_account_id' => (string) ($user['id'] ?? ''),
            'account_name' => (string) ($user['name'] ?? 'X Account'),
            'handle' => $user['username'] ?? null,
            'profile_url' => ! empty($user['username']) ? "https://x.com/{$user['username']}" : null,
            'avatar_url' => $user['profile_image_url'] ?? null,
            'metadata' => ['username' => $user['username'] ?? null],
        ];
    }

    public function validatePayload(array $payload, array $mediaUrls = []): void
    {
        $text = trim((string) ($payload['caption'] ?? ''));
        if ($text === '') {
            throw new InvalidArgumentException('X post requires text.');
        }
        if (mb_strlen($text) > 280) {
            throw new InvalidArgumentException('X post exceeds 280 characters.');
        }
    }

    public function publish(SocialAccount $account, SocialPlatformAppSetting $app, array $payload, array $mediaUrls = []): array
    {
        $this->validatePayload($payload, $mediaUrls);

        $res = Http::withToken($account->access_token)
            ->post('https://api.twitter.com/2/tweets', [
                'text' => (string) $payload['caption'],
            ]);

        if (! $res->successful()) {
            throw new RuntimeException('X publish failed: HTTP ' . $res->status());
        }

        $tweetId = (string) ($res->json('data.id') ?? '');
        $handle = $account->handle ?: 'i';

        return [
            'status' => 'published',
            'platform_post_id' => $tweetId,
            'platform_permalink' => $tweetId ? "https://x.com/{$handle}/status/{$tweetId}" : null,
            'remote_container_id' => null,
            'http_status' => $res->status(),
            'sanitized_response' => ['id' => $tweetId],
        ];
    }

    public function checkPublishingStatus(SocialAccount $account, SocialPlatformAppSetting $app, string $remoteContainerId): array
    {
        return [
            'status' => 'published',
            'platform_post_id' => $remoteContainerId,
            'platform_permalink' => null,
            'sanitized_response' => [],
        ];
    }
}
