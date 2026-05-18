<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('card_number')->unique();
            $table->string('plan_type'); // monthly, quarterly, annual
            $table->decimal('balance', 10, 2)->default(0.00);
            $table->date('expires_at');
            $table->boolean('is_active')->default(true);
            $table->boolean('expiry_notified')->default(false); // prevent duplicate notifications
            $table->timestamps();
        });

        Schema::create('subscription_top_ups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_card_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 10, 2);
            $table->string('payment_method'); // cash, card, mobile_pay
            $table->string('transaction_reference')->nullable();
            $table->string('status')->default('completed'); // pending, completed, failed
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_top_ups');
        Schema::dropIfExists('subscription_cards');
    }
};
