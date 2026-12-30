<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_subscriptions', function (Blueprint $table) {
            // Limites (mesma convenção do plan_features: -1 = ilimitado, 0 = não incluído)
            $table->integer('max_exams')->default(0)->after('amount');
            $table->integer('max_laboratories')->default(0)->after('max_exams');
            $table->integer('max_users')->default(0)->after('max_laboratories');
            $table->integer('max_branches')->default(0)->after('max_users');

            // Features
            $table->boolean('reports')->default(false)->after('max_branches');
            $table->boolean('financial_management')->default(false)->after('reports');
            $table->boolean('custom_branding')->default(false)->after('financial_management');
            $table->boolean('data_export')->default(false)->after('custom_branding');
        });
    }

    public function down(): void
    {
        Schema::table('company_subscriptions', function (Blueprint $table) {
            $table->dropColumn([
                'max_exams',
                'max_laboratories',
                'max_users',
                'max_branches',
                'reports',
                'financial_management',
                'custom_branding',
                'data_export',
            ]);
        });
    }
};