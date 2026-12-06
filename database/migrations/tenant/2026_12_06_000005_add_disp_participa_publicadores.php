<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Qualificação para o arranjo dos displays (tenant): ver versão central.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('publicadores') || Schema::hasColumn('publicadores', 'disp_participa')) {
            return;
        }

        $conn = Schema::getConnection();
        $anterior = $conn->selectOne('SELECT @@SESSION.sql_mode AS m');
        $anterior = $anterior->m ?? '';
        $conn->statement("SET SESSION sql_mode = ''");
        try {
            Schema::table('publicadores', function (Blueprint $table) {
                $table->enum('disp_participa', ['s', 'n'])->default('s')->after('disp_token');
            });
        } finally {
            $conn->statement('SET SESSION sql_mode = ?', [$anterior]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('publicadores') && Schema::hasColumn('publicadores', 'disp_participa')) {
            $conn = Schema::getConnection();
            $anterior = $conn->selectOne('SELECT @@SESSION.sql_mode AS m');
            $anterior = $anterior->m ?? '';
            $conn->statement("SET SESSION sql_mode = ''");
            try {
                Schema::table('publicadores', function (Blueprint $table) {
                    $table->dropColumn('disp_participa');
                });
            } finally {
                $conn->statement('SET SESSION sql_mode = ?', [$anterior]);
            }
        }
    }
};
