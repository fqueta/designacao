<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Disponibilidade de um publicador: dia + turno em um display. */
class DisplayDisponibilidade extends Model
{
    protected $table = 'display_disponibilidades';

    public $timestamps = false;

    protected $fillable = ['id_publicador', 'id_display', 'data', 'turno'];

    protected $casts = [
        'data' => 'date:Y-m-d',
    ];
}
