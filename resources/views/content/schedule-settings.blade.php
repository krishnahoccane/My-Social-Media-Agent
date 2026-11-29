@extends('layouts.app')

@section('title', 'Schedule Settings')

@section('content')
<x-page-header
    eyebrow="Content Management · Schedule"
    title="Posting"
    accent="schedule"
    subtitle="Configure preferred posting days, times, and frequency per platform."
/>
@livewire('content.content-schedule-settings')
@endsection
