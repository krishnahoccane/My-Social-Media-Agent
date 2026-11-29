<?php

namespace App\Services\Publishing;

use App\Enums\SocialPlatform;
use App\Services\Publishing\Adapters\FacebookPagesAdapter;
use App\Services\Publishing\Adapters\InstagramBusinessAdapter;
use App\Services\Publishing\Adapters\LinkedInAdapter;
use App\Services\Publishing\Adapters\TikTokAdapter;
use App\Services\Publishing\Adapters\XPlatformAdapter;
use App\Services\Publishing\Adapters\YouTubeAdapter;
use App\Services\Publishing\Contracts\SocialPlatformAdapterInterface;
use InvalidArgumentException;

class SocialPlatformManager
{
    /** @var array<string, SocialPlatformAdapterInterface> */
    protected array $adapters = [];

    public function __construct(
        FacebookPagesAdapter $facebook,
        InstagramBusinessAdapter $instagram,
        LinkedInAdapter $linkedIn,
        XPlatformAdapter $x,
        YouTubeAdapter $youTube,
        TikTokAdapter $tikTok,
    ) {
        foreach ([$facebook, $instagram, $linkedIn, $x, $youTube, $tikTok] as $adapter) {
            $this->adapters[$adapter->platform()->value] = $adapter;
        }
    }

    public function adapter(SocialPlatform|string $platform): SocialPlatformAdapterInterface
    {
        $key = $platform instanceof SocialPlatform ? $platform->value : $platform;

        if (! isset($this->adapters[$key])) {
            throw new InvalidArgumentException("No publishing adapter registered for platform '{$key}'.");
        }

        return $this->adapters[$key];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function capabilityMatrix(): array
    {
        $matrix = [];
        foreach ($this->adapters as $key => $adapter) {
            $matrix[$key] = $adapter->capabilities();
        }

        return $matrix;
    }
}
