<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('convocatorias', function (Blueprint $table) {
            $table->boolean('resultados_publicados')->default(false)->after('estado');
            $table->string('token_publico', 40)->nullable()->unique()->after('resultados_publicados');
        });
    }

    public function down(): void
    {
        Schema::table('convocatorias', function (Blueprint $table) {
            $table->dropUnique(['token_publico']);
            $table->dropColumn(['resultados_publicados', 'token_publico']);
        });
    }
};
