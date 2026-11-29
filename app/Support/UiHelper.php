<?php

namespace App\Support;

use Carbon\CarbonInterface;

class UiHelper
{
    public static function statusBadgeClass(string $status): string
    {
        return match (strtolower($status)) {
            'active', 'connected', 'completed', 'ready', 'published', 'verified', 'growing', 'success', 'approved' => 'badge-mint',
            'pending', 'pending_setup', 'preparing', 'awaiting_initial_approval', 'finalization', 'needs_verification', 'expiring', 'expiring_soon', 'in_production', 'ready_for_review', 'running', 'in_review', 'revision_requested', 'scheduled', 'queued', 'preparing_media', 'publishing', 'awaiting_platform_processing', 'partially_published' => 'badge-amber',
            'failed', 'error', 'expired', 'disconnected', 'suspended', 'needs_attention', 'denied', 'inaccessible', 'rejected', 'blocked', 'needs_reconnection', 'reconnect_required', 'permission_revoked', 'uncertain' => 'badge-coral',
            'emerging', 'planned', 'brief_ready', 'upcoming', 'info', 'submitted', 'resubmitted' => 'badge-sky',
            'established', 'featured', 'owner' => 'badge-volt',
            'admin', 'super_admin' => 'badge-flare',
            default => 'badge-ink',
        };
    }

    public static function formatDateTime(?CarbonInterface $date, ?string $timezone = 'UTC', string $format = 'M d, Y H:i'): string
    {
        if (! $date) {
            return '—';
        }

        return $date->copy()->setTimezone($timezone ?: 'UTC')->format($format);
    }
}
