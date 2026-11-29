<?php

namespace App\Services\AI\Tools;

use App\Enums\AiTaskPriority;
use App\Enums\AiTaskStatus;
use App\Enums\TrendCategory;
use App\Models\AiAgentSetting;
use App\Models\AiConversation;
use App\Models\AiMessage;
use App\Models\AiTask;
use App\Models\AiToolExecution;
use App\Models\Brand;
use App\Models\BrandCompetitor;
use App\Models\BrandTrend;
use App\Models\ContentStudioAsset;
use App\Models\ContentStudioProject;
use App\Models\Organization;
use App\Models\ResearchReport;
use App\Models\ResearchTask;
use App\Models\User;
use App\Services\AI\Agents\ResearchAgent;
use App\Services\AI\AITaskService;
use App\Services\Studio\CarouselStudioService;
use App\Services\Studio\ContentCopywritingService;
use App\Services\Studio\CreativeBriefService;
use App\Services\Studio\StoryboardStudioService;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Throwable;

class AIToolExecutor
{
    public function __construct(
        protected AIToolRegistry $registry,
        protected AITaskService $taskService,
        protected ResearchAgent $researchAgent,
        protected ContentCopywritingService $copyService,
        protected CreativeBriefService $briefService,
        protected CarouselStudioService $carouselService,
        protected StoryboardStudioService $storyboardService
    ) {}

