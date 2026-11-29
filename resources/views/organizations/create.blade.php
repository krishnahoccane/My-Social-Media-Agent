@extends('layouts.app')

@section('title', 'Create Organization')
@section('page_title', 'New Organization')

@section('content')
<x-ui.breadcrumbs :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'New Organization']]" />

<div class="row justify-content-center">
    <div class="col-lg-6">
        <x-ui.card title="Create Organization" subtitle="Organizations isolate brands, team members, and Google Drive storage." icon="building-2">
            <form method="POST" action="{{ route('organizations.store') }}" class="d-flex flex-column gap-3">
                @csrf

                <div>
                    <label for="name" class="form-label">Organization Name</label>
                    <input type="text" id="name" name="name" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror" required autofocus>
                    @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div>
                    <label for="timezone" class="form-label">Default Timezone</label>
                    <select id="timezone" name="timezone" class="form-select @error('timezone') is-invalid @enderror" required>
                        @foreach ($timezones as $tz)
                            <option value="{{ $tz }}" @selected(old('timezone', 'UTC') === $tz)>{{ $tz }}</option>
                        @endforeach
                    </select>
                    @error('timezone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <button type="submit" class="btn btn-primary">Create Organization</button>
                </div>
            </form>
        </x-ui.card>
    </div>
</div>
@endsection
