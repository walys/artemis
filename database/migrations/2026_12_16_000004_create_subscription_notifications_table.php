<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_notifications', function (Blueprint $table) {
            $table->id();

            $table->foreignId('company_id')
                ->constrained('companies')
                ->cascadeOnDelete();

            $table->foreignId('company_subscription_id')
                ->nullable()
                ->constrained('company_subscriptions')
                ->nullOnDelete();

            // Destinatário (regra 99)
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('user_master_id')
                ->nullable()
                ->constrained('users_master')
                ->nullOnDelete();

            $table->string('event_type', 60);
            $table->string('title');
            $table->text('message')->nullable();

            // Regra 100 — críticas preservam histórico após leitura
            $table->boolean('is_critical')->default(false);

            $table->timestamp('read_at')->nullable();
            $table->json('metadata')->nullable();

            $table->timestamps();

            $table->index(['company_id', 'read_at']);
            $table->index(['user_id', 'read_at']);
            $table->index(['user_master_id', 'read_at']);
            $table->index('event_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_notifications');
    }
};