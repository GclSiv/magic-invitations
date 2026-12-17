<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ubicaciones de un evento (ceremonia, recepción, civil, etc.).
 *
 * Dirección, fecha y hora pueden quedar pendientes durante el borrador.
 * `address_references` equivale al campo sugerido "references", que es
 * palabra reservada en MySQL. Las coordenadas usan 7 decimales
 * (precisión aproximada de 1 cm).
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('event_locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->string('type', 32);
            $table->string('name', 160)->nullable();
            $table->string('address', 500)->nullable();
            $table->string('address_references', 500)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('google_maps_url', 2048)->nullable();
            $table->string('waze_url', 2048)->nullable();
            $table->date('location_date')->nullable();
            $table->time('location_time')->nullable();
            $table->text('instructions')->nullable();
            $table->boolean('is_enabled')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            // Cubre la llave foránea de event_id y el orden manual.
            $table->index(['event_id', 'sort_order']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('event_locations');
    }
};
