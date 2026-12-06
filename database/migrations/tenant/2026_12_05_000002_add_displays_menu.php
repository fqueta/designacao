<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Menu da área de Displays + Disponibilidade (tenant).
 *  - displays        → lista/CRUD e calendário (perfis coordenadores)
 *  - disponibilidade → o publicador marca sua disponibilidade (todos os perfis)
 */
return new class extends Migration
{
    protected $itens = [
        [
            'description' => 'Displays',
            'icon'        => 'fas fa-calendar-alt',
            'url'         => 'displays',
            'route'       => 'displays.index',
            'pai'         => '',
        ],
        [
            'description' => 'Disponibilidade',
            'icon'        => 'far fa-calendar-check',
            'url'         => 'disponibilidade',
            'route'       => 'disponibilidade.index',
            'pai'         => 'displays',
        ],
    ];

    /** Perfis que recebem acesso total (mesmo critério do links-semanas) */
    protected $perfisCoordenador = ['documentos', 'qoptions'];

    public function up(): void
    {
        foreach ($this->itens as $item) {
            $existe = DB::table('menus')->where('url', $item['url'])->exists();
            if (!$existe) {
                DB::table('menus')->insert([
                    'categoria'   => '',
                    'description' => $item['description'],
                    'icon'        => $item['icon'],
                    'actived'     => true,
                    'url'         => $item['url'],
                    'route'       => $item['route'],
                    'pai'         => $item['pai'],
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ]);
            }
        }

        foreach (DB::table('permissions')->get() as $perm) {
            $arr = json_decode($perm->id_menu ?? '', true);
            if (!is_array($arr)) {
                continue;
            }
            $temAcessoCoord = isset($arr['ler']['documentos']) || isset($arr['ler']['qoptions'])
                || isset($arr['ler']['users']) || isset($arr['ler']['publicadores']);
            $changed = false;

            foreach ($this->itens as $item) {
                $url = $item['url'];
                $ehDisponibilidade = ($url === 'disponibilidade');
                // disponibilidade: todos os perfis (cada um marca a sua);
                // displays: só perfis coordenadores
                $libera = $ehDisponibilidade || $temAcessoCoord;
                if (!$libera) {
                    continue;
                }
                foreach (['ler', 'ler_arquivos', 'create', 'update', 'delete'] as $acao) {
                    if (isset($arr[$acao]) && is_array($arr[$acao]) && !isset($arr[$acao][$url])) {
                        $arr[$acao][$url] = 's';
                        $changed = true;
                    }
                }
            }
            if ($changed) {
                DB::table('permissions')->where('id', $perm->id)->update(['id_menu' => json_encode($arr)]);
            }
        }
    }

    public function down(): void
    {
        foreach ($this->itens as $item) {
            DB::table('menus')->where('url', $item['url'])->delete();
            foreach (DB::table('permissions')->get() as $perm) {
                $arr = json_decode($perm->id_menu ?? '', true);
                if (!is_array($arr)) {
                    continue;
                }
                $changed = false;
                foreach (['ler', 'ler_arquivos', 'create', 'update', 'delete'] as $acao) {
                    if (isset($arr[$acao][$item['url']])) {
                        unset($arr[$acao][$item['url']]);
                        $changed = true;
                    }
                }
                if ($changed) {
                    DB::table('permissions')->where('id', $perm->id)->update(['id_menu' => json_encode($arr)]);
                }
            }
        }
    }
};
