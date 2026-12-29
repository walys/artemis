<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscription_payments', function (Blueprint $table) {
            // Regra 45 — identificador único de operação
            $table->string('operation_id', 100)
                ->nullable()
                ->after('gateway_payment_id');

            // Regra 44 — pagamento duplicado aponta para o original
            $table->foreignId('duplicate_of_payment_id')
                ->nullable()
                ->after('operation_id')
                ->constrained('subscription_payments')
                ->nullOnDelete();

            // Regra 50 — reembolso parcial
            $table->unsignedBigInteger('amount_refunded')
                ->default(0)
                ->after('amount');

            // Regra 47 — tentativa (dia 0, 2, 4)
            $table->unsignedTinyInteger('attempt_number')->default(1)->after('status');

            $table->unique('operation_id', 'subscription_payments_operation_id_unique');
            $table->unique('gateway_payment_id', 'subscription_payments_gateway_payment_id_unique');
        });
    }

    public function down(): void
    {
        Schema::table('subscription_payments', function (Blueprint $table) {
            $table->dropUnique('subscription_payments_operation_id_unique');
            $table->dropUnique('subscription_payments_gateway_payment_id_unique');

            $table->dropForeign(['duplicate_of_payment_id']);
            $table->dropColumn('duplicate_of_payment_id');

            $table->dropColumn([
                'operation_id',
                'amount_refunded',
                'attempt_number',
            ]);
        });
    }
};