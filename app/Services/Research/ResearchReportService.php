<?php

namespace App\Services\Research;

use App\Enums\ResearchReportType;
use App\Models\Brand;
use App\Models\ResearchReport;
use App\Models\ResearchReportVersion;
use App\Models\ResearchTask;
use App\Models\User;
use App\Services\GoogleDrive\GoogleDriveService;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ResearchReportService
{
    public function __construct(
        protected GoogleDriveService $driveService
    ) {}

    /**
     * @param  array{
     *   executive_summary: string,
     *   key_findings?: list<string>,
     *   opportunities?: list<string>,
     *   sources?: list<array<string, mixed>>,
     *   confidence_assessment?: ?string,
     *   research_task_id?: ?int
     * }  $versionData
     */
    public function createReport(
        Brand $brand,
        ResearchReportType $reportType,
        string $title,
        array $versionData,
        ?User $actor = null
    ): ResearchReport {
        return DB::transaction(function () use ($brand, $reportType, $title, $versionData, $actor): ResearchReport {
            $report = ResearchReport::create([
                'organization_id' => $brand->organization_id,
                'brand_id' => $brand->id,
                'created_by_user_id' => $actor?->id,
                'report_type' => $reportType->value,
                'title' => $title,
                'status' => 'published',
                'current_version' => 1,
            ]);

            ResearchReportVersion::create([
                'research_report_id' => $report->id,
                'organization_id' => $brand->organization_id,
                'brand_id' => $brand->id,
                'research_task_id' => $versionData['research_task_id'] ?? null,
                'version_number' => 1,
                'executive_summary' => $versionData['executive_summary'],
                'key_findings' => $versionData['key_findings'] ?? [],
                'opportunities' => $versionData['opportunities'] ?? [],
                'sources' => $versionData['sources'] ?? [],
                'confidence_assessment' => $versionData['confidence_assessment'] ?? 'Evidence-based AI assessment',
                'researched_at' => now(),
                'created_by_user_id' => $actor?->id,
            ]);

            return $report->load('versions');
        });
    }

    /**
     * Creates a new immutable version without overwriting previous versions.
     *
     * @param  array<string, mixed>  $versionData
     */
    public function addVersion(ResearchReport $report, array $versionData, ?User $actor = null): ResearchReportVersion
    {
        return DB::transaction(function () use ($report, $versionData, $actor): ResearchReportVersion {
            $nextVersion = ((int) $report->versions()->max('version_number')) + 1;

            $version = ResearchReportVersion::create([
                'research_report_id' => $report->id,
                'organization_id' => $report->organization_id,
                'brand_id' => $report->brand_id,
                'research_task_id' => $versionData['research_task_id'] ?? null,
                'version_number' => $nextVersion,
                'executive_summary' => (string) ($versionData['executive_summary'] ?? ''),
                'key_findings' => $versionData['key_findings'] ?? [],
                'opportunities' => $versionData['opportunities'] ?? [],
                'sources' => $versionData['sources'] ?? [],
                'confidence_assessment' => $versionData['confidence_assessment'] ?? 'Evidence-based AI assessment',
                'researched_at' => now(),
                'created_by_user_id' => $actor?->id,
            ]);

            $report->update([
                'current_version' => $nextVersion,
                'drive_sync_status' => 'not_synced',
            ]);

            return $version;
        });
    }

    public function archive(ResearchReport $report): ResearchReport
    {
        $report->update(['status' => 'archived']);

        return $report->refresh();
    }

    public function renderMarkdown(ResearchReport $report): string
    {
        $version = $report->latestVersion();
        $lines = [
            "# {$report->title}",
            "- **Type:** {$report->report_type->label()}",
            "- **Version:** v{$report->current_version}",
            '- **Researched At:** ' . ($version?->researched_at?->toIso8601String() ?? now()->toIso8601String()),
            '',
            '## Executive Summary',
            $version?->executive_summary ?? '',
            '',
            '## Key Findings',
        ];

        foreach ($version?->key_findings ?? [] as $finding) {
            $lines[] = "- {$finding}";
        }

        $lines[] = '';
        $lines[] = '## Opportunities';
        foreach ($version?->opportunities ?? [] as $opp) {
            $lines[] = "- {$opp}";
        }

        $lines[] = '';
        $lines[] = '## Sources';
        foreach ($version?->sources ?? [] as $source) {
            $title = $source['title'] ?? 'Source';
            $url = $source['url'] ?? '';
            $lines[] = "- [{$title}]({$url})";
        }

        return implode("\n", $lines);
    }

    public function syncToGoogleDrive(ResearchReport $report, ?User $actor = null): ResearchReport
    {
        $brand = $report->brand()->with('organization')->firstOrFail();
        $organization = $brand->organization;

        try {
            $markdown = $this->renderMarkdown($report);
            $filename = str_replace(' ', '-', strtolower($report->title)) . "-v{$report->current_version}.md";

            $driveFile = $this->driveService->uploadResearchReport(
                $organization,
                $brand,
                $report->report_type,
                $filename,
                $markdown,
                $actor
            );

            $report->update([
                'drive_file_id' => $driveFile['id'],
                'drive_sync_status' => 'synced',
                'drive_synced_at' => now(),
            ]);

            $latest = $report->latestVersion();
            if ($latest) {
                $latest->update(['drive_file_id' => $driveFile['id']]);
            }

            return $report->refresh();
        } catch (\Throwable $e) {
            $report->update(['drive_sync_status' => 'failed']);

            throw new RuntimeException('Google Drive sync failed: ' . $e->getMessage(), 0, $e);
        }
    }
}
