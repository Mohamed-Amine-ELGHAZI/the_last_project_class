<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('driver_ratings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('driver_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('rating'); // 1–5
            $table->text('comment')->nullable();
            $table->json('tags')->nullable(); // ['on_time', 'safe_driving', 'friendly']
            $table->boolean('is_anonymous')->default(false);
            $table->timestamps();

            $table->unique(['driver_id', 'user_id', 'ticket_id']); // one rating per trip
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('driver_ratings');
    }
};
