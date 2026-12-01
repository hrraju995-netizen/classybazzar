<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'role')) {
                $table->string('role', 40)->default('customer')->after('is_admin');
            }
            if (! Schema::hasColumn('users', 'permissions')) {
                $table->json('permissions')->nullable()->after('role');
            }
        });

        DB::table('users')
            ->where('is_admin', true)
            ->where(function ($q) {
                $q->whereNull('role')->orWhere('role', 'customer');
            })
            ->update(['role' => 'root_admin']);

        if (Schema::hasTable('orders') && Schema::hasColumn('orders', 'phone')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->string('phone', 120)->change();
            });
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'permissions')) {
                $table->dropColumn('permissions');
            }
            if (Schema::hasColumn('users', 'role')) {
                $table->dropColumn('role');
            }
        });
    }
};
