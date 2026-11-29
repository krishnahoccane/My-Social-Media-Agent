<?php

namespace App\Http\Controllers;

use App\Http\Requests\Brand\BrandRequest;
use App\Models\Brand;
use App\Services\Brand\BrandService;
use App\Services\Context\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class BrandController extends Controller
{
    public function index(Request $request, TenantContext $tenantContext): View
    {
        $organization = $tenantContext->currentOrganization($request->user());
        abort_if(! $organization, 404);
        Gate::authorize('viewAny', [Brand::class, $organization]);

        $brands = Brand::forOrganization($organization)
            ->withCount(['products', 'guidelines', 'socialAccounts'])
            ->orderBy('name')
            ->get();

        return view('brands.index', [
            'organization' => $organization,
            'brands' => $brands,
            'activeBrand' => $tenantContext->currentBrand($request->user()),
        ]);
    }

    public function create(Request $request, TenantContext $tenantContext): View
    {
        $organization = $tenantContext->currentOrganization($request->user());
        abort_if(! $organization, 404);
        Gate::authorize('create', [Brand::class, $organization]);

        return view('brands.create', [
            'organization' => $organization,
            'timezones' => timezone_identifiers_list(),
        ]);
    }

    public function store(
        BrandRequest $request,
        TenantContext $tenantContext,
        BrandService $brandService
    ): RedirectResponse {
        $organization = $tenantContext->currentOrganization($request->user());
        abort_if(! $organization, 404);
        Gate::authorize('create', [Brand::class, $organization]);

        $data = $this->prepareBrandPayload($request);
        $brand = $brandService->createBrand($organization, $data, $request->user());

        return redirect()->route('brands.show', $brand)
            ->with('success', "Brand \"{$brand->name}\" created.");
    }

    public function show(Request $request, Brand $brand, TenantContext $tenantContext): View
    {
        Gate::authorize('view', $brand);

        $organization = $tenantContext->currentOrganization($request->user());
        abort_if(! $organization || $brand->organization_id !== $organization->id, 404);

        $brand->load(['products', 'guidelines', 'socialAccounts', 'googleDriveFolders']);

        return view('brands.show', [
            'organization' => $organization,
            'brand' => $brand,
        ]);
    }

    public function edit(Request $request, Brand $brand, TenantContext $tenantContext): View
    {
        Gate::authorize('update', $brand);

        $organization = $tenantContext->currentOrganization($request->user());
        abort_if(! $organization || $brand->organization_id !== $organization->id, 404);

        return view('brands.edit', [
            'organization' => $organization,
            'brand' => $brand,
            'timezones' => timezone_identifiers_list(),
        ]);
    }

    public function update(
        BrandRequest $request,
        Brand $brand,
        TenantContext $tenantContext,
        BrandService $brandService
    ): RedirectResponse {
        Gate::authorize('update', $brand);

        $organization = $tenantContext->currentOrganization($request->user());
        abort_if(! $organization || $brand->organization_id !== $organization->id, 404);

        $data = $this->prepareBrandPayload($request, $brand);
        $brandService->updateBrand($brand, $data, $request->user());

        return redirect()->route('brands.show', $brand)
            ->with('success', "Brand \"{$brand->name}\" updated.");
    }

    public function destroy(
        Request $request,
        Brand $brand,
        TenantContext $tenantContext,
        BrandService $brandService
    ): RedirectResponse {
        Gate::authorize('delete', $brand);

        $organization = $tenantContext->currentOrganization($request->user());
        abort_if(! $organization || $brand->organization_id !== $organization->id, 404);

        if ($brand->logo_path) {
            Storage::disk('public')->delete($brand->logo_path);
        }

        $brandService->deleteBrand($brand, $request->user());

        return redirect()->route('brands.index')
            ->with('success', 'Brand archived.');
    }

    public function switch(
        Request $request,
        Brand $brand,
        TenantContext $tenantContext
    ): RedirectResponse {
        Gate::authorize('view', $brand);
        $tenantContext->switchBrand($request->user(), $brand);

        return back()->with('success', "Switched active brand to \"{$brand->name}\".");
    }

    /**
     * @return array<string, mixed>
     */
    protected function prepareBrandPayload(BrandRequest $request, ?Brand $existing = null): array
    {
        $validated = $request->validated();

        $logoPath = $existing?->logo_path;
        if ($request->hasFile('logo')) {
            if ($logoPath) {
                Storage::disk('public')->delete($logoPath);
            }
            $logoPath = $request->file('logo')->store('brand-logos', 'public');
        }

        return [
            'name' => $validated['name'],
            'logo_path' => $logoPath,
            'website' => $validated['website'] ?? null,
            'industry' => $validated['industry'] ?? null,
            'description' => $validated['description'] ?? null,
            'timezone' => $validated['timezone'],
            'business_overview' => $validated['business_overview'] ?? null,
            'target_audience' => $validated['target_audience'] ?? null,
            'brand_personality' => $validated['brand_personality'] ?? null,
            'communication_tone' => $validated['communication_tone'] ?? null,
            'marketing_objectives' => $validated['marketing_objectives'] ?? null,
            'preferred_languages' => $this->splitList($validated['preferred_languages_input'] ?? 'en'),
            'content_preferences' => $this->splitList($validated['content_preferences_input'] ?? ''),
            'restricted_topics' => $this->splitList($validated['restricted_topics_input'] ?? ''),
            'custom_ai_instructions' => $validated['custom_ai_instructions'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ];
    }

    /**
     * @return list<string>
     */
    protected function splitList(?string $input): array
    {
        if (! $input) {
            return [];
        }

        return array_values(array_filter(array_map(
            static fn (string $item): string => trim($item),
            preg_split('/[\r\n,]+/', $input) ?: []
        )));
    }
}
