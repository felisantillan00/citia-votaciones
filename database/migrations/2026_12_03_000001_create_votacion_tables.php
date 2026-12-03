<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('convocatorias', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->unsignedSmallInteger('anio');
            $table->text('descripcion')->nullable();
            // preparacion -> votacion -> cerrada
            $table->string('estado', 20)->default('preparacion');
            $table->timestamps();
        });

        Schema::create('criterios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('convocatoria_id')->constrained()->cascadeOnDelete();
            $table->string('codigo', 10);
            $table->string('nombre');
            $table->text('descripcion')->nullable();
            $table->decimal('peso', 5, 4); // 0.3000 = 30 %
            $table->unsignedSmallInteger('orden')->default(0);
            $table->timestamps();
        });

        Schema::create('proyectos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('convocatoria_id')->constrained()->cascadeOnDelete();
            $table->string('titulo');
            $table->string('responsable');
            $table->string('email')->nullable();
            $table->string('categoria', 30);  // desarrollo_inicial | crecimiento
            $table->string('modalidad', 20);  // virtual | presencial
            $table->string('cuit', 20)->nullable();
            $table->json('actividades')->nullable();
            $table->text('descripcion')->nullable();
            $table->string('video_url')->nullable();
            $table->boolean('seleccionado')->default(false);
            $table->timestamps();
        });

        Schema::create('votos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proyecto_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('criterio_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('puntaje'); // 1..5
            $table->timestamps();
            $table->unique(['proyecto_id', 'user_id', 'criterio_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('votos');
        Schema::dropIfExists('proyectos');
        Schema::dropIfExists('criterios');
        Schema::dropIfExists('convocatorias');
    }
};
