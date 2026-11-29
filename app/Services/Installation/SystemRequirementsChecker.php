<?php

namespace App\Services\Installation;

class SystemRequirementsChecker
{
    /**
     * @return array{
     *   checks: list<array{key: string, label: string, status: string, current: string, required: string, mandatory: bool, message: ?string}>,
     *   can_proceed: bool,
     *   summary: array{passed: int, warning: int, failed: int}
     * }
     */
    public function check(): array
    {
        $checks = [];
        $minPhp = (string) config('installer.min_php_version', '8.3.0');

        $checks[] = [
            'key' => 'php_version',
            'label' => 'PHP Version',
            'status' => version_compare(PHP_VERSION, $minPhp, '>=') ? 'passed' : 'failed',
            'current' => PHP_VERSION,
            'required' => ">= {$minPhp}",
            'mandatory' => true,
            'message' => version_compare(PHP_VERSION, $minPhp, '>=') ? null : "Laravel 13 requires PHP {$minPhp} or higher.",
        ];

        $requiredExtensions = [
            'pdo' => 'PDO',
            'pdo_mysql' => 'PDO MySQL / MariaDB Driver',
            'openssl' => 'OpenSSL',
            'mbstring' => 'Mbstring',
            'tokenizer' => 'Tokenizer',
            'xml' => 'XML',
            'ctype' => 'Ctype',
            'json' => 'JSON',
            'fileinfo' => 'Fileinfo',
            'curl' => 'cURL',
            'bcmath' => 'BCMath',
        ];

        foreach ($requiredExtensions as $ext => $label) {
            $loaded = extension_loaded($ext);
            $checks[] = [
                'key' => "ext_{$ext}",
                'label' => "{$label} Extension",
                'status' => $loaded ? 'passed' : 'failed',
                'current' => $loaded ? 'Enabled' : 'Missing',
                'required' => 'Enabled',
                'mandatory' => true,
                'message' => $loaded ? null : "PHP extension '{$ext}' is required.",
            ];
        }

        $hasImageExt = extension_loaded('gd') || extension_loaded('imagick');
        $checks[] = [
            'key' => 'ext_image',
            'label' => 'GD or Imagick Extension',
            'status' => $hasImageExt ? 'passed' : 'warning',
            'current' => extension_loaded('gd') ? 'GD' : (extension_loaded('imagick') ? 'Imagick' : 'Missing'),
            'required' => 'GD or Imagick',
            'mandatory' => false,
            'message' => $hasImageExt ? null : 'Recommended for image/logo processing.',
        ];

        $composerAvailable = file_exists(base_path('vendor/autoload.php'));
        $checks[] = [
            'key' => 'composer',
            'label' => 'Composer Dependencies',
            'status' => $composerAvailable ? 'passed' : 'failed',
            'current' => $composerAvailable ? 'Installed' : 'Missing vendor/autoload.php',
            'required' => 'Installed',
            'mandatory' => true,
            'message' => $composerAvailable ? null : 'Run composer install before running the installer.',
        ];

        $writableDirs = [
            'storage' => storage_path(),
            'storage_framework' => storage_path('framework'),
            'storage_logs' => storage_path('logs'),
            'bootstrap_cache' => base_path('bootstrap/cache'),
        ];

        foreach ($writableDirs as $key => $path) {
            $writable = is_dir($path) && is_writable($path);
            $checks[] = [
                'key' => "dir_{$key}",
                'label' => 'Writable: ' . str_replace(base_path() . DIRECTORY_SEPARATOR, '', $path),
                'status' => $writable ? 'passed' : 'failed',
                'current' => $writable ? 'Writable' : 'Not Writable',
                'required' => 'Writable',
                'mandatory' => true,
                'message' => $writable ? null : "Ensure {$path} exists and is writable by PHP.",
            ];
        }

        $envPath = base_path('.env');
        $envReady = file_exists($envPath) ? is_writable($envPath) : is_writable(base_path());
        $checks[] = [
            'key' => 'env_file',
            'label' => '.env Configuration File',
            'status' => $envReady ? 'passed' : 'failed',
            'current' => file_exists($envPath) ? (is_writable($envPath) ? 'Exists & Writable' : 'Read-Only') : 'Will be created',
            'required' => 'Writable',
            'mandatory' => true,
            'message' => $envReady ? null : 'The .env file or project root must be writable.',
        ];

        $memoryLimit = (string) ini_get('memory_limit');
        $memoryBytes = $this->parseIniSize($memoryLimit);
        $memoryOk = $memoryBytes === -1 || $memoryBytes >= 128 * 1024 * 1024;
        $checks[] = [
            'key' => 'memory_limit',
            'label' => 'PHP Memory Limit',
            'status' => $memoryOk ? 'passed' : 'warning',
            'current' => $memoryLimit ?: 'Unknown',
            'required' => '>= 128M',
            'mandatory' => false,
            'message' => $memoryOk ? null : 'At least 128M memory_limit is recommended.',
        ];

        $uploadMax = (string) ini_get('upload_max_filesize');
        $postMax = (string) ini_get('post_max_size');
        $uploadOk = $this->parseIniSize($uploadMax) >= 8 * 1024 * 1024;
        $checks[] = [
            'key' => 'upload_limits',
            'label' => 'Upload Limits',
            'status' => $uploadOk ? 'passed' : 'warning',
            'current' => "upload: {$uploadMax}, post: {$postMax}",
            'required' => '>= 8M',
            'mandatory' => false,
            'message' => $uploadOk ? null : 'Consider increasing upload_max_filesize and post_max_size for media uploads.',
        ];

        $summary = ['passed' => 0, 'warning' => 0, 'failed' => 0];
        $canProceed = true;

        foreach ($checks as $check) {
            $summary[$check['status']]++;
            if ($check['mandatory'] && $check['status'] === 'failed') {
                $canProceed = false;
            }
        }

        return [
            'checks' => $checks,
            'can_proceed' => $canProceed,
            'summary' => $summary,
        ];
    }

    protected function parseIniSize(string $value): int
    {
        $value = trim($value);
        if ($value === '' || $value === '-1') {
            return -1;
        }

        $unit = strtolower(substr($value, -1));
        $number = (int) $value;

        return match ($unit) {
            'g' => $number * 1024 * 1024 * 1024,
            'm' => $number * 1024 * 1024,
            'k' => $number * 1024,
            default => $number,
        };
    }
}
