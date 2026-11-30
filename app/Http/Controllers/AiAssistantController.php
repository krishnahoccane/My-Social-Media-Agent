<?php

namespace App\Http\Controllers;

use App\Models\AiModelSetting;
use App\Models\AiProvider;
use App\Models\AiUsageLog;
use App\Services\Context\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AiAssistantController extends Controller
{
    public function assistant(): View
    {
        return view('ai.assistant');
    }

    public function memories(): View
    {
        return view('ai.memories');
    }

    public function tasks(): View
    {
        return view('ai.tasks');
    }

    public function settings(Request $request, TenantContext $tenantContext): View
    {
        $organization = $tenantContext->currentOrganization($request->user());
        abort_if(! $organization, 404);
        Gate::authorize('view', $organization);

        $provider = AiProvider::where('organization_id', $organization->id)
            ->where('driver', 'gemini')
            ->with('modelSettings')
            ->first();

        $usageLogs = AiUsageLog::where('organization_id', $organization->id)
            ->latest('created_at')
            ->limit(25)
            ->get();

        return view('ai.settings', [
            'organization' => $organization,
            'provider' => $provider,
            'usageLogs' => $usageLogs,
            'canManage' => $request->user()->can('update', $organization),
        ]);
    }

    public function saveProviderSettings(Request $request, TenantContext $tenantContext): RedirectResponse
    {
        $organization = $tenantContext->currentOrganization($request->user());
        abort_if(! $organization, 404);
        Gate::authorize('update', $organization);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'default_model' => ['required', 'string', 'max:128'],
            'base_url' => ['nullable', 'url', 'max:500'],
            'api_key' => ['nullable', 'string', 'max:500'],
            'timeout_seconds' => ['required', 'integer', 'min:10', 'max:300'],
            'input_cost_per_1m' => ['nullable', 'numeric', 'min:0'],
            'output_cost_per_1m' => ['nullable', 'numeric', 'min:0'],
        ]);

        $provider = AiProvider::where('organization_id', $organization->id)
            ->where('driver', 'gemini')
            ->first();

        $attributes = [
            'organization_id' => $organization->id,
            'name' => $validated['name'],
            'driver' => 'gemini',
            'default_model' => $validated['default_model'],
            'base_url' => ($validated['base_url'] ?? null) ?: null,
            'timeout_seconds' => $validated['timeout_seconds'],
            'is_active' => true,
        ];

        if (! empty($validated['api_key'])) {
            $attributes['api_key'] = $validated['api_key'];
        }

        if ($provider) {
            $provider->update($attributes);
        } else {
            $provider = AiProvider::create($attributes);
        }

        AiModelSetting::updateOrCreate(
            [
                'ai_provider_id' => $provider->id,
                'model_name' => $validated['default_model'],
            ],
            [
                'display_name' => $validated['default_model'],
                'input_cost_per_1m' => $validated['input_cost_per_1m'] ?? null,
                'output_cost_per_1m' => $validated['output_cost_per_1m'] ?? null,
                'is_default' => true,
                'is_active' => true,
            ]
        );

        return back()->with('success', 'AI provider and model pricing settings saved.');
    }
}
