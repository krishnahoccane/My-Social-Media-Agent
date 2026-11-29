<div class="space-y-6">
    <x-page-header
        eyebrow="{{ ($brand?->name ?? $organization->name) . ' · Phase 8' }}"
        title="Social Media Analytics & Intelligence"
        subtitle="Platform-accurate performance metrics, content rankings, audience snapshots, and advisory AI insights."
    >
        <x-slot:actions>
            <a href="{{ route('analytics.reports') }}" class="btn btn-outline btn-sm">Reports & Exports</a>
            @if($brand)
                <form method="POST" action="{{ route('analytics.insights.generate') }}" class="inline">
                    @csrf
                    <button type="submit" class="btn btn-primary btn-sm">Generate AI Insights</button>
                </form>
            @endif
        </x-slot:actions>
    </x-page-header>

    {{-- Section Tabs & Filters --}}
    <div class="card card-pad flex flex-wrap items-center justify-between gap-4">
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('analytics.index') }}" class="btn btn-sm {{ $section === 'overview' ? 'btn-primary' : 'btn-outline' }}">Overview</a>
            <a href="{{ route('analytics.platforms') }}" class="btn btn-sm {{ $section === 'platforms' ? 'btn-primary' : 'btn-outline' }}">Platform Matrix</a>
            <a href="{{ route('analytics.content') }}" class="btn btn-sm {{ $section === 'content' ? 'btn-primary' : 'btn-outline' }}">Content Rankings</a>
            <a href="{{ route('analytics.campaigns') }}" class="btn btn-sm {{ $section === 'campaigns' ? 'btn-primary' : 'btn-outline' }}">Campaigns</a>
            <a href="{{ route('analytics.insights') }}" class="btn btn-sm {{ $section === 'insights' ? 'btn-primary' : 'btn-outline' }}">AI Insights</a>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <select wire:model.live="dateRange" class="input py-1.5 text-xs w-36">
                <option value="7d">Last 7 days</option>
                <option value="30d">Last 30 days</option>
                <option value="90d">Last 90 days</option>
            </select>
            <select wire:model.live="platformFilter" class="input py-1.5 text-xs w-40">
                <option value="">All Platforms</option>
                @foreach(\App\Enums\SocialPlatform::cases() as $pl)
                    <option value="{{ $pl->value }}">{{ $pl->label() }}</option>
                @endforeach
            </select>
        </div>
    </div>

    {{-- Overview KPI Cards (explicitly distinguish unavailable vs zero) --}}
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
        <div class="card card-pad">
            <div class="text-xs text-ink-400">Published Posts</div>
            <div class="text-2xl font-semibold text-white mt-1">{{ $overview['published_posts'] }}</div>
            <div class="text-[11px] text-ink-500 mt-1">
                Success rate: {{ $overview['publishing_success_rate'] !== null ? $overview['publishing_success_rate'] . '%' : 'N/A' }}
            </div>
        </div>
        <div class="card card-pad">
            <div class="text-xs text-ink-400">Total Engagements</div>
            <div class="text-2xl font-semibold text-white mt-1">
                {{ $overview['total_engagements'] !== null ? number_format($overview['total_engagements']) : 'Unavailable' }}
            </div>
            <div class="text-[11px] text-ink-500 mt-1">Likes + comments + shares + saves</div>
        </div>
        <div class="card card-pad">
            <div class="text-xs text-ink-400">Reach (FB / IG)</div>
            <div class="text-2xl font-semibold text-white mt-1">
                {{ $overview['total_reach'] !== null ? number_format($overview['total_reach']) : 'Unavailable' }}
            </div>
            <div class="text-[11px] text-ink-500 mt-1">Unsupported on LI / X / YT / TT</div>
        </div>
        <div class="card card-pad">
            <div class="text-xs text-ink-400">Impressions (FB / LI / X)</div>
            <div class="text-2xl font-semibold text-white mt-1">
                {{ $overview['total_impressions'] !== null ? number_format($overview['total_impressions']) : 'Unavailable' }}
            </div>
            <div class="text-[11px] text-ink-500 mt-1">Last sync: {{ $overview['last_synced_at']?->diffForHumans() ?? 'Not yet synced' }}</div>
        </div>
        <div class="card card-pad">
            <div class="text-xs text-ink-400">Audience Size</div>
            <div class="text-2xl font-semibold text-white mt-1">
                {{ $overview['audience_size'] !== null ? number_format($overview['audience_size']) : 'Unavailable' }}
            </div>
            <div class="text-[11px] text-ink-500 mt-1">Latest account snapshots</div>
        </div>
    </div>

    {{-- Platform Comparison Chart + Account Sync Triggers --}}
    <div class="grid gap-6 lg:grid-cols-2">
        <div class="card card-pad space-y-4">
            <h2 class="text-base font-semibold text-white">Platform Engagements Comparison</h2>
            <x-chart.bar :items="$overview['platform_breakdown']" labelKey="platform" valueKey="engagements" />
        </div>

        <div class="card card-pad space-y-3">
            <h2 class="text-base font-semibold text-white">Connected Accounts & Sync Freshness</h2>
            @forelse($accounts as $acc)
                <div class="flex items-center justify-between gap-2 p-2.5 rounded bg-ink-900 border hairline text-xs">
                    <div>
                        <div class="font-semibold text-white">{{ $acc->platform->label() }} · {{ $acc->account_name }}</div>
                        <div class="text-ink-500">Status: {{ $acc->status->label() }}</div>
                    </div>
                    <form method="POST" action="{{ route('analytics.sync-account', $acc) }}">
                        @csrf
                        <button type="submit" class="btn btn-outline btn-sm">Sync Now</button>
                    </form>
                </div>
            @empty
                <p class="text-xs text-ink-500">No social accounts connected yet.</p>
            @endforelse
        </div>
    </div>

    {{-- Platform Capability Matrix --}}
    @if($section === 'platforms')
        <div class="card card-pad space-y-4 overflow-x-auto">
            <h2 class="text-base font-semibold text-white">Platform Analytics Capability Matrix</h2>
            <table class="w-full text-left text-xs">
                <thead class="border-b hairline text-ink-400 uppercase">
                    <tr>
                        <th class="py-2 pr-4">Platform</th>
                        <th class="py-2 pr-4">API</th>
                        <th class="py-2 pr-4">Reach</th>
                        <th class="py-2 pr-4">Impressions</th>
                        <th class="py-2 pr-4">Views</th>
                        <th class="py-2 pr-4">Saves</th>
                        <th class="py-2 pr-4">Watch Time</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/[0.06]">
                    @foreach($capabilityMatrix as $platKey => $cap)
                        <tr>
                            <td class="py-2.5 pr-4 font-semibold text-white capitalize">{{ $platKey }}</td>
                            <td class="py-2.5 pr-4 text-ink-400">{{ $cap['api_version'] }}</td>
                            @foreach(['reach', 'impressions', 'views', 'saves', 'watch_time_seconds'] as $mk)
                                <td class="py-2.5 pr-4">
                                    <span class="badge {{ $cap['metrics'][$mk] === 'supported' ? 'badge-mint' : 'badge-ink' }}">
                                        {{ str_replace('_', ' ', $cap['metrics'][$mk]) }}
                                    </span>
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    {{-- Content Performance Rankings --}}
    <div class="card card-pad space-y-4 overflow-x-auto">
        <div class="flex items-center justify-between">
            <h2 class="text-base font-semibold text-white">Published Content Performance</h2>
            <select wire:model.live="sortBy" class="input py-1 text-xs w-44">
                <option value="engagements">Sort by Engagements</option>
                <option value="reach">Sort by Reach</option>
                <option value="impressions">Sort by Impressions</option>
                <option value="views">Sort by Views</option>
            </select>
        </div>

        @if($posts->isEmpty())
            <p class="text-xs text-ink-500 py-4">No post-level analytics synced yet.</p>
        @else
            <table class="w-full text-left text-xs">
                <thead class="border-b hairline text-ink-400 uppercase">
                    <tr>
                        <th class="py-2 pr-4">Platform / Post</th>
                        <th class="py-2 pr-4">Campaign</th>
                        <th class="py-2 pr-4">Reach</th>
                        <th class="py-2 pr-4">Impressions</th>
                        <th class="py-2 pr-4">Views</th>
                        <th class="py-2 pr-4">Engagements</th>
                        <th class="py-2 pr-4">ER %</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/[0.06]">
                    @foreach($posts as $post)
                        <tr>
                            <td class="py-2.5 pr-4">
                                <span class="text-white font-medium">{{ $post->platform->label() }}</span>
                                <span class="text-ink-500 ml-1">{{ $post->platform_post_id }}</span>
                            </td>
                            <td class="py-2.5 pr-4 text-ink-300">{{ $post->campaign_name ?: '—' }}</td>
                            <td class="py-2.5 pr-4 text-ink-200">{{ $post->reach ?? 'N/A' }}</td>
                            <td class="py-2.5 pr-4 text-ink-200">{{ $post->impressions ?? 'N/A' }}</td>
                            <td class="py-2.5 pr-4 text-ink-200">{{ $post->views ?? 'N/A' }}</td>
                            <td class="py-2.5 pr-4 text-white font-semibold">{{ $post->engagements ?? 'N/A' }}</td>
                            <td class="py-2.5 pr-4 text-volt-300">
                                @if($post->engagement_rate_by_reach !== null)
                                    {{ $post->engagement_rate_by_reach }}% (reach)
                                @elseif($post->engagement_rate_by_impressions !== null)
                                    {{ $post->engagement_rate_by_impressions }}% (impr.)
                                @else
                                    N/A
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    {{-- Advisory AI Insights --}}
    @if($insights->isNotEmpty())
        <div class="card card-pad space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-semibold text-white">AI Performance Intelligence (Advisory Only)</h2>
                <span class="badge badge-volt">Advisory</span>
            </div>
            @foreach($insights as $insight)
                <div class="p-3 rounded bg-ink-900 border hairline space-y-2 text-xs">
                    <div class="text-ink-400">{{ $insight->period_start->toDateString() }} to {{ $insight->period_end->toDateString() }}</div>
                    <p class="text-ink-100 text-sm">{{ $insight->summary_text }}</p>
                    @foreach($insight->recommendations_json ?? [] as $rec)
                        <div class="pl-3 border-l border-volt-500/40 text-ink-300">
                            <strong class="text-white">{{ $rec['observation'] ?? '' }}</strong> — {{ $rec['suggested_action'] ?? '' }}
                        </div>
                    @endforeach
                </div>
            @endforeach
        </div>
    @endif
</div>
