<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\User;
use App\Services\Brand\BrandService;
use App\Services\Organization\OrganizationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BrandManagementAndIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_brand_crud_works_within_active_organization(): void
    {
        $user = User::factory()->create();
        $org = app(OrganizationService::class)->createOrganization($user, ['name' => 'Studio One']);

        $this->actingAs($user)
            ->post(route('brands.store'), [
                'name' => 'Acme Coffee',
                'industry' => 'Food & Beverage',
                'timezone' => 'UTC',
                'website' => 'https://acmecoffee.test',
                'business_overview' => 'Specialty coffee roaster',
                'target_audience' => 'Remote workers & coffee enthusiasts',
                'brand_personality' => 'Warm, craft-focused',
                'communication_tone' => 'Friendly and informative',
                'preferred_languages_input' => 'en, es',
                'restricted_topics_input' => 'politics',
                'is_active' => true,
            ])
            ->assertRedirect();

        $brand = Brand::where('organization_id', $org->id)->where('name', 'Acme Coffee')->firstOrFail();
        $this->assertEquals(['en', 'es'], $brand->preferred_languages);
        $this->assertEquals(['politics'], $brand->restricted_topics);

        $this->actingAs($user)
            ->put(route('brands.update', $brand), [
                'name' => 'Acme Roasters',
                'timezone' => 'America/Chicago',
                'is_active' => true,
            ])
            ->assertRedirect(route('brands.show', $brand));

        $this->assertDatabaseHas('brands', [
            'id' => $brand->id,
            'name' => 'Acme Roasters',
            'timezone' => 'America/Chicago',
        ]);

        $this->actingAs($user)
            ->delete(route('brands.destroy', $brand))
            ->assertRedirect(route('brands.index'));

        $this->assertSoftDeleted('brands', ['id' => $brand->id]);
    }

    public function test_brands_are_strictly_isolated_between_organizations(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $orgService = app(OrganizationService::class);
        $brandService = app(BrandService::class);

        $orgA = $orgService->createOrganization($userA, ['name' => 'Org A']);
        $orgB = $orgService->createOrganization($userB, ['name' => 'Org B']);

        $brandA = $brandService->createBrand($orgA, ['name' => 'Brand A'], $userA);
        $brandB = $brandService->createBrand($orgB, ['name' => 'Brand B'], $userB);

        $this->actingAs($userA)->get(route('brands.show', $brandB))->assertForbidden();
        $this->actingAs($userA)->put(route('brands.update', $brandB), ['name' => 'Hijack', 'timezone' => 'UTC'])->assertForbidden();
        $this->actingAs($userA)->post(route('brands.switch', $brandB))->assertForbidden();

        $this->actingAs($userA)
            ->get(route('brands.index'))
            ->assertOk()
            ->assertSee('Brand A')
            ->assertDontSee('Brand B');
    }
}
