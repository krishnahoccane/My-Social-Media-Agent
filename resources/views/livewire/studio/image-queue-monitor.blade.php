<div class="space-y-6" wire:poll.10s>
    <x-page-header
        eyebrow="{{ $organization->name . ' · Content Studio' }}"
        title="AI Image Generation Queue"
        subtitle="Monitor queued, processing, and failed image generation jobs, inspect errors, and retry or run jobs immediately."
    >
        <x-slot:actions>
            <a href="{{ route('studio.assets') }}" class="btn btn-outline btn-sm">
                <x-icon name="image" class="size-3.5" /> Asset Library
            </a>
            <a href="{{ route('studio.index') }}" class="btn btn-outline btn-sm">
                <x-icon name="sparkles" class="size-3.5" /> Content Studio
            </a>
            @if($failedJobs->isNotEmpty())
                <button type="button" wire:click="retryAllFailed" class="btn btn-primary btn-sm">
                    <x-icon name="refresh" class="size-3.5" /> Retry All Failed ({{ $failedJobs->count() }})
                </button>
            @endif
        </x-slot:actions>
    </x-page-header>

    @if($errorMessage)
        <x-notice tone="danger" title="Image Generation Error">
            {{ $errorMessage }}
        </x-notice>
    @endif

    @if($queueConnection === 'database' && $queuedJobs->isNotEmpty())
        <x-notice tone="warning" title="Database Queue Active">
            {{ $queuedJobs->count() }} job(s) are waiting in the database queue. If your server cron worker is not running, click <strong>Run Now</strong> on any queued job below to generate it immediately.
        </x-notice>
    @endif

    <div class="grid gap-4 sm:grid-cols-3">
        <div class="card card-pad">
            <div class="text-xs text-ink-400">Queued / Processing</div>
            <div class="text-2xl font-semibold text-amber-glow mt-1">{{ $queuedJobs->count() }}</div>
        </div>
        <div class="card card-pad">
            <div class="text-xs text-ink-400">Failed Jobs</div>
            <div class="text-2xl font-semibold text-coral-400 mt-1">{{ $failedJobs->count() }}</div>
        </div>
        <div class="card card-pad">
            <div class="text-xs text-ink-400">Recent Generated Assets</div>
            <div class="text-2xl font-semibold text-mint-400 mt-1">{{ $recentAssets->count() }}</div>
        </div>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" wire:click="setScope('all')" class="btn btn-sm {{ $scope === 'all' ? 'btn-primary' : 'btn-outline' }}">
                All
            </button>
            <button type="button" wire:click="setScope('queued')" class="btn btn-sm {{ $scope === 'queued' ? 'btn-primary' : 'btn-outline' }}">
                Queued ({{ $queuedJobs->count() }})
            </button>
            <button type="button" wire:click="setScope('failed')" class="btn btn-sm {{ $scope === 'failed' ? 'btn-primary' : 'btn-outline' }}">
                Failed ({{ $failedJobs->count() }})
            </button>
            <button type="button" wire:click="setScope('assets')" class="btn btn-sm {{ $scope === 'assets' ? 'btn-primary' : 'btn-outline' }}">
                Recent Assets ({{ $recentAssets->count() }})
            </button>
        </div>

        <span class="text-xs text-ink-500 inline-flex items-center gap-1.5">
            <x-icon name="clock" class="size-3.5" /> Auto-refreshes every 10s · Driver: {{ $queueConnection }}
        </span>
    </div>

    @if(in_array($scope, ['all', 'queued'], true))
        <div class="space-y-3">
            <h2 class="text-sm font-semibold uppercase tracking-wider text-ink-300">Pending & Processing Queue</h2>
            @if($queuedJobs->isEmpty())
                <div class="card card-pad text-center py-8 text-xs text-ink-400">
                    No AI image generation jobs are currently waiting in the queue.
                </div>
            @else
                <div class="card overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b hairline text-xs text-ink-400 uppercase">
                            <tr>
                                <th class="px-4 py-3">Project / Brand</th>
                                <th class="px-4 py-3">Prompt & Options</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3">Queued</th>
                                <th class="px-4 py-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-white/[0.06]">
                            @foreach($queuedJobs as $job)
                                <tr class="hover:bg-white/[0.02]">
                                    <td class="px-4 py-3 align-top">
                                        <a href="{{ route('studio.show', $job['project']) }}" class="font-medium text-white hover:text-volt-300">
                                            {{ $job['project']->title }}
                                        </a>
                                        <div class="text-xs text-ink-500">{{ $job['project']->brand->name ?? 'Brand' }}</div>
                                    </td>
                                    <td class="px-4 py-3 align-top max-w-md">
                                        <p class="text-xs text-ink-200 line-clamp-2">{{ $job['options']['prompt'] ?? '—' }}</p>
                                        <div class="mt-1 text-[11px] text-ink-500">
                                            Ratio: {{ $job['options']['aspect_ratio'] ?? '1:1' }} · Count: {{ $job['options']['count'] ?? 1 }} · Attempts: {{ $job['attempts'] }}
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 align-top">
                                        @if($job['is_processing'])
                                            <span class="badge badge-volt">Processing</span>
                                        @else
                                            <span class="badge badge-amber">Queued</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 align-top text-xs text-ink-400 whitespace-nowrap">
                                        {{ $job['created_at']->diffForHumans() }}
                                    </td>
                                    <td class="px-4 py-3 align-top text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-2">
                                            @if(!$job['is_processing'])
                                                <button
                                                    type="button"
                                                    wire:click="runQueuedJobNow({{ $job['id'] }})"
                                                    wire:loading.attr="disabled"
                                                    class="btn btn-primary btn-xs"
                                                >
                                                    <x-icon name="sparkles" class="size-3" /> Run Now
                                                </button>
                                            @endif
                                            <button
                                                type="button"
                                                wire:click="deleteQueuedJob({{ $job['id'] }})"
                                                wire:confirm="Cancel and remove this queued image job?"
                                                class="btn btn-outline btn-xs text-coral-400"
                                            >
                                                <x-icon name="trash" class="size-3" /> Cancel
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    @endif

    @if(in_array($scope, ['all', 'failed'], true))
        <div class="space-y-3">
            <h2 class="text-sm font-semibold uppercase tracking-wider text-ink-300">Failed Jobs</h2>
            @if($failedJobs->isEmpty())
                <div class="card card-pad text-center py-8 text-xs text-ink-400">
                    No failed AI image generation jobs.
                </div>
            @else
                <div class="card overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b hairline text-xs text-ink-400 uppercase">
                            <tr>
                                <th class="px-4 py-3">Project / Brand</th>
                                <th class="px-4 py-3">Prompt & Error</th>
                                <th class="px-4 py-3">Failed</th>
                                <th class="px-4 py-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-white/[0.06]">
                            @foreach($failedJobs as $job)
                                <tr class="hover:bg-white/[0.02]">
                                    <td class="px-4 py-3 align-top">
                                        <a href="{{ route('studio.show', $job['project']) }}" class="font-medium text-white hover:text-volt-300">
                                            {{ $job['project']->title }}
                                        </a>
                                        <div class="text-xs text-ink-500">{{ $job['project']->brand->name ?? 'Brand' }}</div>
                                    </td>
                                    <td class="px-4 py-3 align-top max-w-lg">
                                        <p class="text-xs text-ink-200 line-clamp-2">{{ $job['options']['prompt'] ?? '—' }}</p>
                                        <p class="mt-1 text-xs text-coral-400 break-words">{{ $job['error_summary'] }}</p>
                                        <div class="mt-1 text-[11px] text-ink-500">
                                            Ratio: {{ $job['options']['aspect_ratio'] ?? '1:1' }} · Count: {{ $job['options']['count'] ?? 1 }}
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 align-top text-xs text-ink-400 whitespace-nowrap">
                                        {{ $job['failed_at']->diffForHumans() }}
                                    </td>
                                    <td class="px-4 py-3 align-top text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-2">
                                            <button
                                                type="button"
                                                wire:click="retryFailedJob('{{ $job['uuid'] }}')"
                                                class="btn btn-outline btn-xs"
                                            >
                                                <x-icon name="refresh" class="size-3" /> Retry Queue
                                            </button>
                                            <button
                                                type="button"
                                                wire:click="retryAndRunFailedJob('{{ $job['uuid'] }}')"
                                                wire:loading.attr="disabled"
                                                class="btn btn-primary btn-xs"
                                            >
                                                <x-icon name="sparkles" class="size-3" /> Retry Now
                                            </button>
                                            <button
                                                type="button"
                                                wire:click="deleteFailedJob('{{ $job['uuid'] }}')"
                                                class="btn btn-outline btn-xs text-coral-400"
                                            >
                                                <x-icon name="trash" class="size-3" /> Dismiss
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    @endif

    @if(in_array($scope, ['all', 'assets'], true))
        <div class="space-y-3">
            <h2 class="text-sm font-semibold uppercase tracking-wider text-ink-300">Recent Generated Assets</h2>
            @if($recentAssets->isEmpty())
                <div class="card card-pad text-center py-8 text-xs text-ink-400">
                    No generated image assets yet.
                </div>
            @else
                <div class="card overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b hairline text-xs text-ink-400 uppercase">
                            <tr>
                                <th class="px-4 py-3">Asset / Project</th>
                                <th class="px-4 py-3">Model & Ratio</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3">Drive Sync</th>
                                <th class="px-4 py-3 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-white/[0.06]">
                            @foreach($recentAssets as $asset)
                                <tr class="hover:bg-white/[0.02]">
                                    <td class="px-4 py-3 align-top">
                                        <div class="font-medium text-white">{{ $asset->title }}</div>
                                        @if($asset->project)
                                            <a href="{{ route('studio.show', $asset->project) }}" class="text-xs text-volt-300 hover:underline">
                                                {{ $asset->project->title }}
                                            </a>
                                        @endif
                                        @if($asset->error_message)
                                            <div class="mt-1 text-xs text-coral-400">{{ $asset->error_message }}</div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 align-top text-xs text-ink-400">
                                        <div>{{ $asset->model_used ?: ($asset->provider_used ?: '—') }}</div>
                                        <div class="text-ink-500">{{ $asset->aspect_ratio ?: '1:1' }}</div>
                                    </td>
                                    <td class="px-4 py-3 align-top">
                                        <span class="badge {{ $asset->status === 'failed' ? 'badge-coral' : ($asset->status === 'ready' ? 'badge-mint' : 'badge-amber') }}">
                                            {{ ucfirst($asset->status) }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 align-top text-xs text-ink-400">
                                        @if($asset->drive_web_view_link)
                                            <a href="{{ $asset->drive_web_view_link }}" target="_blank" rel="noopener noreferrer" class="text-volt-300 hover:underline inline-flex items-center gap-1">
                                                Archived <x-icon name="external-link" class="size-3" />
                                            </a>
                                        @else
                                            {{ ucfirst($asset->drive_sync_status ?: 'pending') }}
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 align-top text-right">
                                        @if($asset->project)
                                            <button type="button" wire:click="retryAsset({{ $asset->id }})" class="btn btn-outline btn-xs">
                                                <x-icon name="refresh" class="size-3" /> Re-queue
                                            </button>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    @endif
</div>
