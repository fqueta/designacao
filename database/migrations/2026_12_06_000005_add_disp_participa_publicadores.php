<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Qualificação para o arranjo dos displays:
 * "s" = pode participar, "n" = não pode (não aparece nas listas de
 * atribuição, não entra no preenchimento automático e não recebe link
 * de disponibilidade).
 *
 * Obs.: o ALTER força rebuild da tabela e, em bancos antigos, o
 * `created_at` com default "0000-00-00 00:00:00" é rejeitado pelo modo
 * estrito do MariaDB. Relaxamos o sql_mode só durante a alteração.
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
