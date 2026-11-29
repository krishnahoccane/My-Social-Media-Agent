<?php

namespace App\Services\Brand;

use App\Models\Brand;
use App\Models\BrandGuideline;
use App\Models\BrandProduct;
use App\Models\Organization;
use App\Models\User;
use App\Services\Activity\ActivityLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BrandService
{
    public function __construct(
        protected ActivityLogger $activityLogger
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createBrand(Organization $organization, array $data, User $actor): Brand
    {
        return DB::transaction(function () use ($organization, $data, $actor): Brand {
            $slug = $this->generateUniqueSlug($organization, $data['name']);

            $brand = Brand::create([
                'organization_id' => $organization->id,
                'name' => $data['name'],
                'slug' => $slug,
                'logo_path' => $data['logo_path'] ?? null,
                'website' => $data['website'] ?? null,
                'industry' => $data['industry'] ?? null,
                'description' => $data['description'] ?? null,
                'timezone' => $data['timezone'] ?? $organization->timezone ?? 'UTC',
                'business_overview' => $data['business_overview'] ?? null,
                'target_audience' => $data['target_audience'] ?? null,
                'brand_personality' => $data['brand_personality'] ?? null,
                'communication_tone' => $data['communication_tone'] ?? null,
                'marketing_objectives' => $data['marketing_objectives'] ?? null,
                'preferred_languages' => $data['preferred_languages'] ?? ['en'],
                'content_preferences' => $data['content_preferences'] ?? [],
                'restricted_topics' => $data['restricted_topics'] ?? [],
                'custom_ai_instructions' => $data['custom_ai_instructions'] ?? null,
                'settings' => $data['settings'] ?? [],
                'is_active' => $data['is_active'] ?? true,
            ]);

            if (! $actor->current_brand_id && $actor->current_organization_id === $organization->id) {
                $actor->forceFill(['current_brand_id' => $brand->id])->saveQuietly();
            }

            $this->activityLogger->log(
                $organization,
                'brand.created',
                "Brand \"{$brand->name}\" was created.",
                $actor,
                $brand,
                $brand
            );

            return $brand;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateBrand(Brand $brand, array $data, User $actor): Brand
    {
        return DB::transaction(function () use ($brand, $data, $actor): Brand {
            $brand->update($data);

            $this->activityLogger->log(
                $brand->organization_id,
                'brand.updated',
                "Brand \"{$brand->name}\" profile was updated.",
                $actor,
                $brand,
                $brand
            );

            return $brand->refresh();
        });
    }

    public function deleteBrand(Brand $brand, User $actor): void
    {
        DB::transaction(function () use ($brand, $actor): void {
            $organizationId = $brand->organization_id;
            $brandName = $brand->name;

            User::where('current_brand_id', $brand->id)
                ->update(['current_brand_id' => null]);

            $brand->delete();

            $this->activityLogger->log(
                $organizationId,
                'brand.deleted',
                "Brand \"{$brandName}\" was archived.",
                $actor
            );
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function upsertProduct(
        Brand $brand,
        array $data,
        ?BrandProduct $product,
        User $actor
    ): BrandProduct {
        return DB::transaction(function () use ($brand, $data, $product, $actor): BrandProduct {
            $payload = array_merge($data, ['brand_id' => $brand->id]);

            if ($product) {
                if ($product->brand_id !== $brand->id) {
                    throw new \InvalidArgumentException('Product does not belong to the specified brand.');
                }
                $product->update($payload);
                $action = 'brand.product_updated';
                $message = "Updated {$product->type} \"{$product->name}\" for {$brand->name}.";
            } else {
                $product = BrandProduct::create($payload);
                $action = 'brand.product_created';
                $message = "Added {$product->type} \"{$product->name}\" to {$brand->name}.";
            }

            $this->activityLogger->log(
                $brand->organization_id,
                $action,
                $message,
                $actor,
                $brand,
                $product
            );

            return $product->refresh();
        });
    }

    public function deleteProduct(BrandProduct $product, User $actor): void
    {
        $brand = $product->brand;
        $name = $product->name;
        $product->delete();

        $this->activityLogger->log(
            $brand->organization_id,
            'brand.product_deleted',
            "Removed product/service \"{$name}\" from {$brand->name}.",
            $actor,
            $brand
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function upsertGuideline(
        Brand $brand,
        array $data,
        ?BrandGuideline $guideline,
        User $actor
    ): BrandGuideline {
        return DB::transaction(function () use ($brand, $data, $guideline, $actor): BrandGuideline {
            $payload = array_merge($data, ['brand_id' => $brand->id]);

            if ($guideline) {
                if ($guideline->brand_id !== $brand->id) {
                    throw new \InvalidArgumentException('Guideline does not belong to the specified brand.');
                }
                $guideline->update($payload);
                $action = 'brand.guideline_updated';
                $message = "Updated guideline \"{$guideline->title}\" for {$brand->name}.";
            } else {
                $guideline = BrandGuideline::create($payload);
                $action = 'brand.guideline_created';
                $message = "Added guideline \"{$guideline->title}\" to {$brand->name}.";
            }

            $this->activityLogger->log(
                $brand->organization_id,
                $action,
                $message,
                $actor,
                $brand,
                $guideline
            );

            return $guideline->refresh();
        });
    }

    public function deleteGuideline(BrandGuideline $guideline, User $actor): void
    {
        $brand = $guideline->brand;
        $title = $guideline->title;
        $guideline->delete();

        $this->activityLogger->log(
            $brand->organization_id,
            'brand.guideline_deleted',
            "Removed guideline \"{$title}\" from {$brand->name}.",
            $actor,
            $brand
        );
    }

    protected function generateUniqueSlug(Organization $organization, string $name): string
    {
        $base = Str::slug($name) ?: 'brand';
        $slug = $base;
        $counter = 1;

        while (Brand::withTrashed()
            ->where('organization_id', $organization->id)
            ->where('slug', $slug)
            ->exists()) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
