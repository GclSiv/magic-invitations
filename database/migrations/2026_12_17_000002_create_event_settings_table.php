<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Configuración funcional y textos generales de un evento (uno a uno).
 *
 * La visibilidad de las secciones no vive aquí: su única fuente de
 * verdad es `event_sections`. Esta tabla solo guarda textos y opciones
 * funcionales. Los mensajes privados tendrán su propio módulo.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('event_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->unique()->constrained()->cascadeOnDelete();
            $table->text('welcome_message')->nullable();
            $table->text('presentation_message')->nullable();
            $table->text('farewell_message')->nullable();
            $table->string('dress_code_title', 160)->nullable();
            $table->text('dress_code_description')->nullable();
            $table->text('dress_code_notes')->nullable();
            $table->text('gift_message')->nullable();
            $table->text('rsvp_message')->nullable();
            $table->boolean('rsvp_enabled')->default(true);
            $table->boolean('allow_guest_messages')->default(false);
            $table->boolean('allow_song_requests')->default(false);
            $table->boolean('show_calendar')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('event_settings');
    }
};
