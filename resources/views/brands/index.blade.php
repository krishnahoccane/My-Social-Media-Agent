@extends('layouts.app')

@section('title', 'Brands')
@section('page_title', 'Brands')

@section('content')
<x-ui.breadcrumbs :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Brands']]" />

<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1">Brands</h1>
        <p class="text-body-secondary small mb-0">Each brand maintains isolated knowledge, guidelines, products, social accounts, and AI context.</p>
    </div>
    @can('create', [\App\Models\Brand::class, $organization])
        <a href="{{ route('brands.create') }}" class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1">
            <i data-lucide="plus"></i> New Brand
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
    <div class="row g-3">
        @foreach ($brands as $brand)
            <div class="col-md-6 col-xl-4">
                <div class="saas-card h-100 d-flex flex-column">
                    <div class="saas-card-body flex-grow-1">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <div>
                                <h2 class="h6 fw-bold mb-0">
                                    <a href="{{ route('brands.show', $brand) }}" class="text-decoration-none text-body">{{ $brand->name }}</a>
                                </h2>
                                <div class="text-body-secondary small">{{ $brand->industry ?: 'General' }}</div>
                            </div>
                            <div class="d-flex gap-1">
                                @if ($activeBrand?->id === $brand->id)
                                    <span class="badge text-bg-primary">Active</span>
                                @endif
                                <span class="badge {{ $brand->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">
                                    {{ $brand->is_active ? 'Enabled' : 'Paused' }}
                                </span>
                            </div>
                        </div>

                        <p class="small text-body-secondary mb-3">
                            {{ \Illuminate\Support\Str::limit($brand->description ?: $brand->business_overview ?: 'No description provided yet.', 110) }}
                        </p>

                        <div class="d-flex gap-3 small text-body-secondary">
                            <span><strong>{{ $brand->products_count }}</strong> products</span>
                            <span><strong>{{ $brand->guidelines_count }}</strong> guidelines</span>
                            <span><strong>{{ $brand->social_accounts_count }}</strong> accounts</span>
                        </div>
                    </div>
                    <div class="px-3 py-2 border-top d-flex justify-content-between align-items-center">
                        <a href="{{ route('brands.show', $brand) }}" class="btn btn-sm btn-outline-secondary">Open Workspace</a>
                        @if ($activeBrand?->id !== $brand->id)
                            <form method="POST" action="{{ route('brands.switch', $brand) }}">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-link text-decoration-none">Set Active</button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endif
@endsection
