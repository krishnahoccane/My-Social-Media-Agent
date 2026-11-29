<div>
    @if (! $brand)
        <x-empty-state icon="briefcase" title="No active brand selected" description="Select a brand to configure platform posting schedules." />
    @else
        <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_380px]">
            <div class="card card-pad">
                <form wire:submit="save" class="space-y-4">
                    <div>
                        <label class="label">Platform</label>
                        <select wire:model.live="platform" class="input">
                            @foreach ($platforms as $p)
                                <option value="{{ $p->value }}">{{ $p->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="label">Preferred days <span class="text-ink-500">(comma-separated)</span></label>
                            <input type="text" wire:model="preferredDaysInput" class="input">
                        </div>
                        <div>
                            <label class="label">Preferred times <span class="text-ink-500">(HH:MM)</span></label>
                            <input type="text" wire:model="preferredTimesInput" class="input font-mono">
                        </div>
                    </div>
                    <div class="grid gap-3 sm:grid-cols-3">
                        <div><label class="label">Posts / week</label><input type="number" wire:model="postsPerWeek" class="input font-mono"></div>
                        <div><label class="label">Max / day</label><input type="number" wire:model="maxPostsPerDay" class="input font-mono"></div>
                        <div><label class="label">Min gap (hrs)</label><input type="number" wire:model="minGapHours" class="input font-mono"></div>
                    </div>
                    <div class="flex flex-wrap gap-4 text-xs text-ink-300">
                        <label class="flex items-center gap-2"><input type="checkbox" wire:model="allowWeekends" class="size-4 accent-volt-500"> Allow weekend posting</label>
                        <label class="flex items-center gap-2"><input type="checkbox" wire:model="notifyBatchReminders" class="size-4 accent-volt-500"> Batch preparation reminders</label>
                    </div>
                    <button type="submit" class="btn btn-primary">Save schedule settings</button>
                </form>
            </div>

            <div class="card card-pad">
                <h2 class="text-base font-semibold text-white mb-3">Configured platforms</h2>
                @if ($schedules->isEmpty())
                    <x-empty-state icon="clock" title="No platform schedules yet" description="Save preferences on the left to configure posting cadence for {{ $brand->name }}." />
                @else
                    <div class="space-y-2.5">
                        @foreach ($schedules as $sched)
                            <div class="rounded-xl border hairline bg-ink-950/50 p-3 text-xs">
                                <div class="flex justify-between font-medium text-white">
                                    <span>{{ $sched->platform->label() }}</span>
                                    <span class="font-mono">{{ $sched->posts_per_week }}/wk</span>
                                </div>
                                <div class="mt-1 font-mono text-[11px] text-ink-400">
                                    {{ implode(', ', $sched->preferred_times ?? []) }} ({{ $sched->timezone }})
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    @endif
</div>
