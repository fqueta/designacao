<?php

namespace App\Http\Controllers;

use App\Models\Display;
use App\Models\DisplayDisponibilidade;
use App\Models\Publicador;
use Illuminate\Http\Request;

/**
 * Painel do coordenador: envia os links pessoais de disponibilidade
 * e mostra a cobertura (quem já marcou) por display/mês.
 */
class DisponibilidadeController extends Controller
{
    public $routa = 'disponibilidade';

    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $this->authorize('ler', $this->routa);

        $displays = Display::where('ativo', 's')->orderBy('nome')->get();

        // Publicadores ativos com link pessoal
        $publicadores = Publicador::where('excluido', '=', 'n')
            ->where('deletado', '=', 'n')
            ->where('ativo', '=', 's')
            ->orderBy('nome')
            ->get();

        // Gera o token de quem ainda não tem (novo cadastro)
        foreach ($publicadores as $pub) {
            if (empty($pub->disp_token)) {
                $pub->garantirDispToken();
            }
        }

        $display = null;
        $cobertura = [];
        $mes = $request->input('mes', date('Y-m'));
        if (!preg_match('/^\d{4}-\d{2}$/', $mes)) {
            $mes = date('Y-m');
        }

        if ($displays->count()) {
            $displayId = (int)$request->input('display', $displays->first()->id);
            $display = $displays->firstWhere('id', $displayId) ?: $displays->first();

            [$ano, $m] = explode('-', $mes);
            $inicio = sprintf('%04d-%02d-01', (int)$ano, (int)$m);
            $fim = date('Y-m-t', strtotime($inicio));

            // Matriz de cobertura: data|turno => total de marcadores
            foreach (DisplayDisponibilidade::where('id_display', $display->id)
                ->whereBetween('data', [$inicio, $fim])->get() as $dp) {
                $chave = $dp->data->format('Y-m-d') . '|' . $dp->turno;
                $cobertura[$chave] = ($cobertura[$chave] ?? 0) + 1;
            }

            // Dias do mês para as linhas da matriz
            $total = cal_days_in_month(CAL_GREGORIAN, (int)$m, (int)$ano);
            $semana = ['D', 'S', 'T', 'Q', 'Q', 'S', 'S'];
            $dias = [];
            for ($d = 1; $d <= $total; $d++) {
                $ts = strtotime(sprintf('%04d-%02d-%02d', (int)$ano, (int)$m, $d));
                $dias[] = [
                    'dia' => $d,
                    'data' => sprintf('%04d-%02d-%02d', (int)$ano, (int)$m, $d),
                    'sigla' => $semana[(int)date('w', $ts)],
                ];
            }

            $mesAnt = date('Y-m', strtotime($inicio . ' -1 month'));
            $mesProx = date('Y-m', strtotime($inicio . ' +1 month'));

            // Total de pessoas que marcaram algo no mês deste display
            $totalMarcaram = DisplayDisponibilidade::where('id_display', $display->id)
                ->whereBetween('data', [$inicio, $fim])
                ->distinct()->count('id_publicador');
        } else {
            $dias = [];
            $mesAnt = $mesProx = $mes;
            $totalMarcaram = 0;
        }

        return view('disponibilidade.index', [
            'displays' => $displays,
            'display' => $display,
            'publicadores' => $publicadores,
            'cobertura' => $cobertura,
            'dias' => $dias,
            'mes' => $mes,
            'mesAnt' => $mesAnt,
            'mesProx' => $mesProx,
            'totalMarcaram' => $totalMarcaram,
            'routa' => $this->routa,
            'titulo' => 'Disponibilidade',
        ]);
    }
}
