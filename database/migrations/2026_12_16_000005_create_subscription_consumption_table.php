<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_consumption', function (Blueprint $table) {
            $table->id();

            $table->foreignId('company_subscription_id')
                ->constrained('company_subscriptions')
                ->cascadeOnDelete();

            // Métrica (regras 86–89): max_exams, max_users, max_branches, max_laboratories
            $table->string('metric', 30);

            // Ciclo de consumo (regra 94 — ancorado na data de início da vigência)
            $table->date('cycle_start');
            $table->date('cycle_end');

            $table->unsignedBigInteger('consumed')->default(0);

            $table->timestamps();

            $table->unique(
                ['company_subscription_id', 'metric', 'cycle_start'],
                'subscription_consumption_unique'
            );
            $table->index(['company_subscription_id', 'metric']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_consumption');
    }
};