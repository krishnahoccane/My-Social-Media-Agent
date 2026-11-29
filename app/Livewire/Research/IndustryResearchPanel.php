<?php

namespace App\Livewire\Research;

use App\Enums\ResearchReportType;
use App\Models\Brand;
use App\Models\IndustryResearchReport;
use App\Models\Organization;
use App\Services\Context\TenantContext;
use App\Services\Research\IndustryResearchService;
use App\Services\Research\ResearchOrchestrator;
use App\Services\Research\ResearchReportService;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Throwable;

class IndustryResearchPanel extends Component
{
    public Organization $organization;
    public ?int $brandId = null;

    public string $question = '';
    public string $researchPeriod = '';
    public ?int $selectedReportId = null;
    public ?string $errorMessage = null;

    public function mount(TenantContext $tenantContext): void
    {
        $user = auth()->user();
        $organization = $tenantContext->currentOrganization($user);
        abort_if(! $organization, 404);

        $this->organization = $organization;
        $this->brandId = $tenantContext->currentBrand($user)?->id;
        $this->researchPeriod = date('Y');
    }

    public function runResearch(
        IndustryResearchService $industryService,
        ResearchReportService $reportService
    ): void {
        $this->errorMessage = null;
        $brand = $this->activeBrand();
        abort_if(! $brand, 404);
        Gate::authorize('update', $brand);

        $validated = $this->validate([
            'question' => ['required', 'string', 'min:8', 'max:2000'],
            'researchPeriod' => ['nullable', 'string', 'max:64'],
        ]);

        try {
            $report = $industryService->research(
                $brand,
                $validated['question'],
                $validated['researchPeriod'] ?: date('Y'),
                auth()->user()
            );

            $reportService->createReport(
                $brand,
                ResearchReportType::Custom,
                $report->title,
                [
                    'research_task_id' => $report->research_task_id,
                    'executive_summary' => $report->executive_summary,
                    'key_findings' => $report->key_findings ?? [],
                    'opportunities' => $report->opportunities ?? [],
                    'sources' => $report->sources ?? [],
                    'confidence_assessment' => $report->confidence_assessment,
                ],
                auth()->user()
            );

            $this->selectedReportId = $report->id;
            $this->question = '';
            $this->dispatch('toast', type: 'success', message: 'Industry research completed.');
        } catch (Throwable $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    protected function activeBrand(): ?Brand
    {
        return $this->brandId ? Brand::forOrganization($this->organization)->find($this->brandId) : null;
    }

    public function render(ResearchOrchestrator $orchestrator)
    {
        $brand = $this->activeBrand();
        $reports = $brand
            ? IndustryResearchReport::forBrand($brand)->latest('researched_at')->get()
            : collect();

        $selected = $this->selectedReportId
            ? $reports->firstWhere('id', $this->selectedReportId)
            : $reports->first();

        return view('livewire.research.industry-research-panel', [
            'brand' => $brand,
            'reports' => $reports,
            'selectedReport' => $selected,
            'liveAvailable' => $brand ? $orchestrator->isLiveResearchAvailable($brand) : false,
        ]);
    }
}
