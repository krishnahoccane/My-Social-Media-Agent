<div>
    @if (! $brand)
        <x-empty-state icon="briefcase" title="No active brand selected" description="Select a brand to plan and view its content calendar." />
    @else
        <x-page-header
            :eyebrow="$brand->name . ' · ' . $brand->timezone"
            title="Content"
            accent="calendar"
            :subtitle="'Showing ' . $rangeStart->format('M d, Y') . ' – ' . $rangeEnd->format('M d, Y')"
        >
            <x-slot:actions>
                <button type="button" wire:click="$toggle('showAiGenerator')" class="btn btn-outline btn-sm">
                    <x-icon name="sparkles" class="size-3.5 text-volt-300" /> AI Plan Generator
                </button>
                <button type="button" wire:click="openEntryForm" class="btn btn-primary btn-sm">
                    <x-icon name="plus" class="size-3.5" /> New Entry
                </button>
            </x-slot:actions>
        </x-page-header>

        {{-- AI Plan Generator & Preview --}}
        @if ($showAiGenerator)
            <div class="card glow-border card-pad mb-6">
                <div class="flex items-center justify-between mb-3">
                    <div>
                        <h2 class="text-base font-semibold text-white">AI Content Plan Generator</h2>
                        <p class="text-xs text-ink-400">Generates reviewable proposals using brand context, pillars, and Phase 3 research.</p>
                    </div>
                    <button type="button" wire:click="$set('showAiGenerator', false)" class="btn btn-ghost btn-sm"><x-icon name="x" class="size-4" /></button>
                </div>

                @if ($aiError)
                    <x-notice tone="coral" class="mb-3">{{ $aiError }}</x-notice>
                @endif

                <form wire:submit="generateAiPlan" class="grid gap-3 sm:grid-cols-4">
                    <div class="sm:col-span-4">
                        <label class="label">Planning prompt</label>
                        <textarea wire:model="aiPrompt" rows="2" class="input"></textarea>
                    </div>
                    <div>
                        <label class="label">Target batch (optional)</label>
                        <select wire:model="aiBatchId" class="input">
                            <option value="">Auto / Upcoming</option>
                            @foreach ($batches as $b)
                                <option value="{{ $b->id }}">{{ $b->publishing_period_key }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="label">Entries count</label>
                        <input type="number" min="1" max="20" wire:model="aiPostCount" class="input font-mono">
                    </div>
                    <div class="flex items-end">
                        <label class="flex items-center gap-2 text-xs text-ink-300 pb-2.5">
                            <input type="checkbox" wire:model="aiIncludeResearch" class="size-4 accent-volt-500"> Include Phase 3 research
                        </label>
                    </div>
                    <div class="flex items-end justify-end">
                        <button type="submit" class="btn btn-primary w-full" wire:loading.attr="disabled">Generate proposal</button>
                    </div>
                </form>

                @if (! empty($proposedEntries))
                    <div class="mt-5 border-t hairline pt-4">
                        <div class="flex items-center justify-between mb-3">
                            <span class="text-sm font-semibold text-white">Proposed entries ({{ count($proposedEntries) }})</span>
                            <button type="button" wire:click="acceptAllProposals" class="btn btn-primary btn-sm">Accept all to calendar</button>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="table">
                                <thead><tr><th>Date</th><th>Title</th><th>Platform</th><th>Format</th><th>Rationale</th></tr></thead>
                                <tbody>
                                    @foreach ($proposedEntries as $prop)
                                        <tr>
                                            <td class="font-mono text-xs">{{ $prop['planned_publish_date'] }} {{ $prop['planned_publish_time'] }}</td>
                                            <td class="font-medium text-white">{{ $prop['title'] }}</td>
                                            <td class="text-xs">{{ $prop['platform'] }}</td>
                                            <td class="text-xs">{{ $prop['content_format'] }}</td>
                                            <td class="text-xs text-ink-400">{{ \Illuminate\Support\Str::limit($prop['strategic_reason'], 80) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif
            </div>
        @endif

        {{-- Entry Editor --}}
        @if ($showEntryForm)
            <div class="card card-pad mb-6">
                <h2 class="text-base font-semibold text-white mb-4">{{ $editingEntryId ? 'Edit planned entry' : 'New planned entry' }}</h2>
                <form wire:submit="saveEntry" class="grid gap-3 sm:grid-cols-3">
                    <div class="sm:col-span-2">
                        <label class="label">Title</label>
                        <input type="text" wire:model="title" class="input">
                        @error('title') <p class="mt-1 text-xs text-coral-400">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label">Planning status</label>
                        <select wire:model="planningStatus" class="input">
                            @foreach ($statuses as $st)
                                <option value="{{ $st->value }}">{{ $st->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="label">Platform</label>
                        <select wire:model="platform" class="input">
                            @foreach ($platforms as $p)
                                <option value="{{ $p->value }}">{{ $p->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="label">Format</label>
                        <select wire:model="contentFormat" class="input">
                            @foreach ($formats as $f)
                                <option value="{{ $f->value }}">{{ $f->label() }}</option>
                            @endforeach
                        </select>
                        @error('contentFormat') <p class="mt-1 text-xs text-coral-400">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label">Content pillar</label>
                        <select wire:model="contentPillarId" class="input">
                            <option value="">Unassigned</option>
                            @foreach ($pillars as $pil)
                                <option value="{{ $pil->id }}">{{ $pil->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="label">Publish date</label>
                        <input type="date" wire:model="plannedPublishDate" class="input font-mono">
                    </div>
                    <div>
                        <label class="label">Publish time</label>
                        <input type="time" wire:model="plannedPublishTime" class="input font-mono">
                    </div>
                    <div>
                        <label class="label">Batch</label>
                        <select wire:model="contentBatchId" class="input">
                            <option value="">Unassigned</option>
                            @foreach ($batches as $b)
                                <option value="{{ $b->id }}">{{ $b->publishing_period_key }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-3">
                        <label class="label">Creative brief / idea</label>
                        <textarea wire:model="creativeBrief" rows="2" class="input"></textarea>
                    </div>
                    <div class="sm:col-span-3 flex justify-end gap-2">
                        <button type="button" wire:click="$set('showEntryForm', false)" class="btn btn-ghost btn-sm">Cancel</button>
                        <button type="submit" class="btn btn-primary btn-sm">Save entry</button>
                    </div>
                </form>
            </div>
        @endif

        {{-- Calendar Toolbar & Views --}}
        <div class="card overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b hairline p-4">
                <div class="flex items-center gap-1.5">
                    <button type="button" wire:click="navigateDate(-1)" class="btn btn-ghost btn-sm !p-1.5" aria-label="Previous"><x-icon name="chevron-left" class="size-4" /></button>
                    <span class="font-mono text-xs text-white px-2">{{ $anchor->format('M Y') }}</span>
                    <button type="button" wire:click="navigateDate(1)" class="btn btn-ghost btn-sm !p-1.5" aria-label="Next"><x-icon name="chevron-right" class="size-4" /></button>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <input type="search" wire:model.live.debounce.300ms="search" class="input !w-44 !py-1.5 text-xs" placeholder="Search entries...">
                    <select wire:model.live="platformFilter" class="input !w-36 !py-1.5 text-xs">
                        <option value="">All platforms</option>
                        @foreach ($platforms as $p)
                            <option value="{{ $p->value }}">{{ $p->label() }}</option>
                        @endforeach
                    </select>
                    <select wire:model.live="statusFilter" class="input !w-36 !py-1.5 text-xs">
                        <option value="">All statuses</option>
                        @foreach ($statuses as $st)
                            <option value="{{ $st->value }}">{{ $st->label() }}</option>
                        @endforeach
                    </select>
                    <div class="flex rounded-xl border hairline bg-ink-950/60 p-0.5">
                        @foreach (['month' => 'Month', 'week' => 'Week', 'day' => 'Day', 'list' => 'List'] as $mode => $label)
                            <button type="button" wire:click="setViewMode('{{ $mode }}')" class="rounded-lg px-2.5 py-1 text-xs font-medium {{ $viewMode === $mode ? 'bg-volt-500 text-white' : 'text-ink-400 hover:text-white' }}">
                                {{ $label }}
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>

            @if ($viewMode === 'month')
                @php
                    $gridStart = $rangeStart->copy()->startOfWeek();
                    $gridEnd = $rangeEnd->copy()->endOfWeek();
                    $byDate = $entries->groupBy(fn ($e) => $e->planned_publish_date->toDateString());
                @endphp
                <div class="grid grid-cols-7 border-b hairline text-center font-mono text-[11px] uppercase tracking-wider text-ink-400">
                    @foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $dow)
                        <div class="py-2.5">{{ $dow }}</div>
                    @endforeach
                </div>
                <div class="grid grid-cols-7 divide-x divide-y divide-white/[0.04]">
                    @for ($d = $gridStart->copy(); $d->lte($gridEnd); $d->addDay())
                        @php $dayKey = $d->toDateString(); $dayItems = $byDate->get($dayKey, collect()); @endphp
                        <div class="min-h-28 p-2 {{ $d->month !== $anchor->month ? 'opacity-40' : '' }}">
                            <div class="mb-1.5 font-mono text-[11px] {{ $dayKey === now($brand->timezone ?: 'UTC')->toDateString() ? 'text-volt-300 font-semibold' : 'text-ink-500' }}">
                                {{ $d->day }}
                            </div>
                            <div class="space-y-1">
                                @foreach ($dayItems as $item)
                                    <div class="group flex items-center justify-between gap-1 rounded-lg border border-white/[0.06] bg-ink-950/80 px-2 py-1 text-[11px] text-ink-200 hover:border-volt-500/40">
                                        <a href="{{ route('content.calendar.entry', $item) }}" class="truncate flex-1 min-w-0">
                                            <span class="font-mono text-volt-300">{{ $item->platform->value }}</span> · {{ $item->title }}
                                        </a>
                                        <button
                                            type="button"
                                            wire:click="$dispatch('open-delete-calendar-entry', { entryId: {{ $item->id }} })"
                                            title="Delete entry"
                                            class="opacity-0 group-hover:opacity-100 text-ink-500 hover:text-coral-400 shrink-0 transition"
                                        >
                                            <x-icon name="trash" class="size-3" />
                                        </button>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endfor
                </div>
            @else
                @if ($entries->isEmpty())
                    <div class="card-pad">
                        <x-empty-state icon="calendar" title="No planned entries in this view" description="Create a planned entry or generate a content plan with AI." />
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="table">
                            <thead><tr><th>Date</th><th>Title</th><th>Platform</th><th>Format</th><th>Status</th><th class="text-right">Actions</th></tr></thead>
                            <tbody>
                                @foreach ($entries as $entry)
                                    <tr>
                                        <td class="font-mono text-xs text-ink-300">{{ $entry->planned_publish_date->format('M d, Y') }} {{ $entry->planned_publish_time }}</td>
                                        <td class="font-medium text-white"><a href="{{ route('content.calendar.entry', $entry) }}" class="hover:text-volt-300">{{ $entry->title }}</a></td>
                                        <td class="text-xs text-ink-300">{{ $entry->platform->label() }}</td>
                                        <td class="text-xs text-ink-400">{{ $entry->content_format->label() }}</td>
                                        <td><span class="badge {{ \App\Support\UiHelper::statusBadgeClass($entry->planning_status->value) }}">{{ $entry->planning_status->label() }}</span></td>
                                        <td class="text-right whitespace-nowrap">
                                            <button type="button" wire:click="openEntryForm({{ $entry->id }})" class="btn btn-ghost btn-sm">Edit</button>
                                            <button type="button" wire:click="duplicateEntry({{ $entry->id }})" class="btn btn-ghost btn-sm">Duplicate</button>
                                            <button type="button" wire:click="$dispatch('open-delete-calendar-entry', { entryId: {{ $entry->id }} })" class="btn btn-ghost btn-sm text-coral-400 hover:text-coral-300">Delete</button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            @endif
        </div>
    @endif

    <livewire:content.delete-calendar-entry-modal />
</div>
