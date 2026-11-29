<?php

namespace App\Http\Controllers;

use App\Enums\ApprovalDecisionType;
use App\Jobs\SendApprovalDecisionNotificationJob;
use App\Models\ApprovalComment;
use App\Services\Approval\ApprovalCollaborationService;
use App\Services\Approval\ApprovalDecisionService;
use App\Services\Approval\ClientReviewPortalService;
use App\Services\Theme\WhiteLabelThemeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class ClientReviewController extends Controller
{
    public function landing(): View
    {
        return view('client-review.landing');
    }

    public function show(
        Request $request,
        string $token,
        ClientReviewPortalService $portalService,
        WhiteLabelThemeService $themeService
    ): View {
        $invitation = $portalService->resolveValidInvitation($token, $request->ip());
        abort_if(! $invitation, 404);

        $needsPasscode = (bool) $invitation->passcode_hash
            && $request->session()->get("client_portal_verified_{$invitation->id}") !== true;

        $submissions = $needsPasscode ? collect() : $portalService->scopedSubmissions($invitation);
        $primarySubmission = $submissions->first();

        // Strictly expose ONLY client_visible comments (never internal comments or internal user details)
        $clientComments = $primarySubmission
            ? ApprovalComment::where('approval_submission_id', $primarySubmission->id)
                ->clientVisible()
                ->whereNull('parent_id')
                ->with(['replies' => fn ($q) => $q->clientVisible()])
                ->orderBy('created_at')
                ->get()
            : collect();

        return view('client-review.show', [
            'invitation' => $invitation,
            'token' => $token,
            'needsPasscode' => $needsPasscode,
            'submissions' => $submissions,
            'submission' => $primarySubmission,
            'snapshot' => $primarySubmission?->latestSnapshot,
            'clientComments' => $clientComments,
            'themeCss' => $themeService->themeCss($invitation->organization),
        ]);
    }

    public function verifyPasscode(
        Request $request,
        string $token,
        ClientReviewPortalService $portalService
    ): RedirectResponse {
        $invitation = $portalService->resolveValidInvitation($token, $request->ip());
        abort_if(! $invitation, 404);

        $request->validate(['passcode' => ['required', 'string']]);

        if (! $portalService->verifyPasscode($invitation, $request->input('passcode'))) {
            return back()->with('error', 'Invalid review passcode.');
        }

        $request->session()->put("client_portal_verified_{$invitation->id}", true);

        return redirect()->route('client-review.show', $token);
    }

    public function comment(
        Request $request,
        string $token,
        ClientReviewPortalService $portalService,
        ApprovalCollaborationService $collaborationService
    ): RedirectResponse {
        $invitation = $portalService->resolveValidInvitation($token, $request->ip());
        abort_if(! $invitation || ! $invitation->can_comment, 403);

        if ($invitation->passcode_hash && $request->session()->get("client_portal_verified_{$invitation->id}") !== true) {
            abort(403);
        }

        $submission = $portalService->scopedSubmissions($invitation)->firstOrFail();

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
            'element_type' => ['nullable', 'string', 'max:40'],
            'parent_id' => ['nullable', 'integer'],
        ]);

        $collaborationService->addClientComment(
            $submission,
            $invitation->client_name,
            $invitation->client_email,
            $validated
        );

        return back()->with('toast', 'Feedback submitted.');
    }

    public function decide(
        Request $request,
        string $token,
        ClientReviewPortalService $portalService,
        ApprovalDecisionService $decisionService
    ): RedirectResponse {
        $invitation = $portalService->resolveValidInvitation($token, $request->ip());
        abort_if(! $invitation || ! $invitation->can_approve, 403);

        if ($invitation->passcode_hash && $request->session()->get("client_portal_verified_{$invitation->id}") !== true) {
            abort(403);
        }

        $submission = $portalService->scopedSubmissions($invitation)->firstOrFail();

        $validated = $request->validate([
            'decision' => ['required', 'in:approved,revision_requested,rejected'],
            'comment' => ['nullable', 'string', 'max:2000'],
        ]);

        $decisionType = ApprovalDecisionType::from($validated['decision']);

        try {
            $decisionService->recordClientDecision(
                submission: $submission,
                decisionType: $decisionType,
                clientName: $invitation->client_name,
                clientEmail: $invitation->client_email,
                comment: $validated['comment'] ?? null
            );

            SendApprovalDecisionNotificationJob::dispatch(
                $submission->id,
                $decisionType->label(),
                $validated['comment'] ?? null
            );

            return back()->with('toast', 'Decision recorded: ' . $decisionType->label());
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
