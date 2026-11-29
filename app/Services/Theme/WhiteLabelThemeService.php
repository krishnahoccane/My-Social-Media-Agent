<?php

namespace App\Services\Theme;

use App\Models\Organization;

class WhiteLabelThemeService
{
    public const DEFAULT_PRIMARY = '#7c5cff';
    public const DEFAULT_ACCENT = '#ff3fd2';
    public const DEFAULT_FONT_SANS = 'Inter Tight';
    public const DEFAULT_FONT_SERIF = 'Instrument Serif';
    public const DEFAULT_FONT_MONO = 'JetBrains Mono';

    /**
     * @return array<string, string|null>
     */
    public function resolveSettings(?Organization $organization = null): array
    {
        $branding = $organization?->settings['branding'] ?? [];

        return [
            'primary_color' => $this->sanitizeHex($branding['primary_color'] ?? null, self::DEFAULT_PRIMARY),
            'accent_color' => $this->sanitizeHex($branding['accent_color'] ?? null, self::DEFAULT_ACCENT),
            'font_sans' => $this->sanitizeFont($branding['font_sans'] ?? null, self::DEFAULT_FONT_SANS),
            'font_serif' => $this->sanitizeFont($branding['font_serif'] ?? null, self::DEFAULT_FONT_SERIF),
            'font_mono' => $this->sanitizeFont($branding['font_mono'] ?? null, self::DEFAULT_FONT_MONO),
            'logo_url' => $this->sanitizeUrl($branding['logo_url'] ?? null),
            'favicon_url' => $this->sanitizeUrl($branding['favicon_url'] ?? null),
            'social_image_url' => $this->sanitizeUrl($branding['social_image_url'] ?? null),
        ];
    }

    public function themeCss(?Organization $organization = null): string
    {
        $s = $this->resolveSettings($organization);

        return sprintf(
            ":root{--color-volt-500:%s;--color-volt-300:color-mix(in oklab,%s 55%%,white);--color-volt-400:color-mix(in oklab,%s 80%%,white);--color-volt-600:color-mix(in oklab,%s 82%%,black);--color-flare-500:%s;--color-flare-400:color-mix(in oklab,%s 80%%,white);--font-sans:'%s',ui-sans-serif,system-ui,sans-serif;--font-serif:'%s',Georgia,serif;--font-mono:'%s',ui-monospace,monospace;}",
            $s['primary_color'],
            $s['primary_color'],
            $s['primary_color'],
            $s['primary_color'],
            $s['accent_color'],
            $s['accent_color'],
            $s['font_sans'],
            $s['font_serif'],
            $s['font_mono']
        );
    }

    public function bunnyFontsUrl(?Organization $organization = null): string
    {
        $s = $this->resolveSettings($organization);
        $families = [
            str_replace(' ', '+', $s['font_sans']) . ':400,500,600,700',
            str_replace(' ', '+', $s['font_serif']) . ':400,400i',
            str_replace(' ', '+', $s['font_mono']) . ':400,500,600',
        ];

        return 'https://fonts.bunny.net/css?family=' . implode('|', $families) . '&display=swap';
    }

    public function sanitizeHex(?string $value, string $fallback): string
    {
        if (! $value) {
            return $fallback;
        }

        return preg_match('/^#[0-9a-fA-F]{6}$/', trim($value)) ? strtolower(trim($value)) : $fallback;
    }

    public function sanitizeFont(?string $value, string $fallback): string
    {
        if (! $value) {
            return $fallback;
        }

        $cleaned = preg_replace('/[^a-zA-Z0-9\s\-]/', '', trim($value));

        return $cleaned !== '' ? $cleaned : $fallback;
    }

    public function sanitizeUrl(?string $value): ?string
    {
        if (! $value) {
            return null;
        }

        return filter_var($value, FILTER_VALIDATE_URL) ? $value : null;
    }
}
