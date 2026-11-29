<?php

namespace App\Http\Controllers;

use App\Jobs\SendApprovalSubmissionNotificationJob;
use App\Models\ApprovalSubmission;
use App\Models\ContentCalendarEntry;
use App\Models\ContentStudioProject;
use App\Services\Approval\ApprovalSubmissionService;
use App\Services\Approval\ApprovalWorkflowService;
use App\Services\Context\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Throwable;

class ApprovalController extends Controller
{
    public function index(): View
    {
        return view('approvals.index', ['scope' => 'all']);
    }

    public function pending(): View
    {
        return view('approvals.index', ['scope' => 'pending']);
    }

    public function submitted(): View
    {
        return view('approvals.index', ['scope' => 'submitted']);
    }

    public function history(): View
    {
        return view('approvals.index', ['scope' => 'history']);
    }

    public function workflows(): View
    {
        return view('approvals.workflows');
    }

    public function show(ApprovalSubmission $submission): View
    {
        Gate::authorize('view', $submission);

        return view('approvals.review', ['submission' => $submission]);
    }

    public function review(ApprovalSubmission $submission): View
    {
        Gate::authorize('view', $submission);

        return view('approvals.review', ['submission' => $submission]);
    }

    public function submitFromCalendar(
        Request $request,
        ContentCalendarEntry $entry,
        ApprovalSubmissionService $submissionService
    ): RedirectResponse {
        Gate::authorize('update', $entry->brand);

        try {
            $submission = $submissionService->submitFromCalendarEntry(
                $entry,
                $request->user(),
                $request->integer('workflow_id') ?: null,
                ['notes' => $request->input('notes')]
            );
            SendApprovalSubmissionNotificationJob::dispatch($submission->id);

            return redirect()->route('approvals.review', $submission)
                ->with('toast', 'Submitted for approval with an immutable review snapshot.');
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function submitFromStudio(
        Request $request,
        ContentStudioProject $project,
        ApprovalSubmissionService $submissionService
    ): RedirectResponse {
        Gate::authorize('update', $project);

        try {
            $submission = $submissionService->submitFromStudioProject(
                $project,
                $request->user(),
                $request->integer('workflow_id') ?: null,
                ['notes' => $request->input('notes')]
            );
            SendApprovalSubmissionNotificationJob::dispatch($submission->id);

            return redirect()->route('approvals.review', $submission)
                ->with('toast', 'Studio project submitted for approval.');
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function notificationSettings(
        Request $request,
        TenantContext $tenantContext,
        ApprovalWorkflowService $workflowService
    ): View {
        $brand = $tenantContext->currentBrand($request->user());
        $setting = $brand ? $workflowService->getOrCreateSettings($brand) : null;

        return view('approvals.settings', [
            'brand' => $brand,
            'setting' => $setting,
        ]);
    }

    public function saveNotificationSettings(
        Request $request,
        TenantContext $tenantContext,
        ApprovalWorkflowService $workflowService
    ): RedirectResponse {
        $brand = $tenantContext->currentBrand($request->user());
        abort_if(! $brand, 404);
        Gate::authorize('update', $brand);

        $validated = $request->validate([
            'reminder_time' => ['required', 'date_format:H:i'],
            'reminder_frequency' => ['required', 'in:daily,weekdays'],
            'deadline_warning_hours' => ['required', 'integer', 'min:1', 'max:168'],
            'invalidate_approval_on_edit' => ['nullable', 'boolean'],
            'enabled_channels' => ['nullable', 'array'],
            'reminder_roles' => ['nullable', 'array'],
            'whatsapp_recipient' => ['nullable', 'string', 'max:64'],
        ]);

        $setting = $workflowService->getOrCreateSettings($brand);
        $setting->update([
            'reminder_time' => $validated['reminder_time'],
            'reminder_frequency' => $validated['reminder_frequency'],
            'deadline_warning_hours' => $validated['deadline_warning_hours'],
            'invalidate_approval_on_edit' => $request->boolean('invalidate_approval_on_edit'),
            'enabled_channels' => array_values($validated['enabled_channels'] ?? ['in_app']),
            'reminder_roles' => array_values($validated['reminder_roles'] ?? ['owner', 'admin']),
            'whatsapp_recipient' => $validated['whatsapp_recipient'] ?? null,
        ]);

        return back()->with('toast', 'Approval reminder & notification settings saved.');
    }
}
