<?php

namespace App\Services\GoogleDrive;

use Google\Client as GoogleClient;
use Google\Service\Drive;
use Google\Service\Drive\DriveFile;
use Google\Service\Oauth2;
use RuntimeException;

class GoogleApiDriveGateway implements GoogleDriveGatewayInterface
{
    protected function makeClient(): GoogleClient
    {
        $clientId = config('services.google.client_id');
        $clientSecret = config('services.google.client_secret');
        $redirectUri = config('services.google.redirect_uri');

        if (! $clientId || ! $clientSecret) {
            throw new RuntimeException('Google OAuth client credentials are not configured.');
        }

        $client = new GoogleClient();
        $client->setClientId($clientId);
        $client->setClientSecret($clientSecret);
        $client->setRedirectUri($redirectUri);
        $client->setAccessType('offline');
        $client->setPrompt('consent select_account');
        $client->setIncludeGrantedScopes(true);
        $client->setScopes(config('services.google.scopes', []));

        return $client;
    }

    public function getAuthorizationUrl(string $state): string
    {
        $client = $this->makeClient();
        $client->setState($state);

        return $client->createAuthUrl();
    }

    public function exchangeAuthorizationCode(string $code): array
    {
        $client = $this->makeClient();
        $token = $client->fetchAccessTokenWithAuthCode($code);

        if (isset($token['error'])) {
            throw new RuntimeException('Google OAuth error: ' . ($token['error_description'] ?? $token['error']));
        }

        $client->setAccessToken($token);

        $oauth2 = new Oauth2($client);
        $userInfo = $oauth2->userinfo->get();

        return [
            'access_token' => $token['access_token'],
            'refresh_token' => $token['refresh_token'] ?? null,
            'expires_in' => (int) ($token['expires_in'] ?? 3600),
            'scopes' => isset($token['scope']) ? explode(' ', (string) $token['scope']) : config('services.google.scopes', []),
            'account_id' => $userInfo->getId(),
            'email' => $userInfo->getEmail(),
            'name' => $userInfo->getName(),
        ];
    }

    public function refreshAccessToken(string $refreshToken): array
    {
        $client = $this->makeClient();
        $token = $client->fetchAccessTokenWithRefreshToken($refreshToken);

        if (isset($token['error'])) {
            throw new RuntimeException('Failed to refresh Google Drive token: ' . ($token['error_description'] ?? $token['error']));
        }

        return [
            'access_token' => $token['access_token'],
            'expires_in' => (int) ($token['expires_in'] ?? 3600),
            'refresh_token' => $token['refresh_token'] ?? null,
        ];
    }

    public function listFolders(string $accessToken, ?string $parentFolderId = null): array
    {
        $client = $this->makeClient();
        $client->setAccessToken(['access_token' => $accessToken]);

        $drive = new Drive($client);

        $parentQuery = $parentFolderId
            ? sprintf("'%s' in parents and ", addslashes($parentFolderId))
            : "'root' in parents and ";

        $response = $drive->files->listFiles([
            'q' => $parentQuery . "mimeType = 'application/vnd.google-apps.folder' and trashed = false",
            'fields' => 'files(id, name, webViewLink)',
            'orderBy' => 'name',
            'pageSize' => 50,
        ]);

        $folders = [];
        foreach ($response->getFiles() as $file) {
            $folders[] = [
                'id' => $file->getId(),
                'name' => $file->getName(),
                'web_view_link' => $file->getWebViewLink(),
            ];
        }

        return $folders;
    }

    public function createFolder(string $accessToken, string $name, ?string $parentFolderId = null): array
    {
        $client = $this->makeClient();
        $client->setAccessToken(['access_token' => $accessToken]);

        $drive = new Drive($client);

        $metadata = new DriveFile([
            'name' => $name,
            'mimeType' => 'application/vnd.google-apps.folder',
        ]);

        if ($parentFolderId) {
            $metadata->setParents([$parentFolderId]);
        }

        $folder = $drive->files->create($metadata, [
            'fields' => 'id, name, webViewLink',
        ]);

        return [
            'id' => $folder->getId(),
            'name' => $folder->getName(),
            'web_view_link' => $folder->getWebViewLink(),
        ];
    }

    public function uploadFile(
        string $accessToken,
        string $name,
        string $content,
        string $mimeType,
        string $parentFolderId
    ): array {
        $client = $this->makeClient();
        $client->setAccessToken(['access_token' => $accessToken]);

        $drive = new Drive($client);

        $metadata = new DriveFile([
            'name' => $name,
            'parents' => [$parentFolderId],
        ]);

        $file = $drive->files->create($metadata, [
            'data' => $content,
            'mimeType' => $mimeType,
            'uploadType' => 'multipart',
            'fields' => 'id, name, webViewLink',
        ]);

        return [
            'id' => $file->getId(),
            'name' => $file->getName(),
            'web_view_link' => $file->getWebViewLink(),
        ];
    }

    public function deleteFile(string $accessToken, string $fileId): void
    {
        $client = $this->makeClient();
        $client->setAccessToken(['access_token' => $accessToken]);

        $drive = new Drive($client);
        $drive->files->delete($fileId);
    }

    public function revokeToken(string $token): void
    {
        $client = $this->makeClient();
        $client->revokeToken($token);
    }
}
