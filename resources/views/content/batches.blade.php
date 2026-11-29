@extends('layouts.app')

@section('title', 'Monthly Batches')

@section('content')
<x-page-header
    eyebrow="Content Management · Three-Batch Workflow"
    title="Monthly"
    accent="batches"
    subtitle="Manage Batch 1, Batch 2, and Batch 3 preparation, initial approval, finalization, and publishing windows."
/>
@livewire('content.content-batch-manager')
@endsection
