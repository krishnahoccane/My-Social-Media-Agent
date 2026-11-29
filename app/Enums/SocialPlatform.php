<?php

namespace App\Enums;

enum SocialPlatform: string
{
    case Instagram = 'instagram';
    case Facebook = 'facebook';
    case LinkedIn = 'linkedin';
    case YouTube = 'youtube';
    case Threads = 'threads';
    case X = 'x';
    case Pinterest = 'pinterest';
    case TikTok = 'tiktok';

    public function label(): string
    {
        return match ($this) {
            self::Instagram => 'Instagram',
            self::Facebook => 'Facebook',
            self::LinkedIn => 'LinkedIn',
            self::YouTube => 'YouTube',
            self::Threads => 'Threads',
            self::X => 'X (Twitter)',
            self::Pinterest => 'Pinterest',
            self::TikTok => 'TikTok',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Instagram => 'instagram',
            self::Facebook => 'facebook',
            self::LinkedIn => 'linkedin',
            self::YouTube => 'youtube',
            self::Threads => 'at-sign',
            self::X => 'twitter',
            self::Pinterest => 'bookmark',
            self::TikTok => 'video',
        };
    }
}
