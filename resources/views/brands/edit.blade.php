@extends('layouts.app')

@section('title', 'Edit ' . $brand->name)
@section('page_title', 'Edit Brand')

@section('content')
<x-ui.breadcrumbs :items="[
    ['label' => 'Dashboard', 'url' => route('dashboard')],
    ['label' => 'Brands', 'url' => route('brands.index')],
    ['label' => $brand->name, 'url' => route('brands.show', $brand)],
    ['label' => 'Edit'],
]" />

<x-ui.card title="Edit {{ $brand->name }}" icon="edit-3">
    <form method="POST" action="{{ route('brands.update', $brand) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        @include('brands._form', ['brand' => $brand])
        <div class="d-flex justify-content-end gap-2 mt-4">
            <a href="{{ route('brands.show', $brand) }}" class="btn btn-outline-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary">Save Changes</button>
        </div>
    </form>
</x-ui.card>
@endsection
