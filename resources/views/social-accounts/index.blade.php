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
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
        <div>
            <h1 class="h4 fw-bold mb-1">Social Accounts — {{ $activeBrand->name }}</h1>
            <p class="text-body-secondary small mb-0">
                Foundation for platform configuration and encrypted token storage. Full OAuth & publishing will be enabled in Phase 6.
            </p>
        </div>
        @can('create', [\App\Models\SocialAccount::class, $activeBrand])
            <button type="button" x-data @click="$dispatch('open-modal', 'addSocialAccountModal')" class="btn btn-primary btn-sm inline-flex items-center gap-1.5">
                <i data-lucide="plus" class="size-4"></i> Add Social Account
            </button>
        @endcan
    </div>

    <div class="row g-3 mb-4">
        @foreach ($platforms as $key => $platform)
            @php
                $count = $accounts->where('platform.value', $key)->count();
            @endphp
            <div class="col-6 col-md-4 col-xl-3">
                <div class="saas-card h-100">
                    <div class="saas-card-body">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <div class="d-flex align-items-center gap-2">
                                <i data-lucide="{{ $platform['icon'] }}"></i>
                                <span class="fw-semibold">{{ $platform['name'] }}</span>
                            </div>
                            <span class="badge text-bg-light border">{{ $count }}</span>
                        </div>
                        <p class="text-body-secondary small mb-3">{{ $platform['description'] }}</p>
                        @can('create', [\App\Models\SocialAccount::class, $activeBrand])
                            <a href="{{ route('social-accounts.oauth.redirect', $key) }}" class="btn btn-outline btn-sm w-full">
                                Connect {{ $platform['name'] }}
                            </a>
                        @endcan
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <x-ui.card title="Configured Accounts for {{ $activeBrand->name }}" icon="share-2">
        @if ($accounts->isEmpty())
            <x-ui.empty-state
                icon="share-2"
                title="No social accounts configured for {{ $activeBrand->name }}"
                description="Add your brand's social media handles and account metadata to prepare for Phase 6 OAuth publishing."
            />
        @else
            <x-ui.table :headers="['Platform', 'Account Name', 'Handle', 'Status', 'Actions']">
                @foreach ($accounts as $account)
                    <tr>
                        <td class="fw-medium">{{ $account->platform->label() }}</td>
                        <td>
                            <div>{{ $account->account_name }}</div>
                            @if ($account->profile_url)
                                <a href="{{ $account->profile_url }}" target="_blank" rel="noopener" class="small text-decoration-none">{{ $account->profile_url }}</a>
                            @endif
                        </td>
                        <td class="text-body-secondary small">{{ $account->handle ?: '—' }}</td>
                        <td><span class="badge {{ $account->status->badgeClass() }}">{{ $account->status->label() }}</span></td>
                        <td>
                            <div class="d-flex gap-1">
                                @can('update', $account)
                                    <form method="POST" action="{{ route('social-accounts.disconnect', $account) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-secondary">Disconnect</button>
                                    </form>
                                @endcan
                                @can('delete', $account)
                                    <form method="POST" action="{{ route('social-accounts.destroy', $account) }}" onsubmit="return confirm('Remove this social account?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Remove</button>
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
        <form method="POST" action="{{ route('social-accounts.store') }}" class="d-flex flex-column gap-3">
            @csrf

            <div>
                <label for="platform" class="form-label">Platform</label>
                <select id="platform" name="platform" class="form-select" required>
                    @foreach (\App\Enums\SocialPlatform::cases() as $platformCase)
                        <option value="{{ $platformCase->value }}">{{ $platformCase->label() }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="account_name" class="form-label">Account / Page Name</label>
                <input type="text" id="account_name" name="account_name" class="form-control" required>
            </div>

            <div>
                <label for="handle" class="form-label">Handle / Username</label>
                <input type="text" id="handle" name="handle" class="form-control" placeholder="@brandhandle">
            </div>

            <div>
                <label for="profile_url" class="form-label">Profile URL</label>
                <input type="url" id="profile_url" name="profile_url" class="form-control" placeholder="https://...">
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" @click="$dispatch('close-modal')" class="btn btn-outline">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Account</button>
            </div>
        </form>
    </x-ui.modal>
@endif
@endsection
