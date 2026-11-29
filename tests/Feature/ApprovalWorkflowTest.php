<?php

namespace Tests\Feature;

use App\Enums\ApprovalDecisionType;
use App\Enums\ApprovalStatus;
use App\Enums\ContentFormat;
use App\Enums\OrganizationRole;
use App\Enums\SocialPlatform;
use App\Models\AiProvider;
use App\Models\ContentStudioVariation;
use App\Models\User;
use App\Services\Approval\ApprovalAiReviewService;
use App\Services\Approval\ApprovalCollaborationService;
use App\Services\Approval\ApprovalDecisionService;
use App\Services\Approval\ApprovalSubmissionService;
use App\Services\Approval\ApprovalWorkflowService;
use App\Services\Brand\BrandService;
use App\Services\Content\ContentCalendarService;
use App\Services\Organization\OrganizationService;
use App\Services\Studio\ContentStudioService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use LogicException;
use Tests\TestCase;

class ApprovalWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_sequential_two_stage_all_and_any_one_approval_with_immutable_snapshot_and_no_self_approval(): void
    {
        $owner = User::factory()->create();
        $reviewer1 = User::factory()->create();
        $reviewer2 = User::factory()->create();
        $outsider = User::factory()->create();

        $orgService = app(OrganizationService::class);
        $org = $orgService->createOrganization($owner, ['name' => 'Approval Org']);
        $orgService->addMember($org, $reviewer1, OrganizationRole::Admin, $owner);
        $orgService->addMember($org, $reviewer2, OrganizationRole::Editor, $owner);

        $brand = app(BrandService::class)->createBrand($org, ['name' => 'Apex', 'timezone' => 'UTC'], $owner);

        $workflow = app(ApprovalWorkflowService::class)->createWorkflow($org, $brand, [
            'name' => 'Two-Step Team Review',
            'is_active' => true,
            'is_default' => true,
            'allow_self_approval' => false,
        ], [
            [
                'name' => 'Content Team Peer Review',
                'execution_mode' => 'sequential',
                'approval_rule' => 'any_one',
                'assigned_user_ids' => [$reviewer1->id, $reviewer2->id],
            ],
            [
                'name' => 'Brand Manager Signoff',
                'execution_mode' => 'sequential',
                'approval_rule' => 'all',
                'assigned_user_ids' => [$reviewer1->id],
            ],
        ], $owner);

        $entry = app(ContentCalendarService::class)->createEntry($brand, [
            'title' => 'Product Launch Post',
            'platform' => SocialPlatform::Instagram->value,
            'content_format' => ContentFormat::SingleImage->value,
            'content_idea' => 'Original submitted caption copy',
            'planned_publish_date' => '2027-03-10',
            'planned_publish_time' => '10:00',
        ], $owner);

        $submission = app(ApprovalSubmissionService::class)->submitFromCalendarEntry($entry, $owner, $workflow->id);
        $this->assertEquals(ApprovalStatus::Submitted, $submission->status);
        $this->assertCount(1, $submission->snapshots);
        $this->assertEquals('Original submitted caption copy', $submission->latestSnapshot->caption);

        // Duplicate active submission blocked
        try {
            app(ApprovalSubmissionService::class)->submitFromCalendarEntry($entry, $owner, $workflow->id);
            $this->fail('Expected duplicate active submission exception.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('already exists', $e->getMessage());
        }

        // Editing underlying entry does NOT alter immutable snapshot
        $entry->update(['content_idea' => 'Edited live draft after submission']);
        $this->assertEquals('Original submitted caption copy', $submission->latestSnapshot->fresh()->caption);

        // Snapshot immutability enforced at model layer
        try {
            $submission->latestSnapshot->update(['caption' => 'Tampered']);
            $this->fail('Expected immutable snapshot exception.');
        } catch (LogicException $e) {
            $this->assertStringContainsString('immutable', $e->getMessage());
        }

        $decisionService = app(ApprovalDecisionService::class);

        // Self-approval blocked
        try {
            $decisionService->recordInternalDecision($submission, $owner, ApprovalDecisionType::Approved);
            $this->fail('Expected self-approval exception.');
        } catch (AuthorizationException $e) {
            $this->assertStringContainsString('Self-approval', $e->getMessage());
        }

        // Outsider blocked
        try {
            $decisionService->recordInternalDecision($submission, $outsider, ApprovalDecisionType::Approved);
            $this->fail('Expected outsider exception.');
        } catch (AuthorizationException $e) {
            $this->assertStringContainsString('not assigned', $e->getMessage());
        }

        // Stage 1 (any_one): reviewer2 approves -> advances to Stage 2
        $decisionService->recordInternalDecision($submission, $reviewer2, ApprovalDecisionType::Approved, 'Copy looks sharp');
        $submission->refresh();
        $this->assertEquals(ApprovalStatus::InReview, $submission->status);
        $this->assertEquals(2, $submission->current_stage_order);

        // Stage 2: reviewer1 approves -> Approved
        $decisionService->recordInternalDecision($submission, $reviewer1, ApprovalDecisionType::Approved, 'Final signoff');
        $submission->refresh();
        $this->assertEquals(ApprovalStatus::Approved, $submission->status);
        $this->assertCount(2, $submission->decisions);

        // Approval routes render cleanly
        $this->actingAs($owner)->get(route('approvals.index'))->assertOk();
        $this->actingAs($owner)->get(route('approvals.workflows'))->assertOk();
        $this->actingAs($owner)->get(route('approvals.review', $submission))->assertOk();
    }

    public function test_revision_request_resubmission_collaboration_and_ai_advisory_review(): void
    {
        $creator = User::factory()->create();
        $reviewer = User::factory()->create();
        $orgService = app(OrganizationService::class);
        $org = $orgService->createOrganization($creator, ['name' => 'Collab Org']);
        $orgService->addMember($org, $reviewer, OrganizationRole::Admin, $creator);

        $brand = app(BrandService::class)->createBrand($org, ['name' => 'Pulse', 'timezone' => 'UTC'], $creator);

        $project = app(ContentStudioService::class)->createProject($brand, [
            'title' => 'Spring Reel',
            'platform' => 'instagram',
            'content_format' => 'single_image',
        ], $creator);

        ContentStudioVariation::create([
            'organization_id' => $org->id,
            'brand_id' => $brand->id,
            'content_studio_project_id' => $project->id,
            'version_number' => 1,
            'variation_type' => 'medium_caption',
            'platform' => 'instagram',
            'primary_text' => 'Initial v1 caption',
            'cta' => 'Learn more',
            'is_selected' => true,
        ]);

        $submissionService = app(ApprovalSubmissionService::class);
        $submission = $submissionService->submitFromStudioProject($project, $creator);

        $collab = app(ApprovalCollaborationService::class);
        $comment = $collab->addInternalComment($submission, $reviewer, [
            'body' => 'Hey @' . strtok($creator->name, ' ') . ' please tighten the CTA.',
            'visibility' => 'internal',
            'element_type' => 'cta',
        ]);

        $this->assertCount(1, $comment->mentions);

        // Cannot edit another user's comment
        try {
            $collab->editComment($comment, $creator, 'Tampered');
            $this->fail('Expected unauthorized comment edit exception.');
        } catch (AuthorizationException $e) {
            $this->assertStringContainsString('own comments', $e->getMessage());
        }

        // Visual annotation with normalized coordinates
        $annotation = $collab->addAnnotation($submission, $reviewer, [
            'target_type' => 'image',
            'x_percent' => 42.5,
            'y_percent' => 68.0,
            'note' => 'Increase contrast behind headline',
        ]);
        $this->assertEquals(42.5, $annotation->x_percent);

        // Request revisions (requires comment)
        $decisionService = app(ApprovalDecisionService::class);
        $decisionService->recordInternalDecision($submission, $reviewer, ApprovalDecisionType::RevisionRequested, 'Tighten CTA and contrast');
        $this->assertEquals(ApprovalStatus::RevisionRequested, $submission->fresh()->status);

        // Creator updates Studio copy and resubmits -> creates v2 snapshot while preserving v1 and previous decision
        ContentStudioVariation::create([
            'organization_id' => $org->id,
            'brand_id' => $brand->id,
            'content_studio_project_id' => $project->id,
            'version_number' => 2,
            'variation_type' => 'medium_caption',
            'platform' => 'instagram',
            'primary_text' => 'Updated v2 caption with punchy CTA',
            'cta' => 'Start Free Today',
            'is_selected' => true,
        ]);

        $resubmitted = $submissionService->resubmit($submission->fresh(), $creator);
        $this->assertEquals(ApprovalStatus::Resubmitted, $resubmitted->status);
        $this->assertCount(2, $resubmitted->snapshots);
        $this->assertEquals('Updated v2 caption with punchy CTA', $resubmitted->latestSnapshot->caption);
        $this->assertCount(1, $resubmitted->decisions);

        // Advisory AI review never approves/rejects
        AiProvider::create([
            'name' => 'Gemini',
            'driver' => 'gemini',
            'api_key' => 'test-key',
            'default_model' => 'gemini-2.5-flash',
            'is_active' => true,
        ]);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [['text' => json_encode([
                        'advisory_summary' => 'Caption aligns with brand tone.',
                        'guideline_alignment' => 'Strong',
                        'missing_elements' => [],
                        'potential_risks' => [],
                        'suggested_revisions' => [],
                    ])]]],
                ]],
                'usageMetadata' => ['promptTokenCount' => 50, 'candidatesTokenCount' => 30, 'totalTokenCount' => 80],
            ], 200),
        ]);

        $aiResult = app(ApprovalAiReviewService::class)->reviewSubmission($resubmitted, $reviewer);
        $this->assertTrue($aiResult['advisory_only']);
        $this->assertEquals(ApprovalStatus::Resubmitted, $resubmitted->fresh()->status);
    }
}
