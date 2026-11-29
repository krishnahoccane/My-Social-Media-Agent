@extends('layouts.guest')

@section('title', 'Create account')

@section('content')
<div class="mb-5">
    <div class="eyebrow mb-1">Onboarding</div>
    <h1 class="display text-xl">Create your <span class="serif-accent text-gradient">workspace</span></h1>
    @if ($isFirstUser)
        <p class="mt-1 text-xs text-ink-400">You are the first user and will become the organization owner.</p>
    @endif
</div>

<form method="POST" action="{{ route('register.store') }}" class="space-y-4">
    @csrf

    <div>
        <label for="name" class="label">Full name</label>
        <input type="text" id="name" name="name" value="{{ old('name') }}" class="input" required autofocus>
        @error('name') <p class="mt-1 text-xs text-coral-400">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="email" class="label">Email address</label>
        <input type="email" id="email" name="email" value="{{ old('email') }}" class="input" required>
        @error('email') <p class="mt-1 text-xs text-coral-400">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="organization_name" class="label">Organization name</label>
        <input type="text" id="organization_name" name="organization_name" value="{{ old('organization_name') }}" placeholder="Acme Marketing Studio" class="input">
        @error('organization_name') <p class="mt-1 text-xs text-coral-400">{{ $message }}</p> @enderror
    </div>

    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
        <div>
            <label for="password" class="label">Password</label>
            <input type="password" id="password" name="password" class="input" required>
            @error('password') <p class="mt-1 text-xs text-coral-400">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="password_confirmation" class="label">Confirm</label>
            <input type="password" id="password_confirmation" name="password_confirmation" class="input" required>
        </div>
    </div>

    <button type="submit" class="btn btn-primary w-full">Create account</button>
</form>

<p class="mt-5 text-center text-xs text-ink-400">
    Already have an account?
    <a href="{{ route('login') }}" class="text-volt-300 hover:text-white transition-colors">Sign in</a>
</p>
@endsection
