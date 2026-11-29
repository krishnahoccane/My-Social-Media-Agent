@extends('layouts.client-portal', ['organization' => $invitation->organization, 'themeCss' => $themeCss])

@section('title', ($submission?->title ?? 'Client Review') . ' · Client Portal')

@section('content')
@if($needsPasscode)
    <div class="card card-pad max-w-md mx-auto space-y-4">
        <h1 class="text-lg font-semibold text-white">Enter Review Passcode</h1>
        <p class="text-xs text-ink-400">This review link is protected by an access passcode.</p>
        <form method="POST" action="{{ route('client-review.passcode', $token) }}" class="space-y-4">
            @csrf
            <div>
                <label class="label">Passcode</label>
                <input type="password" name="passcode" required class="input" autofocus>
            </div>
            <button type="submit" class="btn btn-primary w-full">Unlock Review</button>
        </form>
    </div>
@elseif(!$submission || !$snapshot)
    <x-notice tone="neutral" title="No submission available">This review link has no active submission.</x-notice>
@else
    <div class="space-y-6">
        <div class="card card-pad flex flex-wrap items-center justify-between gap-4">
            <div>
                <div class="eyebrow">{{ $invitation->brand->name }} · {{ strtoupper($snapshot->platform) }} · v{{ $snapshot->version_number }}</div>
                <h1 class="text-xl font-semibold text-white mt-1">{{ $snapshot->title }}</h1>
                <p class="text-xs text-ink-400 mt-1">Invited as {{ $invitation->client_name }} ({{ $invitation->client_email }})</p>
            </div>
            <span class="badge {{ \App\Support\UiHelper::statusBadgeClass($submission->status->value) }}">
                {{ $submission->status->label() }}
            </span>
        </div>

        <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_360px]">
            <div class="space-y-4">
                <div class="card card-pad space-y-4">
                    <h2 class="text-base font-semibold text-white">Submitted Creative Snapshot</h2>
                    @if($snapshot->headline)
                        <div><div class="eyebrow">Headline</div><div class="text-sm font-semibold text-white mt-1">{{ $snapshot->headline }}</div></div>
                    @endif
                    @if($snapshot->hook)
                        <div><div class="eyebrow">Hook</div><div class="text-sm text-volt-300 mt-1">{{ $snapshot->hook }}</div></div>
                    @endif
                    <div>
                        <div class="eyebrow">Caption</div>
                        <p class="text-sm text-ink-100 whitespace-pre-line mt-1">{{ $snapshot->caption ?: '—' }}</p>
                    </div>
                    @if($snapshot->cta)
                        <div><div class="eyebrow">CTA</div><div class="text-sm text-ink-200 mt-1">{{ $snapshot->cta }}</div></div>
                    @endif
                    @if(!empty($snapshot->hashtags))
                        <div class="text-xs text-ink-400">{{ implode(' ', $snapshot->hashtags) }}</div>
                    @endif
                </div>

                @if(!empty($snapshot->carousel_snapshot))
                    <div class="card card-pad space-y-3">
                        <h3 class="text-sm font-semibold text-white">Carousel Slides</h3>
                        <div class="grid gap-3 sm:grid-cols-2">
                            @foreach($snapshot->carousel_snapshot as $slide)
                                <div class="p-3 rounded-lg bg-ink-900 border hairline space-y-1">
                                    <div class="text-xs text-volt-300">Slide {{ $slide['slide_number'] ?? '' }}</div>
                                    <div class="text-sm font-medium text-white">{{ $slide['headline'] ?? '' }}</div>
                                    <div class="text-xs text-ink-300">{{ $slide['body_copy'] ?? '' }}</div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="card card-pad space-y-4">
                    <h3 class="text-sm font-semibold text-white">Client Discussion</h3>
                    <div class="space-y-3">
                        @forelse($clientComments as $comment)
                            <div class="p-3 rounded-lg bg-ink-900 border hairline space-y-1">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="font-medium text-white">{{ $comment->authorDisplayName() }}</span>
                                    <span class="text-ink-500">{{ $comment->created_at->diffForHumans() }}</span>
                                </div>
                                <p class="text-sm text-ink-200">{{ $comment->body }}</p>
                            </div>
                        @empty
                            <p class="text-xs text-ink-500">No comments yet.</p>
                        @endforelse
                    </div>

                    @if($invitation->can_comment)
                        <form method="POST" action="{{ route('client-review.comment', $token) }}" class="space-y-3 pt-3 border-t hairline">
                            @csrf
                            <textarea name="body" rows="3" required class="input" placeholder="Share feedback on this creative..."></textarea>
                            <button type="submit" class="btn btn-outline btn-sm">Post Feedback</button>
                        </form>
                    @endif
                </div>
            </div>

            <div class="space-y-4">
                @if($invitation->can_approve && $submission->status->isActiveReview())
                    <div class="card card-pad space-y-4">
                        <h3 class="text-base font-semibold text-white">Your Decision</h3>
                        <form method="POST" action="{{ route('client-review.decision', $token) }}" class="space-y-3">
                            @csrf
                            <textarea name="comment" rows="3" class="input" placeholder="Add decision notes (required when requesting revisions)..."></textarea>
                            <div class="grid gap-2">
                                <button type="submit" name="decision" value="approved" class="btn btn-primary w-full">Approve Content</button>
                                <button type="submit" name="decision" value="revision_requested" class="btn btn-outline w-full">Request Revisions</button>
                                <button type="submit" name="decision" value="rejected" class="btn btn-outline w-full text-coral-400">Reject</button>
                            </div>
                        </form>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endif
@endsection
