<?php

namespace Tests\Feature;

use App\Enums\ContentFormat;
use App\Enums\SocialPlatform;
use App\Livewire\Content\DeleteCalendarEntryModal;
use App\Models\ContentStudioAsset;
use App\Models\ContentStudioProject;
use App\Models\SocialPublishingJob;
use App\Models\User;
use App\Services\Brand\BrandService;
use App\Services\Content\ContentCalendarService;
use App\Services\Context\TenantContext;
use App\Services\Organization\OrganizationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ContentCalendarDeletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_calendar_entry_deletion_checklist_select_all_deletes_connected_records(): void
    {
        Storage::fake('local');

        $user = User::factory()->create();
        $org = app(OrganizationService::class)->createOrganization($user, ['name' => 'Delete Org']);
        $brand = app(BrandService::class)->createBrand($org, ['name' => 'Delete Brand', 'timezone' => 'UTC'], $user);

        app(TenantContext::class)->switchOrganization($user, $org);
        app(TenantContext::class)->switchBrand($user, $brand);

        $entry = app(ContentCalendarService::class)->createEntry($brand, [
            'title' => 'Delete Me Entry',
            'platform' => SocialPlatform::Instagram->value,
            'content_format' => ContentFormat::SingleImage->value,
            'planned_publish_date' => '2027-03-01',
            'planned_publish_time' => '10:00',
        ], $user);

        $project = ContentStudioProject::create([
            'organization_id' => $org->id,
            'brand_id' => $brand->id,
            'content_calendar_entry_id' => $entry->id,
            'title' => 'Connected Studio Project',
            'platform' => SocialPlatform::Instagram->value,
            'content_format' => ContentFormat::SingleImage->value,
            'created_by_user_id' => $user->id,
        ]);

        Storage::disk('local')->put('temp-studio/test.png', 'bytes');
        $asset = ContentStudioAsset::create([
            'organization_id' => $org->id,
            'brand_id' => $brand->id,
            'content_studio_project_id' => $project->id,
            'asset_type' => 'generated_image',
            'title' => 'Connected Image',
            'temp_local_path' => 'temp-studio/test.png',
            'drive_file_id' => 'drive-file-123',
            'status' => 'ready',
            'created_by_user_id' => $user->id,
        ]);

        $job = SocialPublishingJob::create([
            'organization_id' => $org->id,
            'brand_id' => $brand->id,
            'content_calendar_entry_id' => $entry->id,
            'scheduled_at_utc' => now()->addDay(),
            'timezone' => 'UTC',
            'status' => 'scheduled',
            'created_by_user_id' => $user->id,
        ]);

        $this->actingAs($user);

        Livewire::test(DeleteCalendarEntryModal::class)
            ->call('open', $entry->id)
            ->assertSet('counts.studio_projects', 1)
            ->assertSet('counts.assets_and_images', 1)
            ->assertSet('counts.scheduled_posts', 1)
            ->assertSet('counts.drive_files', 1)
            ->set('selectAll', true)
            ->assertSet('deleteStudioProjects', true)
            ->assertSet('deleteAssetsAndImages', true)
            ->assertSet('deleteScheduledPosts', true)
            ->assertSet('deleteDriveFiles', true)
            ->call('confirmDelete')
            ->assertDispatched('calendar-entry-deleted');

        $this->assertSoftDeleted('content_calendar_entries', ['id' => $entry->id]);
        $this->assertSoftDeleted('content_studio_projects', ['id' => $project->id]);
        $this->assertSoftDeleted('content_studio_assets', ['id' => $asset->id]);
        $this->assertSoftDeleted('social_publishing_jobs', ['id' => $job->id]);
        Storage::disk('local')->assertMissing('temp-studio/test.png');
    }

    public function test_calendar_entry_deletion_keeps_unchecked_connected_records(): void
    {
        $user = User::factory()->create();
        $org = app(OrganizationService::class)->createOrganization($user, ['name' => 'Keep Org']);
        $brand = app(BrandService::class)->createBrand($org, ['name' => 'Keep Brand', 'timezone' => 'UTC'], $user);

        app(TenantContext::class)->switchOrganization($user, $org);
        app(TenantContext::class)->switchBrand($user, $brand);

        $entry = app(ContentCalendarService::class)->createEntry($brand, [
            'title' => 'Entry Only',
            'platform' => SocialPlatform::LinkedIn->value,
            'content_format' => ContentFormat::TextPost->value,
            'planned_publish_date' => '2027-03-02',
            'planned_publish_time' => '10:00',
        ], $user);

        $project = ContentStudioProject::create([
            'organization_id' => $org->id,
            'brand_id' => $brand->id,
            'content_calendar_entry_id' => $entry->id,
            'title' => 'Keep This Project',
            'platform' => SocialPlatform::LinkedIn->value,
            'content_format' => ContentFormat::TextPost->value,
            'created_by_user_id' => $user->id,
        ]);

        $this->actingAs($user);

        Livewire::test(DeleteCalendarEntryModal::class)
            ->call('open', $entry->id)
            ->call('confirmDelete');

        $this->assertSoftDeleted('content_calendar_entries', ['id' => $entry->id]);
        $this->assertDatabaseHas('content_studio_projects', [
            'id' => $project->id,
            'deleted_at' => null,
            'content_calendar_entry_id' => null,
        ]);
    }
}
