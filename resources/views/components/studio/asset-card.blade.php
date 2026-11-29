@props(['asset'])

<div class="card overflow-hidden flex flex-col">
    <div class="aspect-video bg-surface-900 border-b hairline flex items-center justify-center overflow-hidden relative">
        @if($asset->temp_local_path && \Illuminate\Support\Facades\Storage::disk('local')->exists($asset->temp_local_path))
            <img
                src="data:{{ $asset->mime_type ?? 'image/png' }};base64,{{ base64_encode(\Illuminate\Support\Facades\Storage::disk('local')->get($asset->temp_local_path)) }}"
                alt="{{ $asset->title }}"
                class="w-full h-full object-cover"
            >
        @else
            <div class="flex flex-col items-center gap-2 text-ink-500 p-4 text-center">
                <x-icon name="image" class="size-7 text-ink-600" />
                <span class="text-xs">
                    @if($asset->drive_file_id)
                        Archived to Google Drive
                    @elseif($asset->status === 'failed')
                        Generation failed
                    @elseif($asset->status === 'generating' || $asset->status === 'queued')
                        Generating asset...
                    @else
                        Preview unavailable locally
                    @endif
                </span>
            </div>
        @endif

        <span class="absolute top-2.5 right-2.5 badge {{ $asset->drive_file_id ? 'badge-volt' : 'badge-ink' }}">
            {{ $asset->drive_file_id ? 'Drive Archived' : ucfirst($asset->status) }}
        </span>
    </div>

    <div class="p-4 space-y-2 flex-1 flex flex-col justify-between">
        <div>
            <div class="flex items-center justify-between gap-2">
                <h4 class="text-sm font-semibold text-white truncate">{{ $asset->title }}</h4>
                <span class="text-[11px] text-ink-400 uppercase tracking-wider shrink-0">{{ $asset->asset_type }}</span>
            </div>
            @if($asset->prompt_used)
                <p class="mt-1 text-xs text-ink-400 line-clamp-2">{{ $asset->prompt_used }}</p>
            @endif
            @if($asset->error_message)
                <p class="mt-1 text-xs text-red-400 line-clamp-2">{{ $asset->error_message }}</p>
            @endif
        </div>

        <div class="pt-2 border-t hairline flex items-center justify-between text-xs text-ink-500">
            <span>{{ $asset->aspect_ratio ?: '1:1' }} · {{ $asset->provider ?: 'manual' }}</span>
            @if($asset->drive_web_view_link)
                <a href="{{ $asset->drive_web_view_link }}" target="_blank" rel="noopener noreferrer" class="text-volt-300 hover:text-volt-200 inline-flex items-center gap-1 font-medium">
                    Open in Drive <x-icon name="external-link" class="size-3" />
                </a>
            @endif
        </div>
    </div>
</div>
