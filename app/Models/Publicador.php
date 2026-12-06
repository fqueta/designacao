<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notifiable;

class Publicador extends Model
{
    use HasFactory,Notifiable;
    protected $casts = [
        'config' => 'array',
        'tags' => 'array',
    ];
    protected $fillable = [
        'nome',
        'obs',
        'ativo',
        'data_nasci',
        'data_batismo',
        'tel',
        'config',
        'tags',
        'endereco',
        'disp_participa'
    ];
    protected $table = 'publicadores';

    /**
     * Garante que o publicador tenha token de disponibilidade e o retorna.
     * Usado para gerar o link pessoal /disp/{token} (marcação sem login).
     */
    public function garantirDispToken(): string
    {
        if (!empty($this->disp_token)) {
            return $this->disp_token;
        }
        do {
            $token = bin2hex(random_bytes(24));
            $existe = static::where('disp_token', $token)->exists();
        } while ($existe);

        static::where('id', $this->id)->update(['disp_token' => $token]);
        $this->disp_token = $token;
        return $token;
    }
}
