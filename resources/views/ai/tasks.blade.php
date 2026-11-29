@extends('layouts.app')

@section('title', 'AI Tasks')
@section('page_title', 'AI Tasks')

@section('content')
<x-ui.breadcrumbs :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'AI Tasks']]" />
@livewire('ai.ai-tasks-manager')
@endsection
