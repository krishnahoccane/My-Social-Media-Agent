@extends('layouts.app')

@section('title', 'Google Drive Integration')
@section('page_title', 'Google Drive Storage')

@section('content')
<x-ui.breadcrumbs :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Google Drive']]" />

<div class="row g-4">
    <div class="col-lg-5">
        <x-ui.card title="Google Drive Connection" subtitle="Primary permanent media storage for {{ $organization->name }}." icon="hard-drive">
            @if (! $isConfigured)
                <div class="alert alert-warning small">
                    Set <code>GOOGLE_CLIENT_ID</code> and <code>GOOGLE_CLIENT_SECRET</code> in your <code>.env</code> file to enable OAuth 2.0 connection.
                </div>
            @endif

            @if ($connection && $connection->isConnected())
                <div class="border rounded p-3 mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="fw-semibold">{{ $connection->google_name ?? 'Google Account' }}</span>
                        <span class="badge {{ $connection->status->badgeClass() }}">{{ $connection->status->label() }}</span>
                    </div>
                    <div class="text-body-secondary small">{{ $connection->google_email }}</div>
                    @if ($connection->root_folder_name)
                        <div class="small mt-2">
                            <strong>Root Folder:</strong> {{ $connection->root_folder_name }}
                            <code class="ms-1 small">{{ $connection->root_folder_id }}</code>
                        </div>
                    @endif
                </div>

                @if ($canManage)
                    <div class="d-flex flex-wrap gap-2">
                        <form method="POST" action="{{ route('integrations.google-drive.connect') }}">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-primary">Reconnect OAuth</button>
                        </form>
                        <form method="POST" action="{{ route('integrations.google-drive.disconnect') }}" onsubmit="return confirm('Disconnect Google Drive?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger">Disconnect</button>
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

    <div class="col-lg-7 d-flex flex-column gap-4">
        @if ($connection && $connection->isConnected() && $canManage)
            <x-ui.card title="Root Folder Setup" subtitle="Select an existing Drive folder or create a new private root folder." icon="folder">
                @if ($folderLoadError)
                    <div class="alert alert-danger small">{{ $folderLoadError }}</div>
                @endif

                <div class="row g-3">
                    <div class="col-md-6">
                        <form method="POST" action="{{ route('integrations.google-drive.create-root') }}" class="d-flex flex-column gap-2">
                            @csrf
                            <label class="form-label small fw-medium">Create New Root Folder</label>
                            <input type="text" name="folder_name" class="form-control form-control-sm" value="AI Social Media Manager" required>
                            <button type="submit" class="btn btn-sm btn-primary align-self-start">Create & Select</button>
                        </form>
                    </div>

                    <div class="col-md-6">
                        <form method="POST" action="{{ route('integrations.google-drive.select-root') }}" class="d-flex flex-column gap-2" id="selectRootForm">
                            @csrf
                            <label class="form-label small fw-medium">Or Select Existing Folder</label>
                            <select name="folder_id" id="rootFolderSelect" class="form-select form-select-sm" onchange="document.getElementById('rootFolderNameInput').value = this.options[this.selectedIndex]?.dataset?.name || ''">
                                <option value="">Choose a folder...</option>
                                @foreach ($availableFolders as $folder)
                                    <option value="{{ $folder['id'] }}" data-name="{{ $folder['name'] }}" @selected($connection->root_folder_id === $folder['id'])>
                                        {{ $folder['name'] }}
                                    </option>
                                @endforeach
                            </select>
                            <input type="hidden" name="folder_name" id="rootFolderNameInput" value="{{ $connection->root_folder_name }}">
                            <button type="submit" class="btn btn-sm btn-outline-secondary align-self-start">Use Selected Folder</button>
                        </form>
                    </div>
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
                            <td class="fw-medium">{{ $brand->name }}</td>
                            <td class="small">
                                @if ($brand->googleDriveFolders->isEmpty())
                                    <span class="text-body-secondary">Not provisioned</span>
                                @else
                                    <span class="badge text-bg-success">{{ $brand->googleDriveFolders->count() }} folders ready</span>
                                @endif
                            </td>
                            <td>
                                @if ($canManage && $connection && $connection->isConnected() && $connection->root_folder_id)
                                    <form method="POST" action="{{ route('integrations.google-drive.provision-brand', $brand) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-primary">
                                            {{ $brand->googleDriveFolders->isEmpty() ? 'Provision Folders' : 'Sync Subfolders' }}
                                        </button>
                                    </form>
                                @else
                                    <span class="text-body-secondary small">Requires connected Drive & root folder</span>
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
