<?php

namespace App\Enums;

enum ConnectionStatus: string
{
    case PendingSetup = 'pending_setup';
    case Connected = 'connected';
    case ExpiringSoon = 'expiring_soon';
    case Expired = 'expired';
    case ReconnectRequired = 'reconnect_required';
    case PermissionRevoked = 'permission_revoked';
    case Disconnected = 'disconnected';
    case Error = 'error';

    public function label(): string
    {
        return match ($this) {
            self::PendingSetup => 'Pending Setup',
            self::Connected => 'Connected',
            self::ExpiringSoon => 'Expiring Soon',
            self::Expired => 'Expired',
            self::ReconnectRequired => 'Reconnect Required',
            self::PermissionRevoked => 'Permission Revoked',
            self::Disconnected => 'Disconnected',
            self::Error => 'Error',
        };
    }

    public function isPublishable(): bool
    {
        return in_array($this, [self::Connected, self::ExpiringSoon], true);
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::PendingSetup => 'text-bg-secondary',
            self::Connected => 'text-bg-success',
            self::ExpiringSoon, self::Expired, self::ReconnectRequired => 'text-bg-warning',
            self::Disconnected => 'text-bg-dark',
            self::PermissionRevoked, self::Error => 'text-bg-danger',
        };
    }
}
