<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabla principal de eventos.
 *
 * - `event_date` y `event_time` son la fecha y hora civiles locales del
 *   evento, interpretadas en `timezone` (identificador IANA). Una hora
 *   desconocida queda en NULL; nunca se completa con 00:00.
 * - `published_at`, `archived_at` y los timestamps son instantes reales
 *   y se guardan en UTC (zona global de la aplicación).
 * - Los propietarios y creadores no pueden eliminarse mientras tengan
 *   eventos (restrictOnDelete): un evento nunca desaparece en cascada.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('owner_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('type', 32);
            $table->string('name', 160);
            $table->string('slug', 191)->unique();
            $table->string('celebrant_name', 160)->nullable();
            $table->text('description')->nullable();
            $table->date('event_date')->nullable();
            $table->time('event_time')->nullable();
            $table->string('timezone', 64);
            $table->string('status', 16)->default('draft');
            $table->unsignedInteger('capacity')->nullable();
            $table->date('rsvp_deadline')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();

            // Listado de un organizador: propietario, estado y fecha. También
            // cubre la llave foránea de owner_id (columna inicial).
            $table->index(['owner_id', 'status', 'event_date']);
            // Listado global del superadministrador por estado y fecha.
            $table->index(['status', 'event_date']);
            // Orden por fecha sin filtrar por estado.
            $table->index('event_date');
        });
    }

    /**
     * Reverse the migrations.
     *
     * Revertir elimina la tabla y todos los eventos registrados.
     */
    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
