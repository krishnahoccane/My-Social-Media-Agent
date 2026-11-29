@extends('layouts.app')

@section('title', 'Seasonal Opportunities')
@section('page_title', 'Seasonal Opportunities')

@section('content')
<x-ui.breadcrumbs :items="[
    ['label' => 'Overview', 'url' => route('dashboard')],
    ['label' => 'Research & Trends', 'url' => route('research.index')],
    ['label' => 'Opportunities'],
]" />
@livewire('research.seasonal-opportunities-panel')
@endsection
