@extends('layouts.app')

@section('title', 'Studio Asset Library')

@section('content')
<x-page-header
    eyebrow="{{ $brand ? $brand->name . ' · Content Studio' : 'Content Studio' }}"
    title="Asset Library"
    subtitle="Generated visuals, reference uploads, and Google Drive archived creative assets for the active brand."
>
    <x-slot:actions>
        <a href="{{ route('studio.image-queue') }}" class="btn btn-outline btn-sm">
            <x-icon name="clock" class="size-3.5" /> Image Queue
        </a>
        <a href="{{ route('studio.index') }}" class="btn btn-outline btn-sm">
            <x-icon name="sparkles" class="size-3.5" /> Back to Studio
        </a>
    </x-slot:actions>
</x-page-header>

@if(!$brand)
    <x-notice tone="neutral" title="No active brand selected.">
        Select or create a brand first to view and upload Studio assets.
    </x-notice>
@else
    <div class="grid gap-6 xl:grid-cols-[360px_minmax(0,1fr)]">
        <div class="card card-pad h-fit space-y-4">
            <div>
                <h2 class="text-base font-semibold text-white">Upload Reference Asset</h2>
                <p class="mt-1 text-xs text-ink-400">
                    Uploads are queued for archival to your brand's Google Drive Content Studio folder. Local storage is temporary only.
                </p>
            </div>

            <form method="POST" action="{{ route('studio.assets.upload') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div>
                    <label class="label">Asset Title</label>
                    <input type="text" name="title" value="{{ old('title') }}" required class="input" placeholder="e.g. Q4 Product Hero Reference">
                    @error('title') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="label">Asset Type</label>
                    <select name="asset_type" class="input">
                        <option value="reference">Reference Image</option>
                        <option value="image">Brand Visual</option>
                        <option value="thumbnail">Thumbnail</option>
                    </select>
                    @error('asset_type') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="label">File (JPG, PNG, WEBP · max 10 MB)</label>
                    <input type="file" name="file" accept=".jpg,.jpeg,.png,.webp" required class="input py-2">
                    @error('file') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
                </div>

                <button type="submit" class="btn btn-primary w-full">
                    <x-icon name="upload" class="size-4" /> Upload & Archive to Drive
                </button>
            </form>
        </div>

        <div class="space-y-4">
            @if($assets->isEmpty())
                <div class="card card-pad text-center py-12">
                    <x-icon name="image" class="size-8 text-ink-600 mx-auto" />
                    <h3 class="mt-3 text-sm font-semibold text-white">No studio assets yet</h3>
                    <p class="mt-1 text-xs text-ink-400">Generate images inside a Studio project or upload a reference asset on the left.</p>
                </div>
            @else
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach($assets as $asset)
                        <x-studio.asset-card :asset="$asset" />
                    @endforeach
                </div>
            @endif
        </div>
    </div>
@endif
@endsection
