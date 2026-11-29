<?php

namespace Tests\Feature;

use App\Enums\OrganizationRole;
use App\Models\Brand;
use App\Models\GoogleDriveConnection;
use App\Models\SocialAccount;
use App\Models\User;
use App\Services\Brand\BrandService;
use App\Services\Organization\OrganizationService;
use App\Services\Social\SocialAccountService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthorizationPoliciesTest extends TestCase
{
    use RefreshDatabase;

    public function test_role_based_policies_enforce_permissions_across_organization_brands_drive_and_social(): void
    {
        $owner = User::factory()->create();
        $admin = User::factory()->create();
        $editor = User::factory()->create();
        $viewer = User::factory()->create();
        $outsider = User::factory()->create();

        $orgService = app(OrganizationService::class);
        $org = $orgService->createOrganization($owner, ['name' => 'Policy Org']);
        $orgService->addMember($org, $admin, OrganizationRole::Admin, $owner);
        $orgService->addMember($org, $editor, OrganizationRole::Editor, $owner);
        $orgService->addMember($org, $viewer, OrganizationRole::Viewer, $owner);

        $brand = app(BrandService::class)->createBrand($org, ['name' => 'Policy Brand'], $owner);
        $social = app(SocialAccountService::class)->upsertAccount($brand, [
            'platform' => 'linkedin',
            'account_name' => 'Policy LinkedIn',
        ], null, $owner);

        // OrganizationPolicy
        $this->assertTrue($owner->can('update', $org));
        $this->assertTrue($admin->can('update', $org));
        $this->assertFalse($editor->can('update', $org));
        $this->assertFalse($viewer->can('update', $org));
        $this->assertTrue($owner->can('delete', $org));
        $this->assertFalse($admin->can('delete', $org));

        // BrandPolicy
        $this->assertTrue($viewer->can('view', $brand));
        $this->assertFalse($outsider->can('view', $brand));
        $this->assertTrue($editor->can('create', [Brand::class, $org]));
        $this->assertFalse($viewer->can('create', [Brand::class, $org]));
        $this->assertFalse($editor->can('delete', $brand));
        $this->assertTrue($admin->can('delete', $brand));

        // GoogleDriveConnectionPolicy (owner only)
        $this->assertTrue($owner->can('manage', [GoogleDriveConnection::class, $org]));
        $this->assertFalse($admin->can('manage', [GoogleDriveConnection::class, $org]));
        $this->assertFalse($editor->can('manage', [GoogleDriveConnection::class, $org]));

        // SocialAccountPolicy
        $this->assertTrue($editor->can('create', [SocialAccount::class, $brand]));
        $this->assertTrue($editor->can('update', $social));
        $this->assertFalse($viewer->can('create', [SocialAccount::class, $brand]));
        $this->assertFalse($outsider->can('view', $social));
    }
}
