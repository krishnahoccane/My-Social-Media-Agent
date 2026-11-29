<?php

namespace App\Services\Approval;

use App\Models\ApprovalSubmission;
use App\Models\User;
use App\Services\AI\AIRequestHandler;
use App\Services\AI\BrandContextService;

class ApprovalAiReviewService
{
    public function __construct(
        protected AIRequestHandler $requestHandler,
        protected BrandContextService $brandContextService
    ) {}

    /**
     * Advisory-only AI review. Never approves, rejects, or submits content.
     *
     * @return array<string, mixed>
     */
    public function reviewSubmission(ApprovalSubmission $submission, User $actor): array
    {
        $snapshot = $submission->latestSnapshot()->firstOrFail();
        $brand = $submission->brand;
        $organization = $submission->organization;

        $context = $this->brandContextService->buildContext($organization, $brand);

        $prompt = "Perform an ADVISORY content quality & brand-guideline review for this submitted social post. "
            . "Do NOT claim legal or factual certainty, and do NOT issue an approval decision.\n\n"
            . "Platform: {$snapshot->platform}\n"
            . "Format: {$snapshot->content_format}\n"
            . "Title: {$snapshot->title}\n"
            . 'Headline: ' . ($snapshot->headline ?? 'None') . "\n"
            . 'Caption: ' . ($snapshot->caption ?? 'None') . "\n"
            . 'CTA: ' . ($snapshot->cta ?? 'None') . "\n"
            . 'Hashtags: ' . implode(', ', $snapshot->hashtags ?? []) . "\n"
            . 'Assets count: ' . count($snapshot->assets_snapshot ?? []) . "\n"
            . "Return JSON with: advisory_summary (string), guideline_alignment (string), missing_elements (array of strings), potential_risks (array of strings), suggested_revisions (array of strings).";

        $schema = [
            'type' => 'OBJECT',
            'properties' => [
                'advisory_summary' => ['type' => 'STRING'],
                'guideline_alignment' => ['type' => 'STRING'],
                'missing_elements' => ['type' => 'ARRAY', 'items' => ['type' => 'STRING']],
                'potential_risks' => ['type' => 'ARRAY', 'items' => ['type' => 'STRING']],
                'suggested_revisions' => ['type' => 'ARRAY', 'items' => ['type' => 'STRING']],
            ],
        ];

        $response = $this->requestHandler->send(
            organization: $organization,
            brand: $brand,
            user: $actor,
            conversation: null,
            systemInstruction: $context['system_instruction'] . "\n\nRole: Advisory Brand & Editorial Reviewer. Never approve or reject.",
            messages: [['role' => 'user', 'content' => $prompt]],
            responseSchema: $schema,
            temperature: 0.3,
        );

        $data = $response->structuredData ?? [];

        return [
            'advisory_only' => true,
            'disclaimer' => 'AI-generated advisory review only. Human reviewers retain sole approval authority.',
            'advisory_summary' => $data['advisory_summary'] ?? $response->text ?? 'No summary generated.',
            'guideline_alignment' => $data['guideline_alignment'] ?? '',
            'missing_elements' => (array) ($data['missing_elements'] ?? []),
            'potential_risks' => (array) ($data['potential_risks'] ?? []),
            'suggested_revisions' => (array) ($data['suggested_revisions'] ?? []),
        ];
    }
}
