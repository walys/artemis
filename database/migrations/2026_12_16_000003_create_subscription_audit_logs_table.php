<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_audit_logs', function (Blueprint $table) {
            $table->id();

            $table->foreignId('company_id')
                ->constrained('companies')
                ->restrictOnDelete();

            $table->foreignId('company_subscription_id')
                ->nullable()
                ->constrained('company_subscriptions')
                ->nullOnDelete();

            $table->string('event_type', 60);

            $table->json('previous_state')->nullable();
            $table->json('new_state')->nullable();

            $table->string('origin', 20);

            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('user_master_id')
                ->nullable()
                ->constrained('users_master')
                ->nullOnDelete();

            $table->text('justification')->nullable();
            $table->json('metadata')->nullable();

            // Imutável: só created_at
            $table->timestamp('created_at')->useCurrent();

            $table->index(['company_id', 'event_type']);
            $table->index(['company_subscription_id', 'created_at']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_audit_logs');
    }
};