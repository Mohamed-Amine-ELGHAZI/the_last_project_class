<?php
// 2024_01_01_000004_create_route_alerts_table.php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('route_alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bus_id')->constrained()->cascadeOnDelete();
            $table->foreignId('route_id')->constrained()->cascadeOnDelete();
            $table->foreignId('old_route_id')->nullable()->constrained('routes')->nullOnDelete();
            $table->string('alert_type'); // route_change, delay, cancellation, detour
            $table->text('message');
            $table->string('severity')->default('info'); // info, warning, critical
            $table->boolean('is_resolved')->default(false);
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('route_alert_reads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('route_alert_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('read_at');
            $table->unique(['route_alert_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('route_alert_reads');
        Schema::dropIfExists('route_alerts');
    }
};
