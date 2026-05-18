<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pricing_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('route_id')->constrained()->cascadeOnDelete();
            $table->string('rule_type'); // peak_hours, off_peak, weekend, holiday, surge
            $table->decimal('multiplier', 4, 2)->default(1.00); // e.g. 1.5 = 50% more
            $table->decimal('fixed_addition', 8, 2)->default(0.00); // flat surcharge
            $table->time('start_time')->nullable(); // for time-based rules
            $table->time('end_time')->nullable();
            $table->json('applicable_days')->nullable(); // [0,6] = Sunday & Saturday
            $table->boolean('is_active')->default(true);
            $table->integer('priority')->default(0); // higher = applied first
            $table->timestamps();
        });

        Schema::create('trip_pricings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $table->foreignId('route_id')->constrained()->cascadeOnDelete();
            $table->decimal('base_price', 8, 2);
            $table->decimal('final_price', 8, 2);
            $table->json('applied_rules')->nullable(); // rules that were applied
            $table->decimal('total_multiplier', 4, 2)->default(1.00);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trip_pricings');
        Schema::dropIfExists('pricing_rules');
    }
};
