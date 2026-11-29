<?php

namespace App\Services\Analytics;

use App\Enums\SocialPlatform;
use App\Services\Analytics\Adapters\FacebookAnalyticsAdapter;
use App\Services\Analytics\Adapters\InstagramAnalyticsAdapter;
use App\Services\Analytics\Adapters\LinkedInAnalyticsAdapter;
use App\Services\Analytics\Adapters\TikTokAnalyticsAdapter;
use App\Services\Analytics\Adapters\XAnalyticsAdapter;
use App\Services\Analytics\Adapters\YouTubeAnalyticsAdapter;
use App\Services\Analytics\Contracts\SocialAnalyticsAdapterInterface;
use InvalidArgumentException;

class SocialAnalyticsManager
{
    /** @var array<string, SocialAnalyticsAdapterInterface> */
    protected array $adapters = [];

    public function __construct(
        FacebookAnalyticsAdapter $facebook,
        InstagramAnalyticsAdapter $instagram,
        LinkedInAnalyticsAdapter $linkedIn,
        XAnalyticsAdapter $x,
        YouTubeAnalyticsAdapter $youTube,
        TikTokAnalyticsAdapter $tikTok,
    ) {
        foreach ([$facebook, $instagram, $linkedIn, $x, $youTube, $tikTok] as $adapter) {
            $this->adapters[$adapter->platform()->value] = $adapter;
        }
    }

    public function adapter(SocialPlatform|string $platform): SocialAnalyticsAdapterInterface
    {
        $key = $platform instanceof SocialPlatform ? $platform->value : $platform;
        if (! isset($this->adapters[$key])) {
            throw new InvalidArgumentException("No analytics adapter registered for '{$key}'.");
        }

        return $this->adapters[$key];
    }
}
