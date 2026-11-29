<?php

namespace App\Http\Controllers;

use App\Models\ContentBatch;
use App\Models\ContentCalendarEntry;
use App\Models\ContentCalendarEntryRevision;
use App\Services\Content\ContentCalendarService;
use App\Services\Context\TenantContext;
use App\Services\GoogleDrive\GoogleDriveService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Throwable;

class ContentPlanningController extends Controller
{
    public function strategy(): View
    {
        return view('content.strategy');
    }

    public function pillars(): View
    {
        return view('content.pillars');
    }

    public function calendar(string $view = 'month'): View
    {
        $view = in_array($view, ['month', 'week', 'day', 'list'], true) ? $view : 'month';

        return view('content.calendar', ['initialView' => $view]);
    }

    public function showEntry(Request $request, ContentCalendarEntry $entry, TenantContext $tenantContext): View
    {
        $organization = $tenantContext->currentOrganization($request->user());
        abort_if(! $organization || $entry->organization_id !== $organization->id, 403);
        Gate::authorize('view', $entry->brand);

        $entry->load(['brand', 'pillar', 'batch', 'revisions.changedBy']);

        return view('content.entry-show', ['entry' => $entry]);
    }

    public function restoreRevision(
        Request $request,
        ContentCalendarEntry $entry,
        ContentCalendarEntryRevision $revision,
        TenantContext $tenantContext,
        ContentCalendarService $calendarService
    ): RedirectResponse {
        $organization = $tenantContext->currentOrganization($request->user());
        abort_if(! $organization || $entry->organization_id !== $organization->id, 403);
        Gate::authorize('update', $entry->brand);

        $calendarService->restoreRevision($entry, $revision, $request->user());

        return back()->with('toast', "Restored revision #{$revision->revision_number}.");
    }

    public function batches(): View
    {
        return view('content.batches');
    }

    public function showBatch(Request $request, ContentBatch $batch, TenantContext $tenantContext): View
    {
        $organization = $tenantContext->currentOrganization($request->user());
        abort_if(! $organization || $batch->organization_id !== $organization->id, 403);
        Gate::authorize('view', $batch->brand);

        $batch->load(['brand', 'entries.pillar']);

        $byPlatform = $batch->entries->groupBy(fn ($e) => $e->platform->label())->map->count();
        $byPillar = $batch->entries->groupBy(fn ($e) => $e->pillar?->name ?? 'Unassigned')->map->count();

        return view('content.batch-show', [
            'batch' => $batch,
            'byPlatform' => $byPlatform,
            'byPillar' => $byPillar,
        ]);
    }

    public function syncBatchToDrive(
        Request $request,
        ContentBatch $batch,
        TenantContext $tenantContext,
        GoogleDriveService $driveService
    ): RedirectResponse {
        $organization = $tenantContext->currentOrganization($request->user());
        abort_if(! $organization || $batch->organization_id !== $organization->id, 403);
        Gate::authorize('update', $batch->brand);

        $batch->load(['brand', 'entries.pillar']);

        $lines = [
            "# {$batch->brand->name} — Batch {$batch->publishing_period_key}",
            "- **Status:** {$batch->status->label()}",
            "- **Publishing Window:** {$batch->publishing_starts_at->toDateString()} to {$batch->publishing_ends_at->toDateString()}",
            "- **Entries:** {$batch->entries->count()} / {$batch->target_post_count}",
            '',
            '## Planned Posts',
        ];

        foreach ($batch->entries as $entry) {
            $lines[] = "- **{$entry->planned_publish_date->toDateString()} {$entry->planned_publish_time}** [{$entry->platform->label()} / {$entry->content_format->label()}] {$entry->title}";
        }

        try {
            $file = $driveService->uploadContentCalendarExport(
                $organization,
                $batch->brand,
                'batch_reports',
                "batch-{$batch->publishing_period_key}.md",
                implode("\n", $lines),
                $request->user()
            );

            $batch->update(['drive_folder_id' => $file['id']]);

            return back()->with('toast', 'Batch report exported to Google Drive.');
        } catch (Throwable $e) {
            return back()->with('error', 'Google Drive sync failed: ' . $e->getMessage());
        }
    }

    public function scheduleSettings(): View
    {
        return view('content.schedule-settings');
    }
}
