@extends('layouts.guest')

@section('title', 'Sign in')

@section('content')
<div class="mb-5">
    <div class="eyebrow mb-1">Portal access</div>
    <h1 class="display text-xl">Sign in to your <span class="serif-accent text-gradient">workspace</span></h1>
</div>

<form method="POST" action="{{ route('login.attempt') }}" class="space-y-4">
    @csrf

    <div>
        <label for="email" class="label">Email address</label>
        <input type="email" id="email" name="email" value="{{ old('email') }}" class="input" required autofocus>
        @error('email')
            <p class="mt-1 text-xs text-coral-400">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="password" class="label">Password</label>
        <input type="password" id="password" name="password" class="input" required>
        @error('password')
            <p class="mt-1 text-xs text-coral-400">{{ $message }}</p>
        @enderror
    </div>

    <label class="flex items-center gap-2 text-xs text-ink-300">
        <input type="hidden" name="remember" value="0">
        <input type="checkbox" name="remember" value="1" class="size-4 accent-volt-500" {{ old('remember') ? 'checked' : '' }}>
        Keep me signed in
    </label>

    <button type="submit" class="btn btn-primary w-full">Sign in</button>
</form>

<p class="mt-5 text-center text-xs text-ink-400">
    Don't have an account?
    <a href="{{ route('register') }}" class="text-volt-300 hover:text-white transition-colors">Create account</a>
</p>
@endsection
