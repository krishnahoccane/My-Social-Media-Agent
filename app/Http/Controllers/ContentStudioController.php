<?php

namespace App\Http\Controllers;

use App\Jobs\ArchiveStudioAssetToDriveJob;
use App\Models\ContentCalendarEntry;
use App\Models\ContentStudioAsset;
use App\Models\ContentStudioProject;
use App\Models\ImageProviderSetting;
use App\Services\Context\TenantContext;
use App\Services\Studio\ContentStudioService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ContentStudioController extends Controller
{
    public function index(): View
    {
        return view('studio.index');
    }

    public function fromCalendarEntry(
        Request $request,
        ContentCalendarEntry $entry,
        TenantContext $tenantContext,
        ContentStudioService $studioService
    ): RedirectResponse {
        $organization = $tenantContext->currentOrganization($request->user());
        abort_if(! $organization || $entry->organization_id !== $organization->id, 403);
        Gate::authorize('update', $entry->brand);

        $project = $studioService->createFromCalendarEntry($entry, $request->user());

        return redirect()->route('studio.show', $project);
    }

    public function show(Request $request, ContentStudioProject $project, TenantContext $tenantContext): View
    {
        $organization = $tenantContext->currentOrganization($request->user());
        abort_if(! $organization || $project->organization_id !== $organization->id, 403);
        Gate::authorize('view', $project);

        return view('studio.show', ['project' => $project]);
    }

    public function assets(Request $request, TenantContext $tenantContext): View
    {
        $brand = $tenantContext->currentBrand($request->user());
        $search = $request->string('search')->toString();
        $assetType = $request->string('asset_type')->toString();

        $assets = $brand
            ? ContentStudioAsset::forBrand($brand)
                ->where('is_archived', false)
                ->when($search !== '', fn ($q) => $q->where('title', 'like', '%' . $search . '%'))
                ->when($assetType !== '', fn ($q) => $q->where('asset_type', $assetType))
                ->latest('id')
                ->get()
            : collect();

        return view('studio.assets', [
            'brand' => $brand,
            'assets' => $assets,
        ]);
    }

    public function uploadReferenceAsset(Request $request, TenantContext $tenantContext): RedirectResponse
    {
        $brand = $tenantContext->currentBrand($request->user());
        abort_if(! $brand, 404);
        Gate::authorize('update', $brand);

        $maxKb = ((int) config('ai.image_generation.max_file_size_mb', 10)) * 1024;
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', "max:{$maxKb}"],
        ]);

        $file = $request->file('file');
        $ext = $file->guessExtension() ?: 'png';
        $tempPath = $file->storeAs('temp-studio/' . $brand->id, Str::uuid() . ".{$ext}", 'local');

        $asset = ContentStudioAsset::create([
            'organization_id' => $brand->organization_id,
            'brand_id' => $brand->id,
            'asset_type' => 'reference_image',
            'title' => $validated['title'],
            'mime_type' => $file->getMimeType() ?: 'image/png',
            'file_size_bytes' => $file->getSize() ?: 0,
            'temp_local_path' => $tempPath,
            'drive_sync_status' => 'pending',
            'status' => 'ready',
            'created_by_user_id' => $request->user()->id,
        ]);

        ArchiveStudioAssetToDriveJob::dispatch($asset->id);

        return back()->with('toast', 'Reference asset uploaded and queued for Google Drive archival.');
    }

    public function imageQueue(): View
    {
        return view('studio.image-queue');
    }

    public function imageSettings(Request $request): View
    {
        abort_if(! $request->user()->isSuperAdmin(), 403);

        $setting = ImageProviderSetting::whereNull('organization_id')->first();

        return view('studio.image-settings', [
            'setting' => $setting,
            'models' => config('ai.image_generation.supported_models', []),
        ]);
    }

    public function saveImageSettings(Request $request): RedirectResponse
    {
        abort_if(! $request->user()->isSuperAdmin(), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'default_model' => ['required', 'string', 'max:128'],
            'api_key' => ['nullable', 'string', 'max:500'],
            'cloudflare_account_id' => ['nullable', 'string', 'max:128'],
            'cloudflare_api_token' => ['nullable', 'string', 'max:500'],
            'max_images_per_request' => ['required', 'integer', 'min:1', 'max:4'],
            'max_file_size_mb' => ['required', 'integer', 'min:1', 'max:25'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $setting = ImageProviderSetting::whereNull('organization_id')->first();
        $defaultModel = $validated['default_model'];
        $providerKey = str_starts_with($defaultModel, '@cf/') ? 'cloudflare' : 'gemini_imagen';

        $attrs = [
            'provider_key' => $providerKey,
            'name' => $validated['name'],
            'default_model' => $defaultModel,
            'cloudflare_account_id' => $validated['cloudflare_account_id'] ?? $setting?->cloudflare_account_id,
            'max_images_per_request' => $validated['max_images_per_request'],
            'max_file_size_mb' => $validated['max_file_size_mb'],
            'is_active' => $request->boolean('is_active', true),
        ];
        if (! empty($validated['api_key'])) {
            $attrs['api_key'] = $validated['api_key'];
        }
        if (! empty($validated['cloudflare_api_token'])) {
            $attrs['cloudflare_api_token'] = $validated['cloudflare_api_token'];
        }

        if ($setting) {
            $setting->update($attrs);
        } else {
            ImageProviderSetting::create($attrs);
        }

        return back()->with('toast', 'Image provider settings saved.');
    }
}
