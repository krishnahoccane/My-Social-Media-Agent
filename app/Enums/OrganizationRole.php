<?php

namespace App\Enums;

enum OrganizationRole: string
{
    case Owner = 'owner';
    case Admin = 'admin';
    case Editor = 'editor';
    case Viewer = 'viewer';

    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Owner',
            self::Admin => 'Admin',
            self::Editor => 'Editor',
            self::Viewer => 'Viewer',
        };
    }

    /**
     * @return list<string>
     */
    public function defaultPermissions(): array
    {
        return match ($this) {
            self::Owner => [
                'organization.manage',
                'organization.members.manage',
                'integrations.drive.manage',
                'brands.create',
                'brands.update',
                'brands.delete',
                'social_accounts.manage',
            ],
            self::Admin => [
                'organization.members.manage',
                'brands.create',
                'brands.update',
                'brands.delete',
                'social_accounts.manage',
            ],
            self::Editor => [
                'brands.create',
                'brands.update',
                'social_accounts.manage',
            ],
            self::Viewer => [],
        };
    }

    public function isOwner(): bool
    {
        return $this === self::Owner;
    }

    public function canManageOrganization(): bool
    {
        return in_array($this, [self::Owner, self::Admin], true);
    }

    public function canManageBrands(): bool
    {
        return in_array($this, [self::Owner, self::Admin, self::Editor], true);
    }

    public function canDeleteBrands(): bool
    {
        return in_array($this, [self::Owner, self::Admin], true);
    }

    public function canManageDrive(): bool
    {
        return $this === self::Owner;
    }

    public function canManageSocialAccounts(): bool
    {
        return in_array($this, [self::Owner, self::Admin, self::Editor], true);
    }
}
