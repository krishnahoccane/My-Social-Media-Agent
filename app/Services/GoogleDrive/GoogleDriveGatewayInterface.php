<?php

namespace App\Services\GoogleDrive;

interface GoogleDriveGatewayInterface
{
    public function getAuthorizationUrl(string $state): string;

    /**
     * @return array{
     *   access_token: string,
     *   refresh_token: ?string,
     *   expires_in: int,
     *   scopes: list<string>,
     *   account_id: ?string,
     *   email: ?string,
     *   name: ?string
     * }
     */
    public function exchangeAuthorizationCode(string $code): array;

    /**
     * @return array{access_token: string, expires_in: int, refresh_token: ?string}
     */
    public function refreshAccessToken(string $refreshToken): array;

    /**
     * @return list<array{id: string, name: string, web_view_link: ?string}>
     */
    public function listFolders(string $accessToken, ?string $parentFolderId = null): array;

    /**
     * @return array{id: string, name: string, web_view_link: ?string}
     */
    public function createFolder(string $accessToken, string $name, ?string $parentFolderId = null): array;

    /**
     * @return array{id: string, name: string, web_view_link: ?string}
     */
    public function uploadFile(
        string $accessToken,
        string $name,
        string $content,
        string $mimeType,
        string $parentFolderId
    ): array;

    public function revokeToken(string $token): void;
}
