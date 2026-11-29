<div>
    @if (! $brand)
        <x-empty-state icon="briefcase" title="No active brand selected" description="Select a brand to generate and manage monthly 3-batch content schedules." />
    @else
        <div class="card card-pad mb-6">
            <form wire:submit="generateMonthBatches" class="grid gap-3 sm:grid-cols-4 items-end">
                <div>
                    <label class="label">Publishing year</label>
                    <input type="number" wire:model="year" class="input font-mono">
                </div>
                <div>
                    <label class="label">Publishing month</label>
                    <select wire:model="month" class="input font-mono">
                        @for ($m = 1; $m <= 12; $m++)
                            <option value="{{ $m }}">{{ str_pad((string) $m, 2, '0', STR_PAD_LEFT) }} · {{ \Carbon\Carbon::create(2026, $m, 1)->format('F') }}</option>
                        @endfor
                    </select>
                </div>
                <div>
                    <label class="label">Target posts / batch</label>
                    <input type="number" min="1" max="100" wire:model="targetPostCount" class="input font-mono">
                </div>
                <button type="submit" class="btn btn-primary">Generate 3 batches</button>
            </form>
        </div>

        <div class="card overflow-hidden">
            @if ($batches->isEmpty())
                <div class="card-pad">
                    <x-empty-state icon="check-square" title="No batches generated yet" description="Generate a month above to create Batch 1, Batch 2, and Batch 3 windows in {{ $brand->timezone }}." />
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Period key</th>
                                <th>Preparation</th>
                                <th>Initial approval</th>
                                <th>Finalization</th>
                                <th>Publishing</th>
                                <th>Posts</th>
                                <th>Status</th>
                                <th class="text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($batches as $batch)
                                <tr>
                                    <td class="font-mono text-xs text-volt-300">
                                        <a href="{{ route('content.batches.show', $batch) }}" class="hover:text-white">{{ $batch->publishing_period_key }}</a>
                                    </td>
                                    <td class="font-mono text-xs text-ink-400">{{ $batch->preparation_starts_at->format('M d') }}–{{ $batch->preparation_ends_at->format('M d') }}</td>
                                    <td class="font-mono text-xs text-ink-400">{{ $batch->initial_approval_starts_at->format('M d') }}–{{ $batch->initial_approval_ends_at->format('M d') }}</td>
                                    <td class="font-mono text-xs text-ink-400">{{ $batch->finalization_starts_at->format('M d') }}–{{ $batch->finalization_ends_at->format('M d') }}</td>
                                    <td class="font-mono text-xs text-white">{{ $batch->publishing_starts_at->format('M d') }}–{{ $batch->publishing_ends_at->format('M d') }}</td>
                                    <td class="font-mono text-xs">{{ $batch->entries_count }} / {{ $batch->target_post_count }}</td>
                                    <td><span class="badge {{ \App\Support\UiHelper::statusBadgeClass($batch->status->value) }}">{{ $batch->status->label() }}</span></td>
                                    <td class="text-right">
                                        <a href="{{ route('content.batches.show', $batch) }}" class="btn btn-ghost btn-sm">Open</a>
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
