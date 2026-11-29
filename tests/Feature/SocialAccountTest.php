<?php

namespace Tests\Feature;

use App\Enums\ConnectionStatus;
use App\Enums\SocialPlatform;
use App\Models\SocialAccount;
use App\Models\User;
use App\Services\Brand\BrandService;
use App\Services\Organization\OrganizationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SocialAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_social_accounts_can_be_created_disconnected_and_deleted_per_brand(): void
    {
        $user = User::factory()->create();
        $org = app(OrganizationService::class)->createOrganization($user, ['name' => 'Social Org']);
        $brandService = app(BrandService::class);
        $brandA = $brandService->createBrand($org, ['name' => 'Brand A'], $user);
        $brandB = $brandService->createBrand($org, ['name' => 'Brand B'], $user);

        $this->actingAs($user)
            ->post(route('social-accounts.store'), [
                'platform' => SocialPlatform::Instagram->value,
                'account_name' => 'Brand A Official',
                'handle' => '@branda',
                'profile_url' => 'https://instagram.com/branda',
            ])
            ->assertRedirect();

        $account = SocialAccount::where('brand_id', $brandA->id)->firstOrFail();
        $this->assertEquals(ConnectionStatus::PendingSetup, $account->status);

        // Switch to Brand B: Brand A's social account must not appear
        $this->actingAs($user)->post(route('brands.switch', $brandB));

        $this->actingAs($user)
            ->get(route('social-accounts.index'))
            ->assertOk()
            ->assertDontSee('Brand A Official');

        // Cannot modify Brand A's account while Brand B is active
        $this->actingAs($user)
            ->post(route('social-accounts.disconnect', $account))
            ->assertNotFound();

        // Switch back to Brand A and disconnect + delete
        $this->actingAs($user)->post(route('brands.switch', $brandA));

        $this->actingAs($user)
            ->post(route('social-accounts.disconnect', $account))
            ->assertRedirect();

        $account->refresh();
        $this->assertEquals(ConnectionStatus::Disconnected, $account->status);

        $this->actingAs($user)
            ->delete(route('social-accounts.destroy', $account))
            ->assertRedirect();

        $this->assertSoftDeleted('social_accounts', ['id' => $account->id]);
    }
}
