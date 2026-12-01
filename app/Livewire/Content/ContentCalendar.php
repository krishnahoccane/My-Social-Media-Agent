<?php

namespace App\Livewire\Content;

use App\Enums\ContentFormat;
use App\Enums\ContentObjective;
use App\Enums\ContentPlanningStatus;
use App\Enums\SocialPlatform;
use App\Models\Brand;
use App\Models\ContentBatch;
use App\Models\ContentCalendarEntry;
use App\Models\ContentPillar;
use App\Models\Organization;
use App\Services\AI\Agents\ContentPlanningAgent;
use App\Services\Content\ContentCalendarService;
use App\Services\Context\TenantContext;
use Carbon\Carbon;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\On;
use Livewire\Component;
use Throwable;

class ContentCalendar extends Component
{
    public Organization $organization;
    public ?int $brandId = null;

    public string $viewMode = 'month';
    public string $currentDate;
    public string $platformFilter = '';
    public string $statusFilter = '';
    public string $pillarFilter = '';
    public string $search = '';

    // Manual Entry Form
    public bool $showEntryForm = false;
    public ?int $editingEntryId = null;
    public string $title = '';
    public string $contentIdea = '';
    public string $creativeBrief = '';
    public string $platform = 'instagram';
    public string $contentFormat = 'single_image';
    public ?int $contentPillarId = null;
    public ?int $contentBatchId = null;
    public string $primaryObjective = 'brand_awareness';
    public string $plannedPublishDate = '';
    public string $plannedPublishTime = '09:00';
    public string $planningStatus = 'planned';

    // AI Plan Generator
    public bool $showAiGenerator = false;
    public string $aiPrompt = 'Create a balanced social media content plan aligned with our brand guidelines and latest trends.';
    public ?int $aiBatchId = null;
    public array $aiPlatforms = ['instagram', 'linkedin'];
    public int $aiPostCount = 5;
    public bool $aiIncludeResearch = true;
    public array $proposedEntries = [];
    public ?string $aiError = null;

    public function mount(TenantContext $tenantContext, string $initialView = 'month'): void
    {
        $user = auth()->user();
        $organization = $tenantContext->currentOrganization($user);
        abort_if(! $organization, 404);

        $this->organization = $organization;
        $brand = $tenantContext->currentBrand($user);
        $this->brandId = $brand?->id;
        $this->viewMode = in_array($initialView, ['month', 'week', 'day', 'list'], true) ? $initialView : 'month';
        $this->currentDate = now($brand?->timezone ?: 'UTC')->toDateString();
        $this->plannedPublishDate = $this->currentDate;
    }

    public function setViewMode(string $mode): void
    {
        if (in_array($mode, ['month', 'week', 'day', 'list'], true)) {
            $this->viewMode = $mode;
        }
    }

    public function navigateDate(int $direction): void
    {
        $date = Carbon::parse($this->currentDate);
        $this->currentDate = match ($this->viewMode) {
            'week' => $date->addWeeks($direction)->toDateString(),
            'day' => $date->addDays($direction)->toDateString(),
            default => $date->addMonthsNoOverflow($direction)->toDateString(),
        };
    }

    public function openEntryForm(?int $entryId = null): void
    {
        $brand = $this->activeBrand();
        abort_if(! $brand, 404);
        Gate::authorize('update', $brand);

        $this->reset(['editingEntryId', 'title', 'contentIdea', 'creativeBrief', 'contentPillarId', 'contentBatchId']);
        $this->platform = 'instagram';
        $this->contentFormat = 'single_image';
        $this->primaryObjective = 'brand_awareness';
        $this->plannedPublishDate = $this->currentDate;
        $this->plannedPublishTime = '09:00';
        $this->planningStatus = 'planned';

        if ($entryId) {
            $entry = ContentCalendarEntry::forBrand($brand)->findOrFail($entryId);
            $this->editingEntryId = $entry->id;
            $this->title = $entry->title;
            $this->contentIdea = (string) ($entry->content_idea ?? '');
            $this->creativeBrief = (string) ($entry->creative_brief ?? '');
            $this->platform = $entry->platform->value;
            $this->contentFormat = $entry->content_format->value;
            $this->contentPillarId = $entry->content_pillar_id;
            $this->contentBatchId = $entry->content_batch_id;
            $this->primaryObjective = $entry->primary_objective->value;
            $this->plannedPublishDate = $entry->planned_publish_date->toDateString();
            $this->plannedPublishTime = $entry->planned_publish_time;
            $this->planningStatus = $entry->planning_status->value;
        }

        $this->showEntryForm = true;
    }

