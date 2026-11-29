<?php

namespace Tests\Feature;

use App\Enums\ApprovalStatus;
use App\Enums\ContentFormat;
use App\Enums\SocialPlatform;
use App\Models\User;
use App\Services\Approval\ApprovalCollaborationService;
use App\Services\Approval\ApprovalSubmissionService;
use App\Services\Approval\ClientReviewPortalService;
use App\Services\Brand\BrandService;
use App\Services\Content\ContentCalendarService;
use App\Services\Organization\OrganizationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientReviewPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_portal_security_internal_comment_isolation_and_decisions(): void
    {
        $owner = User::factory()->create();
        $org = app(OrganizationService::class)->createOrganization($owner, ['name' => 'Client Agency']);
        $brand = app(BrandService::class)->createBrand($org, ['name' => 'Client Brand', 'timezone' => 'UTC'], $owner);

        $entry = app(ContentCalendarService::class)->createEntry($brand, [
            'title' => 'Client Campaign Hero',
            'platform' => SocialPlatform::LinkedIn->value,
            'content_format' => ContentFormat::SingleImage->value,
            'content_idea' => 'Approved external-facing copy preview',
            'planned_publish_date' => '2027-04-10',
            'planned_publish_time' => '09:00',
        ], $owner);

        $submission = app(ApprovalSubmissionService::class)->submitFromCalendarEntry($entry, $owner);

        $collab = app(ApprovalCollaborationService::class);
        $collab->addInternalComment($submission, $owner, [
            'body' => 'SECRET INTERNAL NOTE: do not show to client',
            'visibility' => 'internal',
        ]);
        $collab->addInternalComment($submission, $owner, [
            'body' => 'Please review the headline above.',
            'visibility' => 'client_visible',
        ]);

        $portalService = app(ClientReviewPortalService::class);
        $created = $portalService->createInvitation($submission, $owner, [
            'client_name' => 'Jane Client',
            'client_email' => 'jane@client.com',
            'expires_in_days' => 5,
        ]);

        $token = $created['plain_token'];
        $invitation = $created['invitation'];

        // Token is stored hashed, never plaintext
        $this->assertNotEquals($token, $invitation->token_hash);
        $this->assertEquals(hash('sha256', $token), $invitation->token_hash);

        // Invalid token returns 404
        $this->get(route('client-review.show', str_repeat('a', 64)))->assertNotFound();

        // Valid token shows client_visible comment and strictly hides internal comment
        $this->get(route('client-review.show', $token))
            ->assertOk()
            ->assertSee('Approved external-facing copy preview')
            ->assertSee('Please review the headline above.')
            ->assertDontSee('SECRET INTERNAL NOTE');

        // Client posts comment and approves via unified engine
        $this->post(route('client-review.comment', $token), [
            'body' => 'Looks great to us!',
        ])->assertRedirect();

        $this->post(route('client-review.decision', $token), [
            'decision' => 'approved',
            'comment' => 'Client approved!',
        ])->assertRedirect();

        $this->assertEquals(ApprovalStatus::Approved, $submission->fresh()->status);

        // Revoked token is rejected
        $portalService->revokeInvitation($invitation, $owner);
        $this->get(route('client-review.show', $token))->assertNotFound();

        // Expired token is rejected
        $created2 = $portalService->createInvitation($submission, $owner, [
            'client_name' => 'Expired Client',
            'client_email' => 'exp@client.com',
        ]);
        $created2['invitation']->update(['expires_at' => now()->subMinute()]);
        $this->get(route('client-review.show', $created2['plain_token']))->assertNotFound();
    }
}
