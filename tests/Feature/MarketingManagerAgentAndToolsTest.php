<?php

namespace Tests\Feature;

use App\Enums\AiMemoryCategory;
use App\Enums\AiTaskStatus;
use App\Enums\OrganizationRole;
use App\Jobs\ExecuteAiTaskJob;
use App\Livewire\AI\BrandMemoriesManager;
use App\Livewire\AI\MarketingChat;
use App\Models\AiConversation;
use App\Models\AiTask;
use App\Models\User;
use App\Services\AI\BrandContextService;
use App\Services\AI\BrandMemoryService;
use App\Services\AI\Tools\AIToolExecutor;
use App\Services\Brand\BrandService;
use App\Services\Organization\OrganizationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class MarketingManagerAgentAndToolsTest extends TestCase
{
    use RefreshDatabase;

    public function test_conversation_creation_message_persistence_and_tool_calling(): void
    {
        $user = User::factory()->create();
        $org = app(OrganizationService::class)->createOrganization($user, ['name' => 'Chat Org']);
        $brand = app(BrandService::class)->createBrand($org, [
            'name' => 'Luminex',
            'industry' => 'Tech',
            'communication_tone' => 'Crisp and authoritative',
        ], $user);

        config()->set('ai.providers.gemini.api_key', 'test-key');

        Http::fakeSequence('generativelanguage.googleapis.com/*')
            ->push([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'functionCall' => [
                                'name' => 'create_ai_task',
                                'args' => [
                                    'task_type' => 'campaign_plan',
                                    'title' => 'Q4 Launch Plan',
                                    'priority' => 'high',
                                ],
                            ],
                        ]],
                    ],
                ]],
                'usageMetadata' => ['promptTokenCount' => 120, 'candidatesTokenCount' => 30],
            ], 200)
            ->push([
                'candidates' => [[
                    'content' => [
                        'parts' => [['text' => 'I have created the draft task "Q4 Launch Plan" for Luminex.']],
                    ],
                ]],
                'usageMetadata' => ['promptTokenCount' => 180, 'candidatesTokenCount' => 45],
            ], 200);

        $this->actingAs($user);

        Livewire::test(MarketingChat::class)
            ->call('newConversation')
            ->set('prompt', 'Create a Q4 launch plan task for Luminex.')
            ->call('sendMessage')
            ->assertHasNoErrors()
            ->assertSee('I have created the draft task');

        $conversation = AiConversation::where('organization_id', $org->id)->firstOrFail();
        $this->assertEquals($brand->id, $conversation->brand_id);
        $this->assertCount(2, $conversation->messages);

        $this->assertDatabaseHas('ai_tool_executions', [
            'organization_id' => $org->id,
            'brand_id' => $brand->id,
            'tool_name' => 'create_ai_task',
            'status' => 'success',
        ]);

        $task = AiTask::where('brand_id', $brand->id)->where('title', 'Q4 Launch Plan')->firstOrFail();
        $this->assertEquals(AiTaskStatus::Completed, $task->status); // Sync queue in phpunit runs ExecuteAiTaskJob immediately
    }

    public function test_brand_context_and_memories_are_strictly_isolated(): void
    {
        $user = User::factory()->create();
        $org = app(OrganizationService::class)->createOrganization($user, ['name' => 'Iso Org']);
        $brandService = app(BrandService::class);
        $memoryService = app(BrandMemoryService::class);

        $brandA = $brandService->createBrand($org, ['name' => 'Brand Alpha', 'business_overview' => 'Alpha overview'], $user);
        $brandB = $brandService->createBrand($org, ['name' => 'Brand Beta', 'business_overview' => 'Beta secret overview'], $user);

        $brandService->upsertProduct($brandB, ['type' => 'product', 'name' => 'Beta Secret Product'], null, $user);
        $memoryService->store($brandA, ['category' => AiMemoryCategory::BusinessFacts, 'content' => 'Alpha fact only'], $user);
        $memoryService->store($brandB, ['category' => AiMemoryCategory::Restrictions, 'content' => 'Beta secret restriction'], $user);

        $contextA = app(BrandContextService::class)->buildContext($org, $brandA);

        $this->assertStringContainsString('Brand Alpha', $contextA['system_instruction']);
        $this->assertStringContainsString('Alpha fact only', $contextA['system_instruction']);
        $this->assertStringNotContainsString('Brand Beta', $contextA['system_instruction']);
        $this->assertStringNotContainsString('Beta Secret Product', $contextA['system_instruction']);
        $this->assertStringNotContainsString('Beta secret restriction', $contextA['system_instruction']);

        // Memory editing and deletion via Livewire
        $this->actingAs($user);
        $memoryA = $brandA->id ? \App\Models\AiMemory::where('brand_id', $brandA->id)->firstOrFail() : null;

        Livewire::test(BrandMemoriesManager::class)
            ->set('selectedBrandId', $brandA->id)
            ->call('openForm', $memoryA->id)
            ->set('content', 'Updated Alpha business fact')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('ai_memories', [
            'id' => $memoryA->id,
            'content' => 'Updated Alpha business fact',
        ]);

        Livewire::test(BrandMemoriesManager::class)
            ->set('selectedBrandId', $brandA->id)
            ->call('deleteMemory', $memoryA->id);

        $this->assertSoftDeleted('ai_memories', ['id' => $memoryA->id]);
    }

    public function test_tool_executor_blocks_unauthorized_and_unregistered_tools(): void
    {
        $owner = User::factory()->create();
        $viewer = User::factory()->create();
        $outsider = User::factory()->create();

        $orgService = app(OrganizationService::class);
        $org = $orgService->createOrganization($owner, ['name' => 'Tool Org']);
        $orgService->addMember($org, $viewer, OrganizationRole::Viewer, $owner);
        $brand = app(BrandService::class)->createBrand($org, ['name' => 'Tool Brand'], $owner);

        $executor = app(AIToolExecutor::class);

        // Unregistered arbitrary SQL tool must be denied
        $sqlAttempt = $executor->execute('execute_raw_sql', ['sql' => 'DROP TABLE users'], $org, $brand, $owner);
        $this->assertArrayHasKey('error', $sqlAttempt);
        $this->assertDatabaseHas('ai_tool_executions', [
            'tool_name' => 'execute_raw_sql',
            'status' => 'denied',
        ]);

        // Viewer cannot create AI tasks
        $viewerTask = $executor->execute('create_ai_task', ['task_type' => 'draft', 'title' => 'Unauthorized'], $org, $brand, $viewer);
        $this->assertArrayHasKey('error', $viewerTask);

        // Outsider cannot read brand profile
        $outsiderRead = $executor->execute('get_brand_profile', [], $org, $brand, $outsider);
        $this->assertArrayHasKey('error', $outsiderRead);
    }

    public function test_ai_task_job_transitions_status_to_completed(): void
    {
        $user = User::factory()->create();
        $org = app(OrganizationService::class)->createOrganization($user, ['name' => 'Job Org']);
        $brand = app(BrandService::class)->createBrand($org, ['name' => 'Job Brand'], $user);

        $task = AiTask::create([
            'organization_id' => $org->id,
            'brand_id' => $brand->id,
            'created_by_user_id' => $user->id,
            'task_type' => 'strategy_draft',
            'title' => 'Test Job Task',
            'status' => AiTaskStatus::Pending->value,
            'priority' => 'medium',
            'assigned_agent' => 'marketing_manager',
        ]);

        (new ExecuteAiTaskJob($task->id))->handle();

        $task->refresh();
        $this->assertEquals(AiTaskStatus::Completed, $task->status);
        $this->assertNotNull($task->started_at);
        $this->assertNotNull($task->completed_at);
        $this->assertIsArray($task->execution_result);
    }
}
