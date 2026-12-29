<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_subscriptions', function (Blueprint $table) {
            // Cortesia (regras 6–8, 10, P6)
            $table->timestamp('courtesy_ends_at')->nullable()->after('trial_ends_at');
            $table->foreignId('courtesy_granted_by')
                ->nullable()
                ->after('courtesy_ends_at')
                ->constrained('users_master')
                ->nullOnDelete();
            $table->text('courtesy_reason')->nullable()->after('courtesy_granted_by');

            // Tolerância de pagamento (regras 19–21)
            $table->timestamp('grace_period_ends_at')->nullable()->after('current_period_end');

            // Crédito a favor (decisão P1 — regra 27/55)
            $table->unsignedBigInteger('credit_balance')->default(0)->after('amount');

            // Downgrade agendado (regra 29 / P2)
            $table->foreignId('downgrade_plan_id')
                ->nullable()
                ->after('plan_id')
                ->constrained('plans')
                ->nullOnDelete();
            $table->timestamp('downgrade_scheduled_at')->nullable()->after('downgrade_plan_id');

            // Troca de assinatura (P4 — regra 34.1)
            $table->foreignId('replaces_subscription_id')
                ->nullable()
                ->after('company_id')
                ->constrained('company_subscriptions')
                ->nullOnDelete();
            $table->foreignId('replaced_by_subscription_id')
                ->nullable()
                ->after('replaces_subscription_id')
                ->constrained('company_subscriptions')
                ->nullOnDelete();

            // Índices de apoio
            $table->index('courtesy_ends_at');
            $table->index('grace_period_ends_at');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::table('company_subscriptions', function (Blueprint $table) {
            $table->dropIndex(['courtesy_ends_at']);
            $table->dropIndex(['grace_period_ends_at']);
            $table->dropIndex(['status']);

            $table->dropForeign(['courtesy_granted_by']);
            $table->dropColumn('courtesy_granted_by');

            $table->dropForeign(['downgrade_plan_id']);
            $table->dropColumn('downgrade_plan_id');

            $table->dropForeign(['replaces_subscription_id']);
            $table->dropColumn('replaces_subscription_id');

            $table->dropForeign(['replaced_by_subscription_id']);
            $table->dropColumn('replaced_by_subscription_id');

            $table->dropColumn([
                'courtesy_ends_at',
                'courtesy_reason',
                'grace_period_ends_at',
                'credit_balance',
                'downgrade_scheduled_at',
            ]);
        });
    }
};