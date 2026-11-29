@extends('layouts.app')

@section('title', 'Content Strategy')

@section('content')
<x-page-header
    eyebrow="Content Management · Strategy"
    title="Content"
    accent="strategy"
    subtitle="Define brand positioning, audience segments, and pillar distribution."
/>
@livewire('content.content-strategy-manager')
@endsection
