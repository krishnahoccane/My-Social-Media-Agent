@extends('layouts.app')

@section('title', 'Social Media Analytics & Performance Intelligence')

@section('content')
@livewire('analytics.analytics-dashboard', ['section' => $section ?? 'overview'])
@endsection
