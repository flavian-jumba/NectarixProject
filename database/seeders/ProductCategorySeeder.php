<?php

namespace Database\Seeders;

use App\Models\Common\ProductCategory;
use Illuminate\Database\Seeder;

class ProductCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get the Nectarix company ID (assuming it's the first company)
        $companyId = \App\Models\Company::first()?->id ?? 1;

        $categories = [
            [
                'company_id' => $companyId,
                'name' => 'Regular Syrups',
                'slug' => 'regular-syrups',
                'description' => 'Our premium line of traditional syrups, crafted with the finest ingredients for exceptional flavor and quality.',
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'company_id' => $companyId,
                'name' => 'Sugar-Free Syrups',
                'slug' => 'sugar-free-syrups',
                'description' => 'Delicious sugar-free alternatives sweetened with natural sweeteners, perfect for health-conscious consumers.',
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                'company_id' => $companyId,
                'name' => 'Specialty Flavors',
                'slug' => 'specialty-flavors',
                'description' => 'Unique and exotic flavor combinations for those seeking something extraordinary.',
                'is_active' => true,
                'sort_order' => 3,
            ],
            [
                'company_id' => $companyId,
                'name' => 'Seasonal Collection',
                'slug' => 'seasonal-collection',
                'description' => 'Limited edition seasonal flavors available for a limited time only.',
                'is_active' => true,
                'sort_order' => 4,
            ],
        ];

        foreach ($categories as $category) {
            ProductCategory::updateOrCreate(
                ['slug' => $category['slug'], 'company_id' => $companyId],
                $category
            );
        }

        $this->command->info('Product categories seeded successfully!');
    }
}
