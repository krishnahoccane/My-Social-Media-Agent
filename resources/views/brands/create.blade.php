@extends('layouts.app')

@section('title', 'New Brand')
@section('page_title', 'New Brand')

@section('content')
<x-ui.breadcrumbs :items="[
    ['label' => 'Dashboard', 'url' => route('dashboard')],
    ['label' => 'Brands', 'url' => route('brands.index')],
    ['label' => 'Create'],
]" />

<x-ui.card title="Create Brand" subtitle="Set up an isolated brand profile and AI context." icon="briefcase">
    <form method="POST" action="{{ route('brands.store') }}" enctype="multipart/form-data">
        @csrf
        @include('brands._form')
        <div class="d-flex justify-content-end gap-2 mt-4">
            <a href="{{ route('brands.index') }}" class="btn btn-outline-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary">Create Brand</button>
        </div>
    </form>
</x-ui.card>
@endsection
