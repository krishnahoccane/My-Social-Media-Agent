<div class="space-y-6">
    <x-page-header
        eyebrow="{{ $submission->brand->name . ' · Submission #' . $submission->submission_number }}"
        :title="$submission->title"
        subtitle="Immutable snapshot review workspace. Reviewers cannot silently alter submitted creative content."
    >
        <x-slot:actions>
            <span class="badge {{ \App\Support\UiHelper::statusBadgeClass($submission->status->value) }}">
                {{ $submission->status->label() }}
            </span>
            <a href="{{ route('approvals.index') }}" class="btn btn-outline btn-sm">Back to Approvals</a>
        </x-slot:actions>
    </x-page-header>

    @if($errorMessage)
        <x-notice tone="danger" title="Action blocked">{{ $errorMessage }}</x-notice>
    @endif

    <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_380px]">
        {{-- Left Column: Immutable Snapshot Preview + Annotations + Comments --}}
        <div class="space-y-6">
            {{-- Snapshot Version Switcher --}}
            <div class="card card-pad flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2">
                    <span class="eyebrow">Snapshot Version:</span>
                    <select wire:model.live="selectedSnapshotId" class="input py-1 text-xs w-48">
                        @foreach($submission->snapshots as $snap)
                            <option value="{{ $snap->id }}">v{{ $snap->version_number }} · {{ $snap->created_at->format('M d H:i') }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="text-xs text-ink-400">
                    {{ strtoupper($activeSnapshot->platform ?? $submission->platform->value) }} ·
                    {{ $activeSnapshot->planned_publish_date ?? 'Unscheduled' }}
                </div>
            </div>

            {{-- Creative Preview --}}
            @if($activeSnapshot)
                <div class="card card-pad space-y-4">
                    <h2 class="text-base font-semibold text-white">Submitted Creative Preview (Read-Only Snapshot v{{ $activeSnapshot->version_number }})</h2>
                    @if($activeSnapshot->headline)
                        <div><div class="eyebrow">Headline</div><div class="text-sm font-semibold text-white mt-1">{{ $activeSnapshot->headline }}</div></div>
                    @endif
                    @if($activeSnapshot->hook)
                        <div><div class="eyebrow">Hook</div><div class="text-sm text-volt-300 mt-1">{{ $activeSnapshot->hook }}</div></div>
                    @endif
                    <div>
                        <div class="eyebrow">Caption</div>
                        <p class="text-sm text-ink-100 whitespace-pre-line mt-1">{{ $activeSnapshot->caption ?: '—' }}</p>
                    </div>
                    @if($activeSnapshot->cta)
                        <div><div class="eyebrow">CTA</div><div class="text-sm text-ink-200 mt-1">{{ $activeSnapshot->cta }}</div></div>
                    @endif
                    @if(!empty($activeSnapshot->hashtags))
                        <div class="text-xs text-ink-400">{{ implode(' ', $activeSnapshot->hashtags) }}</div>
                    @endif
                    @if(!empty($activeSnapshot->carousel_snapshot))
                        <div class="border-t hairline pt-4 space-y-2">
                            <div class="eyebrow">Carousel Slides ({{ count($activeSnapshot->carousel_snapshot) }})</div>
                            <div class="grid gap-3 sm:grid-cols-2">
                                @foreach($activeSnapshot->carousel_snapshot as $slide)
                                    <div class="p-3 rounded bg-ink-900 border hairline text-xs space-y-1">
                                        <div class="text-volt-300 font-medium">Slide {{ $slide['slide_number'] ?? '' }}</div>
                                        <div class="text-white font-semibold">{{ $slide['headline'] ?? '' }}</div>
                                        <div class="text-ink-300">{{ $slide['body_copy'] ?? '' }}</div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            @endif

            {{-- Visual Annotations --}}
            <div class="card card-pad space-y-4">
                <h3 class="text-base font-semibold text-white">Visual Annotations</h3>
                <div class="grid gap-3 sm:grid-cols-4">
                    <input type="number" step="1" min="0" max="100" wire:model="annotationX" class="input text-xs" placeholder="X %">
                    <input type="number" step="1" min="0" max="100" wire:model="annotationY" class="input text-xs" placeholder="Y %">
                    <input type="text" wire:model="annotationNote" class="input text-xs sm:col-span-2" placeholder="Pin annotation note at X%, Y%...">
                </div>
                <div class="flex justify-end">
                    <button type="button" wire:click="addAnnotation" class="btn btn-outline btn-sm">Add Annotation Marker</button>
                </div>
                @if($submission->annotations->isNotEmpty())
                    <div class="space-y-2 pt-2 border-t hairline">
                        @foreach($submission->annotations as $ann)
                            <div class="text-xs p-2.5 rounded bg-ink-900 border hairline flex items-center justify-between gap-2">
                                <div>
                                    <span class="badge badge-ink mr-2">{{ $ann->x_percent }}%, {{ $ann->y_percent }}%</span>
                                    <span class="text-ink-100">{{ $ann->note }}</span>
                                </div>
                                <span class="text-ink-500">{{ $ann->author?->name ?? $ann->author_client_name ?? 'Reviewer' }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Threaded Collaboration Comments --}}
            <div class="card card-pad space-y-4">
                <h3 class="text-base font-semibold text-white">Collaboration & Feedback</h3>

                <div class="space-y-3">
                    @forelse($submission->comments as $comment)
                        <div class="p-3 rounded-lg bg-ink-900 border hairline space-y-2">
                            <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                                <div class="flex items-center gap-2">
                                    <span class="font-semibold text-white">{{ $comment->authorDisplayName() }}</span>
                                    <span class="badge {{ $comment->visibility === 'internal' ? 'badge-ink' : 'badge-volt' }}">
                                        {{ $comment->visibility === 'internal' ? 'Internal Only' : 'Client Visible' }}
                                    </span>
                                    <span class="text-ink-500">{{ $comment->element_type }}</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <button type="button" wire:click="toggleResolveComment({{ $comment->id }})" class="text-xs {{ $comment->is_resolved ? 'text-mint-400' : 'text-ink-400' }}">
                                        {{ $comment->is_resolved ? 'Resolved' : 'Mark Resolved' }}
                                    </button>
                                    <button type="button" wire:click="$set('replyToCommentId', {{ $comment->id }})" class="text-xs text-volt-300">Reply</button>
                                </div>
                            </div>
                            <p class="text-sm text-ink-200">{{ $comment->body }}</p>

                            @foreach($comment->replies as $reply)
                                <div class="ml-5 pl-3 border-l border-white/10 text-xs space-y-1">
                                    <div class="text-ink-400"><span class="text-white font-medium">{{ $reply->authorDisplayName() }}</span> · {{ $reply->created_at->diffForHumans() }}</div>
                                    <div class="text-ink-200">{{ $reply->body }}</div>
                                </div>
                            @endforeach
                        </div>
                    @empty
                        <p class="text-xs text-ink-500">No comments yet.</p>
                    @endforelse
                </div>

                <div class="border-t hairline pt-4 space-y-3">
                    @if($replyToCommentId)
                        <div class="text-xs text-volt-300 flex items-center justify-between">
                            <span>Replying to comment #{{ $replyToCommentId }}</span>
                            <button type="button" wire:click="$set('replyToCommentId', null)" class="text-ink-400">Cancel</button>
                        </div>
                    @endif
                    <div class="grid gap-2 sm:grid-cols-2">
                        <select wire:model="commentVisibility" class="input py-1.5 text-xs">
                            <option value="internal">Internal Team Only</option>
                            <option value="client_visible">Client Visible</option>
                        </select>
                        <select wire:model="commentElementType" class="input py-1.5 text-xs">
                            <option value="general">General Feedback</option>
                            <option value="caption">Caption</option>
                            <option value="headline">Headline</option>
                            <option value="cta">CTA</option>
                            <option value="hashtags">Hashtags</option>
                            <option value="image">Image</option>
                            <option value="carousel_slide">Carousel Slide</option>
                            <option value="storyboard_scene">Storyboard Scene</option>
                        </select>
                    </div>
                    <textarea wire:model="commentBody" rows="3" class="input" placeholder="Add feedback or @mention a team member..."></textarea>
                    <button type="button" wire:click="addComment" class="btn btn-outline btn-sm">Post Comment</button>
                </div>
            </div>
        </div>

        {{-- Right Column: Decisions, Stages, Resubmit, AI Advisory, Client Portal --}}
        <div class="space-y-6">
            {{-- Decision Panel --}}
            <div class="card card-pad space-y-4">
                <h3 class="text-base font-semibold text-white">Review Actions</h3>

                @if($submission->status->isActiveReview())
                    <textarea wire:model="decisionComment" rows="3" class="input" placeholder="Decision note (required when requesting revisions)..."></textarea>
                    <div class="grid gap-2">
                        <button type="button" wire:click="decide('approved')" class="btn btn-primary w-full">Approve Stage</button>
                        <button type="button" wire:click="decide('revision_requested')" class="btn btn-outline w-full">Request Revisions</button>
                        <button type="button" wire:click="decide('rejected')" class="btn btn-outline w-full text-coral-400">Reject Submission</button>
                    </div>
                @elseif($submission->status === \App\Enums\ApprovalStatus::RevisionRequested)
                    <p class="text-xs text-ink-300">Revisions were requested. Update the creative in Content Studio or Calendar, then resubmit a new snapshot.</p>
                    <button type="button" wire:click="resubmit" class="btn btn-primary w-full">Resubmit New Snapshot</button>
                @else
                    <p class="text-xs text-ink-400">This submission is in terminal status ({{ $submission->status->label() }}).</p>
                    @if($submission->status === \App\Enums\ApprovalStatus::Approved)
                        @php($brandAccounts = \App\Models\SocialAccount::forBrand($submission->brand)->where('is_active', true)->where('publishing_enabled', true)->get())
                        @if($brandAccounts->isNotEmpty())
                            <form method="POST" action="{{ route('publishing.submit', $submission) }}" class="space-y-3 pt-3 border-t hairline">
                                @csrf
                                <div class="eyebrow">Publish or Schedule</div>
                                <div class="space-y-1.5">
                                    @foreach($brandAccounts as $acc)
                                        <label class="flex items-center gap-2 text-xs text-ink-200 cursor-pointer">
                                            <input type="checkbox" name="social_account_ids[]" value="{{ $acc->id }}" class="rounded border-white/20 bg-surface-900">
                                            <span>{{ $acc->platform->label() }} · {{ $acc->account_name }}</span>
                                        </label>
                                    @endforeach
                                </div>
                                <select name="schedule_mode" class="input py-1.5 text-xs">
                                    <option value="now">Publish Now</option>
                                    <option value="schedule">Schedule for Later</option>
                                </select>
                                <input type="datetime-local" name="scheduled_at" class="input py-1.5 text-xs">
                                <button type="submit" class="btn btn-primary btn-sm w-full">Queue / Schedule Publication</button>
                            </form>
                        @else
                            <a href="{{ route('social-accounts.index') }}" class="btn btn-outline btn-sm w-full">Connect Social Account to Publish</a>
                        @endif
                    @endif
                @endif
            </div>

            {{-- Approval Stages --}}
            <div class="card card-pad space-y-3">
                <h3 class="text-sm font-semibold text-white">Approval Stages</h3>
                <div class="space-y-2">
                    @foreach($submission->assignments as $assignment)
                        <div class="p-2.5 rounded bg-ink-900 border hairline text-xs flex items-center justify-between gap-2">
                            <div>
                                <div class="font-medium text-white">{{ $assignment->stage_order }}. {{ $assignment->stage_name }}</div>
                                <div class="text-ink-400">{{ $assignment->reviewer?->name ?? ucfirst($assignment->reviewer_role ?? 'Reviewer') }}</div>
                            </div>
                            <span class="badge badge-ink">{{ $assignment->status }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Advisory AI Review --}}
            <div class="card card-pad space-y-3">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-white">AI Advisory Review</h3>
                    <button type="button" wire:click="runAiAdvisoryReview" wire:loading.attr="disabled" class="btn btn-outline btn-sm text-xs">Run Check</button>
                </div>
                <p class="text-[11px] text-ink-500">Advisory only. AI never approves, rejects, or submits content.</p>

                @if($aiReviewResult)
                    <div class="p-3 rounded bg-ink-900 border hairline space-y-2 text-xs">
                        <div class="text-volt-300 font-medium">{{ $aiReviewResult['disclaimer'] }}</div>
                        <p class="text-ink-200">{{ $aiReviewResult['advisory_summary'] }}</p>
                    </div>
                @endif
            </div>

            {{-- Client Review Portal Invitations --}}
            <div class="card card-pad space-y-3">
                <h3 class="text-sm font-semibold text-white">External Client Review Portal</h3>
                <div class="space-y-2">
                    <input type="text" wire:model="clientName" class="input py-1.5 text-xs" placeholder="Client Name">
                    <input type="email" wire:model="clientEmail" class="input py-1.5 text-xs" placeholder="client@example.com">
                    <input type="password" wire:model="clientPasscode" class="input py-1.5 text-xs" placeholder="Optional passcode">
                    <button type="button" wire:click="createClientInvitation" class="btn btn-outline btn-sm w-full">Generate Client Review Link</button>
                </div>

                @if($lastGeneratedClientUrl)
                    <div class="p-2.5 rounded bg-ink-900 border border-volt-400/40 text-xs break-all text-volt-300">
                        {{ $lastGeneratedClientUrl }}
                    </div>
                @endif

                @foreach($submission->clientInvitations as $inv)
                    <div class="text-xs flex items-center justify-between gap-2 pt-2 border-t hairline">
                        <div>
                            <div class="text-white">{{ $inv->client_name }}</div>
                            <div class="text-ink-500">{{ $inv->status }} · expires {{ $inv->expires_at->format('M d') }}</div>
                        </div>
                        @if($inv->status === 'active')
                            <button type="button" wire:click="revokeClientInvitation({{ $inv->id }})" class="text-coral-400">Revoke</button>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
