<?php

namespace App\Services\Installation;

use Illuminate\Support\Facades\File;

class EnvironmentConfigurationService
{
    public function envFilePath(): string
    {
        return (string) config('installer.env_file', base_path('.env'));
    }

    /**
     * @param  array<string, string|int|bool|null>  $values
     */
    public function update(array $values): void
    {
        $path = $this->envFilePath();

        if (! File::exists($path)) {
            $example = base_path('.env.example');
            $content = File::exists($example) ? File::get($example) : '';
        } else {
            $content = File::get($path);
        }

        foreach ($values as $key => $rawValue) {
            $formatted = $this->formatEnvValue($rawValue);
            $pattern = '/^' . preg_quote($key, '/') . '=.*$/m';

            if (preg_match($pattern, $content)) {
                $content = (string) preg_replace($pattern, "{$key}={$formatted}", $content);
            } else {
                $content = rtrim($content) . "\n{$key}={$formatted}\n";
            }
        }

        File::put($path, $content);
    }

    protected function formatEnvValue(string|int|bool|null $value): string
    {
        if ($value === null) {
            return '';
        }

        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        $string = (string) $value;
        if ($string === '') {
            return '';
        }

        if (preg_match('/[\s#"\'\\\\$]/', $string)) {
            $escaped = str_replace(['\\', '"'], ['\\\\', '\\"'], $string);

            return "\"{$escaped}\"";
        }

        return $string;
    }
}
