<?php

namespace App\Livewire\Content;

use App\Enums\SocialPlatform;
use App\Models\Brand;
use App\Models\ContentPlatformSchedule;
use App\Models\Organization;
use App\Services\Context\TenantContext;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class ContentScheduleSettings extends Component
{
    public Organization $organization;
    public ?int $brandId = null;

    public string $platform = 'instagram';
    public string $preferredDaysInput = 'monday, wednesday, friday';
    public string $preferredTimesInput = '09:00, 18:00';
    public int $postsPerWeek = 3;
    public int $maxPostsPerDay = 2;
    public int $minGapHours = 4;
    public bool $allowWeekends = true;
    public bool $notifyBatchReminders = true;

    public function mount(TenantContext $tenantContext): void
    {
        $user = auth()->user();
        $organization = $tenantContext->currentOrganization($user);
        abort_if(! $organization, 404);

        $this->organization = $organization;
        $this->brandId = $tenantContext->currentBrand($user)?->id;
        $this->loadPlatformSettings();
    }

    public function updatedPlatform(): void
    {
        $this->loadPlatformSettings();
    }

    protected function loadPlatformSettings(): void
    {
        $brand = $this->activeBrand();
        if (! $brand) {
            return;
        }

        $setting = ContentPlatformSchedule::forBrand($brand)->where('platform', $this->platform)->first();
        if ($setting) {
            $this->preferredDaysInput = implode(', ', $setting->preferred_days ?? []);
            $this->preferredTimesInput = implode(', ', $setting->preferred_times ?? []);
            $this->postsPerWeek = $setting->posts_per_week;
            $this->maxPostsPerDay = $setting->max_posts_per_day;
            $this->minGapHours = $setting->min_gap_hours;
            $this->allowWeekends = $setting->allow_weekends;
            $this->notifyBatchReminders = $setting->notify_batch_reminders;
        }
    }

    public function save(): void
    {
        $brand = $this->activeBrand();
        abort_if(! $brand, 404);
        Gate::authorize('update', $brand);

        $this->validate([
            'postsPerWeek' => ['required', 'integer', 'min:1', 'max:28'],
            'maxPostsPerDay' => ['required', 'integer', 'min:1', 'max:10'],
            'minGapHours' => ['required', 'integer', 'min:1', 'max:48'],
        ]);

        ContentPlatformSchedule::updateOrCreate(
            ['brand_id' => $brand->id, 'platform' => $this->platform],
            [
                'organization_id' => $brand->organization_id,
                'timezone' => $brand->timezone ?: 'UTC',
                'preferred_days' => array_values(array_filter(array_map('trim', explode(',', $this->preferredDaysInput)))),
                'preferred_times' => array_values(array_filter(array_map('trim', explode(',', $this->preferredTimesInput)))),
                'posts_per_week' => $this->postsPerWeek,
                'max_posts_per_day' => $this->maxPostsPerDay,
                'min_gap_hours' => $this->minGapHours,
                'allow_weekends' => $this->allowWeekends,
                'notify_batch_reminders' => $this->notifyBatchReminders,
                'is_active' => true,
            ]
        );

        $this->dispatch('toast', type: 'success', message: 'Platform schedule preferences saved.');
    }

    protected function activeBrand(): ?Brand
    {
        return $this->brandId ? Brand::forOrganization($this->organization)->find($this->brandId) : null;
    }

    public function render()
    {
        $brand = $this->activeBrand();

        return view('livewire.content.content-schedule-settings', [
            'brand' => $brand,
            'platforms' => SocialPlatform::cases(),
            'schedules' => $brand ? ContentPlatformSchedule::forBrand($brand)->get() : collect(),
        ]);
    }
}
