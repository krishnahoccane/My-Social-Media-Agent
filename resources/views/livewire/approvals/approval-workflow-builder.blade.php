<div class="space-y-6">
    <x-page-header
        eyebrow="{{ $organization->name . ' · Approval Engine' }}"
        title="Approval Workflows"
        subtitle="Configure single-step, two-step, or multi-stage sequential and parallel approval pipelines."
    >
        <x-slot:actions>
            <a href="{{ route('approvals.index') }}" class="btn btn-outline btn-sm">Back to Approvals</a>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-6 xl:grid-cols-[420px_minmax(0,1fr)]">
        <form wire:submit="createWorkflow" class="card card-pad space-y-4 h-fit">
            <h2 class="text-base font-semibold text-white">Create Approval Workflow</h2>

            <div>
                <label class="label">Workflow Name</label>
                <input type="text" wire:model="name" class="input" placeholder="e.g. Two-Step Internal + Client Approval">
                @error('name') <p class="mt-1 text-xs text-coral-400">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="label">Description</label>
                <textarea wire:model="description" rows="2" class="input"></textarea>
            </div>

            <div class="space-y-2 text-sm text-ink-200">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" wire:model="isDefault" class="rounded border-white/20 bg-surface-900">
                    <span>Set as default workflow</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" wire:model="allowSelfApproval" class="rounded border-white/20 bg-surface-900">
                    <span>Allow submitter self-approval</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" wire:model="requiresClientApproval" class="rounded border-white/20 bg-surface-900">
                    <span>Requires external client approval</span>
                </label>
            </div>

            <div class="border-t hairline pt-4 space-y-3">
                <div class="flex items-center justify-between">
                    <span class="eyebrow">Stages</span>
                    <button type="button" wire:click="addStage" class="btn btn-outline btn-sm text-xs">+ Add Stage</button>
                </div>

                @foreach($stages as $idx => $stage)
                    <div class="p-3 rounded-lg bg-ink-900 border hairline space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-semibold text-volt-300">Stage {{ $idx + 1 }}</span>
                            @if(count($stages) > 1)
                                <button type="button" wire:click="removeStage({{ $idx }})" class="text-xs text-coral-400">Remove</button>
                            @endif
                        </div>

                        <input type="text" wire:model="stages.{{ $idx }}.name" class="input py-1.5 text-xs" placeholder="Stage name">

                        <div class="grid grid-cols-2 gap-2">
                            <select wire:model="stages.{{ $idx }}.execution_mode" class="input py-1.5 text-xs">
                                <option value="sequential">Sequential</option>
                                <option value="parallel">Parallel</option>
                            </select>
                            <select wire:model="stages.{{ $idx }}.approval_rule" class="input py-1.5 text-xs">
                                <option value="all">All Reviewers</option>
                                <option value="any_one">Any One Reviewer</option>
                            </select>
                        </div>

                        <label class="flex items-center gap-2 text-xs text-ink-300 cursor-pointer">
                            <input type="checkbox" wire:model="stages.{{ $idx }}.is_client_stage" class="rounded border-white/20 bg-surface-900">
                            <span>External Client Stage</span>
                        </label>
                    </div>
                @endforeach
            </div>

            <button type="submit" class="btn btn-primary w-full">Save Workflow</button>
        </form>

        <div class="space-y-4">
            @forelse($workflows as $wf)
                <div class="card card-pad space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h3 class="text-base font-semibold text-white">{{ $wf->name }}</h3>
                            <p class="text-xs text-ink-400">{{ $wf->brand ? $wf->brand->name : 'Organization Default' }}</p>
                        </div>
                        <div class="flex items-center gap-2">
                            @if($wf->is_default)
                                <span class="badge badge-volt">Default</span>
                            @endif
                            <button type="button" wire:click="toggleActive({{ $wf->id }})" class="badge {{ $wf->is_active ? 'badge-mint' : 'badge-ink' }}">
                                {{ $wf->is_active ? 'Active' : 'Inactive' }}
                            </button>
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        @foreach($wf->stages as $st)
                            <div class="px-3 py-1.5 rounded bg-ink-900 border hairline text-xs text-ink-200">
                                {{ $st->stage_order }}. {{ $st->name }}
                                <span class="text-ink-500">({{ $st->execution_mode }} · {{ $st->approval_rule }})</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @empty
                <div class="card card-pad text-center py-12 text-ink-400 text-sm">No approval workflows configured yet.</div>
            @endforelse
        </div>
    </div>
</div>
