<?php

namespace App\Livewire\Studio;

use App\Jobs\GenerateImageAssetJob;
use App\Models\ContentStudioAsset;
use App\Models\ContentStudioProject;
use App\Models\Organization;
use App\Services\Context\TenantContext;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Livewire\Component;
use Throwable;

class ImageQueueMonitor extends Component
{
    public Organization $organization;
    public ?int $brandId = null;
    public string $scope = 'all';
    public ?string $errorMessage = null;

    public function mount(TenantContext $tenantContext): void
    {
        $user = auth()->user();
        $organization = $tenantContext->currentOrganization($user);
        abort_if(! $organization, 404);

        $this->organization = $organization;
        $this->brandId = $tenantContext->currentBrand($user)?->id;
    }

    public function setScope(string $scope): void
    {
        if (in_array($scope, ['all', 'queued', 'failed', 'assets'], true)) {
            $this->scope = $scope;
        }
    }

    public function retryFailedJob(string $uuid): void
    {
        $this->errorMessage = null;
        $record = $this->findAuthorizedFailedJob($uuid);
        if (! $record) {
            return;
        }

        Artisan::call('queue:retry', ['id' => [$uuid]]);
        $this->dispatch('toast', type: 'success', message: 'Failed image job re-queued.');
    }

    public function retryAndRunFailedJob(string $uuid): void
    {
        $this->errorMessage = null;
        $record = $this->findAuthorizedFailedJob($uuid);
        if (! $record) {
            return;
        }

        Artisan::call('queue:forget', ['id' => $uuid]);

        try {
            GenerateImageAssetJob::dispatchSync(
                $record['project']->id,
                $record['options'],
                auth()->id() ?? $record['user_id']
            );
            $this->dispatch('toast', type: 'success', message: 'Image generated successfully.');
        } catch (Throwable $e) {
            $this->errorMessage = $e->getMessage();
            $this->dispatch('toast', type: 'error', message: 'Image generation failed: ' . Str::limit($e->getMessage(), 120));
        }
    }

    public function retryAllFailed(): void
    {
        $this->errorMessage = null;
        $data = $this->loadQueueData();
        $uuids = $data['failedJobs']
            ->filter(fn (array $item) => Gate::allows('update', $item['project']))
            ->pluck('uuid')
            ->values()
            ->all();

        if ($uuids === []) {
            $this->dispatch('toast', type: 'error', message: 'No retryable failed image jobs found.');

            return;
        }

        Artisan::call('queue:retry', ['id' => $uuids]);
        $this->dispatch('toast', type: 'success', message: count($uuids) . ' failed image job(s) re-queued.');
    }

    public function deleteFailedJob(string $uuid): void
    {
        $this->errorMessage = null;
        $record = $this->findAuthorizedFailedJob($uuid);
        if (! $record) {
            return;
        }

        Artisan::call('queue:forget', ['id' => $uuid]);
        $this->dispatch('toast', type: 'success', message: 'Failed job dismissed.');
    }

    public function runQueuedJobNow(int $jobId): void
    {
        $this->errorMessage = null;
        if (! Schema::hasTable('jobs')) {
            return;
        }

        $row = DB::table('jobs')->where('id', $jobId)->first();
        if (! $row) {
            $this->dispatch('toast', type: 'error', message: 'Queued job is no longer pending.');

            return;
        }

        $decoded = $this->decodePayload((string) $row->payload);
        if (! $decoded) {
            return;
        }

        $project = ContentStudioProject::where('organization_id', $this->organization->id)
            ->find($decoded['project_id']);
        if (! $project) {
            abort(403);
        }

        Gate::authorize('update', $project);

        $claimed = DB::table('jobs')
            ->where('id', $jobId)
            ->whereNull('reserved_at')
            ->update(['reserved_at' => now()->timestamp]);

        if ($claimed === 0) {
            $this->dispatch('toast', type: 'error', message: 'Job is already being processed by a worker.');

            return;
        }

        try {
            GenerateImageAssetJob::dispatchSync(
                $project->id,
                $decoded['options'],
                $decoded['user_id'] ?? auth()->id()
            );

            DB::table('jobs')->where('id', $jobId)->delete();
            $this->dispatch('toast', type: 'success', message: 'Image generated successfully.');
        } catch (Throwable $e) {
            DB::table('jobs')->where('id', $jobId)->update([
                'reserved_at' => null,
                'attempts' => ((int) $row->attempts) + 1,
            ]);

            $this->errorMessage = $e->getMessage();
            $this->dispatch('toast', type: 'error', message: 'Image generation failed: ' . Str::limit($e->getMessage(), 120));
        }
    }

