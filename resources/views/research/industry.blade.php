@extends('layouts.app')

@section('title', 'Industry Research')
@section('page_title', 'Industry Research')

@section('content')
<x-ui.breadcrumbs :items="[
    ['label' => 'Overview', 'url' => route('dashboard')],
    ['label' => 'Research & Trends', 'url' => route('research.index')],
    ['label' => 'Industry Research'],
]" />
@livewire('research.industry-research-panel')
@endsection
