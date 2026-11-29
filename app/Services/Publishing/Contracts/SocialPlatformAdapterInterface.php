<?php

namespace App\Services\Publishing\Contracts;

use App\Enums\SocialPlatform;
use App\Models\SocialAccount;
use App\Models\SocialPlatformAppSetting;

interface SocialPlatformAdapterInterface
{
    public function platform(): SocialPlatform;

    /**
     * Declare accurate platform capabilities based on official API documentation.
     *
     * @return array{
     *   text_post: bool,
     *   single_image: bool,
     *   carousel: bool,
     *   video: bool,
     *   short_video: bool,
     *   story: bool,
     *   native_scheduling: bool,
     *   status_polling: bool,
     *   webhook_support: bool,
     *   requires_https_media_url: bool,
     *   max_caption_length: int,
     *   supported_formats: list<string>,
     *   api_version: string,
     *   notes: string
     * }
     */
    public function capabilities(): array;

    public function buildAuthorizationUrl(SocialPlatformAppSetting $app, string $state, string $redirectUri, ?string $codeChallenge = null): string;

    /**
     * @return array{access_token: string, refresh_token: ?string, expires_in: ?int, scopes: list<string>}
     */
    public function exchangeCode(SocialPlatformAppSetting $app, string $code, string $redirectUri, ?string $codeVerifier = null): array;

    /**
     * @return array{access_token: string, refresh_token: ?string, expires_in: ?int}
     */
    public function refreshToken(SocialPlatformAppSetting $app, string $refreshToken): array;

    /**
     * @return array{platform_account_id: string, account_name: string, handle: ?string, profile_url: ?string, avatar_url: ?string, metadata: array<string, mixed>, access_token?: string}
     */
    public function fetchAccountProfile(SocialPlatformAppSetting $app, string $accessToken): array;

    /**
     * @param  array<string, mixed>  $payload
     * @param  list<array<string, mixed>>  $mediaUrls
     */
    public function validatePayload(array $payload, array $mediaUrls = []): void;

    /**
     * @param  array<string, mixed>  $payload
     * @param  list<array<string, mixed>>  $mediaUrls
     * @return array{
     *   status: string,
     *   platform_post_id: ?string,
     *   platform_permalink: ?string,
     *   remote_container_id: ?string,
     *   http_status: ?int,
     *   sanitized_response: array<string, mixed>
     * }
     */
    public function publish(SocialAccount $account, SocialPlatformAppSetting $app, array $payload, array $mediaUrls = []): array;

    /**
     * Poll asynchronous container/publish status where supported.
     *
     * @return array{status: string, platform_post_id: ?string, platform_permalink: ?string, sanitized_response: array<string, mixed>}
     */
    public function checkPublishingStatus(SocialAccount $account, SocialPlatformAppSetting $app, string $remoteContainerId): array;
}