    public function deleteQueuedJob(int $jobId): void
    {
        $this->errorMessage = null;
        if (! Schema::hasTable('jobs')) {
            return;
        }

        $row = DB::table('jobs')->where('id', $jobId)->first();
        if (! $row) {
            return;
        }

        $decoded = $this->decodePayload((string) $row->payload);
        if (! $decoded) {
            return;
        }

        $project = ContentStudioProject::where('organization_id', $this->organization->id)
            ->find($decoded['project_id']);
        if (! $project) {
            abort(403);
        }

        Gate::authorize('update', $project);

        DB::table('jobs')->where('id', $jobId)->delete();
        $this->dispatch('toast', type: 'success', message: 'Queued job cancelled.');
    }

    public function retryAsset(int $assetId): void
    {
        $this->errorMessage = null;

        $asset = ContentStudioAsset::where('organization_id', $this->organization->id)
            ->with('project')
            ->findOrFail($assetId);

        if (! $asset->project) {
            $this->dispatch('toast', type: 'error', message: 'Original Studio project was not found.');

            return;
        }

        Gate::authorize('update', $asset->project);

        GenerateImageAssetJob::dispatch($asset->project->id, [
            'prompt' => $asset->prompt ?: $asset->project->title,
            'negative_prompt' => $asset->negative_prompt ?: null,
            'aspect_ratio' => $asset->aspect_ratio ?: '1:1',
            'count' => 1,
        ], auth()->id());

        $this->dispatch('toast', type: 'success', message: 'Image generation job queued.');
    }

    public function render()
    {
        $data = $this->loadQueueData();

        return view('livewire.studio.image-queue-monitor', [
            'queuedJobs' => $data['queuedJobs'],
            'failedJobs' => $data['failedJobs'],
            'recentAssets' => $data['recentAssets'],
            'queueConnection' => (string) config('queue.default'),
        ]);
    }

