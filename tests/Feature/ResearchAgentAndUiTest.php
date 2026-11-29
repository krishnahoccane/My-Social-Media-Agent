<?php

namespace Tests\Feature;

use App\Enums\OrganizationRole;
use App\Enums\ResearchReportType;
use App\Models\User;
use App\Services\AI\Tools\AIToolExecutor;
use App\Services\Brand\BrandService;
use App\Services\Organization\OrganizationService;
use App\Services\Research\ResearchReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ResearchAgentAndUiTest extends TestCase
{
    use RefreshDatabase;

    public function test_research_pages_load_and_enforce_cross_organization_isolation(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $orgService = app(OrganizationService::class);
        $brandService = app(BrandService::class);

        $orgA = $orgService->createOrganization($userA, ['name' => 'Org A']);
        $orgB = $orgService->createOrganization($userB, ['name' => 'Org B']);

        $brandA = $brandService->createBrand($orgA, ['name' => 'Brand A'], $userA);
        $brandB = $brandService->createBrand($orgB, ['name' => 'Brand B'], $userB);

        $reportB = app(ResearchReportService::class)->createReport(
            $brandB,
            ResearchReportType::Custom,
            'Org B Secret Report',
            ['executive_summary' => 'Confidential B'],
            $userB
        );

        $this->actingAs($userA);

        $this->get(route('research.index'))->assertOk()->assertSee('Research & Trends');
        $this->get(route('research.trends'))->assertOk();
        $this->get(route('research.competitors'))->assertOk();
        $this->get(route('research.industry'))->assertOk();
        $this->get(route('research.opportunities'))->assertOk();
        $this->get(route('research.reports'))->assertOk()->assertDontSee('Org B Secret Report');

        // User A cannot view User B's report via URL tampering
        $this->get(route('research.reports.show', $reportB))->assertForbidden();
    }

    public function test_controlled_research_tools_enforce_permissions_and_isolation(): void
    {
        $owner = User::factory()->create();
        $viewer = User::factory()->create();
        $orgService = app(OrganizationService::class);

        $org = $orgService->createOrganization($owner, ['name' => 'Tool Org']);
        $orgService->addMember($org, $viewer, OrganizationRole::Viewer, $owner);
        $brand = app(BrandService::class)->createBrand($org, ['name' => 'Tool Brand'], $owner);

        $executor = app(AIToolExecutor::class);

        // Viewer can read saved trends
        $saved = $executor->execute('get_saved_trends', [], $org, $brand, $viewer);
        $this->assertArrayHasKey('trends', $saved);

        // Viewer cannot run trend discovery or create research tasks
        $deniedTrend = $executor->execute('search_brand_trends', ['category' => 'industry'], $org, $brand, $viewer);
        $this->assertArrayHasKey('error', $deniedTrend);

        $deniedTask = $executor->execute('create_research_task', [
            'task_type' => 'trends',
            'title' => 'Unauthorized',
            'query' => 'test',
        ], $org, $brand, $viewer);
        $this->assertArrayHasKey('error', $deniedTask);

        // Owner can create a deferred research task
        $created = $executor->execute('create_research_task', [
            'task_type' => 'trends',
            'title' => 'Owner Trend Scan',
            'query' => 'SaaS marketing 2026',
        ], $org, $brand, $owner);
        $this->assertArrayHasKey('task_id', $created);

        $status = $executor->execute('get_research_task_status', ['task_id' => $created['task_id']], $org, $brand, $owner);
        $this->assertEquals('pending', $status['status']);
    }

    public function test_white_label_theme_service_sanitizes_and_renders_dark_only_theme_css(): void
    {
        $user = User::factory()->create();
        $org = app(\App\Services\Organization\OrganizationService::class)->createOrganization($user, [
            'name' => 'Theme Org',
            'settings' => [
                'branding' => [
                    'primary_color' => '#a855f7',
                    'accent_color' => 'invalid-css;color:red',
                ],
            ],
        ]);

        $css = app(\App\Services\Theme\WhiteLabelThemeService::class)->themeCss($org);
        $this->assertStringContainsString('--color-volt-500:#a855f7', $css);
        $this->assertStringContainsString('--color-flare-500:#ff3fd2', $css); // fell back safely

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('color-mix(in oklab', false);
    }
}
