<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Actividades del itinerario de un evento.
 *
 * `scheduled_date`, `start_time` y `end_time` son civiles locales en la
 * zona horaria del evento. `ends_next_day` indica que `end_time`
 * pertenece al día siguiente (p. ej. 22:00 → 02:00). Una actividad que
 * empieza después de medianoche usa directamente la fecha siguiente.
 * Si la ubicación asociada se elimina, la actividad se conserva sin ella.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('event_schedule_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('event_location_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 160);
            $table->text('description')->nullable();
            $table->date('scheduled_date')->nullable();
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->boolean('ends_next_day')->default(false);
            $table->string('icon_key', 32)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_enabled')->default(true);
            $table->timestamps();

            $table->index(['event_id', 'sort_order']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('event_schedule_items');
    }
};