    public function saveEntry(ContentCalendarService $calendarService): void
    {
        $brand = $this->activeBrand();
        abort_if(! $brand, 404);
        Gate::authorize('update', $brand);

        $this->validate([
            'title' => ['required', 'string', 'max:255'],
            'plannedPublishDate' => ['required', 'date'],
            'plannedPublishTime' => ['required', 'string', 'max:8'],
        ]);

        $payload = [
            'title' => $this->title,
            'content_idea' => $this->contentIdea,
            'creative_brief' => $this->creativeBrief,
            'platform' => $this->platform,
            'content_format' => $this->contentFormat,
            'content_pillar_id' => $this->contentPillarId ?: null,
            'content_batch_id' => $this->contentBatchId ?: null,
            'primary_objective' => $this->primaryObjective,
            'planned_publish_date' => $this->plannedPublishDate,
            'planned_publish_time' => $this->plannedPublishTime,
            'timezone' => $brand->timezone ?: 'UTC',
            'planning_status' => $this->planningStatus,
        ];

        try {
            if ($this->editingEntryId) {
                $entry = ContentCalendarEntry::forBrand($brand)->findOrFail($this->editingEntryId);
                $calendarService->updateEntry($entry, $payload, auth()->user(), 'Edited via calendar');
            } else {
                $calendarService->createEntry($brand, $payload, auth()->user());
            }

            $this->showEntryForm = false;
            $this->dispatch('toast', type: 'success', message: 'Calendar entry saved.');
        } catch (Throwable $e) {
            $this->addError('contentFormat', $e->getMessage());
        }
    }

    public function duplicateEntry(int $entryId, ContentCalendarService $calendarService): void
    {
        $brand = $this->activeBrand();
        abort_if(! $brand, 404);
        Gate::authorize('update', $brand);

        $entry = ContentCalendarEntry::forBrand($brand)->findOrFail($entryId);
        $calendarService->duplicateEntry($entry, auth()->user());
        $this->dispatch('toast', type: 'success', message: 'Entry duplicated.');
    }

    #[On('calendar-entry-deleted')]
    public function refreshAfterDelete(): void
    {
        // Re-renders the calendar after DeleteCalendarEntryModal completes.
    }

    public function generateAiPlan(ContentPlanningAgent $agent): void
    {
        $this->aiError = null;
        $brand = $this->activeBrand();
        abort_if(! $brand, 404);
        Gate::authorize('update', $brand);

        $this->validate([
            'aiPrompt' => ['required', 'string', 'min:8', 'max:3000'],
            'aiPostCount' => ['required', 'integer', 'min:1', 'max:20'],
        ]);

        $batch = $this->aiBatchId ? ContentBatch::forBrand($brand)->find($this->aiBatchId) : null;

        try {
            $result = $agent->generateProposal(
                $brand,
                auth()->user(),
                $this->aiPrompt,
                $batch,
                $this->aiPlatforms ?: ['instagram'],
                $this->aiPostCount,
                $this->aiIncludeResearch
            );

            $this->proposedEntries = $result['proposals'];
            $this->dispatch('toast', type: 'success', message: 'Generated ' . count($this->proposedEntries) . ' proposed entries for review.');
        } catch (Throwable $e) {
            $this->aiError = $e->getMessage();
        }
    }

    public function acceptAllProposals(ContentPlanningAgent $agent): void
    {
        $brand = $this->activeBrand();
        abort_if(! $brand, 404);
        Gate::authorize('update', $brand);

        if (empty($this->proposedEntries)) {
            return;
        }

        $created = $agent->acceptProposals($brand, $this->proposedEntries, auth()->user());
        $this->proposedEntries = [];
        $this->showAiGenerator = false;
        $this->dispatch('toast', type: 'success', message: 'Added ' . count($created) . ' entries to your calendar.');
    }

    protected function activeBrand(): ?Brand
    {
        return $this->brandId ? Brand::forOrganization($this->organization)->find($this->brandId) : null;
    }

    public function render()
    {
        $brand = $this->activeBrand();
        $anchor = Carbon::parse($this->currentDate);

        [$rangeStart, $rangeEnd] = match ($this->viewMode) {
            'week' => [$anchor->copy()->startOfWeek(), $anchor->copy()->endOfWeek()],
            'day' => [$anchor->copy()->startOfDay(), $anchor->copy()->endOfDay()],
            default => [$anchor->copy()->startOfMonth(), $anchor->copy()->endOfMonth()],
        };

        $entries = $brand
            ? ContentCalendarEntry::forBrand($brand)
                ->with('pillar')
                ->where('planning_status', '!=', 'archived')
                ->when($this->viewMode !== 'list', fn ($q) => $q->whereBetween('planned_publish_date', [$rangeStart->toDateString(), $rangeEnd->toDateString()]))
                ->when($this->platformFilter !== '', fn ($q) => $q->where('platform', $this->platformFilter))
                ->when($this->statusFilter !== '', fn ($q) => $q->where('planning_status', $this->statusFilter))
                ->when($this->pillarFilter !== '', fn ($q) => $q->where('content_pillar_id', $this->pillarFilter))
                ->when($this->search !== '', fn ($q) => $q->where('title', 'like', '%' . $this->search . '%'))
                ->orderBy('planned_publish_date')
                ->orderBy('planned_publish_time')
                ->get()
            : collect();

        return view('livewire.content.content-calendar', [
            'brand' => $brand,
            'entries' => $entries,
            'anchor' => $anchor,
            'rangeStart' => $rangeStart,
            'rangeEnd' => $rangeEnd,
            'pillars' => $brand ? ContentPillar::forBrand($brand)->where('is_active', true)->get() : collect(),
            'batches' => $brand ? ContentBatch::forBrand($brand)->orderByDesc('publishing_starts_at')->get() : collect(),
            'platforms' => SocialPlatform::cases(),
            'formats' => ContentFormat::cases(),
            'objectives' => ContentObjective::cases(),
            'statuses' => ContentPlanningStatus::cases(),
        ]);
    }
}
