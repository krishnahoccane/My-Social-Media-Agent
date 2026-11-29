<?php

namespace App\Http\Middleware;

use App\Services\Context\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOrganizationContext
{
    public function __construct(
        protected TenantContext $tenantContext
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        $organization = $this->tenantContext->currentOrganization($user);

        if (! $organization && ! $request->routeIs('organizations.create', 'organizations.store', 'logout')) {
            return redirect()->route('organizations.create')
                ->with('info', 'Please create an organization to get started.');
        }

        return $next($request);
    }
}
