<?php

namespace App\Http\Controllers;

use App\Enums\ConnectionStatus;
use App\Models\Brand;
use App\Models\GoogleDriveConnection;
use App\Services\Context\TenantContext;
use App\Services\GoogleDrive\GoogleDriveService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Throwable;

class GoogleDriveController extends Controller
{
    public function index(
        Request $request,
        TenantContext $tenantContext,
        GoogleDriveService $driveService
    ): View {
        $organization = $tenantContext->currentOrganization($request->user());
        abort_if(! $organization, 404);
        Gate::authorize('view', [GoogleDriveConnection::class, $organization]);

        $connection = $organization->googleDriveConnection;
        $brands = Brand::forOrganization($organization)
            ->with('googleDriveFolders')
            ->orderBy('name')
            ->get();

        $availableFolders = [];
        $folderLoadError = null;

        if ($connection && $connection->status === ConnectionStatus::Connected) {
            try {
                $availableFolders = $driveService->listAvailableFolders($connection);
            } catch (Throwable $e) {
                $folderLoadError = $e->getMessage();
            }
        }

        return view('integrations.google-drive', [
            'organization' => $organization,
            'connection' => $connection,
            'brands' => $brands,
            'availableFolders' => $availableFolders,
            'folderLoadError' => $folderLoadError,
            'isConfigured' => $driveService->isConfigured(),
            'canManage' => $request->user()->can('manage', [GoogleDriveConnection::class, $organization]),
        ]);
    }

    public function connect(
        Request $request,
        TenantContext $tenantContext,
        GoogleDriveService $driveService
    ): RedirectResponse {
        $organization = $tenantContext->currentOrganization($request->user());
        abort_if(! $organization, 404);
        Gate::authorize('manage', [GoogleDriveConnection::class, $organization]);

        if (! $driveService->isConfigured()) {
            return back()->with('error', 'Google OAuth credentials are not configured in .env (GOOGLE_CLIENT_ID / GOOGLE_CLIENT_SECRET).');
        }

        return redirect()->away($driveService->buildAuthorizationUrl($organization, $request->user()));
    }

    public function callback(
        Request $request,
        TenantContext $tenantContext,
        GoogleDriveService $driveService
    ): RedirectResponse {
        if ($request->filled('error')) {
            return redirect()->route('integrations.google-drive.index')
                ->with('error', 'Google Drive authorization was cancelled or failed: ' . $request->string('error'));
        }

        $code = $request->string('code')->toString();
        $state = $request->string('state')->toString();

        if ($code === '' || $state === '') {
            return redirect()->route('integrations.google-drive.index')
                ->with('error', 'Invalid Google Drive OAuth callback payload.');
        }

        try {
            $decoded = decrypt($state);
            $expectedNonce = session()->pull('google_drive_oauth_nonce');

            if (! is_array($decoded)
                || ! $expectedNonce
                || ($decoded['nonce'] ?? null) !== $expectedNonce
                || (int) ($decoded['user_id'] ?? 0) !== $request->user()->id) {
                abort(403, 'Invalid OAuth state.');
            }

            $organization = $tenantContext->currentOrganization($request->user());
            if (! $organization || (int) ($decoded['organization_id'] ?? 0) !== $organization->id) {
                abort(403, 'Organization mismatch on OAuth callback.');
            }

            Gate::authorize('manage', [GoogleDriveConnection::class, $organization]);

            $driveService->handleCallback($code, $organization, $request->user());

            return redirect()->route('integrations.google-drive.index')
                ->with('success', 'Google Drive connected successfully.');
        } catch (Throwable $e) {
            return redirect()->route('integrations.google-drive.index')
                ->with('error', 'Failed to connect Google Drive: ' . $e->getMessage());
        }
    }

    public function selectRoot(
        Request $request,
        TenantContext $tenantContext,
        GoogleDriveService $driveService
    ): RedirectResponse {
        $organization = $tenantContext->currentOrganization($request->user());
        abort_if(! $organization, 404);
        Gate::authorize('manage', [GoogleDriveConnection::class, $organization]);

        $validated = $request->validate([
            'folder_id' => ['required', 'string', 'max:255'],
            'folder_name' => ['required', 'string', 'max:255'],
        ]);

        $connection = $organization->googleDriveConnection;
        abort_if(! $connection, 404);

        $driveService->selectRootFolder(
            $connection,
            $validated['folder_id'],
            $validated['folder_name'],
            $request->user()
        );

        return back()->with('success', "Selected root folder \"{$validated['folder_name']}\".");
    }

    public function createRoot(
        Request $request,
        TenantContext $tenantContext,
        GoogleDriveService $driveService
    ): RedirectResponse {
        $organization = $tenantContext->currentOrganization($request->user());
        abort_if(! $organization, 404);
        Gate::authorize('manage', [GoogleDriveConnection::class, $organization]);

        $validated = $request->validate([
            'folder_name' => ['required', 'string', 'max:120'],
        ]);

        $connection = $organization->googleDriveConnection;
        abort_if(! $connection, 404);

        try {
            $driveService->createRootFolder($connection, $validated['folder_name'], $request->user());

            return back()->with('success', "Created root folder \"{$validated['folder_name']}\" in Google Drive.");
        } catch (Throwable $e) {
            return back()->with('error', 'Could not create root folder: ' . $e->getMessage());
        }
    }

    public function provisionBrand(
        Request $request,
        Brand $brand,
        TenantContext $tenantContext,
        GoogleDriveService $driveService
    ): RedirectResponse {
        $organization = $tenantContext->currentOrganization($request->user());
        abort_if(! $organization || $brand->organization_id !== $organization->id, 404);
        Gate::authorize('manage', [GoogleDriveConnection::class, $organization]);

        try {
            $driveService->provisionBrandFolders($organization, $brand, $request->user());

            return back()->with('success', "Provisioned Google Drive folders for \"{$brand->name}\".");
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function disconnect(
        Request $request,
        TenantContext $tenantContext,
        GoogleDriveService $driveService
    ): RedirectResponse {
        $organization = $tenantContext->currentOrganization($request->user());
        abort_if(! $organization, 404);
        Gate::authorize('manage', [GoogleDriveConnection::class, $organization]);

        $connection = $organization->googleDriveConnection;
        if ($connection) {
            $driveService->disconnect($connection, $request->user());
        }

        return back()->with('success', 'Google Drive disconnected.');
    }
}
