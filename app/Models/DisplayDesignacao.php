<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Designação de uma célula (data x turno) de um display.
 * Guarda até 3 pessoas (ids de publicadores).
 */
class DisplayDesignacao extends Model
{
    protected $table = 'display_designacoes';

    protected $fillable = [
        'id_display', 'data', 'turno',
        'pessoa1', 'pessoa2', 'pessoa3',
        'obs', 'autor',
    ];

    protected $casts = [
        'data' => 'date:Y-m-d',
    ];

    /** Ids das pessoas atribuídas (remove vazios) */
    public function pessoasIds(): array
    {
        return array_values(array_filter([
            $this->pessoa1,
            $this->pessoa2,
            $this->pessoa3,
        ]));
    }
}
