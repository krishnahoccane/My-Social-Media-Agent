<?php

namespace App\Http\Middleware;

use App\Services\Installation\InstallationStatusService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureNotInstalled
{
    public function __construct(
        protected InstallationStatusService $statusService
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($this->statusService->isInstalled()) {
            abort(403, 'Application is already installed.');
        }

        return $next($request);
    }
}
