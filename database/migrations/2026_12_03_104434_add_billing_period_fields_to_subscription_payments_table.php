<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscription_payments', function (Blueprint $table) {
            $table->timestamp('issued_at')->nullable();

            $table->date('period_start')->nullable();

            $table->date('period_end')->nullable();

            $table->boolean('is_first_billing')->default(false);

            $table->unsignedTinyInteger('billing_adjustment_days')->default(0);

            $table->string('payment_method', 30)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('subscription_payments', function (Blueprint $table) {
            $table->dropColumn([
                'issued_at',
                'period_start',
                'period_end',
                'is_first_billing',
                'billing_adjustment_days',
            ]);

            $table->string('payment_method', 30)->nullable(false)->change();
        });
    }
};