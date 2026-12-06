<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Disponibilidade recorrente de um publicador (ou par) num display:
 * "2 sábados/mês, 11 às 13h". Consumida pelo preencherAuto, que reserva
 * as datas e atribui o par junto.
 */
class DisplayRecorrencia extends Model
{
    protected $table = 'display_recorrencias';

    protected $fillable = [
        'id_display', 'id_publicador', 'id_parceiro',
        'dia_semana', 'turno', 'por_mes', 'ativo',
    ];

    protected $casts = [
        'id_display' => 'integer',
        'id_publicador' => 'integer',
        'id_parceiro' => 'integer',
        'dia_semana' => 'integer',
        'por_mes' => 'integer',
    ];

    /** Nomes longos dos dias (0=Dom ... 6=Sáb) */
    public static function diasSemana(): array
    {
        return [
            0 => 'Domingo',
            1 => 'Segunda-feira',
            2 => 'Terça-feira',
            3 => 'Quarta-feira',
            4 => 'Quinta-feira',
            5 => 'Sexta-feira',
            6 => 'Sábado',
        ];
    }

    /** Siglas (0=Dom ... 6=Sáb) */
    public static function siglas(): array
    {
        return [0 => 'DOM', 1 => 'SEG', 2 => 'TER', 3 => 'QUA', 4 => 'QUI', 5 => 'SEX', 6 => 'SÁB'];
    }

    /** Membros do grupo (dono + parceiro, sem nulos/duplicados) */
    public function membrosIds(): array
    {
        return array_values(array_unique(array_filter([
            (int)$this->id_publicador,
            (int)$this->id_parceiro,
        ])));
    }

    public function scopeAtivas($query)
    {
        return $query->where('ativo', 's');
    }
}
