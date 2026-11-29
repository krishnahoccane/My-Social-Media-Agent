<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Auto-bootstrap .env on fresh shared-hosting / cPanel extraction before Laravel boots
$envPath = __DIR__.'/../.env';
$examplePath = __DIR__.'/../.env.example';
if (! file_exists($envPath) && file_exists($examplePath)) {
    $envContent = (string) file_get_contents($examplePath);
    $key = 'base64:'.base64_encode(random_bytes(32));
    $envContent = preg_replace('/^APP_KEY=.*$/m', 'APP_KEY='.$key, $envContent) ?? $envContent;
    $envContent = preg_replace('/^SESSION_DRIVER=.*$/m', 'SESSION_DRIVER=file', $envContent) ?? $envContent;
    $envContent = preg_replace('/^CACHE_STORE=.*$/m', 'CACHE_STORE=file', $envContent) ?? $envContent;
    if (! empty($_SERVER['HTTP_HOST'])) {
        $scheme = (! empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
            ? 'https'
            : 'http';
        $envContent = preg_replace('/^APP_URL=.*$/m', 'APP_URL='.$scheme.'://'.$_SERVER['HTTP_HOST'], $envContent) ?? $envContent;
    }
    @file_put_contents($envPath, $envContent);
}

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require __DIR__.'/../vendor/autoload.php';

// Bootstrap Laravel and handle the request...
/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';

$app->handleRequest(Request::capture());
