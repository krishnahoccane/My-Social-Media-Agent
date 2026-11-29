@extends('layouts.app')

@section('title', 'Competitor Intelligence')
@section('page_title', 'Competitor Intelligence')

@section('content')
<x-ui.breadcrumbs :items="[
    ['label' => 'Overview', 'url' => route('dashboard')],
    ['label' => 'Research & Trends', 'url' => route('research.index')],
    ['label' => 'Competitors'],
]" />
@livewire('research.competitor-intelligence-panel')
@endsection
