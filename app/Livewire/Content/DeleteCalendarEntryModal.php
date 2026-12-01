<?php

namespace App\Livewire\Content;

use App\Models\ContentCalendarEntry;
use App\Services\Content\ContentCalendarService;
use App\Services\Context\TenantContext;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\On;
use Livewire\Component;

class DeleteCalendarEntryModal extends Component
{
    public bool $show = false;
    public ?int $entryId = null;
    public string $entryTitle = '';
    public bool $redirectToCalendar = false;

    public bool $selectAll = false;
    public bool $deleteStudioProjects = false;
    public bool $deleteAssetsAndImages = false;
    public bool $deleteScheduledPosts = false;
    public bool $deleteDriveFiles = false;

    /** @var array{studio_projects: int, assets_and_images: int, scheduled_posts: int, drive_files: int} */
    public array $counts = [
        'studio_projects' => 0,
        'assets_and_images' => 0,
        'scheduled_posts' => 0,
        'drive_files' => 0,
    ];

    #[On('open-delete-calendar-entry')]
    public function open(int $entryId, bool $redirectToCalendar = false): void
    {
        $organization = app(TenantContext::class)->currentOrganization(auth()->user());
        abort_if(! $organization, 403);

        $entry = ContentCalendarEntry::with('brand')
            ->where('organization_id', $organization->id)
            ->findOrFail($entryId);

        Gate::authorize('update', $entry->brand);

        $this->entryId = $entry->id;
        $this->entryTitle = $entry->title;
        $this->redirectToCalendar = $redirectToCalendar;
        $this->counts = app(ContentCalendarService::class)->connectedDeletionCounts($entry);

        $this->selectAll = false;
        $this->deleteStudioProjects = false;
        $this->deleteAssetsAndImages = false;
        $this->deleteScheduledPosts = false;
        $this->deleteDriveFiles = false;
        $this->show = true;
    }

    public function updatedSelectAll(bool $value): void
    {
        $this->deleteStudioProjects = $value;
        $this->deleteAssetsAndImages = $value;
        $this->deleteScheduledPosts = $value;
        $this->deleteDriveFiles = $value;
    }

    public function updatedDeleteStudioProjects(): void
    {
        $this->syncSelectAll();
    }

    public function updatedDeleteAssetsAndImages(): void
    {
        $this->syncSelectAll();
    }

    public function updatedDeleteScheduledPosts(): void
    {
        $this->syncSelectAll();
    }

    public function updatedDeleteDriveFiles(): void
    {
        $this->syncSelectAll();
    }

    public function close(): void
    {
        $this->show = false;
    }

    public function confirmDelete(ContentCalendarService $calendarService)
    {
        if (! $this->entryId) {
            return null;
        }

        $organization = app(TenantContext::class)->currentOrganization(auth()->user());
        abort_if(! $organization, 403);

        $entry = ContentCalendarEntry::with('brand')
            ->where('organization_id', $organization->id)
            ->findOrFail($this->entryId);

        Gate::authorize('update', $entry->brand);

        $calendarService->deleteEntryWithConnected($entry, [
            'delete_studio_projects' => $this->deleteStudioProjects,
            'delete_assets_and_images' => $this->deleteAssetsAndImages,
            'delete_scheduled_posts' => $this->deleteScheduledPosts,
            'delete_drive_files' => $this->deleteDriveFiles,
        ], auth()->user());

        $this->show = false;
        $this->dispatch('calendar-entry-deleted');
        $this->dispatch('toast', type: 'success', message: 'Calendar entry deleted.');

        if ($this->redirectToCalendar) {
            return redirect()->route('content.calendar');
        }

        return null;
    }

    protected function syncSelectAll(): void
    {
        $this->selectAll = $this->deleteStudioProjects
            && $this->deleteAssetsAndImages
            && $this->deleteScheduledPosts
            && $this->deleteDriveFiles;
    }

    public function render()
    {
        return view('livewire.content.delete-calendar-entry-modal');
    }
}
