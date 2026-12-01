<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (! Schema::hasColumn('products', 'is_best_selling')) {
                $table->boolean('is_best_selling')->default(false)->after('is_featured');
            }
            if (! Schema::hasColumn('products', 'is_featured_promo')) {
                $table->boolean('is_featured_promo')->default(false)->after('is_best_selling');
            }
            if (! Schema::hasColumn('products', 'featured_promo_ends_at')) {
                $table->timestamp('featured_promo_ends_at')->nullable()->after('is_featured_promo');
            }
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $cols = array_filter(
                ['is_best_selling', 'is_featured_promo', 'featured_promo_ends_at'],
                fn (string $c) => Schema::hasColumn('products', $c)
            );
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};
