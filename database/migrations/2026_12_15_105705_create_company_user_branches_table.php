<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('company_user_branches', function (Blueprint $table) {
            $table->id();

            $table->foreignId('company_user_id')
                ->constrained('company_user')
                ->cascadeOnDelete();

            $table->foreignId('filial_id')
                ->constrained('filials')
                ->cascadeOnDelete();

            $table->timestamps();

            $table->unique(['company_user_id', 'filial_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('company_user_branches');
    }
};
