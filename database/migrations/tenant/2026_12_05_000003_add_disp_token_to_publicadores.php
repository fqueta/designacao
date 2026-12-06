<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Token pessoal (link de disponibilidade) dos publicadores (tenant).
 * O publicador recebe um link secreto /disp/{token} para marcar
 * sua disponibilidade no celular, sem precisar de login.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('publicadores')) {
            return;
        }

        // Aviso: publicadores.created_at tem default '0000-00-00' (legado).
        // Com sql_mode do Laravel (strict + NO_ZERO_DATE) qualquer ALTER nesta
        // tabela falha com "Invalid default value for 'created_at'". O workaround
        // é remover NO_ZERO_DATE só durante esta migração e restaurar depois.
        $modoOriginal = DB::selectOne('SELECT @@SESSION.sql_mode AS m')->m;
        $modoSemZero = trim(str_replace('NO_ZERO_DATE', '', (string)$modoOriginal), ',');

        DB::statement("SET SESSION sql_mode='{$modoSemZero}'");
        try {
            if (!Schema::hasColumn('publicadores', 'disp_token')) {
                Schema::table('publicadores', function (Blueprint $table) {
                    $table->string('disp_token', 64)->nullable()->after('token');
                });
            }

            $temIndice = DB::selectOne(
                "SELECT COUNT(*) AS c FROM information_schema.statistics
                 WHERE table_schema = DATABASE()
                   AND table_name = 'publicadores'
                   AND index_name = 'ud_disp_token'"
            );
            if (!$temIndice || !(int)$temIndice->c) {
                Schema::table('publicadores', function (Blueprint $table) {
                    $table->unique('disp_token', 'ud_disp_token');
                });
            }

            // Backfill: gera token para os publicadores que ainda não têm
            $faltando = DB::table('publicadores')
                ->whereNull('disp_token')
                ->orWhere('disp_token', '')
                ->pluck('id');

            foreach ($faltando as $id) {
                do {
                    $token = bin2hex(random_bytes(24));
                    $existe = DB::table('publicadores')->where('disp_token', $token)->exists();
                } while ($existe);

                DB::table('publicadores')->where('id', $id)->update(['disp_token' => $token]);
            }
        } finally {
            DB::statement("SET SESSION sql_mode='{$modoOriginal}'");
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('publicadores') && Schema::hasColumn('publicadores', 'disp_token')) {
            $modoOriginal = DB::selectOne('SELECT @@SESSION.sql_mode AS m')->m;
            $modoSemZero = trim(str_replace('NO_ZERO_DATE', '', (string)$modoOriginal), ',');
            DB::statement("SET SESSION sql_mode='{$modoSemZero}'");
            try {
                Schema::table('publicadores', function (Blueprint $table) {
                    $table->dropUnique('ud_disp_token');
                    $table->dropColumn('disp_token');
                });
            } finally {
                DB::statement("SET SESSION sql_mode='{$modoOriginal}'");
            }
        }
    }
};
