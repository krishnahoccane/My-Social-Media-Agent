<?php

namespace Tests\Feature;

use App\Enums\ConnectionStatus;
use App\Enums\OrganizationRole;
use App\Models\GoogleDriveConnection;
use App\Models\GoogleDriveFolder;
use App\Models\User;
use App\Services\Brand\BrandService;
use App\Services\GoogleDrive\GoogleDriveGatewayInterface;
use App\Services\Organization\OrganizationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GoogleDriveIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function bindFakeGateway(): void
    {
        $fake = new class implements GoogleDriveGatewayInterface
        {
            public int $createdCounter = 1;

            public function getAuthorizationUrl(string $state): string
            {
                return 'https://accounts.google.com/o/oauth2/v2/auth?state=' . urlencode($state);
            }

            public function exchangeAuthorizationCode(string $code): array
            {
                return [
                    'access_token' => 'fake-access-token-' . $code,
                    'refresh_token' => 'fake-refresh-token',
                    'expires_in' => 3600,
                    'scopes' => ['https://www.googleapis.com/auth/drive.file'],
                    'account_id' => 'google-uid-123',
                    'email' => 'owner@studio.test',
                    'name' => 'Studio Owner',
                ];
            }

            public function refreshAccessToken(string $refreshToken): array
            {
                return [
                    'access_token' => 'refreshed-access-token',
                    'expires_in' => 3600,
                    'refresh_token' => null,
                ];
            }

            public function listFolders(string $accessToken, ?string $parentFolderId = null): array
            {
                return [
                    ['id' => 'drv-root-existing', 'name' => 'Existing Root', 'web_view_link' => 'https://drive.google.com/drive/folders/drv-root-existing'],
                ];
            }

            public function createFolder(string $accessToken, string $name, ?string $parentFolderId = null): array
            {
                $id = 'drv-folder-' . $this->createdCounter++;

                return [
                    'id' => $id,
                    'name' => $name,
                    'web_view_link' => 'https://drive.google.com/drive/folders/' . $id,
                ];
            }

            public function uploadFile(string $accessToken, string $name, string $content, string $mimeType, string $parentFolderId): array
            {
                $id = 'drv-file-' . $this->createdCounter++;

                return [
                    'id' => $id,
                    'name' => $name,
                    'web_view_link' => 'https://drive.google.com/file/d/' . $id,
                ];
            }

            public function revokeToken(string $token): void
            {
                // No-op in fake.
            }
        };

        $this->app->instance(GoogleDriveGatewayInterface::class, $fake);
    }

    public function test_owner_can_connect_create_root_folder_provision_brand_folders_and_disconnect(): void
    {
        $this->bindFakeGateway();
        config()->set('services.google.client_id', 'test-client-id');
        config()->set('services.google.client_secret', 'test-client-secret');

        $owner = User::factory()->create();
        $org = app(OrganizationService::class)->createOrganization($owner, ['name' => 'Drive Org']);
        $brand = app(BrandService::class)->createBrand($org, ['name' => 'Solaris'], $owner);

        // Initiate OAuth redirect
        $connectResponse = $this->actingAs($owner)->post(route('integrations.google-drive.connect'));
        $connectResponse->assertRedirect();
        $location = $connectResponse->headers->get('Location');
        $this->assertStringContainsString('accounts.google.com', (string) $location);

        parse_str((string) parse_url((string) $location, PHP_URL_QUERY), $query);
        $state = $query['state'] ?? '';

        // Handle OAuth callback
        $this->actingAs($owner)
            ->get(route('integrations.google-drive.callback', ['code' => 'auth-code-1', 'state' => $state]))
            ->assertRedirect(route('integrations.google-drive.index'));

        $connection = GoogleDriveConnection::where('organization_id', $org->id)->firstOrFail();
        $this->assertEquals(ConnectionStatus::Connected, $connection->status);
        $this->assertEquals('owner@studio.test', $connection->google_email);
        $this->assertEquals('fake-access-token-auth-code-1', $connection->access_token);
        $this->assertNotEquals('fake-access-token-auth-code-1', $connection->getRawOriginal('access_token'));

        // Create root folder
        $this->actingAs($owner)
            ->post(route('integrations.google-drive.create-root'), ['folder_name' => 'AI Social Media Manager'])
            ->assertRedirect();

        $connection->refresh();
        $this->assertNotNull($connection->root_folder_id);
        $this->assertEquals('AI Social Media Manager', $connection->root_folder_name);

        // Provision brand folder + 5 standard subfolders
        $this->actingAs($owner)
            ->post(route('integrations.google-drive.provision-brand', $brand))
            ->assertRedirect();

        $brandFolders = GoogleDriveFolder::where('brand_id', $brand->id)->get();
        $this->assertCount(6, $brandFolders); // 1 brand_root + 5 standard subfolders

        // Disconnect
        $this->actingAs($owner)
            ->delete(route('integrations.google-drive.disconnect'))
            ->assertRedirect();

        $connection->refresh();
        $this->assertEquals(ConnectionStatus::Disconnected, $connection->status);
        $this->assertNull($connection->access_token);
    }

    public function test_non_owner_cannot_manage_google_drive(): void
    {
        $owner = User::factory()->create();
        $editor = User::factory()->create();

        $orgService = app(OrganizationService::class);
        $org = $orgService->createOrganization($owner, ['name' => 'Org']);
        $orgService->addMember($org, $editor, OrganizationRole::Editor, $owner);

        $this->actingAs($editor)
            ->post(route('integrations.google-drive.connect'))
            ->assertForbidden();
    }
}
