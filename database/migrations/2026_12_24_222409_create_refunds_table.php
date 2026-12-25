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
        Schema::create('refunds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('ticket_id')->unique()->constrained()->restrictOnDelete();
            $table->decimal('amount', 12, 0);
            $table->string('status', 20)->default('pending')->index();
            $table->string('reason', 500);
            $table->foreignId('processed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('processed_at')->nullable();
            $table->string('decision_note', 500)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('refunds');
    }
};
