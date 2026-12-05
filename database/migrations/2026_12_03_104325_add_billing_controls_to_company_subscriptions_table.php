<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_subscriptions', function (Blueprint $table) {
            $table->boolean('first_billing_adjustment_applied')
                ->default(false);

            $table->unsignedTinyInteger('billing_day')->nullable();

            $table->timestamp('billing_day_defined_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('company_subscriptions', function (Blueprint $table) {
            $table->dropColumn([
                'first_billing_adjustment_applied',
                'billing_day',
                'billing_day_defined_at',
            ]);
        });
    }
};