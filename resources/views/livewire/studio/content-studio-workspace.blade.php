<div class="space-y-6">
    <x-page-header
        eyebrow="{{ $project->brand->name . ' · ' . $project->platform->label() . ' · ' . $project->content_format->label() }}"
        :title="$project->title"
        :subtitle="$project->topic ?: 'AI Content Studio Workspace'"
    >
        <x-slot:actions>
            @php($latestStudioApproval = $project->approvalSubmissions()->first())
            @if($latestStudioApproval)
                <a href="{{ route('approvals.review', $latestStudioApproval) }}" class="btn btn-outline btn-sm">
                    <x-icon name="check-circle" class="size-3.5" /> Approval: {{ $latestStudioApproval->status->label() }}
                </a>
            @else
                <form method="POST" action="{{ route('approvals.submit-studio', $project) }}" class="inline">
                    @csrf
                    <button type="submit" class="btn btn-primary btn-sm">
                        <x-icon name="send" class="size-3.5" /> Submit for Approval
                    </button>
                </form>
            @endif
            <a href="{{ route('studio.index') }}" class="btn btn-outline btn-sm">All Projects</a>
            @if($project->calendarEntry)
                <a href="{{ route('content.calendar.entry', $project->calendarEntry) }}" class="btn btn-outline btn-sm">
                    <x-icon name="calendar" class="size-3.5" /> View Calendar Entry
                </a>
            @endif
        </x-slot:actions>
    </x-page-header>

    @if($errorMessage)
        <x-notice tone="danger" title="Operation error">{{ $errorMessage }}</x-notice>
    @endif

    {{-- Workspace Tabs + Calendar Attach Bar --}}
    <div class="card card-pad flex flex-wrap items-center justify-between gap-4">
        <div class="flex flex-wrap items-center gap-2">
            @foreach([
                'copy' => ['label' => 'Copy & Variations', 'count' => $project->variations->count()],
                'brief' => ['label' => 'Creative Brief', 'count' => $project->brief ? 1 : 0],
                'images' => ['label' => 'Images & Assets', 'count' => $project->assets->count()],
                'carousel' => ['label' => 'Carousel Studio', 'count' => $project->carousel?->slides->count() ?? 0],
                'storyboard' => ['label' => 'Reels & Storyboard', 'count' => $project->storyboard?->scenes->count() ?? 0],
            ] as $tabKey => $tabMeta)
                <button
                    type="button"
                    wire:click="setTab('{{ $tabKey }}')"
                    class="btn btn-sm {{ $activeTab === $tabKey ? 'btn-primary' : 'btn-outline' }}"
                >
                    {{ $tabMeta['label'] }}
                    <span class="ml-1 opacity-75">({{ $tabMeta['count'] }})</span>
                </button>
            @endforeach
        </div>

        <div class="flex items-center gap-2">
            <select wire:model="attachCalendarEntryId" class="input py-1.5 text-xs w-56">
                <option value="">Attach to Calendar Entry...</option>
                @foreach($calendarEntries as $entry)
                    <option value="{{ $entry->id }}">
                        {{ $entry->planned_publish_date->format('M d') }} · {{ \Illuminate\Support\Str::limit($entry->title, 28) }}
                    </option>
                @endforeach
            </select>
            <button type="button" wire:click="attachToCalendar" class="btn btn-outline btn-sm">
                Attach
            </button>
        </div>
    </div>

    {{-- TAB 1: COPY & VARIATIONS --}}
    @if($activeTab === 'copy')
        <div class="grid gap-6 xl:grid-cols-[340px_minmax(0,1fr)]">
            <div class="card card-pad h-fit space-y-4">
                <h2 class="text-base font-semibold text-white">Generate Copy Variations</h2>
                <div>
                    <label class="label">Variation Type</label>
                    <select wire:model="variationType" class="input">
                        <option value="hook">Hooks</option>
                        <option value="short_caption">Short Caption</option>
                        <option value="medium_caption">Medium Caption</option>
                        <option value="long_caption">Long Caption</option>
                        <option value="cta_only">CTA Options</option>
                        <option value="hashtag_set">Hashtag Set</option>
                        <option value="video_script_caption">Video Script Caption</option>
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="label">Count</label>
                        <input type="number" wire:model="variationCount" min="1" max="5" class="input">
                    </div>
                    <div>
                        <label class="label">Language</label>
                        <input type="text" wire:model="language" class="input" placeholder="en">
                    </div>
                </div>

                <div>
                    <label class="label">Extra Instructions (optional)</label>
                    <textarea wire:model="copyInstructions" rows="3" class="input" placeholder="Focus on urgency, founder story, or product benefit..."></textarea>
                </div>

                <button type="button" wire:click="generateCopy" wire:loading.attr="disabled" class="btn btn-primary w-full">
                    <x-icon name="sparkles" class="size-4" /> Generate Variations
                </button>
            </div>

            <div class="space-y-4">
                @forelse($project->variations as $variation)
                    <div class="card card-pad space-y-3 {{ $variation->is_selected ? 'border-volt-400/60' : '' }}">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span class="badge badge-ink">{{ str_replace('_', ' ', $variation->variation_type) }}</span>
                                <span class="text-xs text-ink-500">v{{ $variation->version_number }} · {{ $variation->language }}</span>
                                @if($variation->is_selected)
                                    <span class="badge badge-volt">Selected</span>
                                @endif
                            </div>

                            <div class="flex flex-wrap items-center gap-1.5">
                                @if(!$variation->is_selected)
                                    <button type="button" wire:click="selectVariation({{ $variation->id }})" class="btn btn-outline btn-sm">Select</button>
                                @endif
                                @foreach(['shorten' => 'Shorter', 'expand' => 'Expand', 'conversational' => 'Casual', 'professional' => 'Professional', 'improve_hook' => 'Improve Hook'] as $actionKey => $actionLabel)
                                    <button type="button" wire:click="transformVariation({{ $variation->id }}, '{{ $actionKey }}')" class="btn btn-outline btn-sm text-xs">
                                        {{ $actionLabel }}
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        @if($variation->hook)
                            <div class="text-sm font-semibold text-volt-300">{{ $variation->hook }}</div>
                        @endif
                        <p class="text-sm text-ink-100 whitespace-pre-line">{{ $variation->primary_text }}</p>
                        @if($variation->cta)
                            <div class="text-xs text-ink-300"><span class="text-ink-500">CTA:</span> {{ $variation->cta }}</div>
                        @endif
                        @if(!empty($variation->hashtags))
                            <div class="text-xs text-ink-400">{{ implode(' ', $variation->hashtags) }}</div>
                        @endif
                    </div>
                @empty
                    <div class="card card-pad text-center py-12 text-ink-400 text-sm">
                        No copy variations yet. Generate your first set on the left.
                    </div>
                @endforelse
            </div>
        </div>
    @endif

    {{-- TAB 2: CREATIVE BRIEF --}}
    @if($activeTab === 'brief')
        <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_340px]">
            <div class="card card-pad space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-semibold text-white">Creative Brief</h2>
                    <button type="button" wire:click="generateBrief" wire:loading.attr="disabled" class="btn btn-outline btn-sm">
                        <x-icon name="sparkles" class="size-3.5" /> Generate with AI
                    </button>
                </div>

                <div>
                    <label class="label">Key Message</label>
                    <textarea wire:model="briefKeyMessage" rows="2" class="input"></textarea>
                </div>
                <div>
                    <label class="label">Creative Direction</label>
                    <textarea wire:model="briefCreativeDirection" rows="3" class="input"></textarea>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="label">Visual Mood</label>
                        <input type="text" wire:model="briefVisualMood" class="input">
                    </div>
                    <div>
                        <label class="label">Text Overlay</label>
                        <input type="text" wire:model="briefTextOverlay" class="input">
                    </div>
                </div>
                <div>
                    <label class="label">Call To Action (CTA)</label>
                    <input type="text" wire:model="briefCta" class="input">
                </div>

                <div class="flex justify-end">
                    <button type="button" wire:click="saveBrief" class="btn btn-primary btn-sm">
                        <x-icon name="save" class="size-3.5" /> Save Brief Revision
                    </button>
                </div>
            </div>

            <div class="card card-pad space-y-3 h-fit">
                <h3 class="text-sm font-semibold text-white">Brief Revisions</h3>
                @if($project->brief && $project->brief->revisions->isNotEmpty())
                    <ol class="space-y-3 text-xs">
                        @foreach($project->brief->revisions as $rev)
                            <li class="border-l border-white/10 pl-3">
                                <div class="text-ink-200 font-medium">Revision #{{ $rev->revision_number }}</div>
                                <div class="text-ink-500">{{ $rev->created_at?->diffForHumans() }}</div>
                            </li>
                        @endforeach
                    </ol>
                @else
                    <p class="text-xs text-ink-500">No saved revisions yet.</p>
                @endif
            </div>
        </div>
    @endif

    {{-- TAB 3: IMAGE GENERATION & ASSETS --}}
    @if($activeTab === 'images')
        <div class="grid gap-6 xl:grid-cols-[360px_minmax(0,1fr)]">
            <div class="card card-pad h-fit space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-semibold text-white">AI Image Generation</h2>
                    <span class="badge {{ $imageConfig['capable'] ? 'badge-volt' : 'badge-ink' }}">
                        {{ $imageConfig['capable'] ? $imageConfig['provider'] : 'Unavailable' }}
                    </span>
                </div>

                @if(!$imageConfig['capable'])
                    <x-notice tone="neutral" title="Image generation unavailable">
                        {{ $imageConfig['reason'] ?? 'Configure an image-capable provider in Image Provider Settings.' }}
                    </x-notice>
                @endif

                <div>
                    <div class="flex items-center justify-between gap-2 mb-1">
                        <label class="label mb-0">Visual Prompt</label>
                        <button
                            type="button"
                            wire:click="generatePinToPinPrompt"
                            wire:loading.attr="disabled"
                            class="text-xs text-volt-300 hover:text-volt-200 inline-flex items-center gap-1 font-medium"
                        >
                            <x-icon name="sparkles" class="size-3" />
                            <span wire:loading.remove wire:target="generatePinToPinPrompt">AI Pin-to-Pin Prompt</span>
                            <span wire:loading wire:target="generatePinToPinPrompt">Generating...</span>
                        </button>
                    </div>
                    <textarea wire:model="imagePrompt" rows="6" class="input" placeholder="Describe composition, subject, lighting, textures, brand colors, and negative space..."></textarea>
                </div>

                <div>
                    <label class="label">Negative Prompt (optional)</label>
                    <input type="text" wire:model="negativePrompt" class="input" placeholder="e.g. text watermarks, blurry, low contrast">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="label">Aspect Ratio</label>
                        <select wire:model="aspectRatio" class="input">
                            <option value="1:1">1:1 (Square)</option>
                            <option value="4:5">4:5 (Portrait)</option>
                            <option value="16:9">16:9 (Landscape)</option>
                            <option value="9:16">9:16 (Vertical)</option>
                        </select>
                    </div>
                    <div>
                        <label class="label">Variations</label>
                        <input type="number" wire:model="imageCount" min="1" max="4" class="input">
                    </div>
                </div>

                <button type="button" wire:click="queueImageGeneration" @disabled(!$imageConfig['capable']) class="btn btn-primary w-full disabled:opacity-50">
                    <x-icon name="image" class="size-4" /> Queue Image Generation
                </button>
                <div class="text-center">
                    <a href="{{ route('studio.image-queue') }}" class="text-xs text-volt-300 hover:underline inline-flex items-center gap-1">
                        <x-icon name="clock" class="size-3" /> Monitor Image Queue & Retry Failed Jobs
                    </a>
                </div>
            </div>

            <div class="space-y-4">
                @if($project->assets->isEmpty())
                    <div class="card card-pad text-center py-12 text-ink-400 text-sm">
                        No generated or attached assets for this project yet.
                    </div>
                @else
                    <div class="grid gap-4 sm:grid-cols-2">
                        @foreach($project->assets as $asset)
                            <x-studio.asset-card :asset="$asset" />
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    @endif

    {{-- TAB 4: CAROUSEL STUDIO --}}
    @if($activeTab === 'carousel')
        <div class="space-y-4">
            <div class="card card-pad flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold text-white">Carousel Slide Planner</h2>
                    <p class="text-xs text-ink-400">Structure slide-by-slide headlines, body copy, and visual prompts.</p>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" wire:click="generateCarouselOutline" wire:loading.attr="disabled" class="btn btn-primary btn-sm">
                        <x-icon name="sparkles" class="size-3.5" /> Generate Outline with AI
                    </button>
                    <button type="button" wire:click="addCarouselSlide" class="btn btn-outline btn-sm">
                        <x-icon name="plus" class="size-3.5" /> Add Slide
                    </button>
                </div>
            </div>

            @if($project->carousel && $project->carousel->slides->isNotEmpty())
                <div class="grid gap-4 md:grid-cols-2">
                    @foreach($project->carousel->slides as $slide)
                        <div class="card card-pad space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="badge badge-ink">Slide {{ $slide->slide_number }}</span>
                                <button type="button" wire:click="deleteCarouselSlide({{ $slide->id }})" class="text-xs text-coral-400 hover:text-coral-300">Delete</button>
                            </div>
                            <h4 class="text-sm font-semibold text-white">{{ $slide->headline ?: 'Untitled Slide' }}</h4>
                            <p class="text-xs text-ink-200">{{ $slide->body_copy }}</p>
                            @if($slide->image_prompt)
                                <p class="text-[11px] text-ink-400 pt-2 border-t hairline">Visual: {{ $slide->image_prompt }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            @else
                <div class="card card-pad text-center py-12 text-ink-400 text-sm">
                    No carousel slides yet. Generate an outline with AI or add slides manually.
                </div>
            @endif
        </div>
    @endif

    {{-- TAB 5: REELS & STORYBOARD --}}
    @if($activeTab === 'storyboard')
        <div class="space-y-4">
            <div class="card card-pad flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold text-white">Reels & Short-Video Storyboard</h2>
                    <p class="text-xs text-ink-400">Plan hooks, scene timings, voiceover scripts, and on-screen text (script & planning workspace).</p>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" wire:click="generateStoryboard" wire:loading.attr="disabled" class="btn btn-primary btn-sm">
                        <x-icon name="sparkles" class="size-3.5" /> Generate Script & Storyboard
                    </button>
                    <button type="button" wire:click="addStoryboardScene" class="btn btn-outline btn-sm">
                        <x-icon name="plus" class="size-3.5" /> Add Scene
                    </button>
                </div>
            </div>

            @if($project->storyboard)
                @if($project->storyboard->hook_line || $project->storyboard->full_script)
                    <div class="card card-pad space-y-2">
                        @if($project->storyboard->hook_line)
                            <div class="text-sm font-semibold text-volt-300">Hook: {{ $project->storyboard->hook_line }}</div>
                        @endif
                        @if($project->storyboard->full_script)
                            <p class="text-xs text-ink-200 whitespace-pre-line">{{ $project->storyboard->full_script }}</p>
                        @endif
                    </div>
                @endif

                <div class="space-y-3">
                    @foreach($project->storyboard->scenes as $scene)
                        <div class="card card-pad space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="badge badge-ink">Scene {{ $scene->scene_number }} · {{ $scene->duration_seconds }}s</span>
                                <button type="button" wire:click="deleteStoryboardScene({{ $scene->id }})" class="text-xs text-red-400 hover:text-red-300">Delete</button>
                            </div>
                            <p class="text-sm text-white">{{ $scene->visual_description }}</p>
                            @if($scene->voiceover)
                                <p class="text-xs text-ink-300"><span class="text-ink-500">VO:</span> {{ $scene->voiceover }}</p>
                            @endif
                            @if($scene->on_screen_text)
                                <p class="text-xs text-volt-300"><span class="text-ink-500">On-screen:</span> {{ $scene->on_screen_text }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            @else
                <div class="card card-pad text-center py-12 text-ink-400 text-sm">
                    No storyboard yet. Generate a reel script & scenes with AI or add a scene manually.
                </div>
            @endif
        </div>
    @endif
</div>
