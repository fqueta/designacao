<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Bloqueio de uma célula (dia × turno) do display: "SEM ATIVIDADES"
 * por turno, como nas planilhas antigas (ex.: 13h de terças e sábados).
 * O bloqueio do dia inteiro continua em display_dias.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('display_bloqueios')) {
            Schema::create('display_bloqueios', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('id_display');
                $table->date('data');
                $table->string('turno', 100);
                $table->string('tipo', 30)->default('sem_atividades');
                $table->unique(['id_display', 'data', 'turno'], 'ud_dispbloq');
                $table->index(['id_display', 'data'], 'ix_dispbloq_data');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('display_bloqueios');
    }
};
