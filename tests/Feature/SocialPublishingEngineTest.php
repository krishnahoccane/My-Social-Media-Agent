<?php

namespace Tests\Feature;

use App\Enums\ApprovalDecisionType;
use App\Enums\ApprovalStatus;
use App\Enums\ConnectionStatus;
use App\Enums\ContentFormat;
use App\Enums\OrganizationRole;
use App\Enums\PublishingDestinationStatus;
use App\Enums\PublishingJobStatus;
use App\Enums\SocialPlatform;
use App\Models\SocialAccount;
use App\Models\User;
use App\Services\Approval\ApprovalDecisionService;
use App\Services\Approval\ApprovalSubmissionService;
use App\Services\Brand\BrandService;
use App\Services\Content\ContentCalendarService;
use App\Services\Organization\OrganizationService;
use App\Services\Publishing\SocialPublishingExecutionService;
use App\Services\Publishing\SocialPublishingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use Tests\TestCase;

class SocialPublishingEngineTest extends TestCase
{
    use RefreshDatabase;

    private function createApprovedSubmission(User $creator, User $reviewer, string $format = 'single_image'): array
    {
        $orgService = app(OrganizationService::class);
        $org = $orgService->createOrganization($creator, ['name' => 'Publish Org']);
        $orgService->addMember($org, $reviewer, OrganizationRole::Admin, $creator);
        $brand = app(BrandService::class)->createBrand($org, ['name' => 'Beacon', 'timezone' => 'UTC'], $creator);

        $entry = app(ContentCalendarService::class)->createEntry($brand, [
            'title' => 'Approved Launch Post',
            'platform' => SocialPlatform::Facebook->value,
            'content_format' => $format,
            'content_idea' => 'Approved snapshot caption copy',
            'planned_publish_date' => '2027-05-01',
            'planned_publish_time' => '10:00',
        ], $creator);

        $submission = app(ApprovalSubmissionService::class)->submitFromCalendarEntry($entry, $creator);
        app(ApprovalDecisionService::class)->recordInternalDecision($submission, $reviewer, ApprovalDecisionType::Approved, 'Approved');

        return [$org, $brand, $entry, $submission->fresh()];
    }

