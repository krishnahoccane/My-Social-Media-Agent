<?php

namespace Tests\Feature;

use App\Livewire\Brands\BrandKnowledgeManager;
use App\Models\User;
use App\Services\Brand\BrandService;
use App\Services\Organization\OrganizationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class BrandKnowledgeLivewireTest extends TestCase
{
    use RefreshDatabase;

    public function test_brand_knowledge_manager_handles_products_and_guidelines_isolated_per_brand(): void
    {
        $user = User::factory()->create();
        $org = app(OrganizationService::class)->createOrganization($user, ['name' => 'Agency']);
        $brandService = app(BrandService::class);

        $brandOne = $brandService->createBrand($org, ['name' => 'Brand One'], $user);
        $brandTwo = $brandService->createBrand($org, ['name' => 'Brand Two'], $user);

        $this->actingAs($user);

        Livewire::test(BrandKnowledgeManager::class, ['brand' => $brandOne])
            ->call('openProductForm')
            ->set('productType', 'product')
            ->set('productName', 'Espresso Blend')
            ->set('productPrice', '24.50')
            ->set('productCurrency', 'USD')
            ->call('saveProduct')
            ->assertHasNoErrors();

        Livewire::test(BrandKnowledgeManager::class, ['brand' => $brandOne])
            ->call('setTab', 'guidelines')
            ->call('openGuidelineForm')
            ->set('guidelineCategory', 'voice')
            ->set('guidelineTitle', 'Always Sound Encouraging')
            ->set('guidelineContent', 'Use clear, supportive language.')
            ->call('saveGuideline')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('brand_products', [
            'brand_id' => $brandOne->id,
            'name' => 'Espresso Blend',
        ]);

        $this->assertDatabaseHas('brand_guidelines', [
            'brand_id' => $brandOne->id,
            'title' => 'Always Sound Encouraging',
        ]);

        // Brand Two must not see Brand One's products or guidelines
        Livewire::test(BrandKnowledgeManager::class, ['brand' => $brandTwo])
            ->assertDontSee('Espresso Blend')
            ->call('setTab', 'guidelines')
            ->assertDontSee('Always Sound Encouraging');
    }
}
