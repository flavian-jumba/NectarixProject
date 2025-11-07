<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Adds inventory management, e-commerce, SEO, and syrup-specific fields to products table
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            // Check which columns already exist and only add missing ones
            if (! Schema::hasColumn('products', 'slug')) {
                $table->string('slug')->unique()->after('name');
            }
            if (! Schema::hasColumn('products', 'sku')) {
                $table->string('sku')->unique()->after('slug');
            }
            if (! Schema::hasColumn('products', 'short_description')) {
                $table->text('short_description')->nullable()->after('description');
            }
            if (! Schema::hasColumn('products', 'category_id')) {
                $table->foreignId('category_id')->nullable()->after('company_id')->constrained('product_categories')->nullOnDelete();
            }
            
            // Pricing Fields (converting price to decimal and adding more price types)
            $table->decimal('cost_price', 10, 2)->nullable()->after('price');
            $table->decimal('compare_at_price', 10, 2)->nullable()->after('cost_price');
            $table->boolean('tax_inclusive')->default(true)->after('compare_at_price');
            
            // Inventory Management
            $table->integer('stock_quantity')->default(0)->after('tax_inclusive');
            $table->integer('low_stock_threshold')->default(10)->after('stock_quantity');
            $table->enum('stock_status', ['in_stock', 'out_of_stock', 'low_stock', 'unavailable'])->default('in_stock')->after('low_stock_threshold');
            $table->boolean('track_inventory')->default(true)->after('stock_status');
            
            // Product Specifications (Syrup-specific)
            $table->string('volume')->default('750ml')->after('track_inventory'); // e.g., 750ml
            $table->string('unit')->default('ml')->after('volume');
            $table->string('color_code', 7)->nullable()->after('unit'); // Hex color for product cards
            $table->json('flavor_notes')->nullable()->after('color_code'); // ["citrus", "sweet", "tropical"]
            $table->json('usage_suggestions')->nullable()->after('flavor_notes'); // ["cocktails", "mocktails"]
            $table->json('dietary_info')->nullable()->after('usage_suggestions'); // ["sugar_free", "vegan"]
            
            // Media
            $table->string('featured_image')->nullable()->after('dietary_info');
            $table->json('gallery_images')->nullable()->after('featured_image');
            
            // SEO
            $table->string('meta_title')->nullable()->after('gallery_images');
            $table->text('meta_description')->nullable()->after('meta_title');
            $table->string('meta_keywords')->nullable()->after('meta_description');
            
            // Visibility & Marketing
            $table->boolean('is_active')->default(true)->after('meta_keywords');
            $table->boolean('is_featured')->default(false)->after('is_active');
            $table->boolean('is_new')->default(false)->after('is_featured');
            $table->integer('sort_order')->default(0)->after('is_new');
            $table->date('available_from')->nullable()->after('sort_order');
            $table->date('available_until')->nullable()->after('available_from');
            
            // Analytics
            $table->unsignedBigInteger('views_count')->default(0)->after('available_until');
            $table->unsignedBigInteger('sales_count')->default(0)->after('views_count');
            $table->decimal('average_rating', 3, 2)->default(0)->after('sales_count');
            $table->unsignedInteger('rating_count')->default(0)->after('average_rating');
            
            // Business Info
            $table->string('supplier')->nullable()->after('rating_count');
            $table->text('internal_notes')->nullable()->after('supplier');
            
            // Soft Deletes
            $table->softDeletes()->after('updated_at');
            
            // Indexes for performance
            if (! Schema::hasColumn('products', 'slug')) {
                $table->index('slug');
            }
            if (! Schema::hasColumn('products', 'sku')) {
                $table->index('sku');
            }
            $table->index('stock_status');
            $table->index(['is_active', 'is_featured']);
            if (! Schema::hasColumn('products', 'category_id')) {
                $table->index('category_id');
            }
        });
        
        // Update the price column to decimal
        DB::statement('ALTER TABLE products MODIFY price DECIMAL(10, 2) NOT NULL DEFAULT 0');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropColumn([
                'slug', 'sku', 'short_description', 'category_id',
                'cost_price', 'compare_at_price', 'tax_inclusive',
                'stock_quantity', 'low_stock_threshold', 'stock_status', 'track_inventory',
                'volume', 'unit', 'color_code', 'flavor_notes', 'usage_suggestions', 'dietary_info',
                'featured_image', 'gallery_images',
                'meta_title', 'meta_description', 'meta_keywords',
                'is_active', 'is_featured', 'is_new', 'sort_order', 'available_from', 'available_until',
                'views_count', 'sales_count', 'average_rating', 'rating_count',
                'supplier', 'internal_notes'
            ]);
            
            // Revert price back to integer
            $table->integer('price')->default(0)->change();
        });
    }
};
