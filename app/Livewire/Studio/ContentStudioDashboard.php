<?php

namespace App\Livewire\Studio;

use App\Enums\ContentFormat;
use App\Enums\ContentObjective;
use App\Enums\SocialPlatform;
use App\Models\Brand;
use App\Models\ContentStudioProject;
use App\Models\Organization;
use App\Services\Context\TenantContext;
use App\Services\Studio\ContentStudioService;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class ContentStudioDashboard extends Component
{
    public Organization $organization;
    public ?int $brandId = null;

    public bool $showCreateForm = false;
    public string $title = '';
    public string $topic = '';
    public string $platform = 'instagram';
    public string $contentFormat = 'single_image';
    public string $objective = 'brand_awareness';
    public string $statusFilter = '';

    public function mount(TenantContext $tenantContext): void
    {
        $user = auth()->user();
        $organization = $tenantContext->currentOrganization($user);
        abort_if(! $organization, 404);

        $this->organization = $organization;
        $this->brandId = $tenantContext->currentBrand($user)?->id;
    }

    public function createProject(ContentStudioService $studioService)
    {
        $brand = $this->activeBrand();
        abort_if(! $brand, 404);
        Gate::authorize('update', $brand);

        $validated = $this->validate([
            'title' => ['required', 'string', 'max:255'],
            'topic' => ['nullable', 'string', 'max:3000'],
            'platform' => ['required', 'string', 'max:32'],
            'contentFormat' => ['required', 'string', 'max:32'],
            'objective' => ['required', 'string', 'max:64'],
        ]);

        $project = $studioService->createProject($brand, [
            'title' => $validated['title'],
            'topic' => $validated['topic'] ?: null,
            'platform' => $validated['platform'],
            'content_format' => $validated['contentFormat'],
            'objective' => $validated['objective'],
        ], auth()->user());

        return redirect()->route('studio.show', $project);
    }

    protected function activeBrand(): ?Brand
    {
        return $this->brandId ? Brand::forOrganization($this->organization)->find($this->brandId) : null;
    }

    public function render()
    {
        $brand = $this->activeBrand();
        $projects = $brand
            ? ContentStudioProject::forBrand($brand)
                ->with(['calendarEntry'])
                ->withCount(['variations', 'assets'])
                ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
                ->latest('id')
                ->get()
            : collect();

        return view('livewire.studio.content-studio-dashboard', [
            'brand' => $brand,
            'projects' => $projects,
            'platforms' => SocialPlatform::cases(),
            'formats' => ContentFormat::cases(),
            'objectives' => ContentObjective::cases(),
        ]);
    }
}
