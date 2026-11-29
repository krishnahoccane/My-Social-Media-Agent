<?php

namespace App\Services\Organization;

use App\Enums\OrganizationRole;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\User;
use App\Services\Activity\ActivityLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrganizationService
{
    public function __construct(
        protected ActivityLogger $activityLogger
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createOrganization(User $owner, array $data): Organization
    {
        return DB::transaction(function () use ($owner, $data): Organization {
            $slug = $this->generateUniqueSlug($data['name']);

            $organization = Organization::create([
                'name' => $data['name'],
                'slug' => $slug,
                'timezone' => $data['timezone'] ?? 'UTC',
                'settings' => $data['settings'] ?? [],
                'owner_id' => $owner->id,
            ]);

            $organization->users()->attach($owner->id, [
                'role' => OrganizationRole::Owner->value,
                'permissions' => json_encode(OrganizationRole::Owner->defaultPermissions()),
                'is_active' => true,
                'joined_at' => now(),
            ]);

            $owner->forceFill([
                'current_organization_id' => $organization->id,
                'current_brand_id' => null,
            ])->saveQuietly();

            $this->activityLogger->log(
                $organization,
                'organization.created',
                "Organization \"{$organization->name}\" was created.",
                $owner,
                subject: $organization
            );

            return $organization;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateOrganization(Organization $organization, array $data, User $actor): Organization
    {
        return DB::transaction(function () use ($organization, $data, $actor): Organization {
            $organization->update([
                'name' => $data['name'] ?? $organization->name,
                'timezone' => $data['timezone'] ?? $organization->timezone,
                'settings' => array_merge($organization->settings ?? [], $data['settings'] ?? []),
            ]);

            $this->activityLogger->log(
                $organization,
                'organization.updated',
                "Organization settings for \"{$organization->name}\" were updated.",
                $actor,
                subject: $organization
            );

            return $organization->refresh();
        });
    }

    public function addMember(
        Organization $organization,
        User $user,
        OrganizationRole $role,
        User $actor
    ): OrganizationMember {
        return DB::transaction(function () use ($organization, $user, $role, $actor): OrganizationMember {
            $member = OrganizationMember::updateOrCreate(
                [
                    'organization_id' => $organization->id,
                    'user_id' => $user->id,
                ],
                [
                    'role' => $role->value,
                    'permissions' => $role->defaultPermissions(),
                    'is_active' => true,
                    'joined_at' => now(),
                ]
            );

            if (! $user->current_organization_id) {
                $user->forceFill(['current_organization_id' => $organization->id])->saveQuietly();
            }

            $this->activityLogger->log(
                $organization,
                'organization.member_added',
                "{$user->name} was added as {$role->label()}.",
                $actor,
                subject: $user
            );

            return $member;
        });
    }

    public function updateMemberRole(
        Organization $organization,
        OrganizationMember $member,
        OrganizationRole $role,
        User $actor
    ): OrganizationMember {
        $member->update([
            'role' => $role->value,
            'permissions' => $role->defaultPermissions(),
        ]);

        $this->activityLogger->log(
            $organization,
            'organization.member_role_updated',
            "Updated member role to {$role->label()}.",
            $actor,
            subject: $member
        );

        return $member->refresh();
    }

    public function removeMember(Organization $organization, OrganizationMember $member, User $actor): void
    {
        if ($member->user_id === $organization->owner_id) {
            throw new \InvalidArgumentException('The organization owner cannot be removed.');
        }

        DB::transaction(function () use ($organization, $member, $actor): void {
            $user = $member->user;
            $member->delete();

            if ($user && $user->current_organization_id === $organization->id) {
                $user->forceFill([
                    'current_organization_id' => null,
                    'current_brand_id' => null,
                ])->saveQuietly();
            }

            $this->activityLogger->log(
                $organization,
                'organization.member_removed',
                'A team member was removed from the organization.',
                $actor,
                subject: $user
            );
        });
    }

    protected function generateUniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'organization';
        $slug = $base;
        $counter = 1;

        while (Organization::withTrashed()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
