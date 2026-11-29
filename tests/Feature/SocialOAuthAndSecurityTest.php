<?php

namespace Tests\Feature;

use App\Enums\ConnectionStatus;
use App\Enums\SocialPlatform;
use App\Models\SocialAccount;
use App\Models\SocialPlatformAppSetting;
use App\Models\SocialPlatformWebhookEvent;
use App\Models\User;
use App\Services\Brand\BrandService;
use App\Services\Context\TenantContext;
use App\Services\Organization\OrganizationService;
use App\Services\Publishing\SocialOAuthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SocialOAuthAndSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_oauth_flow_token_encryption_refresh_and_super_admin_settings(): void
    {
        $superAdmin = User::factory()->create(['is_super_admin' => true]);
        $regularUser = User::factory()->create(['is_super_admin' => false]);

        $orgService = app(OrganizationService::class);
        $org = $orgService->createOrganization($regularUser, ['name' => 'OAuth Org']);
        $orgService->addMember($org, $superAdmin, \App\Enums\OrganizationRole::Admin, $regularUser);
        $brand = app(BrandService::class)->createBrand($org, ['name' => 'OAuth Brand', 'timezone' => 'UTC'], $regularUser);
        app(TenantContext::class)->switchOrganization($regularUser, $org);
        app(TenantContext::class)->switchBrand($regularUser, $brand);

        // Non-super-admin blocked from platform app settings
        $this->actingAs($regularUser)->get(route('publishing.platform-settings'))->assertForbidden();

        // Super Admin saves encrypted platform credentials
        $this->actingAs($superAdmin)->post(route('publishing.platform-settings.save'), [
            'platform' => SocialPlatform::LinkedIn->value,
            'client_id' => 'li-client-id',
            'client_secret' => 'li-client-secret',
            'webhook_secret' => 'wh-secret-123',
            'api_version' => '202501',
            'max_retries' => 3,
            'max_media_size_mb' => 50,
            'is_enabled' => '1',
        ])->assertRedirect();

        $appSetting = SocialPlatformAppSetting::where('platform', SocialPlatform::LinkedIn->value)->firstOrFail();
        $this->assertTrue($appSetting->is_enabled);
        $this->assertEquals('li-client-secret', $appSetting->client_secret);

        // OAuth redirect stores state in session
        $redirectRes = $this->actingAs($regularUser)
            ->get(route('social-accounts.oauth.redirect', ['platform' => SocialPlatform::LinkedIn->value]));
        $redirectRes->assertRedirect();
        $session = session("social_oauth_" . SocialPlatform::LinkedIn->value);
        $this->assertNotEmpty($session['state']);

        // Invalid OAuth state is rejected
        $this->actingAs($regularUser)
            ->get(route('social-accounts.oauth.callback', [
                'platform' => SocialPlatform::LinkedIn->value,
                'state' => 'tampered-state',
                'code' => 'auth-code-123',
            ]))
            ->assertRedirect(route('social-accounts.index'))
            ->assertSessionHas('error');

        // Re-initiate and complete valid OAuth callback
        $this->actingAs($regularUser)->get(route('social-accounts.oauth.redirect', ['platform' => SocialPlatform::LinkedIn->value]));
        $validState = session("social_oauth_" . SocialPlatform::LinkedIn->value)['state'];

        Http::fake([
            'www.linkedin.com/oauth/v2/accessToken' => Http::sequence()
                ->push(['access_token' => 'li-access-1', 'refresh_token' => 'li-refresh-1', 'expires_in' => 3600], 200)
                ->push(['access_token' => 'li-access-2', 'refresh_token' => 'li-refresh-2', 'expires_in' => 7200], 200),
            'api.linkedin.com/v2/userinfo' => Http::response([
                'sub' => 'abc123',
                'name' => 'OAuth LinkedIn Page',
            ], 200),
        ]);

        $this->actingAs($regularUser)
            ->get(route('social-accounts.oauth.callback', [
                'platform' => SocialPlatform::LinkedIn->value,
                'state' => $validState,
                'code' => 'auth-code-123',
            ]))
            ->assertRedirect(route('social-accounts.index'));

        $account = SocialAccount::where('brand_id', $brand->id)->firstOrFail();
        $this->assertEquals(ConnectionStatus::Connected, $account->status);
        $this->assertEquals('li-access-1', $account->access_token);

        // Token refresh when near expiry
        $account->update(['token_expires_at' => now()->addMinutes(5)]);
        $refreshed = app(SocialOAuthService::class)->refreshIfNeeded($account);
        $this->assertEquals('li-access-2', $refreshed->access_token);
    }

    public function test_webhook_hmac_verification_and_replay_prevention(): void
    {
        SocialPlatformAppSetting::create([
            'platform' => SocialPlatform::Facebook->value,
            'display_name' => 'Facebook',
            'webhook_secret' => 'top-secret-hmac',
            'is_enabled' => true,
        ]);

        $payload = json_encode(['id' => 'evt_1001', 'event_type' => 'feed', 'account_id' => 'page_1']);
        $validSig = 'sha256=' . hash_hmac('sha256', $payload, 'top-secret-hmac');

        // Invalid signature rejected
        $this->postJson(route('webhooks.social', ['platform' => 'facebook']), json_decode($payload, true), [
            'X-Hub-Signature-256' => 'sha256=invalid',
        ])->assertForbidden();

        // Valid signature accepted once, then replay ignored
        $this->call('POST', route('webhooks.social', ['platform' => 'facebook']), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_HUB_SIGNATURE_256' => $validSig,
        ], $payload)->assertStatus(202);

        $this->call('POST', route('webhooks.social', ['platform' => 'facebook']), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_HUB_SIGNATURE_256' => $validSig,
        ], $payload)->assertOk()->assertJson(['status' => 'duplicate_ignored']);

        $this->assertEquals(1, SocialPlatformWebhookEvent::count());
    }
}
