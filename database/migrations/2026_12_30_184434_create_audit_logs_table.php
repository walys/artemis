<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();

            // Quem fez (user admin ou master)
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('user_master_id')
                ->nullable()
                ->constrained('users_master')
                ->nullOnDelete();

            // Empresa (se aplicável)
            $table->foreignId('company_id')
                ->nullable()
                ->constrained('companies')
                ->nullOnDelete();

            // O que foi auditado (polimórfico opcional)
            $table->string('auditable_type')->nullable();
            $table->unsignedBigInteger('auditable_id')->nullable();

            // Evento (ex.: profile.updated, password.updated, company.updated)
            $table->string('event', 80);

            // Origem (user, master, system, gateway)
            $table->string('origin', 20)->default('system');

            // Descrição / justificativa
            $table->text('description')->nullable();

            // Estado anterior / novo (JSON)
            $table->json('previous_state')->nullable();
            $table->json('new_state')->nullable();

            // Metadados extras (JSON)
            $table->json('metadata')->nullable();

            // Imutável: só created_at
            $table->timestamp('created_at')->useCurrent();

            $table->index(['company_id', 'event']);
            $table->index(['auditable_type', 'auditable_id']);
            $table->index('event');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};