    /**
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     */
    public function execute(
        string $toolName,
        array $arguments,
        Organization $organization,
        ?Brand $brand,
        User $user,
        ?AiConversation $conversation = null,
        ?AiMessage $message = null
    ): array {
        $startedAt = microtime(true);

        if (! $this->registry->exists($toolName)) {
            $result = ['error' => "Tool '{$toolName}' is not registered or permitted."];
            $this->recordExecution($organization, $brand, $conversation, $message, $user, $toolName, $arguments, $result, 'denied', $result['error'], $startedAt);

            return $result;
        }

        if (! $user->belongsToOrganization($organization)) {
            $result = ['error' => 'Unauthorized: user does not belong to this organization.'];
            $this->recordExecution($organization, $brand, $conversation, $message, $user, $toolName, $arguments, $result, 'denied', $result['error'], $startedAt);

            return $result;
        }

        if ($brand && $brand->organization_id !== $organization->id) {
            $result = ['error' => 'Unauthorized: brand does not belong to the active organization.'];
            $this->recordExecution($organization, $brand, $conversation, $message, $user, $toolName, $arguments, $result, 'denied', $result['error'], $startedAt);

            return $result;
        }

        try {
            $result = match ($toolName) {
                'get_brand_profile' => $this->getBrandProfile($brand, $user),
                'get_brand_products' => $this->getBrandProducts($brand, $user, $arguments),
                'get_brand_guidelines' => $this->getBrandGuidelines($brand, $user, $arguments),
                'get_brand_social_accounts' => $this->getBrandSocialAccounts($brand, $user),
                'get_brand_automation_settings' => $this->getBrandAutomationSettings($organization, $brand, $user),
                'create_ai_task' => $this->createAiTask($organization, $brand, $user, $conversation, $arguments),
                'list_ai_tasks' => $this->listAiTasks($organization, $brand, $arguments),
                'get_content_calendar_summary' => $this->getContentCalendarSummary($brand, $user),
                'search_brand_trends' => $this->searchBrandTrends($brand, $user, $arguments),
                'get_saved_trends' => $this->getSavedTrends($brand, $user, $arguments),
                'get_brand_competitors' => $this->getBrandCompetitors($brand, $user),
                'research_competitor' => $this->researchCompetitor($brand, $user, $arguments),
                'research_industry' => $this->researchIndustry($brand, $user, $arguments),
                'find_seasonal_opportunities' => $this->findSeasonalOpportunities($brand, $user, $arguments),
                'get_research_reports' => $this->getResearchReports($brand, $user, $arguments),
                'get_research_task_status' => $this->getResearchTaskStatus($brand, $user, $arguments),
                'create_research_task' => $this->createResearchTask($brand, $user, $conversation, $arguments),
                'get_content_project' => $this->getContentProject($brand, $user, $arguments),
                'generate_caption_variations' => $this->generateCaptionVariations($brand, $user, $arguments),
                'create_creative_brief' => $this->createCreativeBrief($brand, $user, $arguments),
                'generate_carousel_outline' => $this->generateCarouselOutline($brand, $user, $arguments),
                'generate_reel_script' => $this->generateReelScript($brand, $user, $arguments),
                'get_brand_assets' => $this->getBrandAssets($brand, $user),
            };

            $status = isset($result['error']) ? 'denied' : 'success';
            $this->recordExecution($organization, $brand, $conversation, $message, $user, $toolName, $arguments, $result, $status, $result['error'] ?? null, $startedAt);

            return $result;
        } catch (Throwable $e) {
            $result = ['error' => $e->getMessage()];
            $this->recordExecution($organization, $brand, $conversation, $message, $user, $toolName, $arguments, $result, 'failed', $e->getMessage(), $startedAt);

            return $result;
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function getBrandProfile(?Brand $brand, User $user): array
    {
        if (! $brand) {
            return ['error' => 'No brand is currently selected.'];
        }
        if (! $user->can('view', $brand)) {
            return ['error' => 'Unauthorized to view this brand.'];
        }

        return [
            'id' => $brand->id,
            'name' => $brand->name,
            'industry' => $brand->industry,
            'website' => $brand->website,
            'timezone' => $brand->timezone,
            'business_overview' => $brand->business_overview,
            'target_audience' => $brand->target_audience,
            'brand_personality' => $brand->brand_personality,
            'communication_tone' => $brand->communication_tone,
            'marketing_objectives' => $brand->marketing_objectives,
            'preferred_languages' => $brand->preferred_languages ?? [],
            'restricted_topics' => $brand->restricted_topics ?? [],
        ];
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     */
    protected function getBrandProducts(?Brand $brand, User $user, array $arguments): array
    {
        if (! $brand) {
            return ['error' => 'No brand is currently selected.'];
        }
        if (! $user->can('view', $brand)) {
            return ['error' => 'Unauthorized to view this brand.'];
        }

        $validated = Validator::make($arguments, [
            'type' => ['nullable', Rule::in(['product', 'service'])],
        ])->validate();

        $query = $brand->products()->where('is_active', true)->orderBy('sort_order');
        if (! empty($validated['type'])) {
            $query->where('type', $validated['type']);
        }

        return [
            'brand_id' => $brand->id,
            'items' => $query->get(['id', 'type', 'name', 'category', 'short_description', 'price', 'currency'])->toArray(),
        ];
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     */
    protected function getBrandGuidelines(?Brand $brand, User $user, array $arguments): array
    {
        if (! $brand) {
            return ['error' => 'No brand is currently selected.'];
        }
        if (! $user->can('view', $brand)) {
            return ['error' => 'Unauthorized to view this brand.'];
        }

        $validated = Validator::make($arguments, [
            'category' => ['nullable', 'string', 'max:48'],
        ])->validate();

        $query = $brand->guidelines()->where('is_active', true)->orderBy('priority');
        if (! empty($validated['category'])) {
            $query->where('category', $validated['category']);
        }

        return [
            'brand_id' => $brand->id,
            'guidelines' => $query->get(['id', 'category', 'title', 'content', 'do_rules', 'dont_rules'])->toArray(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getBrandSocialAccounts(?Brand $brand, User $user): array
    {
        if (! $brand) {
            return ['error' => 'No brand is currently selected.'];
        }
        if (! $user->can('view', $brand)) {
            return ['error' => 'Unauthorized to view this brand.'];
        }

        $accounts = $brand->socialAccounts()->get()->map(fn ($account) => [
            'id' => $account->id,
            'platform' => $account->platform->value,
            'account_name' => $account->account_name,
            'handle' => $account->handle,
            'status' => $account->status->value,
            'is_active' => $account->is_active,
        ])->toArray();

        return [
            'brand_id' => $brand->id,
            'accounts' => $accounts,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getBrandAutomationSettings(Organization $organization, ?Brand $brand, User $user): array
    {
        if ($brand && ! $user->can('view', $brand)) {
            return ['error' => 'Unauthorized to view this brand.'];
        }

        $setting = AiAgentSetting::query()
            ->where('organization_id', $organization->id)
            ->where('brand_id', $brand?->id)
            ->where('agent_key', 'marketing_manager')
            ->first();

        return [
            'brand_id' => $brand?->id,
            'require_confirmation_for_sensitive_actions' => $setting?->require_confirmation_for_sensitive_actions ?? true,
            'temperature' => (float) ($setting?->temperature ?? 0.70),
            'max_history_messages' => $setting?->max_history_messages ?? (int) config('ai.context.max_history_messages', 20),
            'auto_publishing_enabled' => false,
            'note' => 'Automatic publishing and scheduling will be enabled in a future phase.',
        ];
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     */
    protected function createAiTask(
        Organization $organization,
        ?Brand $brand,
        User $user,
        ?AiConversation $conversation,
        array $arguments
    ): array {
        if ($brand && ! $user->can('update', $brand)) {
            return ['error' => 'Unauthorized: you do not have permission to create tasks for this brand.'];
        }

        if (! $brand && ! ($user->roleInOrganization($organization)?->canManageBrands() ?? false)) {
            return ['error' => 'Unauthorized: you do not have permission to create AI tasks.'];
        }

        $validated = Validator::make($arguments, [
            'task_type' => ['required', 'string', 'max:64'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'priority' => ['nullable', Rule::in(array_column(AiTaskPriority::cases(), 'value'))],
        ])->validate();

        $task = $this->taskService->createTask(
            $organization,
            $brand,
            $user,
            $validated,
            $conversation,
            dispatchJob: true
        );

        return [
            'task_id' => $task->id,
            'title' => $task->title,
            'status' => $task->status->value,
            'priority' => $task->priority->value,
        ];
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     */
    protected function listAiTasks(Organization $organization, ?Brand $brand, array $arguments): array
    {
        $validated = Validator::make($arguments, [
            'status' => ['nullable', Rule::in(array_column(AiTaskStatus::cases(), 'value'))],
        ])->validate();

        $query = AiTask::forOrganization($organization)
            ->when($brand, fn ($q) => $q->forBrand($brand))
            ->latest('id')
            ->limit(15);

        if (! empty($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        return [
            'tasks' => $query->get(['id', 'task_type', 'title', 'status', 'priority', 'created_at'])->toArray(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getContentCalendarSummary(?Brand $brand, User $user): array
    {
        if (! $brand) {
            return ['error' => 'No brand is currently selected.'];
        }
        if (! $user->can('view', $brand)) {
            return ['error' => 'Unauthorized to view this brand.'];
        }

        return [
            'brand_id' => $brand->id,
            'brand_name' => $brand->name,
            'connected_social_accounts' => $brand->socialAccounts()->count(),
            'pending_tasks' => AiTask::forBrand($brand)->where('status', AiTaskStatus::Pending->value)->count(),
            'calendar_status' => 'Content calendar scheduling is planned for a later phase; draft tasks can be created now.',
        ];
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     */
    protected function searchBrandTrends(?Brand $brand, User $user, array $arguments): array
    {
        if (! $brand) {
            return ['error' => 'No brand is currently selected.'];
        }
        if (! $user->can('update', $brand)) {
            return ['error' => 'Unauthorized: you do not have permission to run trend discovery for this brand.'];
        }

        $validated = Validator::make($arguments, [
            'category' => ['nullable', Rule::in(array_column(TrendCategory::cases(), 'value'))],
            'topic' => ['nullable', 'string', 'max:255'],
        ])->validate();

        $category = TrendCategory::tryFrom((string) ($validated['category'] ?? 'industry')) ?? TrendCategory::Industry;

        return $this->researchAgent->discoverTrends($brand, $category, $validated['topic'] ?? null, $user);
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     */
    protected function getSavedTrends(?Brand $brand, User $user, array $arguments): array
    {
        if (! $brand) {
            return ['error' => 'No brand is currently selected.'];
        }
        if (! $user->can('view', $brand)) {
            return ['error' => 'Unauthorized to view this brand.'];
        }

        $savedOnly = (bool) ($arguments['saved_only'] ?? false);

        $trends = BrandTrend::forBrand($brand)
            ->where('is_archived', false)
            ->when($savedOnly, fn ($q) => $q->where('is_saved', true))
            ->orderByDesc('opportunity_score')
            ->limit(15)
            ->get(['id', 'title', 'category', 'status', 'relevance_score', 'confidence_score', 'last_verified_at'])
            ->toArray();

        return ['brand_id' => $brand->id, 'trends' => $trends];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getBrandCompetitors(?Brand $brand, User $user): array
    {
        if (! $brand) {
            return ['error' => 'No brand is currently selected.'];
        }
        if (! $user->can('view', $brand)) {
            return ['error' => 'Unauthorized to view this brand.'];
        }

        $competitors = BrandCompetitor::forBrand($brand)
            ->get(['id', 'name', 'website', 'category', 'monitoring_status', 'last_researched_at'])
            ->toArray();

        return ['brand_id' => $brand->id, 'competitors' => $competitors];
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     */
    protected function researchCompetitor(?Brand $brand, User $user, array $arguments): array
    {
        if (! $brand) {
            return ['error' => 'No brand is currently selected.'];
        }
        if (! $user->can('update', $brand)) {
            return ['error' => 'Unauthorized: you do not have permission to run competitor research.'];
        }

        $validated = Validator::make($arguments, [
            'competitor_id' => ['required', 'integer'],
        ])->validate();

        $competitor = BrandCompetitor::forBrand($brand)->find($validated['competitor_id']);
        if (! $competitor) {
            return ['error' => 'Competitor not found for the active brand.'];
        }

        return $this->researchAgent->researchCompetitor($brand, $competitor, $user);
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     */
    protected function researchIndustry(?Brand $brand, User $user, array $arguments): array
    {
        if (! $brand) {
            return ['error' => 'No brand is currently selected.'];
        }
        if (! $user->can('update', $brand)) {
            return ['error' => 'Unauthorized: you do not have permission to run industry research.'];
        }

        $validated = Validator::make($arguments, [
            'question' => ['required', 'string', 'max:2000'],
        ])->validate();

        return $this->researchAgent->researchIndustry($brand, $validated['question'], $user);
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     */
    protected function findSeasonalOpportunities(?Brand $brand, User $user, array $arguments): array
    {
        if (! $brand) {
            return ['error' => 'No brand is currently selected.'];
        }
        if (! $user->can('update', $brand)) {
            return ['error' => 'Unauthorized: you do not have permission to discover seasonal opportunities.'];
        }

        $region = (string) ($arguments['region'] ?? 'Global');

        return $this->researchAgent->findSeasonalOpportunities($brand, $region, $user);
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     */
    protected function getResearchReports(?Brand $brand, User $user, array $arguments): array
    {
        if (! $brand) {
            return ['error' => 'No brand is currently selected.'];
        }
        if (! $user->can('view', $brand)) {
            return ['error' => 'Unauthorized to view this brand.'];
        }

        $reports = ResearchReport::forBrand($brand)
            ->where('status', '!=', 'archived')
            ->when(! empty($arguments['report_type']), fn ($q) => $q->where('report_type', $arguments['report_type']))
            ->latest('id')
            ->limit(15)
            ->get(['id', 'title', 'report_type', 'current_version', 'drive_sync_status', 'created_at'])
            ->toArray();

        return ['brand_id' => $brand->id, 'reports' => $reports];
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     */
    protected function getResearchTaskStatus(?Brand $brand, User $user, array $arguments): array
    {
        if (! $brand) {
            return ['error' => 'No brand is currently selected.'];
        }
        if (! $user->can('view', $brand)) {
            return ['error' => 'Unauthorized to view this brand.'];
        }

        $task = ResearchTask::forBrand($brand)->find((int) ($arguments['task_id'] ?? 0));
        if (! $task) {
            return ['error' => 'Research task not found for this brand.'];
        }

        return [
            'task_id' => $task->id,
            'title' => $task->title,
            'status' => $task->status->value,
            'source_count' => $task->source_count,
            'result_summary' => $task->result_summary,
            'completed_at' => $task->completed_at?->toIso8601String(),
        ];
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     */
    protected function createResearchTask(?Brand $brand, User $user, ?AiConversation $conversation, array $arguments): array
    {
        if (! $brand) {
            return ['error' => 'No brand is currently selected.'];
        }
        if (! $user->can('update', $brand)) {
            return ['error' => 'Unauthorized: you do not have permission to create research tasks.'];
        }

        $validated = Validator::make($arguments, [
            'task_type' => ['required', 'string', 'max:48'],
            'title' => ['required', 'string', 'max:255'],
            'query' => ['required', 'string', 'max:2000'],
        ])->validate();

        $task = $this->researchAgent->createDeferredResearchTask(
            $brand,
            $validated['task_type'],
            $validated['title'],
            $validated['query'],
            $user,
            $conversation
        );

        return [
            'task_id' => $task->id,
            'title' => $task->title,
            'status' => $task->status->value,
        ];
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     */
    protected function getContentProject(?Brand $brand, User $user, array $arguments): array
    {
        if (! $brand) {
            return ['error' => 'No brand is currently selected.'];
        }
        $project = ContentStudioProject::forBrand($brand)->find((int) ($arguments['project_id'] ?? 0));
        if (! $project || ! $user->can('view', $project)) {
            return ['error' => 'Content Studio project not found or unauthorized.'];
        }

        return [
            'project_id' => $project->id,
            'title' => $project->title,
            'platform' => $project->platform->value,
            'content_format' => $project->content_format->value,
            'status' => $project->status->value,
            'variations_count' => $project->variations()->count(),
            'assets_count' => $project->assets()->count(),
        ];
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     */
    protected function generateCaptionVariations(?Brand $brand, User $user, array $arguments): array
    {
        if (! $brand) {
            return ['error' => 'No brand is currently selected.'];
        }
        $project = ContentStudioProject::forBrand($brand)->find((int) ($arguments['project_id'] ?? 0));
        if (! $project || ! $user->can('update', $project)) {
            return ['error' => 'Content Studio project not found or unauthorized.'];
        }

        $variations = $this->copyService->generateVariations(
            $project,
            (string) ($arguments['variation_type'] ?? 'medium_caption'),
            (int) ($arguments['count'] ?? 3),
            'en',
            null,
            $user
        );

        return ['project_id' => $project->id, 'generated_count' => count($variations)];
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     */
    protected function createCreativeBrief(?Brand $brand, User $user, array $arguments): array
    {
        if (! $brand) {
            return ['error' => 'No brand is currently selected.'];
        }
        $project = ContentStudioProject::forBrand($brand)->find((int) ($arguments['project_id'] ?? 0));
        if (! $project || ! $user->can('update', $project)) {
            return ['error' => 'Content Studio project not found or unauthorized.'];
        }

        $brief = $this->briefService->generateBrief($project, $user);

        return ['brief_id' => $brief->id, 'revision_number' => $brief->revision_number];
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     */
    protected function generateCarouselOutline(?Brand $brand, User $user, array $arguments): array
    {
        if (! $brand) {
            return ['error' => 'No brand is currently selected.'];
        }
        $project = ContentStudioProject::forBrand($brand)->find((int) ($arguments['project_id'] ?? 0));
        if (! $project || ! $user->can('update', $project)) {
            return ['error' => 'Content Studio project not found or unauthorized.'];
        }

        $carousel = $this->carouselService->generateOutlineWithAi($project, (int) ($arguments['slide_count'] ?? 5), $user);

        return ['carousel_id' => $carousel->id, 'slides_count' => $carousel->slides->count()];
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     */
    protected function generateReelScript(?Brand $brand, User $user, array $arguments): array
    {
        if (! $brand) {
            return ['error' => 'No brand is currently selected.'];
        }
        $project = ContentStudioProject::forBrand($brand)->find((int) ($arguments['project_id'] ?? 0));
        if (! $project || ! $user->can('update', $project)) {
            return ['error' => 'Content Studio project not found or unauthorized.'];
        }

        $storyboard = $this->storyboardService->generateWithAi($project, (int) ($arguments['scene_count'] ?? 5), $user);

        return ['storyboard_id' => $storyboard->id, 'scenes_count' => $storyboard->scenes->count()];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getBrandAssets(?Brand $brand, User $user): array
    {
        if (! $brand) {
            return ['error' => 'No brand is currently selected.'];
        }
        if (! $user->can('view', $brand)) {
            return ['error' => 'Unauthorized to view this brand.'];
        }

        $assets = ContentStudioAsset::forBrand($brand)
            ->where('is_archived', false)
            ->latest('id')
            ->limit(20)
            ->get(['id', 'title', 'asset_type', 'aspect_ratio', 'drive_sync_status', 'drive_file_id'])
            ->toArray();

        return ['brand_id' => $brand->id, 'assets' => $assets];
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @param  array<string, mixed>  $result
     */
    protected function recordExecution(
        Organization $organization,
        ?Brand $brand,
        ?AiConversation $conversation,
        ?AiMessage $message,
        User $user,
        string $toolName,
        array $arguments,
        array $result,
        string $status,
        ?string $errorMessage,
        float $startedAt
    ): void {
        AiToolExecution::create([
            'organization_id' => $organization->id,
            'brand_id' => $brand?->id,
            'ai_conversation_id' => $conversation?->id,
            'ai_message_id' => $message?->id,
            'user_id' => $user->id,
            'tool_name' => $toolName,
            'arguments' => $arguments,
            'result' => $result,
            'status' => $status,
            'error_message' => $errorMessage,
            'duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
            'created_at' => now(),
        ]);
    }
}
