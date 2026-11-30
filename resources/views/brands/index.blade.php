@extends('layouts.app')

@section('title', 'Brands')
@section('page_title', 'Brands')

@section('content')
<x-ui.breadcrumbs :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Brands']]" />

<div class="flex flex-wrap items-center justify-between gap-4 mb-6">
    <div>
        <h1 class="text-xl font-semibold text-white">Brands</h1>
        <p class="mt-1 text-xs text-ink-400">Each brand maintains isolated knowledge, guidelines, products, social accounts, and AI context.</p>
    </div>
    @can('create', [\App\Models\Brand::class, $organization])
        <a href="{{ route('brands.create') }}" class="btn btn-primary btn-sm">
            <i data-lucide="plus" class="size-4"></i> New Brand
        </a>
    @endcan
</div>

@if ($brands->isEmpty())
    <x-ui.empty-state
        icon="briefcase"
        title="No brands yet"
        description="Create your first brand to set up its voice, target audience, products, guidelines, and social channels."
    >
        @can('create', [\App\Models\Brand::class, $organization])
            <x-slot:action>
                <a href="{{ route('brands.create') }}" class="btn btn-primary btn-sm">Create Brand</a>
            </x-slot:action>
        @endcan
    </x-ui.empty-state>
@else
    <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
        @foreach ($brands as $brand)
            <div class="card flex flex-col justify-between overflow-hidden">
                <div class="card-pad space-y-3 flex-1">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h2 class="text-base font-semibold text-white">
                                <a href="{{ route('brands.show', $brand) }}" class="hover:text-volt-300 transition-colors">{{ $brand->name }}</a>
                            </h2>
                            <div class="text-xs text-ink-400 mt-0.5">{{ $brand->industry ?: 'General' }}</div>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0">
                            @if ($activeBrand?->id === $brand->id)
                                <span class="badge badge-volt">Active</span>
                            @endif
                            <span class="badge {{ $brand->is_active ? 'badge-mint' : 'badge-ink' }}">
                                {{ $brand->is_active ? 'Enabled' : 'Paused' }}
                            </span>
                        </div>
                    </div>

                    <p class="text-xs text-ink-300 leading-relaxed">
                        {{ \Illuminate\Support\Str::limit($brand->description ?: $brand->business_overview ?: 'No description provided yet.', 110) }}
                    </p>

                    <div class="flex flex-wrap gap-4 text-xs text-ink-400 pt-1">
                        <span><strong class="text-white">{{ $brand->products_count }}</strong> products</span>
                        <span><strong class="text-white">{{ $brand->guidelines_count }}</strong> guidelines</span>
                        <span><strong class="text-white">{{ $brand->social_accounts_count }}</strong> accounts</span>
                    </div>
                </div>

                <div class="px-5 py-3 border-t hairline flex items-center justify-between gap-2 bg-white/[0.01]">
                    <a href="{{ route('brands.show', $brand) }}" class="btn btn-outline btn-sm">Open Workspace</a>
                    @if ($activeBrand?->id !== $brand->id)
                        <form method="POST" action="{{ route('brands.switch', $brand) }}">
                            @csrf
                            <button type="submit" class="text-xs font-medium text-volt-300 hover:text-volt-200 cursor-pointer">Set Active</button>
                        </form>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
@endif
@endsection
