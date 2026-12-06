<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Área de Displays (tenant): locais com turnos configuráveis, disponibilidades
 * dos publicadores, designações (pares) e dias sem atividades.
 */
return new class extends Migration
{
    public function up(): void
    {
        // ---- Displays (locais/planilhas) ----
        if (!Schema::hasTable('displays')) {
            Schema::create('displays', function (Blueprint $table) {
                $table->increments('id');
                $table->timestamps();
                $table->string('nome', 100);              // ex: Cascatinha
                $table->string('local', 150)->nullable(); // ex: FRANK TELHAS
                // JSON: {"turnos":[{"label":"08:30 às 10:30h","ordem":1},...],"rodape":"..."}
                $table->text('config')->nullable();
                $table->enum('ativo', ['s', 'n'])->default('s');
            });
        }

        // ---- Disponibilidades (publicador x dia x turno x display) ----
        if (!Schema::hasTable('display_disponibilidades')) {
            Schema::create('display_disponibilidades', function (Blueprint $table) {
                $table->increments('id');
                $table->timestamp('created_at')->nullable();
                $table->unsignedInteger('id_publicador');
                $table->unsignedInteger('id_display');
                $table->date('data');
                $table->string('turno', 100); // label do turno do display
                $table->unique(['id_publicador', 'id_display', 'data', 'turno'], 'ud_disppub');
                $table->index(['id_display', 'data'], 'ix_disp_data');
                $table->index('id_publicador', 'ix_disppub_pub');
            });
        }

        // ---- Designações (pares por célula data x turno) ----
        if (!Schema::hasTable('display_designacoes')) {
            Schema::create('display_designacoes', function (Blueprint $table) {
                $table->increments('id');
                $table->timestamps();
                $table->unsignedInteger('id_display');
                $table->date('data');
                $table->string('turno', 100);
                $table->unsignedInteger('pessoa1')->nullable(); // id publicador
                $table->unsignedInteger('pessoa2')->nullable();
                $table->unsignedInteger('pessoa3')->nullable(); // às vezes 3 pessoas
                $table->string('obs', 255)->nullable();
                $table->unsignedInteger('autor')->nullable();   // id user que atribuiu
                $table->unique(['id_display', 'data', 'turno'], 'ud_dispcel');
                $table->index('data', 'ix_dispdes_data');
            });
        }

        // ---- Dias marcados (ex: SEM ATIVIDADES = linha vermelha) ----
        if (!Schema::hasTable('display_dias')) {
            Schema::create('display_dias', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('id_display');
                $table->date('data');
                $table->string('tipo', 30)->default('sem_atividades');
                $table->unique(['id_display', 'data'], 'ud_dispday');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('display_dias');
        Schema::dropIfExists('display_designacoes');
        Schema::dropIfExists('display_disponibilidades');
        Schema::dropIfExists('displays');
    }
};
