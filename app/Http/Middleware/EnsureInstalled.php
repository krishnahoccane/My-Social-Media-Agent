<?php

namespace App\Http\Middleware;

use App\Services\Installation\InstallationStatusService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureInstalled
{
    public function __construct(
        protected InstallationStatusService $statusService
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->statusService->shouldEnforceInstaller()) {
            return $next($request);
        }

        if (! $this->statusService->isInstalled() && ! $request->routeIs('install.*')) {
            return redirect()->route('install.index');
        }

        return $next($request);
    }
}
