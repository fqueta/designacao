<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Célula (dia × turno) marcada como SEM ATIVIDADES num display. */
class DisplayBloqueio extends Model
{
    protected $table = 'display_bloqueios';

    public $timestamps = false;

    protected $fillable = ['id_display', 'data', 'turno', 'tipo'];

    protected $casts = [
        'data' => 'date:Y-m-d',
    ];
}
