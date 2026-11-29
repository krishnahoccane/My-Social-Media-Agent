<?php

namespace App\Services\Research;

class ResearchSourceValidator
{
    public function isSafePublicUrl(string $url): bool
    {
        $parts = parse_url(trim($url));
        if (! is_array($parts)) {
            return false;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        if (! in_array($scheme, ['http', 'https'], true)) {
            return false;
        }

        $host = strtolower((string) ($parts['host'] ?? ''));
        if ($host === '' || in_array($host, ['localhost', '127.0.0.1', '::1', '0.0.0.0'], true)) {
            return false;
        }

        if (str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
            return false;
        }

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            $isPublicIp = filter_var(
                $host,
                FILTER_VALIDATE_IP,
                FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
            );

            return $isPublicIp !== false;
        }

        return true;
    }

    public function canonicalizeUrl(string $url): string
    {
        $trimmed = trim($url);
        $parts = parse_url($trimmed);
        if (! is_array($parts)) {
            return $trimmed;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? 'https'));
        $host = strtolower((string) ($parts['host'] ?? ''));
        $path = $parts['path'] ?? '/';
        $query = isset($parts['query']) ? '?' . $parts['query'] : '';

        return "{$scheme}://{$host}{$path}{$query}";
    }

    /**
     * @param  array<string, mixed>  $rawSource
     */
    public function determineVerificationStatus(array $rawSource): string
    {
        $url = (string) ($rawSource['url'] ?? '');
        if (! $this->isSafePublicUrl($url)) {
            return 'inaccessible';
        }

        if (! empty($rawSource['published_at']) && strtotime((string) $rawSource['published_at']) < strtotime('-365 days')) {
            return 'stale';
        }

        if (! empty($rawSource['verified'])) {
            return 'verified';
        }

        return 'unverified';
    }
}
