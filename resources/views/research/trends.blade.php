@extends('layouts.app')

@section('title', 'Trend Discovery')
@section('page_title', 'Trend Discovery')

@section('content')
<x-ui.breadcrumbs :items="[
    ['label' => 'Overview', 'url' => route('dashboard')],
    ['label' => 'Research & Trends', 'url' => route('research.index')],
    ['label' => 'Trend Discovery'],
]" />
@livewire('research.trend-discovery-panel')
@endsection
