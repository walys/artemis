<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_subscriptions', function (Blueprint $table) {
             // Substitua pelo nome real que encontrou
            $table->dropForeign('company_subscriptions_plan_price_id_foreign');
        });

        Schema::table('company_subscriptions', function (Blueprint $table) {
            $table->dropColumn('plan_price_id');
        });
    }

    public function down(): void
    {
        Schema::table('company_subscriptions', function (Blueprint $table) {
            $table->foreignId('plan_price_id')
                ->nullable()
                ->constrained('plan_prices')
                ->restrictOnDelete();
        });
    }
};