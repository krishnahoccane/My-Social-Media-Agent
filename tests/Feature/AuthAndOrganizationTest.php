<?php

namespace Tests\Feature;

use App\Enums\OrganizationRole;
use App\Models\Organization;
use App\Models\User;
use App\Services\Organization\OrganizationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthAndOrganizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_first_registered_user_becomes_organization_owner(): void
    {
        $response = $this->post('/register', [
            'name' => 'Alice Founder',
            'email' => 'alice@example.com',
            'organization_name' => 'Alice Studio',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $response->assertRedirect(route('dashboard'));

        $user = User::where('email', 'alice@example.com')->firstOrFail();
        $organization = Organization::where('name', 'Alice Studio')->firstOrFail();

        $this->assertEquals($organization->id, $user->current_organization_id);
        $this->assertEquals($user->id, $organization->owner_id);
        $this->assertEquals(OrganizationRole::Owner, $user->roleInOrganization($organization));
    }

    public function test_user_can_login_and_logout(): void
    {
        $user = User::factory()->create([
            'email' => 'member@example.com',
            'password' => 'Secret123!',
        ]);

        $this->post('/login', [
            'email' => 'member@example.com',
            'password' => 'Secret123!',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);

        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_user_can_create_organization_and_cannot_access_other_organizations(): void
    {
        $ownerA = User::factory()->create();
        $ownerB = User::factory()->create();

        $orgService = app(OrganizationService::class);
        $orgA = $orgService->createOrganization($ownerA, ['name' => 'Org A', 'timezone' => 'UTC']);
        $orgB = $orgService->createOrganization($ownerB, ['name' => 'Org B', 'timezone' => 'America/New_York']);

        $this->actingAs($ownerA)
            ->post(route('organizations.switch', $orgB))
            ->assertForbidden();

        $this->actingAs($ownerA)
            ->put(route('organizations.update', $orgB), [
                'name' => 'Hacked Org',
                'timezone' => 'UTC',
            ])
            ->assertForbidden();

        $this->actingAs($ownerA)
            ->put(route('organizations.update', $orgA), [
                'name' => 'Org A Updated',
                'timezone' => 'Europe/London',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('organizations', [
            'id' => $orgA->id,
            'name' => 'Org A Updated',
            'timezone' => 'Europe/London',
        ]);
    }
}
