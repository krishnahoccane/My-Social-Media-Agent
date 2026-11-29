<?php

namespace App\Http\Controllers;

use App\Enums\PublishingDestinationStatus;
use App\Enums\SocialPlatform;
use App\Jobs\PublishToSocialAccountJob;
use App\Models\ApprovalSubmission;
use App\Models\SocialAccount;
use App\Models\SocialPlatformAppSetting;
use App\Models\SocialPublishingDestination;
use App\Models\SocialPublishingJob;
use App\Models\SocialPublishingMedia;
use App\Services\Context\TenantContext;
use App\Services\Publishing\SocialOAuthService;
use App\Services\Publishing\SocialPlatformManager;
use App\Services\Publishing\SocialPublishingService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class PublishingController extends Controller
{
    public function index(): View
    {
        return view('publishing.index', ['scope' => 'all']);
    }

    public function queue(): View
    {
        return view('publishing.index', ['scope' => 'queue']);
    }

    public function scheduled(): View
    {
        return view('publishing.index', ['scope' => 'scheduled']);
    }

    public function published(): View
    {
        return view('publishing.index', ['scope' => 'published']);
    }

    public function failed(): View
    {
        return view('publishing.index', ['scope' => 'failed']);
    }

    public function history(): View
    {
        return view('publishing.index', ['scope' => 'history']);
    }

    public function calendar(): View
    {
        return view('publishing.calendar');
    }

    public function show(SocialPublishingJob $job): View
    {
        Gate::authorize('view', $job);

        $job->load(['brand', 'approvalSubmission', 'snapshot', 'destinations.socialAccount', 'destinations.attempts']);

        return view('publishing.show', ['job' => $job]);
    }

    public function publishSubmission(
        Request $request,
        ApprovalSubmission $submission,
        SocialPublishingService $publishingService
    ): RedirectResponse {
        Gate::authorize('view', $submission);
        $role = $request->user()->roleInOrganization($submission->organization_id);
        abort_if(! $role || ! $role->canManageSocialAccounts(), 403);

        $validated = $request->validate([
            'social_account_ids' => ['required', 'array', 'min:1'],
            'social_account_ids.*' => ['integer'],
            'schedule_mode' => ['required', 'in:now,schedule'],
            'scheduled_at' => ['nullable', 'date'],
        ]);

        try {
            $tz = $submission->brand->timezone ?: 'UTC';
            $scheduledLocal = $validated['schedule_mode'] === 'schedule' && ! empty($validated['scheduled_at'])
                ? Carbon::parse($validated['scheduled_at'], $tz)
                : null;

            $job = $publishingService->createPublishingJob(
                $submission,
                $validated['social_account_ids'],
                $request->user(),
                $scheduledLocal,
                $tz
            );

            if ($validated['schedule_mode'] === 'now') {
                foreach ($job->destinations as $dest) {
                    PublishToSocialAccountJob::dispatch($dest->id);
                }
            }

            return redirect()->route('publishing.show', $job)
                ->with('toast', $validated['schedule_mode'] === 'now' ? 'Publishing job queued.' : 'Publishing job scheduled.');
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function cancel(SocialPublishingJob $job, SocialPublishingService $publishingService): RedirectResponse
    {
        Gate::authorize('cancel', $job);

        try {
            $publishingService->cancelJob($job);

            return back()->with('toast', 'Publishing job cancelled.');
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function retryDestination(SocialPublishingDestination $destination): RedirectResponse
    {
        $job = $destination->job;
        Gate::authorize('retry', $job);

        if (! $destination->status->canRetry()) {
            return back()->with('error', 'This destination is not eligible for retry.');
        }

        $destination->update(['status' => PublishingDestinationStatus::Queued->value]);
        PublishToSocialAccountJob::dispatch($destination->id);

        return back()->with('toast', 'Destination re-queued for publishing.');
    }

    public function oauthRedirect(
        Request $request,
        string $platform,
        TenantContext $tenantContext,
        SocialOAuthService $oAuthService
    ): RedirectResponse {
        $brand = $tenantContext->currentBrand($request->user());
        abort_if(! $brand, 404);
        Gate::authorize('create', [SocialAccount::class, $brand]);

        try {
            $platformEnum = SocialPlatform::from($platform);
            $redirectUri = route('social-accounts.oauth.callback', ['platform' => $platformEnum->value]);
            $auth = $oAuthService->initiateAuthorization($brand, $platformEnum, $redirectUri);

            $request->session()->put("social_oauth_{$platformEnum->value}", [
                'state' => $auth['state'],
                'code_verifier' => $auth['code_verifier'],
                'brand_id' => $brand->id,
            ]);

            return redirect()->away($auth['url']);
        } catch (Throwable $e) {
            return redirect()->route('social-accounts.index')->with('error', $e->getMessage());
        }
    }

    public function oauthCallback(
        Request $request,
        string $platform,
        TenantContext $tenantContext,
        SocialOAuthService $oAuthService
    ): RedirectResponse {
        $platformEnum = SocialPlatform::from($platform);
        $sessionData = $request->session()->pull("social_oauth_{$platformEnum->value}");
        $state = $request->query('state');
        $code = $request->query('code');

        if (! $sessionData || ! $state || ! hash_equals((string) $sessionData['state'], (string) $state) || ! $code) {
            return redirect()->route('social-accounts.index')->with('error', 'Invalid or expired OAuth state.');
        }

        $brand = $tenantContext->currentBrand($request->user());
        abort_if(! $brand || $brand->id !== (int) $sessionData['brand_id'], 403);
        Gate::authorize('create', [SocialAccount::class, $brand]);

        try {
            $redirectUri = route('social-accounts.oauth.callback', ['platform' => $platformEnum->value]);
            $account = $oAuthService->handleCallback(
                $brand,
                $platformEnum,
                (string) $code,
                $redirectUri,
                $sessionData['code_verifier'] ?? null,
                $request->user()
            );

            return redirect()->route('social-accounts.index')
                ->with('success', "Connected {$platformEnum->label()} account: {$account->account_name}");
        } catch (Throwable $e) {
            return redirect()->route('social-accounts.index')->with('error', $e->getMessage());
        }
    }

    public function serveSignedMedia(Request $request, SocialPublishingMedia $media): Response
    {
        if (! $request->hasValidSignature()) {
            abort(403);
        }

        if ($media->temp_local_path && Storage::disk('local')->exists($media->temp_local_path)) {
            return response(
                Storage::disk('local')->get($media->temp_local_path),
                200,
                ['Content-Type' => $media->mime_type ?: 'application/octet-stream']
            );
        }

        abort(404);
    }

    public function platformSettings(Request $request, SocialPlatformManager $platformManager): View
    {
        abort_if(! $request->user()->isSuperAdmin(), 403);

        $settings = SocialPlatformAppSetting::all()->keyBy(fn ($s) => $s->platform->value);

        return view('publishing.platform-settings', [
            'platforms' => SocialPlatform::cases(),
            'settings' => $settings,
            'capabilities' => $platformManager->capabilityMatrix(),
        ]);
    }

    public function savePlatformSettings(Request $request): RedirectResponse
    {
        abort_if(! $request->user()->isSuperAdmin(), 403);

        $validated = $request->validate([
            'platform' => ['required', 'string', 'max:32'],
            'client_id' => ['nullable', 'string', 'max:500'],
            'client_secret' => ['nullable', 'string', 'max:500'],
            'webhook_secret' => ['nullable', 'string', 'max:500'],
            'api_version' => ['nullable', 'string', 'max:32'],
            'redirect_uri' => ['nullable', 'url', 'max:500'],
            'max_retries' => ['required', 'integer', 'min:0', 'max:10'],
            'max_media_size_mb' => ['required', 'integer', 'min:1', 'max:500'],
            'is_enabled' => ['nullable', 'boolean'],
        ]);

        $platform = SocialPlatform::from($validated['platform']);
        $existing = SocialPlatformAppSetting::where('platform', $platform->value)->first();

        $attrs = [
            'display_name' => $platform->label(),
            'api_version' => ($validated['api_version'] ?? null) ?: null,
            'redirect_uri' => ($validated['redirect_uri'] ?? null) ?: null,
            'max_retries' => $validated['max_retries'],
            'max_media_size_mb' => $validated['max_media_size_mb'],
            'is_enabled' => $request->boolean('is_enabled'),
        ];

        if (! empty($validated['client_id'])) {
            $attrs['client_id'] = $validated['client_id'];
        }
        if (! empty($validated['client_secret'])) {
            $attrs['client_secret'] = $validated['client_secret'];
        }
        if (! empty($validated['webhook_secret'])) {
            $attrs['webhook_secret'] = $validated['webhook_secret'];
        }

        SocialPlatformAppSetting::updateOrCreate(
            ['platform' => $platform->value],
            $attrs + (! $existing ? ['client_id' => null, 'client_secret' => null] : [])
        );

        return back()->with('toast', "{$platform->label()} app settings saved.");
    }
}