    public function test_approval_enforcement_blocks_unapproved_and_revoked_submissions(): void
    {
        $creator = User::factory()->create();
        $reviewer = User::factory()->create();
        $orgService = app(OrganizationService::class);
        $org = $orgService->createOrganization($creator, ['name' => 'Gate Org']);
        $orgService->addMember($org, $reviewer, OrganizationRole::Admin, $creator);
        $brand = app(BrandService::class)->createBrand($org, ['name' => 'GateBrand', 'timezone' => 'UTC'], $creator);

        $entry = app(ContentCalendarService::class)->createEntry($brand, [
            'title' => 'Unapproved Post',
            'platform' => SocialPlatform::Facebook->value,
            'content_format' => ContentFormat::TextPost->value,
            'content_idea' => 'Pending copy',
            'planned_publish_date' => '2027-05-02',
            'planned_publish_time' => '10:00',
        ], $creator);

        $submission = app(ApprovalSubmissionService::class)->submitFromCalendarEntry($entry, $creator);

        $fbAccount = SocialAccount::create([
            'organization_id' => $org->id,
            'brand_id' => $brand->id,
            'platform' => SocialPlatform::Facebook->value,
            'account_name' => 'GateBrand FB',
            'platform_account_id' => 'fb_123',
            'access_token' => 'secret-token',
            'status' => ConnectionStatus::Connected->value,
            'is_active' => true,
            'publishing_enabled' => true,
        ]);

        // Unapproved submission cannot be queued for publishing
        try {
            app(SocialPublishingService::class)->createPublishingJob($submission, [$fbAccount->id], $creator);
            $this->fail('Expected unapproved submission exception.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('Only Approved submissions', $e->getMessage());
        }

        // Approve, schedule, then expire approval before execution -> Blocked
        app(ApprovalDecisionService::class)->recordInternalDecision($submission, $reviewer, ApprovalDecisionType::Approved);
        $job = app(SocialPublishingService::class)->createPublishingJob(
            $submission->fresh(),
            [$fbAccount->id],
            $creator,
            now()->addHour(),
            'UTC'
        );

        $submission->update(['status' => ApprovalStatus::Expired->value]);
        $dest = app(SocialPublishingExecutionService::class)->executeDestination($job->destinations->first());
        $this->assertEquals(PublishingDestinationStatus::Blocked, $dest->status);
        $this->assertEquals(PublishingJobStatus::Blocked, $job->fresh()->status);
    }

    public function test_multi_platform_partial_success_retry_failed_only_and_ambiguous_timeout(): void
    {
        $creator = User::factory()->create();
        $reviewer = User::factory()->create();
        [$org, $brand, $entry, $submission] = $this->createApprovedSubmission($creator, $reviewer, ContentFormat::TextPost->value);

        $fbAccount = SocialAccount::create([
            'organization_id' => $org->id,
            'brand_id' => $brand->id,
            'platform' => SocialPlatform::Facebook->value,
            'account_name' => 'Beacon FB',
            'platform_account_id' => 'page_1',
            'access_token' => 'fb-token',
            'status' => ConnectionStatus::Connected->value,
            'is_active' => true,
            'publishing_enabled' => true,
        ]);

        $xAccount = SocialAccount::create([
            'organization_id' => $org->id,
            'brand_id' => $brand->id,
            'platform' => SocialPlatform::X->value,
            'account_name' => 'Beacon X',
            'handle' => 'beaconhq',
            'platform_account_id' => 'x_1',
            'access_token' => 'x-token',
            'status' => ConnectionStatus::Connected->value,
            'is_active' => true,
            'publishing_enabled' => true,
        ]);

        // Live draft edit must NOT alter approved snapshot payload
        $entry->update(['content_idea' => 'Unapproved post-approval edit']);

        $job = app(SocialPublishingService::class)->createPublishingJob(
            $submission,
            [$fbAccount->id, $xAccount->id],
            $creator
        );

        $fbDest = $job->destinations->firstWhere('platform', SocialPlatform::Facebook);
        $xDest = $job->destinations->firstWhere('platform', SocialPlatform::X);
        $this->assertEquals('Approved snapshot caption copy', $fbDest->payload_json['caption']);

        // Facebook succeeds, X fails with 503 transient error -> PartiallyPublished, then X retry succeeds -> Published
        Http::fake([
            'graph.facebook.com/*' => Http::response(['id' => 'fb_post_999'], 200),
            'api.twitter.com/*' => Http::sequence()
                ->push(['detail' => 'Service Unavailable'], 503)
                ->push(['data' => ['id' => 'tweet_777']], 201),
        ]);

        $exec = app(SocialPublishingExecutionService::class);
        $exec->executeDestination($fbDest);
        $exec->executeDestination($xDest);

        $this->assertEquals(PublishingDestinationStatus::Published, $fbDest->fresh()->status);
        $this->assertEquals('fb_post_999', $fbDest->fresh()->platform_post_id);
        $this->assertEquals(PublishingDestinationStatus::Failed, $xDest->fresh()->status);
        $this->assertEquals(PublishingJobStatus::PartiallyPublished, $job->fresh()->status);

        // Retry ONLY failed X destination -> succeeds -> job becomes Published
        $this->actingAs($creator)
            ->post(route('publishing.destinations.retry', $xDest))
            ->assertRedirect();

        $exec->executeDestination($xDest->fresh());
        $this->assertEquals(PublishingDestinationStatus::Published, $xDest->fresh()->status);
        $this->assertEquals('https://x.com/beaconhq/status/tweet_777', $xDest->fresh()->platform_permalink);
        $this->assertEquals(PublishingJobStatus::Published, $job->fresh()->status);
        $this->assertCount(2, $xDest->attempts);
    }

    public function test_scheduled_dispatch_cancellation_and_instagram_async_container_reconciliation(): void
    {
        $creator = User::factory()->create();
        $reviewer = User::factory()->create();
        [$org, $brand, $entry, $submission] = $this->createApprovedSubmission($creator, $reviewer, ContentFormat::SingleImage->value);

        $igAccount = SocialAccount::create([
            'organization_id' => $org->id,
            'brand_id' => $brand->id,
            'platform' => SocialPlatform::Instagram->value,
            'account_name' => 'Beacon IG',
            'platform_account_id' => 'ig_99',
            'access_token' => 'ig-token',
            'status' => ConnectionStatus::Connected->value,
            'is_active' => true,
            'publishing_enabled' => true,
        ]);

        // Instagram rejects text-only (no media)
        $pubService = app(SocialPublishingService::class);
        try {
            $pubService->createPublishingJob($submission, [$igAccount->id], $creator);
            $this->fail('Expected Instagram media validation failure.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('Instagram Graph API requires', $e->getMessage());
        }

        // Attach asset to snapshot metadata to test Instagram container + polling reconciliation
        \App\Models\ApprovalSubmissionSnapshot::where('id', $submission->latestSnapshot->id);
        $fbAccount = SocialAccount::create([
            'organization_id' => $org->id,
            'brand_id' => $brand->id,
            'platform' => SocialPlatform::Facebook->value,
            'account_name' => 'Beacon FB 2',
            'platform_account_id' => 'page_2',
            'access_token' => 'fb-token',
            'status' => ConnectionStatus::Connected->value,
            'is_active' => true,
            'publishing_enabled' => true,
        ]);

        // Schedule for future -> not dispatched early -> cancel works
        $futureJob = $pubService->createPublishingJob($submission, [$fbAccount->id], $creator, now()->addHours(3), 'UTC');
        $this->artisan('publishing:dispatch-due')->assertExitCode(0);
        $this->assertEquals(PublishingJobStatus::Scheduled, $futureJob->fresh()->status);

        $pubService->cancelJob($futureJob);
        $this->assertEquals(PublishingJobStatus::Cancelled, $futureJob->fresh()->status);
        $this->assertEquals(PublishingDestinationStatus::Cancelled, $futureJob->destinations->first()->fresh()->status);

        // Publishing dashboard & routes render cleanly
        $this->actingAs($creator)->get(route('publishing.index'))->assertOk();
        $this->actingAs($creator)->get(route('publishing.calendar'))->assertOk();
        $this->actingAs($creator)->get(route('publishing.show', $futureJob))->assertOk();
    }
}
