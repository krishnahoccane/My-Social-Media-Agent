@extends('layouts.app')

@section('title', 'Social Accounts')
@section('page_title', 'Social Accounts')

@section('content')
<x-ui.breadcrumbs :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Social Accounts']]" />

@if (! $activeBrand)
    <x-ui.empty-state
        icon="briefcase"
        title="No active brand selected"
        description="Create or select a brand first to configure its isolated social media accounts."
    >
        <x-slot:action>
            <a href="{{ route('brands.create') }}" class="btn btn-primary btn-sm">Create Brand</a>
        </x-slot:action>
    </x-ui.empty-state>
@else
    <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-xl font-semibold text-white">Social Accounts — {{ $activeBrand->name }}</h1>
            <p class="mt-1 text-xs text-ink-400">
                Connect authorized brand accounts via OAuth 2.0 or manage encrypted token connections for publishing and analytics.
            </p>
        </div>
        @can('create', [\App\Models\SocialAccount::class, $activeBrand])
            <button type="button" x-data @click="$dispatch('open-modal', 'addSocialAccountModal')" class="btn btn-primary btn-sm">
                <i data-lucide="plus" class="size-4"></i> Add Social Account
            </button>
        @endcan
    </div>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 mb-6">
        @foreach ($platforms as $key => $platform)
            @php($count = $accounts->where('platform.value', $key)->count())
            <div class="card card-pad flex flex-col justify-between gap-4">
                <div class="space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2 text-white font-semibold text-sm">
                            <i data-lucide="{{ $platform['icon'] }}" class="size-4 text-volt-300"></i>
                            <span>{{ $platform['name'] }}</span>
                        </div>
                        <span class="badge badge-ink">{{ $count }}</span>
                    </div>
                    <p class="text-xs text-ink-400 leading-relaxed">{{ $platform['description'] }}</p>
                </div>

                @can('create', [\App\Models\SocialAccount::class, $activeBrand])
                    <a href="{{ route('social-accounts.oauth.redirect', $key) }}" class="btn btn-outline btn-sm w-full">
                        Connect {{ $platform['name'] }}
                    </a>
                @endcan
            </div>
        @endforeach
    </div>

    <x-ui.card title="Configured Accounts for {{ $activeBrand->name }}" icon="share-2">
        @if ($accounts->isEmpty())
            <x-ui.empty-state
                icon="share-2"
                title="No social accounts configured for {{ $activeBrand->name }}"
                description="Connect a platform via OAuth above or add account metadata manually."
            />
        @else
            <x-ui.table :headers="['Platform', 'Account Name', 'Handle', 'Status', 'Actions']">
                @foreach ($accounts as $account)
                    <tr>
                        <td class="font-medium text-white">{{ $account->platform->label() }}</td>
                        <td>
                            <div class="text-ink-100">{{ $account->account_name }}</div>
                            @if ($account->profile_url)
                                <a href="{{ $account->profile_url }}" target="_blank" rel="noopener" class="text-xs text-volt-300 hover:underline">{{ $account->profile_url }}</a>
                            @endif
                        </td>
                        <td class="text-xs text-ink-400">{{ $account->handle ?: '—' }}</td>
                        <td>
                            <span class="badge {{ \App\Support\UiHelper::statusBadgeClass($account->status->value) }}">
                                {{ $account->status->label() }}
                            </span>
                        </td>
                        <td>
                            <div class="flex items-center gap-2">
                                @can('update', $account)
                                    <form method="POST" action="{{ route('social-accounts.disconnect', $account) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-outline btn-sm">Disconnect</button>
                                    </form>
                                @endcan
                                @can('delete', $account)
                                    <form method="POST" action="{{ route('social-accounts.destroy', $account) }}" onsubmit="return confirm('Remove this social account?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm">Remove</button>
                                    </form>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
        @endif
    </x-ui.card>

    <x-ui.modal id="addSocialAccountModal" title="Add Social Account — {{ $activeBrand->name }}">
        <form method="POST" action="{{ route('social-accounts.store') }}" class="space-y-4">
            @csrf

            <div>
                <label for="platform" class="label">Platform</label>
                <select id="platform" name="platform" class="input" required>
                    @foreach (\App\Enums\SocialPlatform::cases() as $platformCase)
                        <option value="{{ $platformCase->value }}">{{ $platformCase->label() }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="account_name" class="label">Account / Page Name</label>
                <input type="text" id="account_name" name="account_name" class="input" required>
            </div>

            <div>
                <label for="handle" class="label">Handle / Username</label>
                <input type="text" id="handle" name="handle" class="input" placeholder="@brandhandle">
            </div>

            <div>
                <label for="profile_url" class="label">Profile URL</label>
                <input type="url" id="profile_url" name="profile_url" class="input" placeholder="https://...">
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" @click="$dispatch('close-modal')" class="btn btn-outline">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Account</button>
            </div>
        </form>
    </x-ui.modal>
@endif
@endsection
