<?php

namespace App\Http\Controllers;

use App\Http\Requests\Social\SocialAccountRequest;
use App\Models\SocialAccount;
use App\Services\Context\TenantContext;
use App\Services\Social\SocialAccountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SocialAccountController extends Controller
{
    public function index(Request $request, TenantContext $tenantContext): View
    {
        $organization = $tenantContext->currentOrganization($request->user());
        $activeBrand = $tenantContext->currentBrand($request->user());

        $accounts = $activeBrand
            ? SocialAccount::forBrand($activeBrand)->orderBy('platform')->orderBy('account_name')->get()
            : collect();

        return view('social-accounts.index', [
            'organization' => $organization,
            'activeBrand' => $activeBrand,
            'accounts' => $accounts,
            'platforms' => config('social.platforms', []),
        ]);
    }

    public function store(
        SocialAccountRequest $request,
        TenantContext $tenantContext,
        SocialAccountService $socialAccountService
    ): RedirectResponse {
        $activeBrand = $tenantContext->currentBrand($request->user());
        abort_if(! $activeBrand, 404, 'Please create or select a brand first.');
        Gate::authorize('create', [SocialAccount::class, $activeBrand]);

        $socialAccountService->upsertAccount(
            $activeBrand,
            $request->validated(),
            null,
            $request->user()
        );

        return back()->with('success', 'Social account configuration saved.');
    }

    public function update(
        SocialAccountRequest $request,
        SocialAccount $socialAccount,
        TenantContext $tenantContext,
        SocialAccountService $socialAccountService
    ): RedirectResponse {
        Gate::authorize('update', $socialAccount);

        $activeBrand = $tenantContext->currentBrand($request->user());
        abort_if(! $activeBrand || $socialAccount->brand_id !== $activeBrand->id, 404);

        $socialAccountService->upsertAccount(
            $activeBrand,
            $request->validated(),
            $socialAccount,
            $request->user()
        );

        return back()->with('success', 'Social account updated.');
    }

    public function disconnect(
        Request $request,
        SocialAccount $socialAccount,
        TenantContext $tenantContext,
        SocialAccountService $socialAccountService
    ): RedirectResponse {
        Gate::authorize('update', $socialAccount);

        $activeBrand = $tenantContext->currentBrand($request->user());
        abort_if(! $activeBrand || $socialAccount->brand_id !== $activeBrand->id, 404);

        $socialAccountService->disconnect($socialAccount, $request->user());

        return back()->with('success', 'Social account disconnected.');
    }

    public function destroy(
        Request $request,
        SocialAccount $socialAccount,
        TenantContext $tenantContext,
        SocialAccountService $socialAccountService
    ): RedirectResponse {
        Gate::authorize('delete', $socialAccount);

        $activeBrand = $tenantContext->currentBrand($request->user());
        abort_if(! $activeBrand || $socialAccount->brand_id !== $activeBrand->id, 404);

        $socialAccountService->delete($socialAccount, $request->user());

        return back()->with('success', 'Social account removed.');
    }
}
