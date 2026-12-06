<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Dia marcado num display (ex: "SEM ATIVIDADES" = linha vermelha). */
class DisplayDia extends Model
{
    protected $table = 'display_dias';

    public $timestamps = false;

    protected $fillable = ['id_display', 'data', 'tipo'];

    protected $casts = [
        'data' => 'date:Y-m-d',
    ];
}
