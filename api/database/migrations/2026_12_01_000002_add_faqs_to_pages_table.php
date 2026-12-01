<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('pages', 'faqs')) {
            Schema::table('pages', function (Blueprint $table) {
                $table->json('faqs')->nullable()->after('content');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('pages', 'faqs')) {
            Schema::table('pages', function (Blueprint $table) {
                $table->dropColumn('faqs');
            });
        }
    }
};
