@extends('layouts.guest')

@section('title', 'Setup Wizard')
@section('container_width', 'max-w-3xl')

@section('content')
<div class="mb-6">
    <div class="eyebrow mb-1">First-time setup</div>
    <h1 class="display text-2xl">Install <span class="serif-accent text-gradient">SocialAI</span></h1>
    <p class="mt-1 text-xs text-ink-400">Complete the 5-step setup to configure your environment, database, and super administrator.</p>
</div>

@livewire('installation.install-wizard')
@endsection
