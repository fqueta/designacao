<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Disponibilidade recorrente: "2 sábados/mês, 11 às 13h, Cascatinha"
 * (com parceiro opcional — o par é sempre atribuído junto no auto-preencher).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('display_recorrencias', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('id_display')->index();
            $table->unsignedInteger('id_publicador')->index();
            $table->unsignedInteger('id_parceiro')->nullable();
            $table->unsignedTinyInteger('dia_semana')->comment('0=Dom ... 6=Sáb');
            $table->string('turno', 100);
            $table->unsignedTinyInteger('por_mes')->default(1);
            $table->enum('ativo', ['s', 'n'])->default('s');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('display_recorrencias');
    }
};
