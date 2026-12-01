<?php

use App\Http\Controllers\AiAssistantController;
use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\ApprovalController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\BrandController;
use App\Http\Controllers\ClientReviewController;
use App\Http\Controllers\ContentPlanningController;
use App\Http\Controllers\ContentStudioController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GoogleDriveController;
use App\Http\Controllers\OrganizationController;
use App\Http\Controllers\PublishingController;
use App\Http\Controllers\ResearchController;
use App\Http\Controllers\SocialAccountController;
use App\Http\Controllers\SocialWebhookController;
use Illuminate\Support\Facades\Route;

Route::middleware('not.installed')->prefix('install')->name('install.')->group(function (): void {
    Route::view('/', 'install.index')->name('index');
});

Route::middleware('installed')->group(function (): void {
    Route::get('/', function () {
        return auth()->check()
            ? redirect()->route('dashboard')
            : redirect()->route('login');
    })->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/organizations/create', [OrganizationController::class, 'create'])->name('organizations.create');
    Route::post('/organizations', [OrganizationController::class, 'store'])->name('organizations.store');

    Route::middleware('org.context')->group(function (): void {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        Route::post('/organizations/{organization}/switch', [OrganizationController::class, 'switch'])->name('organizations.switch');
        Route::get('/organizations/settings', [OrganizationController::class, 'settings'])->name('organizations.settings');
        Route::put('/organizations/{organization}', [OrganizationController::class, 'update'])->name('organizations.update');

        Route::resource('brands', BrandController::class);
        Route::post('/brands/{brand}/switch', [BrandController::class, 'switch'])->name('brands.switch');

        Route::prefix('integrations/google-drive')->name('integrations.google-drive.')->group(function (): void {
            Route::get('/', [GoogleDriveController::class, 'index'])->name('index');
            Route::post('/connect', [GoogleDriveController::class, 'connect'])->name('connect');
            Route::get('/callback', [GoogleDriveController::class, 'callback'])->name('callback');
            Route::post('/select-root', [GoogleDriveController::class, 'selectRoot'])->name('select-root');
            Route::post('/create-root', [GoogleDriveController::class, 'createRoot'])->name('create-root');
            Route::post('/brands/{brand}/provision', [GoogleDriveController::class, 'provisionBrand'])->name('provision-brand');
            Route::delete('/disconnect', [GoogleDriveController::class, 'disconnect'])->name('disconnect');
        });

        Route::prefix('social-accounts')->name('social-accounts.')->group(function (): void {
            Route::get('/', [SocialAccountController::class, 'index'])->name('index');
            Route::post('/', [SocialAccountController::class, 'store'])->name('store');
            Route::put('/{socialAccount}', [SocialAccountController::class, 'update'])->name('update');
            Route::post('/{socialAccount}/disconnect', [SocialAccountController::class, 'disconnect'])->name('disconnect');
            Route::delete('/{socialAccount}', [SocialAccountController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('ai')->name('ai.')->group(function (): void {
            Route::get('/assistant', [AiAssistantController::class, 'assistant'])->name('assistant');
            Route::get('/memories', [AiAssistantController::class, 'memories'])->name('memories');
            Route::get('/tasks', [AiAssistantController::class, 'tasks'])->name('tasks');
            Route::get('/settings', [AiAssistantController::class, 'settings'])->name('settings');
            Route::post('/settings/provider', [AiAssistantController::class, 'saveProviderSettings'])->name('settings.provider');
        });

        Route::prefix('research')->name('research.')->middleware('throttle:60,1')->group(function (): void {
            Route::get('/', [ResearchController::class, 'index'])->name('index');
            Route::post('/schedule', [ResearchController::class, 'saveSchedule'])->name('schedule');
            Route::get('/trends', [ResearchController::class, 'trends'])->name('trends');
            Route::get('/competitors', [ResearchController::class, 'competitors'])->name('competitors');
            Route::get('/industry', [ResearchController::class, 'industry'])->name('industry');
            Route::get('/opportunities', [ResearchController::class, 'opportunities'])->name('opportunities');
            Route::get('/reports', [ResearchController::class, 'reports'])->name('reports');
            Route::get('/reports/{report}', [ResearchController::class, 'showReport'])->name('reports.show');
            Route::post('/reports/{report}/sync-drive', [ResearchController::class, 'syncReportToDrive'])->name('reports.sync-drive');
            Route::post('/reports/{report}/archive', [ResearchController::class, 'archiveReport'])->name('reports.archive');
            Route::get('/tasks/{task}', [ResearchController::class, 'showTask'])->name('tasks.show');
        });

        Route::prefix('content')->name('content.')->group(function (): void {
            Route::get('/strategy', [ContentPlanningController::class, 'strategy'])->name('strategy');
            Route::get('/pillars', [ContentPlanningController::class, 'pillars'])->name('pillars');
            Route::get('/calendar', [ContentPlanningController::class, 'calendar'])->name('calendar');
            Route::get('/calendar/month', [ContentPlanningController::class, 'calendar'])->defaults('view', 'month')->name('calendar.month');
            Route::get('/calendar/week', [ContentPlanningController::class, 'calendar'])->defaults('view', 'week')->name('calendar.week');
            Route::get('/calendar/day', [ContentPlanningController::class, 'calendar'])->defaults('view', 'day')->name('calendar.day');
            Route::get('/calendar/list', [ContentPlanningController::class, 'calendar'])->defaults('view', 'list')->name('calendar.list');
            Route::get('/calendar/entries/{entry}', [ContentPlanningController::class, 'showEntry'])->name('calendar.entry');
            Route::post('/calendar/entries/{entry}/restore/{revision}', [ContentPlanningController::class, 'restoreRevision'])->name('calendar.entry.restore');
            Route::get('/batches', [ContentPlanningController::class, 'batches'])->name('batches.index');
            Route::get('/batches/{batch}', [ContentPlanningController::class, 'showBatch'])->name('batches.show');
            Route::post('/batches/{batch}/sync-drive', [ContentPlanningController::class, 'syncBatchToDrive'])->name('batches.sync-drive');
            Route::get('/schedule-settings', [ContentPlanningController::class, 'scheduleSettings'])->name('schedule-settings');
        });

        Route::prefix('studio')->name('studio.')->group(function (): void {
            Route::get('/', [ContentStudioController::class, 'index'])->name('index');
            Route::get('/content/{entry}', [ContentStudioController::class, 'fromCalendarEntry'])->name('from-calendar');
            Route::get('/projects/{project}', [ContentStudioController::class, 'show'])->name('show');
            Route::get('/assets', [ContentStudioController::class, 'assets'])->name('assets');
            Route::post('/assets/upload', [ContentStudioController::class, 'uploadReferenceAsset'])->name('assets.upload');
            Route::get('/image-queue', [ContentStudioController::class, 'imageQueue'])->name('image-queue');
            Route::get('/image-settings', [ContentStudioController::class, 'imageSettings'])->name('image-settings');
            Route::post('/image-settings', [ContentStudioController::class, 'saveImageSettings'])->name('image-settings.save');
        });

        Route::prefix('approvals')->name('approvals.')->group(function (): void {
            Route::get('/', [ApprovalController::class, 'index'])->name('index');
            Route::get('/pending', [ApprovalController::class, 'pending'])->name('pending');
            Route::get('/submitted', [ApprovalController::class, 'submitted'])->name('submitted');
            Route::get('/history', [ApprovalController::class, 'history'])->name('history');
            Route::get('/workflows', [ApprovalController::class, 'workflows'])->name('workflows');
            Route::get('/settings', [ApprovalController::class, 'notificationSettings'])->name('settings');
            Route::post('/settings', [ApprovalController::class, 'saveNotificationSettings'])->name('settings.save');
            Route::post('/submit-calendar/{entry}', [ApprovalController::class, 'submitFromCalendar'])->name('submit-calendar');
            Route::post('/submit-studio/{project}', [ApprovalController::class, 'submitFromStudio'])->name('submit-studio');
            Route::get('/{submission}', [ApprovalController::class, 'show'])->name('show');
            Route::get('/{submission}/review', [ApprovalController::class, 'review'])->name('review');
        });

        Route::get('/social-accounts/oauth/{platform}/redirect', [PublishingController::class, 'oauthRedirect'])->name('social-accounts.oauth.redirect');
        Route::get('/social-accounts/oauth/{platform}/callback', [PublishingController::class, 'oauthCallback'])->name('social-accounts.oauth.callback');

        Route::prefix('publishing')->name('publishing.')->group(function (): void {
            Route::get('/', [PublishingController::class, 'index'])->name('index');
            Route::get('/calendar', [PublishingController::class, 'calendar'])->name('calendar');
            Route::get('/queue', [PublishingController::class, 'queue'])->name('queue');
            Route::get('/scheduled', [PublishingController::class, 'scheduled'])->name('scheduled');
            Route::get('/published', [PublishingController::class, 'published'])->name('published');
            Route::get('/failed', [PublishingController::class, 'failed'])->name('failed');
            Route::get('/history', [PublishingController::class, 'history'])->name('history');
            Route::get('/platform-settings', [PublishingController::class, 'platformSettings'])->name('platform-settings');
            Route::post('/platform-settings', [PublishingController::class, 'savePlatformSettings'])->name('platform-settings.save');
            Route::post('/submit/{submission}', [PublishingController::class, 'publishSubmission'])->name('submit');
            Route::post('/{job}/cancel', [PublishingController::class, 'cancel'])->name('cancel');
            Route::post('/destinations/{destination}/retry', [PublishingController::class, 'retryDestination'])->name('destinations.retry');
            Route::get('/{job}', [PublishingController::class, 'show'])->name('show');
        });

        Route::prefix('analytics')->name('analytics.')->group(function (): void {
            Route::get('/', [AnalyticsController::class, 'index'])->name('index');
            Route::get('/platforms', [AnalyticsController::class, 'platforms'])->name('platforms');
            Route::get('/content', [AnalyticsController::class, 'content'])->name('content');
            Route::get('/campaigns', [AnalyticsController::class, 'campaigns'])->name('campaigns');
            Route::get('/insights', [AnalyticsController::class, 'insights'])->name('insights');
            Route::get('/reports', [AnalyticsController::class, 'reports'])->name('reports');
            Route::post('/reports', [AnalyticsController::class, 'createReport'])->name('reports.create');
            Route::get('/reports/{report}/csv', [AnalyticsController::class, 'exportCsv'])->name('reports.csv');
            Route::get('/reports/{report}/print', [AnalyticsController::class, 'printReport'])->name('reports.print');
            Route::post('/sync/{socialAccount}', [AnalyticsController::class, 'syncAccount'])->name('sync-account');
            Route::post('/insights/generate', [AnalyticsController::class, 'generateInsights'])->name('insights.generate');
        });
    });
});

Route::get('/publishing/media/{media}', [PublishingController::class, 'serveSignedMedia'])->name('publishing.media.serve');
Route::post('/webhooks/social/{platform}', [SocialWebhookController::class, 'handle'])->name('webhooks.social');

Route::prefix('client-review')->name('client-review.')->middleware('throttle:30,1')->group(function (): void {
    Route::get('/', [ClientReviewController::class, 'landing'])->name('landing');
    Route::get('/{token}', [ClientReviewController::class, 'show'])->name('show');
    Route::post('/{token}/passcode', [ClientReviewController::class, 'verifyPasscode'])->name('passcode');
    Route::post('/{token}/comment', [ClientReviewController::class, 'comment'])->name('comment');
    Route::post('/{token}/decision', [ClientReviewController::class, 'decide'])->name('decision');
});
});
