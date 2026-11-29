<?php

namespace App\Services\Publishing\Adapters;

use App\Enums\SocialPlatform;
use App\Models\SocialAccount;
use App\Models\SocialPlatformAppSetting;
use App\Services\Publishing\Contracts\SocialPlatformAdapterInterface;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use RuntimeException;

class LinkedInAdapter implements SocialPlatformAdapterInterface
{
    public function platform(): SocialPlatform
    {
        return SocialPlatform::LinkedIn;
    }

    public function capabilities(): array
    {
        return [
            'text_post' => true,
            'single_image' => true,
            'carousel' => false,
            'video' => true,
            'short_video' => false,
            'story' => false,
            'native_scheduling' => false,
            'status_polling' => false,
            'webhook_support' => false,
            'requires_https_media_url' => false,
            'max_caption_length' => 3000,
            'supported_formats' => ['text_post', 'single_image'],
            'api_version' => '202501',
            'notes' => 'Uses LinkedIn /rest/posts with LinkedIn-Version header. Organization posting requires w_organization_social approval.',
        ];
    }

    public function buildAuthorizationUrl(SocialPlatformAppSetting $app, string $state, string $redirectUri, ?string $codeChallenge = null): string
    {
        $scopes = implode(' ', $app->default_scopes ?: ['openid', 'profile', 'w_member_social']);

        return 'https://www.linkedin.com/oauth/v2/authorization?' . http_build_query([
            'response_type' => 'code',
            'client_id' => $app->client_id,
            'redirect_uri' => $redirectUri,
            'state' => $state,
            'scope' => $scopes,
        ]);
    }

    public function exchangeCode(SocialPlatformAppSetting $app, string $code, string $redirectUri, ?string $codeVerifier = null): array
    {
        $res = Http::asForm()->post('https://www.linkedin.com/oauth/v2/accessToken', [
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => $redirectUri,
            'client_id' => $app->client_id,
            'client_secret' => $app->client_secret,
        ]);

        if (! $res->successful()) {
            throw new RuntimeException('LinkedIn OAuth exchange failed: HTTP ' . $res->status());
        }

        $data = $res->json();

        return [
            'access_token' => (string) ($data['access_token'] ?? ''),
            'refresh_token' => $data['refresh_token'] ?? null,
            'expires_in' => isset($data['expires_in']) ? (int) $data['expires_in'] : 5184000,
            'scopes' => $app->default_scopes ?: ['openid', 'profile', 'w_member_social'],
        ];
    }

    public function refreshToken(SocialPlatformAppSetting $app, string $refreshToken): array
    {
        $res = Http::asForm()->post('https://www.linkedin.com/oauth/v2/accessToken', [
            'grant_type' => 'refresh_token',
            'refresh_token' => $refreshToken,
            'client_id' => $app->client_id,
            'client_secret' => $app->client_secret,
        ]);

        if (! $res->successful()) {
            throw new RuntimeException('LinkedIn token refresh failed: HTTP ' . $res->status());
        }

        return [
            'access_token' => (string) $res->json('access_token'),
            'refresh_token' => $res->json('refresh_token') ?? $refreshToken,
            'expires_in' => (int) ($res->json('expires_in') ?? 5184000),
        ];
    }

    public function fetchAccountProfile(SocialPlatformAppSetting $app, string $accessToken): array
    {
        $res = Http::withToken($accessToken)->get('https://api.linkedin.com/v2/userinfo');
        if (! $res->successful()) {
            throw new RuntimeException('Failed to fetch LinkedIn user profile: HTTP ' . $res->status());
        }

        $sub = (string) $res->json('sub');

        return [
            'platform_account_id' => "urn:li:person:{$sub}",
            'account_name' => (string) ($res->json('name') ?? 'LinkedIn Member'),
            'handle' => null,
            'profile_url' => 'https://www.linkedin.com/in/',
            'avatar_url' => $res->json('picture'),
            'metadata' => ['sub' => $sub],
        ];
    }

    public function validatePayload(array $payload, array $mediaUrls = []): void
    {
        $caption = trim((string) ($payload['caption'] ?? ''));
        if ($caption === '') {
            throw new InvalidArgumentException('LinkedIn post requires commentary text.');
        }
        if (mb_strlen($caption) > 3000) {
            throw new InvalidArgumentException('LinkedIn commentary exceeds 3,000 characters.');
        }
    }

    public function publish(SocialAccount $account, SocialPlatformAppSetting $app, array $payload, array $mediaUrls = []): array
    {
        $this->validatePayload($payload, $mediaUrls);
        $version = $app->api_version ?: '202501';

        $res = Http::withToken($account->access_token)
            ->withHeaders([
                'LinkedIn-Version' => $version,
                'X-Restli-Protocol-Version' => '2.0.0',
            ])
            ->post('https://api.linkedin.com/rest/posts', [
                'author' => $account->platform_account_id,
                'commentary' => (string) $payload['caption'],
                'visibility' => 'PUBLIC',
                'distribution' => [
                    'feedDistribution' => 'MAIN_FEED',
                    'targetEntities' => [],
                    'thirdPartyDistributionChannels' => [],
                ],
                'lifecycleState' => 'PUBLISHED',
                'isReshareDisabledByAuthor' => false,
            ]);

        if (! $res->successful()) {
            throw new RuntimeException('LinkedIn publish failed: HTTP ' . $res->status());
        }

        $postUrn = $res->header('x-restli-id') ?: (string) ($res->json('id') ?? '');

        return [
            'status' => 'published',
            'platform_post_id' => $postUrn,
            'platform_permalink' => $postUrn ? "https://www.linkedin.com/feed/update/{$postUrn}/" : null,
            'remote_container_id' => null,
            'http_status' => $res->status(),
            'sanitized_response' => ['id' => $postUrn],
        ];
    }

    public function checkPublishingStatus(SocialAccount $account, SocialPlatformAppSetting $app, string $remoteContainerId): array
    {
        return [
            'status' => 'published',
            'platform_post_id' => $remoteContainerId,
            'platform_permalink' => "https://www.linkedin.com/feed/update/{$remoteContainerId}/",
            'sanitized_response' => [],
        ];
    }
}
