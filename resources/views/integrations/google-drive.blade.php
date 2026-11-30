@extends('layouts.app')

@section('title', 'Google Drive Integration')
@section('page_title', 'Google Drive Storage')

@section('content')
<x-ui.breadcrumbs :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Google Drive']]" />

<div class="grid gap-6 lg:grid-cols-12">
    <div class="lg:col-span-5">
        <x-ui.card title="Google Drive Connection" subtitle="Primary permanent media storage for {{ $organization->name }}." icon="hard-drive">
            @if (! $isConfigured)
                <div class="mb-4">
                    <x-notice tone="warning" title="Configuration required">
                        Set <code>GOOGLE_CLIENT_ID</code> and <code>GOOGLE_CLIENT_SECRET</code> in your <code>.env</code> file to enable OAuth 2.0 connection.
                    </x-notice>
                </div>
            @endif

            @if ($connection && $connection->isConnected())
                <div class="rounded-xl border hairline bg-ink-950/60 p-4 mb-4 space-y-1.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-sm font-semibold text-white">{{ $connection->google_name ?? 'Google Account' }}</span>
                        <span class="badge {{ \App\Support\UiHelper::statusBadgeClass($connection->status->value) }}">{{ $connection->status->label() }}</span>
                    </div>
                    <div class="text-xs text-ink-400">{{ $connection->google_email }}</div>
                    @if ($connection->root_folder_name)
                        <div class="text-xs text-ink-300 pt-1">
                            <strong class="text-white">Root Folder:</strong> {{ $connection->root_folder_name }}
                            <code class="ml-1 text-volt-300">{{ $connection->root_folder_id }}</code>
                        </div>
                    @endif
                </div>

                @if ($canManage)
                    <div class="flex flex-wrap gap-2">
                        <form method="POST" action="{{ route('integrations.google-drive.connect') }}">
                            @csrf
                            <button type="submit" class="btn btn-outline btn-sm">Reconnect OAuth</button>
                        </form>
                        <form method="POST" action="{{ route('integrations.google-drive.disconnect') }}" onsubmit="return confirm('Disconnect Google Drive?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger btn-sm">Disconnect</button>
                        </form>
                    </div>
                @endif
            @else
                <x-ui.empty-state
                    icon="hard-drive"
                    title="{{ $connection?->status === \App\Enums\ConnectionStatus::Expired ? 'Google Drive Session Expired' : 'Google Drive Not Connected' }}"
                    description="{{ $connection?->last_error ?? 'Connect a Google Drive account as the organization owner to store brand media privately.' }}"
                >
                    @if ($canManage)
                        <x-slot:action>
                            <form method="POST" action="{{ route('integrations.google-drive.connect') }}">
                                @csrf
                                <button type="submit" class="btn btn-primary btn-sm" @disabled(! $isConfigured)>
                                    {{ $connection?->status === \App\Enums\ConnectionStatus::Expired ? 'Reconnect Google Drive' : 'Connect Google Drive' }}
                                </button>
                            </form>
                        </x-slot:action>
                    @endif
                </x-ui.empty-state>
            @endif
        </x-ui.card>
    </div>

    <div class="lg:col-span-7 space-y-6">
        @if ($connection && $connection->isConnected() && $canManage)
            <x-ui.card title="Root Folder Setup" subtitle="Select an existing Drive folder or create a new private root folder." icon="folder">
                @if ($folderLoadError)
                    <div class="mb-4"><x-notice tone="danger" title="Folder error">{{ $folderLoadError }}</x-notice></div>
                @endif

                <div class="grid gap-5 md:grid-cols-2">
                    <form method="POST" action="{{ route('integrations.google-drive.create-root') }}" class="space-y-3">
                        @csrf
                        <label class="label">Create New Root Folder</label>
                        <input type="text" name="folder_name" class="input" value="AI Social Media Manager" required>
                        <button type="submit" class="btn btn-primary btn-sm">Create &amp; Select</button>
                    </form>

                    <form method="POST" action="{{ route('integrations.google-drive.select-root') }}" class="space-y-3" id="selectRootForm">
                        @csrf
                        <label class="label">Or Select Existing Folder</label>
                        <select name="folder_id" id="rootFolderSelect" class="input" onchange="document.getElementById('rootFolderNameInput').value = this.options[this.selectedIndex]?.dataset?.name || ''">
                            <option value="">Choose a folder...</option>
                            @foreach ($availableFolders as $folder)
                                <option value="{{ $folder['id'] }}" data-name="{{ $folder['name'] }}" @selected($connection->root_folder_id === $folder['id'])>
                                    {{ $folder['name'] }}
                                </option>
                            @endforeach
                        </select>
                        <input type="hidden" name="folder_name" id="rootFolderNameInput" value="{{ $connection->root_folder_name }}">
                        <button type="submit" class="btn btn-outline btn-sm">Use Selected Folder</button>
                    </form>
                </div>
            </x-ui.card>
        @endif

        <x-ui.card title="Brand Folders & Standard Subfolders" icon="folders">
            @if ($brands->isEmpty())
                <x-ui.empty-state
                    icon="briefcase"
                    title="No brands available"
                    description="Create a brand first, then provision its Google Drive folder structure."
                />
            @else
                <x-ui.table :headers="['Brand', 'Provisioned Folders', 'Actions']">
                    @foreach ($brands as $brand)
                        <tr>
                            <td class="font-medium text-white">{{ $brand->name }}</td>
                            <td class="text-xs">
                                @if ($brand->googleDriveFolders->isEmpty())
                                    <span class="text-ink-400">Not provisioned</span>
                                @else
                                    <span class="badge badge-mint">{{ $brand->googleDriveFolders->count() }} folders ready</span>
                                @endif
                            </td>
                            <td>
                                @if ($canManage && $connection && $connection->isConnected() && $connection->root_folder_id)
                                    <form method="POST" action="{{ route('integrations.google-drive.provision-brand', $brand) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-outline btn-sm">
                                            {{ $brand->googleDriveFolders->isEmpty() ? 'Provision Folders' : 'Sync Subfolders' }}
                                        </button>
                                    </form>
                                @else
                                    <span class="text-xs text-ink-500">Requires connected Drive &amp; root folder</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </x-ui.table>
            @endif
        </x-ui.card>
    </div>
</div>
@endsection
