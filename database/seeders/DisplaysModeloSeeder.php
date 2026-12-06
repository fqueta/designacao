<?php

namespace Database\Seeders;

use App\Models\Display;
use Illuminate\Database\Seeder;

/**
 * Cria os displays do modelo padrão (Teixeiras / Cascatinha).
 * Idempotente: não duplica nome+local. Usa a mesma fonte do botão
 * "Início rápido" (Display::MODELO_PADRAO).
 *
 * Execução manual no tenant (ex.: após criar uma congregação):
 *   php artisan tinker --execute="App\Qlib\Qlib::selectDefaultConnection('tenant', App\Models\congregacao::where('usuario','ba')->first()->config); (new Database\Seeders\DisplaysModeloSeeder)->run();"
 *
 * (Não incluída no DatabaseSeeder: os locais são específicos da congregação.)
 */
class DisplaysModeloSeeder extends Seeder
{
    public function run()
    {
        $ret = Display::aplicarModeloPadrao();

        if (method_exists($this, 'command') && $this->command) {
            $this->command->info(
                "DisplaysModeloSeeder: {$ret['criados']} criado(s), {$ret['existentes']} já existia(m)."
            );
        }
    }
}
