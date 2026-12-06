<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Display: local/planilha com turnos configuráveis.
 * config (JSON): {"turnos":[{"label":"08:30 às 10:30h","ordem":1},...],
 *                 "rodape":"Alterações enviar até o dia 20."}
 */
class Display extends Model
{
    protected $table = 'displays';

    protected $fillable = ['nome', 'local', 'config', 'ativo'];

    protected $casts = [
        'config' => 'array',
    ];

    /**
     * Modelo padrão (1ª semeadura): displays-base da congregação.
     * Fonte única — usada pelo botão "Início rápido" e pela seeder
     * DisplaysModeloSeeder.
     */
    const MODELO_PADRAO = [
        [
            'nome' => 'Teixeiras',
            'local' => 'Pq. da Lajinha',
            'turnos' => ['09 às 11h', '11 às 13h', '13 às 15h'],
            'rodape' => 'Alterações enviar até o dia 20.',
        ],
        [
            'nome' => 'Cascatinha',
            'local' => 'FRANK TELHAS',
            'turnos' => ['08:30 às 10:30h', '10:30 às 12:30h', '13 às 15h'],
            'rodape' => 'Alterações enviar até o dia 20.',
        ],
    ];

    /**
     * Aplica o modelo padrão de forma idempotente (não duplica nome+local).
     *
     * @return array{criados:int,existentes:int}
     */
    public static function aplicarModeloPadrao(): array
    {
        $ret = ['criados' => 0, 'existentes' => 0];

        foreach (self::MODELO_PADRAO as $modelo) {
            $jaExiste = self::where('nome', $modelo['nome'])
                ->where('local', $modelo['local'])
                ->exists();

            if ($jaExiste) {
                $ret['existentes']++;
                continue;
            }

            $turnos = [];
            $ordem = 1;
            foreach ($modelo['turnos'] as $label) {
                $turnos[] = ['label' => $label, 'ordem' => $ordem];
                $ordem++;
            }

            self::create([
                'nome' => $modelo['nome'],
                'local' => $modelo['local'],
                // array puro: o cast 'array' cuida do json_encode
                'config' => [
                    'turnos' => $turnos,
                    'rodape' => $modelo['rodape'],
                ],
                'ativo' => 's',
            ]);

            $ret['criados']++;
        }

        return $ret;
    }

    /** Turnos ordenados do display */
    public function turnos(): array
    {
        $cfg = is_array($this->config) ? $this->config : [];
        $turnos = $cfg['turnos'] ?? [];
        if (!is_array($turnos)) {
            return [];
        }
        usort($turnos, function ($a, $b) {
            return ($a['ordem'] ?? 0) <=> ($b['ordem'] ?? 0);
        });
        return array_values($turnos);
    }

    /** Rótulos dos turnos na ordem */
    public function labelsTurnos(): array
    {
        return array_map(function ($t) {
            return $t['label'] ?? '';
        }, $this->turnos());
    }

    public function rodape(): ?string
    {
        $cfg = is_array($this->config) ? $this->config : [];
        return $cfg['rodape'] ?? null;
    }
}
