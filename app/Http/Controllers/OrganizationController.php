<?php

namespace App\Http\Controllers;

use App\Http\Requests\Organization\StoreOrganizationRequest;
use App\Http\Requests\Organization\UpdateOrganizationRequest;
use App\Models\Organization;
use App\Services\Context\TenantContext;
use App\Services\Organization\OrganizationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class OrganizationController extends Controller
{
    public function create(): View
    {
        return view('organizations.create', [
            'timezones' => timezone_identifiers_list(),
        ]);
    }

    public function store(
        StoreOrganizationRequest $request,
        OrganizationService $organizationService
    ): RedirectResponse {
        $organization = $organizationService->createOrganization(
            $request->user(),
            $request->validated()
        );

        return redirect()->route('dashboard')
            ->with('success', "Organization \"{$organization->name}\" created.");
    }

    public function settings(Request $request, TenantContext $tenantContext): View
    {
        $organization = $tenantContext->currentOrganization($request->user());
        abort_if(! $organization, 404);
        Gate::authorize('view', $organization);

        $members = $organization->members()->with('user')->orderBy('id')->get();

        return view('organizations.settings', [
            'organization' => $organization,
            'members' => $members,
            'timezones' => timezone_identifiers_list(),
        ]);
    }

    public function update(
        UpdateOrganizationRequest $request,
        Organization $organization,
        OrganizationService $organizationService
    ): RedirectResponse {
        $organizationService->updateOrganization(
            $organization,
            $request->validated(),
            $request->user()
        );

        return back()->with('success', 'Organization settings updated.');
    }

    public function switch(
        Request $request,
        Organization $organization,
        TenantContext $tenantContext
    ): RedirectResponse {
        Gate::authorize('view', $organization);
        $tenantContext->switchOrganization($request->user(), $organization);

        return redirect()->route('dashboard')
            ->with('success', "Switched to organization \"{$organization->name}\".");
    }
}
