@extends('layouts.app')

@section('title', 'Content Pillars')

@section('content')
<x-page-header
    eyebrow="Content Management · Pillars"
    title="Content"
    accent="pillars"
    subtitle="Configure recurring themes and percentage allocations."
/>
@livewire('content.content-pillars-manager')
@endsection
