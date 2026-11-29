<?php

namespace App\Services\Social;

use App\Enums\ConnectionStatus;
use App\Enums\SocialPlatform;
use App\Models\Brand;
use App\Models\SocialAccount;
use App\Models\User;
use App\Services\Activity\ActivityLogger;
use Illuminate\Support\Facades\DB;

class SocialAccountService
{
    public function __construct(
        protected ActivityLogger $activityLogger
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function upsertAccount(
        Brand $brand,
        array $data,
        ?SocialAccount $account,
        User $actor
    ): SocialAccount {
        return DB::transaction(function () use ($brand, $data, $account, $actor): SocialAccount {
            $platform = $data['platform'] instanceof SocialPlatform
                ? $data['platform']
                : SocialPlatform::from($data['platform']);

            $payload = [
                'organization_id' => $brand->organization_id,
                'brand_id' => $brand->id,
                'platform' => $platform->value,
                'account_name' => $data['account_name'],
                'handle' => $data['handle'] ?? null,
                'platform_account_id' => $data['platform_account_id'] ?? null,
                'profile_url' => $data['profile_url'] ?? null,
                'avatar_url' => $data['avatar_url'] ?? null,
                'scopes' => $data['scopes'] ?? null,
                'platform_metadata' => $data['platform_metadata'] ?? [],
                'status' => $data['status'] ?? ConnectionStatus::PendingSetup->value,
                'is_active' => $data['is_active'] ?? true,
            ];

            if (! empty($data['access_token'])) {
                $payload['access_token'] = $data['access_token'];
            }
            if (! empty($data['refresh_token'])) {
                $payload['refresh_token'] = $data['refresh_token'];
            }
            if (! empty($data['token_expires_at'])) {
                $payload['token_expires_at'] = $data['token_expires_at'];
            }

            if ($account) {
                if ($account->brand_id !== $brand->id) {
                    throw new \InvalidArgumentException('Social account does not belong to this brand.');
                }
                $account->update($payload);
                $action = 'social_account.updated';
                $message = "Updated {$platform->label()} account \"{$account->account_name}\" for {$brand->name}.";
            } else {
                $account = SocialAccount::create($payload);
                $action = 'social_account.created';
                $message = "Added {$platform->label()} account \"{$account->account_name}\" for {$brand->name}.";
            }

            $this->activityLogger->log(
                $brand->organization_id,
                $action,
                $message,
                $actor,
                $brand,
                $account
            );

            return $account->refresh();
        });
    }

    public function disconnect(SocialAccount $account, User $actor): SocialAccount
    {
        $account->update([
            'access_token' => null,
            'refresh_token' => null,
            'token_expires_at' => null,
            'status' => ConnectionStatus::Disconnected->value,
            'is_active' => false,
        ]);

        $this->activityLogger->log(
            $account->organization_id,
            'social_account.disconnected',
            "Disconnected {$account->platform->label()} account \"{$account->account_name}\".",
            $actor,
            $account->brand_id,
            $account
        );

        return $account->refresh();
    }

    public function delete(SocialAccount $account, User $actor): void
    {
        $orgId = $account->organization_id;
        $brandId = $account->brand_id;
        $label = $account->platform->label();
        $name = $account->account_name;

        $account->delete();

        $this->activityLogger->log(
            $orgId,
            'social_account.deleted',
            "Removed {$label} account \"{$name}\".",
            $actor,
            $brandId
        );
    }
}
