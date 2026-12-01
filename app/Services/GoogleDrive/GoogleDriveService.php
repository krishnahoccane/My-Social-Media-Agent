<?php

namespace App\Services\GoogleDrive;

use App\Enums\ConnectionStatus;
use App\Enums\ResearchReportType;
use App\Models\Brand;
use App\Models\GoogleDriveConnection;
use App\Models\GoogleDriveFolder;
use App\Models\Organization;
use App\Models\User;
use App\Services\Activity\ActivityLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class GoogleDriveService
{
    public function __construct(
        protected GoogleDriveGatewayInterface $gateway,
        protected ActivityLogger $activityLogger
    ) {}

    public function isConfigured(): bool
    {
        return filled(config('services.google.client_id'))
            && filled(config('services.google.client_secret'));
    }

    public function buildAuthorizationUrl(Organization $organization, User $user): string
    {
        $statePayload = [
            'organization_id' => $organization->id,
            'user_id' => $user->id,
            'nonce' => Str::random(32),
        ];

        $encodedState = encrypt($statePayload);
        session()->put('google_drive_oauth_nonce', $statePayload['nonce']);

        return $this->gateway->getAuthorizationUrl($encodedState);
    }

    public function handleCallback(string $code, Organization $organization, User $user): GoogleDriveConnection
    {
        $payload = $this->gateway->exchangeAuthorizationCode($code);

        return DB::transaction(function () use ($payload, $organization, $user): GoogleDriveConnection {
            $existing = GoogleDriveConnection::withTrashed()
                ->where('organization_id', $organization->id)
                ->first();

            $attributes = [
                'organization_id' => $organization->id,
                'connected_by_user_id' => $user->id,
                'google_account_id' => $payload['account_id'] ?? null,
                'google_email' => $payload['email'] ?? null,
                'google_name' => $payload['name'] ?? null,
                'access_token' => $payload['access_token'],
                'refresh_token' => $payload['refresh_token'] ?? $existing?->refresh_token,
                'token_expires_at' => now()->addSeconds((int) ($payload['expires_in'] ?? 3600)),
                'scopes' => $payload['scopes'] ?? [],
                'status' => ConnectionStatus::Connected->value,
                'last_error' => null,
                'last_synced_at' => now(),
                'deleted_at' => null,
            ];

            if ($existing) {
                $existing->restore();
                $existing->update($attributes);
                $connection = $existing->refresh();
            } else {
                $connection = GoogleDriveConnection::create($attributes);
            }

            $this->activityLogger->log(
                $organization,
                'google_drive.connected',
                'Connected Google Drive account (' . ($connection->google_email ?? 'Unknown') . ').',
                $user,
                subject: $connection
            );

            return $connection;
        });
    }

    public function ensureValidAccessToken(GoogleDriveConnection $connection): GoogleDriveConnection
    {
        if (! $connection->access_token) {
            throw new RuntimeException('Google Drive is not connected.');
        }

        if ($connection->token_expires_at && $connection->token_expires_at->subMinutes(2)->isPast()) {
            if (! $connection->refresh_token) {
                $connection->update([
                    'status' => ConnectionStatus::Expired->value,
                    'last_error' => 'Session expired and no refresh token is available. Please reconnect.',
                ]);

                throw new RuntimeException('Google Drive session expired. Please reconnect.');
            }

            try {
                $refreshed = $this->gateway->refreshAccessToken($connection->refresh_token);

                $connection->update([
                    'access_token' => $refreshed['access_token'],
                    'refresh_token' => $refreshed['refresh_token'] ?? $connection->refresh_token,
                    'token_expires_at' => now()->addSeconds((int) ($refreshed['expires_in'] ?? 3600)),
                    'status' => ConnectionStatus::Connected->value,
                    'last_error' => null,
                ]);
            } catch (Throwable $e) {
                $connection->update([
                    'status' => ConnectionStatus::Expired->value,
                    'last_error' => $e->getMessage(),
                ]);

                throw $e;
            }
        }

        return $connection->refresh();
    }

    /**
     * @return list<array{id: string, name: string, web_view_link: ?string}>
     */
    public function listAvailableFolders(GoogleDriveConnection $connection, ?string $parentFolderId = null): array
    {
        $connection = $this->ensureValidAccessToken($connection);

        return $this->gateway->listFolders($connection->access_token, $parentFolderId);
    }

    public function selectRootFolder(
        GoogleDriveConnection $connection,
        string $folderId,
        string $folderName,
        User $actor
    ): GoogleDriveConnection {
        return DB::transaction(function () use ($connection, $folderId, $folderName, $actor): GoogleDriveConnection {
            $connection->update([
                'root_folder_id' => $folderId,
                'root_folder_name' => $folderName,
                'last_synced_at' => now(),
            ]);

            GoogleDriveFolder::updateOrCreate(
                [
                    'organization_id' => $connection->organization_id,
                    'brand_id' => null,
                    'folder_type' => GoogleDriveFolder::TYPE_ROOT,
                ],
                [
                    'google_drive_connection_id' => $connection->id,
                    'drive_folder_id' => $folderId,
                    'parent_drive_folder_id' => null,
                    'name' => $folderName,
                ]
            );

            $this->activityLogger->log(
                $connection->organization_id,
                'google_drive.root_selected',
                "Selected Google Drive root folder \"{$folderName}\".",
                $actor,
                subject: $connection
            );

            return $connection->refresh();
        });
    }

    public function createRootFolder(
        GoogleDriveConnection $connection,
        string $folderName,
        User $actor
    ): GoogleDriveConnection {
        $connection = $this->ensureValidAccessToken($connection);
        $created = $this->gateway->createFolder($connection->access_token, $folderName);

        return DB::transaction(function () use ($connection, $created, $actor): GoogleDriveConnection {
            $connection->update([
                'root_folder_id' => $created['id'],
                'root_folder_name' => $created['name'],
                'last_synced_at' => now(),
            ]);

            GoogleDriveFolder::updateOrCreate(
                [
                    'organization_id' => $connection->organization_id,
                    'brand_id' => null,
                    'folder_type' => GoogleDriveFolder::TYPE_ROOT,
                ],
                [
                    'google_drive_connection_id' => $connection->id,
                    'drive_folder_id' => $created['id'],
                    'parent_drive_folder_id' => null,
                    'name' => $created['name'],
                    'web_view_link' => $created['web_view_link'] ?? null,
                ]
            );

            $this->activityLogger->log(
                $connection->organization_id,
                'google_drive.root_created',
                "Created Google Drive root folder \"{$created['name']}\".",
                $actor,
                subject: $connection
            );

            return $connection->refresh();
        });
    }

    /**
     * @return list<GoogleDriveFolder>
     */
    public function provisionBrandFolders(Organization $organization, Brand $brand, User $actor): array
    {
        if ($brand->organization_id !== $organization->id) {
            throw new RuntimeException('Brand does not belong to this organization.');
        }

        $connection = $organization->googleDriveConnection;
        if (! $connection || ! $connection->isConnected()) {
            throw new RuntimeException('Google Drive is not connected for this organization.');
        }

        if (! $connection->root_folder_id) {
            throw new RuntimeException('Select or create a Google Drive root folder first.');
        }

        $connection = $this->ensureValidAccessToken($connection);

        $brandRootRecord = GoogleDriveFolder::where('organization_id', $organization->id)
            ->where('brand_id', $brand->id)
            ->where('folder_type', GoogleDriveFolder::TYPE_BRAND_ROOT)
            ->first();

        if (! $brandRootRecord) {
            $createdBrandRoot = $this->gateway->createFolder(
                $connection->access_token,
                $brand->name,
                $connection->root_folder_id
            );

            $brandRootRecord = GoogleDriveFolder::create([
                'organization_id' => $organization->id,
                'brand_id' => $brand->id,
                'google_drive_connection_id' => $connection->id,
                'drive_folder_id' => $createdBrandRoot['id'],
                'parent_drive_folder_id' => $connection->root_folder_id,
                'name' => $createdBrandRoot['name'],
                'folder_type' => GoogleDriveFolder::TYPE_BRAND_ROOT,
                'web_view_link' => $createdBrandRoot['web_view_link'] ?? null,
            ]);
        }

        $folders = [$brandRootRecord];

        foreach (GoogleDriveFolder::standardBrandSubfolders() as $type => $folderName) {
            $existingSub = GoogleDriveFolder::where('organization_id', $organization->id)
                ->where('brand_id', $brand->id)
                ->where('folder_type', $type)
                ->first();

            if ($existingSub) {
                $folders[] = $existingSub;
                continue;
            }

            $createdSub = $this->gateway->createFolder(
                $connection->access_token,
                $folderName,
                $brandRootRecord->drive_folder_id
            );

            $folders[] = GoogleDriveFolder::create([
                'organization_id' => $organization->id,
                'brand_id' => $brand->id,
                'google_drive_connection_id' => $connection->id,
                'drive_folder_id' => $createdSub['id'],
                'parent_drive_folder_id' => $brandRootRecord->drive_folder_id,
                'name' => $createdSub['name'],
                'folder_type' => $type,
                'web_view_link' => $createdSub['web_view_link'] ?? null,
            ]);
        }

        $this->activityLogger->log(
            $organization,
            'google_drive.brand_folders_provisioned',
            "Provisioned Google Drive folders for brand \"{$brand->name}\".",
            $actor,
            $brand,
            $brand
        );

        return $folders;
    }

    public function disconnect(GoogleDriveConnection $connection, User $actor): void
    {
        if ($connection->access_token) {
            try {
                $this->gateway->revokeToken($connection->access_token);
            } catch (Throwable) {
                // Best-effort token revocation; proceed with local disconnect.
            }
        }

        $connection->update([
            'access_token' => null,
            'refresh_token' => null,
            'token_expires_at' => null,
            'status' => ConnectionStatus::Disconnected->value,
            'last_error' => null,
        ]);

        $this->activityLogger->log(
            $connection->organization_id,
            'google_drive.disconnected',
            'Disconnected Google Drive integration.',
            $actor,
            subject: $connection
        );
    }

    /**
     * @return array<string, GoogleDriveFolder>
     */
    public function provisionBrandResearchFolders(Organization $organization, Brand $brand, ?User $actor = null): array
    {
        $connection = $organization->googleDriveConnection;
        if (! $connection || ! $connection->isConnected()) {
            throw new RuntimeException('Google Drive is not connected for this organization.');
        }

        if (! $connection->root_folder_id) {
            throw new RuntimeException('Select or create a Google Drive root folder first.');
        }

        $connection = $this->ensureValidAccessToken($connection);

        $brandRoot = GoogleDriveFolder::where('organization_id', $organization->id)
            ->where('brand_id', $brand->id)
            ->where('folder_type', GoogleDriveFolder::TYPE_BRAND_ROOT)
            ->first();

        if (! $brandRoot) {
            $this->provisionBrandFolders($organization, $brand, $actor ?? $organization->owner);
            $brandRoot = GoogleDriveFolder::where('organization_id', $organization->id)
                ->where('brand_id', $brand->id)
                ->where('folder_type', GoogleDriveFolder::TYPE_BRAND_ROOT)
                ->firstOrFail();
        }

        $researchRoot = GoogleDriveFolder::where('organization_id', $organization->id)
            ->where('brand_id', $brand->id)
            ->where('folder_type', 'research_root')
            ->first();

        if (! $researchRoot) {
            $created = $this->gateway->createFolder($connection->access_token, 'Research', $brandRoot->drive_folder_id);
            $researchRoot = GoogleDriveFolder::create([
                'organization_id' => $organization->id,
                'brand_id' => $brand->id,
                'google_drive_connection_id' => $connection->id,
                'drive_folder_id' => $created['id'],
                'parent_drive_folder_id' => $brandRoot->drive_folder_id,
                'name' => $created['name'],
                'folder_type' => 'research_root',
                'web_view_link' => $created['web_view_link'] ?? null,
            ]);
        }

        $subfolders = [
            'research_trend_reports' => 'Trend Reports',
            'research_competitor_reports' => 'Competitor Reports',
            'research_industry_reports' => 'Industry Reports',
            'research_weekly_reports' => 'Weekly Reports',
            'research_seasonal_opportunities' => 'Seasonal Opportunities',
        ];

        $map = ['research_root' => $researchRoot];
        foreach ($subfolders as $type => $name) {
            $existing = GoogleDriveFolder::where('organization_id', $organization->id)
                ->where('brand_id', $brand->id)
                ->where('folder_type', $type)
                ->first();

            if (! $existing) {
                $createdSub = $this->gateway->createFolder($connection->access_token, $name, $researchRoot->drive_folder_id);
                $existing = GoogleDriveFolder::create([
                    'organization_id' => $organization->id,
                    'brand_id' => $brand->id,
                    'google_drive_connection_id' => $connection->id,
                    'drive_folder_id' => $createdSub['id'],
                    'parent_drive_folder_id' => $researchRoot->drive_folder_id,
                    'name' => $createdSub['name'],
                    'folder_type' => $type,
                    'web_view_link' => $createdSub['web_view_link'] ?? null,
                ]);
            }

            $map[$type] = $existing;
        }

        return $map;
    }

    /**
     * @return array{id: string, name: string, web_view_link: ?string}
     */
    public function uploadResearchReport(
        Organization $organization,
        Brand $brand,
        ResearchReportType $reportType,
        string $filename,
        string $content,
        ?User $actor = null
    ): array {
        $connection = $organization->googleDriveConnection;
        if (! $connection || ! $connection->isConnected()) {
            throw new RuntimeException('Google Drive is not connected.');
        }

        $connection = $this->ensureValidAccessToken($connection);
        $folders = $this->provisionBrandResearchFolders($organization, $brand, $actor);

        $targetKey = match ($reportType) {
            ResearchReportType::DailyTrend => 'research_trend_reports',
            ResearchReportType::CompetitorAnalysis => 'research_competitor_reports',
            ResearchReportType::WeeklyIndustry => 'research_weekly_reports',
            ResearchReportType::SeasonalOpportunity => 'research_seasonal_opportunities',
            default => 'research_industry_reports',
        };

        $targetFolder = $folders[$targetKey] ?? $folders['research_root'];

        return $this->gateway->uploadFile(
            $connection->access_token,
            $filename,
            $content,
            'text/markdown',
            $targetFolder->drive_folder_id
        );
    }

    /**
     * @return array<string, GoogleDriveFolder>
     */
    public function provisionBrandContentCalendarFolders(Organization $organization, Brand $brand, ?User $actor = null): array
    {
        $connection = $organization->googleDriveConnection;
        if (! $connection || ! $connection->isConnected()) {
            throw new RuntimeException('Google Drive is not connected for this organization.');
        }

        if (! $connection->root_folder_id) {
            throw new RuntimeException('Select or create a Google Drive root folder first.');
        }

        $connection = $this->ensureValidAccessToken($connection);

        $brandRoot = GoogleDriveFolder::where('organization_id', $organization->id)
            ->where('brand_id', $brand->id)
            ->where('folder_type', GoogleDriveFolder::TYPE_BRAND_ROOT)
            ->first();

        if (! $brandRoot) {
            $this->provisionBrandFolders($organization, $brand, $actor ?? $organization->owner);
            $brandRoot = GoogleDriveFolder::where('organization_id', $organization->id)
                ->where('brand_id', $brand->id)
                ->where('folder_type', GoogleDriveFolder::TYPE_BRAND_ROOT)
                ->firstOrFail();
        }

        $calendarRoot = GoogleDriveFolder::where('organization_id', $organization->id)
            ->where('brand_id', $brand->id)
            ->where('folder_type', 'content_calendar_root')
            ->first();

        if (! $calendarRoot) {
            $created = $this->gateway->createFolder($connection->access_token, 'Content Calendar', $brandRoot->drive_folder_id);
            $calendarRoot = GoogleDriveFolder::create([
                'organization_id' => $organization->id,
                'brand_id' => $brand->id,
                'google_drive_connection_id' => $connection->id,
                'drive_folder_id' => $created['id'],
                'parent_drive_folder_id' => $brandRoot->drive_folder_id,
                'name' => $created['name'],
                'folder_type' => 'content_calendar_root',
                'web_view_link' => $created['web_view_link'] ?? null,
            ]);
        }

        $subfolders = [
            'content_plans' => 'Content Plans',
            'batch_reports' => 'Batch Reports',
            'planning_exports' => 'Planning Exports',
            'creative_briefs' => 'Creative Briefs',
        ];

        $map = ['content_calendar_root' => $calendarRoot];
        foreach ($subfolders as $type => $name) {
            $existing = GoogleDriveFolder::where('organization_id', $organization->id)
                ->where('brand_id', $brand->id)
                ->where('folder_type', $type)
                ->first();

            if (! $existing) {
                $createdSub = $this->gateway->createFolder($connection->access_token, $name, $calendarRoot->drive_folder_id);
                $existing = GoogleDriveFolder::create([
                    'organization_id' => $organization->id,
                    'brand_id' => $brand->id,
                    'google_drive_connection_id' => $connection->id,
                    'drive_folder_id' => $createdSub['id'],
                    'parent_drive_folder_id' => $calendarRoot->drive_folder_id,
                    'name' => $createdSub['name'],
                    'folder_type' => $type,
                    'web_view_link' => $createdSub['web_view_link'] ?? null,
                ]);
            }

            $map[$type] = $existing;
        }

        return $map;
    }

    /**
     * @return array{id: string, name: string, web_view_link: ?string}
     */
    public function uploadContentCalendarExport(
        Organization $organization,
        Brand $brand,
        string $subfolderKey,
        string $filename,
        string $content,
        ?User $actor = null
    ): array {
        $connection = $organization->googleDriveConnection;
        if (! $connection || ! $connection->isConnected()) {
            throw new RuntimeException('Google Drive is not connected.');
        }

        $connection = $this->ensureValidAccessToken($connection);
        $folders = $this->provisionBrandContentCalendarFolders($organization, $brand, $actor);
        $targetFolder = $folders[$subfolderKey] ?? $folders['content_calendar_root'];

        return $this->gateway->uploadFile(
            $connection->access_token,
            $filename,
            $content,
            'text/markdown',
            $targetFolder->drive_folder_id
        );
    }

    /**
     * @return array<string, GoogleDriveFolder>
     */
    public function provisionBrandStudioFolders(Organization $organization, Brand $brand, ?User $actor = null): array
    {
        $connection = $organization->googleDriveConnection;
        if (! $connection || ! $connection->isConnected()) {
            throw new RuntimeException('Google Drive is not connected for this organization.');
        }

        if (! $connection->root_folder_id) {
            throw new RuntimeException('Select or create a Google Drive root folder first.');
        }

        $connection = $this->ensureValidAccessToken($connection);

        $brandRoot = GoogleDriveFolder::where('organization_id', $organization->id)
            ->where('brand_id', $brand->id)
            ->where('folder_type', GoogleDriveFolder::TYPE_BRAND_ROOT)
            ->first();

        if (! $brandRoot) {
            $this->provisionBrandFolders($organization, $brand, $actor ?? $organization->owner);
            $brandRoot = GoogleDriveFolder::where('organization_id', $organization->id)
                ->where('brand_id', $brand->id)
                ->where('folder_type', GoogleDriveFolder::TYPE_BRAND_ROOT)
                ->firstOrFail();
        }

        $studioRoot = GoogleDriveFolder::where('organization_id', $organization->id)
            ->where('brand_id', $brand->id)
            ->where('folder_type', 'studio_root')
            ->first();

        if (! $studioRoot) {
            $created = $this->gateway->createFolder($connection->access_token, 'Content Studio', $brandRoot->drive_folder_id);
            $studioRoot = GoogleDriveFolder::create([
                'organization_id' => $organization->id,
                'brand_id' => $brand->id,
                'google_drive_connection_id' => $connection->id,
                'drive_folder_id' => $created['id'],
                'parent_drive_folder_id' => $brandRoot->drive_folder_id,
                'name' => $created['name'],
                'folder_type' => 'studio_root',
                'web_view_link' => $created['web_view_link'] ?? null,
            ]);
        }

        $subfolders = [
            'studio_generated_images' => 'Generated Images',
            'studio_carousel_assets' => 'Carousel Assets',
            'studio_reels_videos' => 'Reels & Videos',
            'studio_thumbnails' => 'Thumbnails',
            'studio_copy_captions' => 'Copy & Captions',
            'studio_creative_briefs' => 'Creative Briefs',
            'studio_archived_projects' => 'Archived Projects',
        ];

        $map = ['studio_root' => $studioRoot];
        foreach ($subfolders as $type => $name) {
            $existing = GoogleDriveFolder::where('organization_id', $organization->id)
                ->where('brand_id', $brand->id)
                ->where('folder_type', $type)
                ->first();

            if (! $existing) {
                $createdSub = $this->gateway->createFolder($connection->access_token, $name, $studioRoot->drive_folder_id);
                $existing = GoogleDriveFolder::create([
                    'organization_id' => $organization->id,
                    'brand_id' => $brand->id,
                    'google_drive_connection_id' => $connection->id,
                    'drive_folder_id' => $createdSub['id'],
                    'parent_drive_folder_id' => $studioRoot->drive_folder_id,
                    'name' => $createdSub['name'],
                    'folder_type' => $type,
                    'web_view_link' => $createdSub['web_view_link'] ?? null,
                ]);
            }

            $map[$type] = $existing;
        }

        return $map;
    }

    /**
     * @return array{id: string, name: string, web_view_link: ?string}
     */
    public function uploadStudioAsset(
        Organization $organization,
        Brand $brand,
        string $subfolderKey,
        string $filename,
        string $content,
        string $mimeType,
        ?User $actor = null
    ): array {
        $connection = $organization->googleDriveConnection;
        if (! $connection || ! $connection->isConnected()) {
            throw new RuntimeException('Google Drive is not connected.');
        }

        $connection = $this->ensureValidAccessToken($connection);
        $folders = $this->provisionBrandStudioFolders($organization, $brand, $actor);
        $targetFolder = $folders[$subfolderKey] ?? $folders['studio_generated_images'];

        return $this->gateway->uploadFile(
            $connection->access_token,
            $filename,
            $content,
            $mimeType,
            $targetFolder->drive_folder_id
        );
    }

    public function deleteFile(Organization $organization, string $fileId): void
    {
        if ($fileId === '') {
            return;
        }

        $connection = $organization->googleDriveConnection;
        if (! $connection || ! $connection->isConnected()) {
            return;
        }

        $connection = $this->ensureValidAccessToken($connection);

        if (method_exists($this->gateway, 'deleteFile')) {
            try {
                $this->gateway->deleteFile($connection->access_token, $fileId);
            } catch (Throwable $e) {
                if (! str_contains($e->getMessage(), '404') && ! str_contains(strtolower($e->getMessage()), 'not found')) {
                    throw $e;
                }
            }
        }
    }
}