    /**
     * @return array{queuedJobs: Collection<int, array<string, mixed>>, failedJobs: Collection<int, array<string, mixed>>, recentAssets: Collection<int, ContentStudioAsset>}
     */
    protected function loadQueueData(): array
    {
        $rawQueued = Schema::hasTable('jobs')
            ? DB::table('jobs')->orderByDesc('id')->get()
            : collect();

        $rawFailed = Schema::hasTable('failed_jobs')
            ? DB::table('failed_jobs')->orderByDesc('id')->limit(50)->get()
            : collect();

        $decodedQueued = [];
        $decodedFailed = [];
        $projectIds = [];

        foreach ($rawQueued as $row) {
            $decoded = $this->decodePayload((string) $row->payload);
            if ($decoded) {
                $decodedQueued[] = ['row' => $row, 'decoded' => $decoded];
                $projectIds[] = $decoded['project_id'];
            }
        }

        foreach ($rawFailed as $row) {
            $decoded = $this->decodePayload((string) $row->payload);
            if ($decoded) {
                $decodedFailed[] = ['row' => $row, 'decoded' => $decoded];
                $projectIds[] = $decoded['project_id'];
            }
        }

        $projects = $projectIds !== []
            ? ContentStudioProject::with('brand')
                ->where('organization_id', $this->organization->id)
                ->when($this->brandId, fn ($q) => $q->where('brand_id', $this->brandId))
                ->whereIn('id', array_unique($projectIds))
                ->get()
                ->keyBy('id')
            : collect();

        $queuedJobs = collect($decodedQueued)
            ->map(function (array $item) use ($projects) {
                $project = $projects->get($item['decoded']['project_id']);
                if (! $project) {
                    return null;
                }

                $row = $item['row'];

                return [
                    'id' => (int) $row->id,
                    'queue' => (string) $row->queue,
                    'attempts' => (int) $row->attempts,
                    'is_processing' => $row->reserved_at !== null,
                    'reserved_at' => $row->reserved_at ? Carbon::createFromTimestamp((int) $row->reserved_at) : null,
                    'available_at' => Carbon::createFromTimestamp((int) $row->available_at),
                    'created_at' => Carbon::createFromTimestamp((int) $row->created_at),
                    'project' => $project,
                    'options' => $item['decoded']['options'],
                ];
            })
            ->filter()
            ->values();

        $failedJobs = collect($decodedFailed)
            ->map(function (array $item) use ($projects) {
                $project = $projects->get($item['decoded']['project_id']);
                if (! $project) {
                    return null;
                }

                $row = $item['row'];
                $exceptionFirstLine = trim(strtok((string) $row->exception, "\n") ?: 'Job failed');

                return [
                    'id' => (int) $row->id,
                    'uuid' => (string) $row->uuid,
                    'queue' => (string) $row->queue,
                    'failed_at' => Carbon::parse((string) $row->failed_at),
                    'error_summary' => $exceptionFirstLine,
                    'exception' => (string) $row->exception,
                    'project' => $project,
                    'options' => $item['decoded']['options'],
                ];
            })
            ->filter()
            ->values();

        $recentAssets = ContentStudioAsset::with('project')
            ->where('organization_id', $this->organization->id)
            ->when($this->brandId, fn ($q) => $q->where('brand_id', $this->brandId))
            ->where('asset_type', '!=', 'reference_image')
            ->latest('id')
            ->limit(15)
            ->get();

        return [
            'queuedJobs' => $queuedJobs,
            'failedJobs' => $failedJobs,
            'recentAssets' => $recentAssets,
        ];
    }

    /**
     * @return ?array{project: ContentStudioProject, options: array<string, mixed>, user_id: ?int}
     */
    protected function findAuthorizedFailedJob(string $uuid): ?array
    {
        if (! Schema::hasTable('failed_jobs')) {
            return null;
        }

        $row = DB::table('failed_jobs')->where('uuid', $uuid)->first();
        if (! $row) {
            $this->dispatch('toast', type: 'error', message: 'Failed job not found.');

            return null;
        }

        $decoded = $this->decodePayload((string) $row->payload);
        if (! $decoded) {
            return null;
        }

        $project = ContentStudioProject::where('organization_id', $this->organization->id)
            ->find($decoded['project_id']);
        if (! $project) {
            abort(403);
        }

        Gate::authorize('update', $project);

        return [
            'project' => $project,
            'options' => $decoded['options'],
            'user_id' => $decoded['user_id'],
        ];
    }

    /**
     * @return ?array{project_id: int, options: array<string, mixed>, user_id: ?int}
     */
    protected function decodePayload(string $payload): ?array
    {
        $decoded = json_decode($payload, true);
        if (! is_array($decoded)) {
            return null;
        }

        $commandName = $decoded['data']['commandName'] ?? $decoded['displayName'] ?? null;
        if ($commandName !== GenerateImageAssetJob::class) {
            return null;
        }

        $serialized = $decoded['data']['command'] ?? null;
        if (! is_string($serialized) || $serialized === '') {
            return null;
        }

        try {
            $job = unserialize($serialized, ['allowed_classes' => [GenerateImageAssetJob::class]]);
        } catch (Throwable) {
            return null;
        }

        if (! $job instanceof GenerateImageAssetJob) {
            return null;
        }

        return [
            'project_id' => $job->projectId,
            'options' => $job->options,
            'user_id' => $job->userId,
        ];
    }
}
