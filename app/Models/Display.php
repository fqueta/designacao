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
