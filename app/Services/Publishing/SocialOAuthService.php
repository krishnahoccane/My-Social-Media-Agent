<?php

namespace App\Services\Publishing;

use App\Enums\ConnectionStatus;
use App\Enums\SocialPlatform;
use App\Models\Brand;
use App\Models\SocialAccount;
use App\Models\SocialPlatformAppSetting;
use App\Models\User;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class SocialOAuthService
{
    public function __construct(
        protected SocialPlatformManager $platformManager
    ) {}

    public function getEnabledAppSetting(SocialPlatform $platform): SocialPlatformAppSetting
    {
        $setting = SocialPlatformAppSetting::where('platform', $platform->value)->first();
        if (! $setting || ! $setting->is_enabled || ! $setting->client_id || ! $setting->client_secret) {
            throw new RuntimeException("Platform '{$platform->label()}' OAuth app credentials are not configured or enabled by Super Admin.");
        }

        return $setting;
    }

    /**
     * @return array{url: string, state: string, code_verifier: string}
     */
    public function initiateAuthorization(Brand $brand, SocialPlatform $platform, string $redirectUri): array
    {
        $app = $this->getEnabledAppSetting($platform);
        $state = Str::random(48);
        $codeVerifier = Str::random(64);
        $codeChallenge = rtrim(strtr(base64_encode(hash('sha256', $codeVerifier, true)), '+/', '-_'), '=');

        $url = $this->platformManager->adapter($platform)->buildAuthorizationUrl(
            $app,
            $state,
            $app->redirect_uri ?: $redirectUri,
            $codeChallenge
        );

        return [
            'url' => $url,
            'state' => $state,
            'code_verifier' => $codeVerifier,
        ];
    }

    public function handleCallback(
        Brand $brand,
        SocialPlatform $platform,
        string $code,
        string $redirectUri,
        ?string $codeVerifier,
        User $actor
    ): SocialAccount {
        $app = $this->getEnabledAppSetting($platform);
        $adapter = $this->platformManager->adapter($platform);

        $tokenData = $adapter->exchangeCode($app, $code, $app->redirect_uri ?: $redirectUri, $codeVerifier);
        if (empty($tokenData['access_token'])) {
            throw new RuntimeException('Platform did not return a valid access token.');
        }

        $profile = $adapter->fetchAccountProfile($app, $tokenData['access_token']);
        $finalAccessToken = $profile['access_token'] ?? $tokenData['access_token'];

        return SocialAccount::updateOrCreate(
            [
                'brand_id' => $brand->id,
                'platform' => $platform->value,
                'platform_account_id' => $profile['platform_account_id'],
            ],
            [
                'organization_id' => $brand->organization_id,
                'account_name' => $profile['account_name'],
                'handle' => $profile['handle'] ?? null,
                'profile_url' => $profile['profile_url'] ?? null,
                'avatar_url' => $profile['avatar_url'] ?? null,
                'access_token' => $finalAccessToken,
                'refresh_token' => $tokenData['refresh_token'] ?? null,
                'token_expires_at' => ! empty($tokenData['expires_in']) ? now()->addSeconds((int) $tokenData['expires_in']) : null,
                'scopes' => $tokenData['scopes'] ?? [],
                'platform_metadata' => $profile['metadata'] ?? [],
                'status' => ConnectionStatus::Connected->value,
                'is_active' => true,
                'publishing_enabled' => true,
                'last_synced_at' => now(),
                'last_error' => null,
            ]
        );
    }

    public function refreshIfNeeded(SocialAccount $account): SocialAccount
    {
        if (! $account->token_expires_at || $account->token_expires_at->gt(now()->addMinutes(15))) {
            return $account;
        }

        if (! $account->refresh_token) {
            $account->update([
                'status' => $account->token_expires_at->isPast()
                    ? ConnectionStatus::Expired->value
                    : ConnectionStatus::ExpiringSoon->value,
            ]);

            return $account->refresh();
        }

        try {
            $app = $this->getEnabledAppSetting($account->platform);
            $refreshed = $this->platformManager->adapter($account->platform)->refreshToken($app, $account->refresh_token);

            $account->update([
                'access_token' => $refreshed['access_token'],
                'refresh_token' => $refreshed['refresh_token'] ?? $account->refresh_token,
                'token_expires_at' => ! empty($refreshed['expires_in']) ? now()->addSeconds((int) $refreshed['expires_in']) : null,
                'status' => ConnectionStatus::Connected->value,
                'last_synced_at' => now(),
                'last_error' => null,
            ]);
        } catch (Throwable $e) {
            $account->update([
                'status' => ConnectionStatus::ReconnectRequired->value,
                'last_error' => $e->getMessage(),
            ]);
        }

        return $account->refresh();
    }

    public function evaluateHealth(SocialAccount $account): ConnectionStatus
    {
        if ($account->status === ConnectionStatus::Disconnected) {
            return ConnectionStatus::Disconnected;
        }

        if ($account->token_expires_at && $account->token_expires_at->isPast()) {
            $account->update(['status' => ConnectionStatus::Expired->value]);

            return ConnectionStatus::Expired;
        }

        if ($account->token_expires_at && $account->token_expires_at->lt(now()->addDays(3))) {
            if ($account->status === ConnectionStatus::Connected) {
                $account->update(['status' => ConnectionStatus::ExpiringSoon->value]);
            }

            return $account->status;
        }

        return $account->status;
    }

    public function ensurePublishable(SocialAccount $account): void
    {
        if (! $account->is_active || ! $account->publishing_enabled) {
            throw new InvalidArgumentException("Social account '{$account->account_name}' is disabled for publishing.");
        }

        $account = $this->refreshIfNeeded($account);
        if (! $account->status->isPublishable()) {
            throw new RuntimeException("Social account '{$account->account_name}' requires reconnection ({$account->status->label()}).");
        }
    }
}
