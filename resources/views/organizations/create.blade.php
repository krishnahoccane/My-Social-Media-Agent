@extends('layouts.app')

@section('title', 'Create Organization')
@section('page_title', 'New Organization')

@section('content')
<x-ui.breadcrumbs :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'New Organization']]" />

<div class="max-w-xl mx-auto">
    <x-ui.card title="Create Organization" subtitle="Organizations isolate brands, team members, and Google Drive storage." icon="building-2">
        <form method="POST" action="{{ route('organizations.store') }}" class="space-y-4">
            @csrf

            <div>
                <label for="name" class="label">Organization Name</label>
                <input type="text" id="name" name="name" value="{{ old('name') }}" class="input" required autofocus placeholder="e.g. Acme Marketing Group">
                @error('name') <p class="mt-1 text-xs text-coral-400">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="timezone" class="label">Default Timezone</label>
                <select id="timezone" name="timezone" class="input" required>
                    @foreach ($timezones as $tz)
                        <option value="{{ $tz }}" @selected(old('timezone', 'UTC') === $tz)>{{ $tz }}</option>
                    @endforeach
                </select>
                @error('timezone') <p class="mt-1 text-xs text-coral-400">{{ $message }}</p> @enderror
            </div>

            <div class="flex justify-end pt-2">
                <button type="submit" class="btn btn-primary">Create Organization</button>
            </div>
        </form>
    </x-ui.card>
</div>
@endsection
