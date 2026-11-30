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
        <div class="flex items-center justify-end gap-3 mt-6 pt-5 border-t hairline">
            <a href="{{ route('brands.index') }}" class="btn btn-outline">Cancel</a>
            <button type="submit" class="btn btn-primary">Create Brand</button>
        </div>
    </form>
</x-ui.card>
@endsection
