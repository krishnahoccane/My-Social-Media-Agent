@extends('layouts.app')

@section('title', 'AI Settings & Usage')
@section('page_title', 'AI Settings & Usage')

@section('content')
<x-ui.breadcrumbs :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'AI Settings']]" />

<div class="row g-4">
    <div class="col-lg-5">
        <x-ui.card title="Gemini Provider Configuration" subtitle="Configure API key, default model, and optional token pricing." icon="cpu">
            <form method="POST" action="{{ route('ai.settings.provider') }}" class="d-flex flex-column gap-3">
                @csrf

                <div>
                    <label class="form-label small fw-medium">Provider Display Name</label>
                    <input type="text" name="name" value="{{ old('name', $provider?->name ?? 'Google Gemini') }}" class="form-control" @disabled(! $canManage) required>
                </div>

                <div>
                    <label class="form-label small fw-medium">Default Model Name</label>
                    <input type="text" name="default_model" value="{{ old('default_model', $provider?->default_model ?? config('ai.providers.gemini.default_model')) }}" class="form-control" @disabled(! $canManage) required>
                </div>

                <div>
                    <label class="form-label small fw-medium">Gemini API Key (leave blank to keep existing or use .env)</label>
                    <input type="password" name="api_key" class="form-control" placeholder="{{ $provider?->api_key ? '••••••••••••' : 'Uses GEMINI_API_KEY from .env' }}" @disabled(! $canManage)>
                </div>

                <div>
                    <label class="form-label small fw-medium">Request Timeout (seconds)</label>
                    <input type="number" min="10" max="300" name="timeout_seconds" value="{{ old('timeout_seconds', $provider?->timeout_seconds ?? config('ai.providers.gemini.timeout_seconds')) }}" class="form-control" @disabled(! $canManage) required>
                </div>

                @php
                    $defaultSetting = $provider?->modelSettings?->firstWhere('model_name', $provider?->default_model);
                @endphp
                <div class="row g-2">
                    <div class="col-6">
                        <label class="form-label small fw-medium">Input Cost / 1M tokens ($)</label>
                        <input type="number" step="0.000001" name="input_cost_per_1m" value="{{ old('input_cost_per_1m', $defaultSetting?->input_cost_per_1m) }}" class="form-control" @disabled(! $canManage)>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-medium">Output Cost / 1M tokens ($)</label>
                        <input type="number" step="0.000001" name="output_cost_per_1m" value="{{ old('output_cost_per_1m', $defaultSetting?->output_cost_per_1m) }}" class="form-control" @disabled(! $canManage)>
                    </div>
                </div>

                @if ($canManage)
                    <div class="d-flex justify-content-end">
                        <button type="submit" class="btn btn-primary">Save AI Configuration</button>
                    </div>
                @endif
            </form>
        </x-ui.card>
    </div>

    <div class="col-lg-7">
        <x-ui.card title="AI Usage & Cost Logs" subtitle="Recent requests across {{ $organization->name }}." icon="bar-chart-2">
            @if ($usageLogs->isEmpty())
                <x-ui.empty-state
                    icon="activity"
                    title="No AI usage logged yet"
                    description="Start a conversation in AI Marketing Manager to track tokens, latency, and estimated costs."
                />
            @else
                <x-ui.table :headers="['Model', 'Tokens (In/Out)', 'Duration', 'Cost', 'Status']">
                    @foreach ($usageLogs as $log)
                        <tr>
                            <td class="small fw-medium">{{ $log->model }}</td>
                            <td class="small">{{ number_format($log->input_tokens) }} / {{ number_format($log->output_tokens) }}</td>
                            <td class="small text-body-secondary">{{ $log->duration_ms }} ms</td>
                            <td class="small">{{ $log->estimated_cost !== null ? '$' . number_format((float) $log->estimated_cost, 6) : '—' }}</td>
                            <td>
                                <span class="badge {{ $log->status === 'success' ? 'text-bg-success' : 'text-bg-danger' }}">
                                    {{ ucfirst($log->status) }}
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </x-ui.table>
            @endif
        </x-ui.card>
    </div>
</div>
@endsection
