<?php

namespace App\Http\Controllers;

use App\Models\Display;
use App\Models\DisplayDisponibilidade;
use App\Models\DisplayRecorrencia;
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
            ->where('inativo', '=', 'n')
            ->where('ativo', '=', 's')
            ->where('disp_participa', '=', 's')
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
            // (somente participantes ativos dos displays)
            $idsParticipam = $publicadores->pluck('id')->all();
            foreach (DisplayDisponibilidade::where('id_display', $display->id)
                ->whereIn('id_publicador', $idsParticipam)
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
                ->whereIn('id_publicador', $idsParticipam)
                ->whereBetween('data', [$inicio, $fim])
                ->distinct()->count('id_publicador');

            // Disponibilidades recorrentes deste display
            $nomes = $publicadores->pluck('nome', 'id');
            $recorrencias = [];
            foreach (DisplayRecorrencia::where('id_display', $display->id)
                ->orderBy('dia_semana')->orderBy('turno')->get() as $r) {
                $recorrencias[] = [
                    'id' => $r->id,
                    'dono' => $nomes[$r->id_publicador] ?? ('#' . $r->id_publicador),
                    'parceiro' => $r->id_parceiro ? ($nomes[$r->id_parceiro] ?? ('#' . $r->id_parceiro)) : null,
                    'dia' => $r->dia_semana,
                    'turno' => $r->turno,
                    'por_mes' => $r->por_mes,
                ];
            }
        } else {
            $dias = [];
            $mesAnt = $mesProx = $mes;
            $totalMarcaram = 0;
            $recorrencias = [];
        }

        return view('disponibilidade.index', [
            'displays' => $displays,
            'display' => $display,
            'publicadores' => $publicadores,
            'recorrencias' => $recorrencias,
            'diasSemana' => DisplayRecorrencia::diasSemana(),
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

    /**
     * POST disponibilidade/recorrencia — coordenador cadastra a recorrência
     * de um publicador (ou par) num display.
     */
    public function salvarRecorrencia(Request $request)
    {
        $this->authorize('update', $this->routa);

        $request->validate([
            'id_display' => ['required', 'integer'],
            'id_publicador' => ['required', 'integer'],
            'id_parceiro' => ['nullable', 'integer'],
            'dia_semana' => ['required', 'integer', 'between:0,6'],
            'turno' => ['required', 'string', 'max:100'],
            'por_mes' => ['required', 'integer', 'between:1,5'],
        ]);

        $display = Display::find($request->input('id_display'));
        if (!$display || $display->ativo !== 's') {
            return $this->voltarRec($request, 'Display não encontrado', false);
        }
        if (!in_array($request->input('turno'), $display->labelsTurnos(), true)) {
            return $this->voltarRec($request, 'Turno inválido', false);
        }

        $publicador = (int)$request->input('id_publicador');
        if (!Publicador::whereKey($publicador)
            ->where('excluido', 'n')->where('deletado', 'n')->exists()) {
            return $this->voltarRec($request, 'Publicador não encontrado', false);
        }

        $parceiro = $request->input('id_parceiro') ? (int)$request->input('id_parceiro') : null;
        if ($parceiro === $publicador) {
            $parceiro = null;
        }
        if ($parceiro && !Publicador::whereKey($parceiro)
            ->where('excluido', 'n')->where('deletado', 'n')->exists()) {
            return $this->voltarRec($request, 'Parceiro não encontrado', false);
        }

        DisplayRecorrencia::updateOrCreate(
            [
                'id_display' => $display->id,
                'id_publicador' => $publicador,
                'id_parceiro' => $parceiro,
                'dia_semana' => (int)$request->input('dia_semana'),
                'turno' => $request->input('turno'),
            ],
            [
                'por_mes' => (int)$request->input('por_mes'),
                'ativo' => 's',
            ]
        );

        return $this->voltarRec($request, 'Disponibilidade recorrente salva!');
    }

    /**
     * POST disponibilidade/recorrencia/{id}/remover
     */
    public function removerRecorrencia($id)
    {
        $this->authorize('update', $this->routa);
        $rec = DisplayRecorrencia::find($id);
        if (!$rec) {
            return back()->with(['exec' => false, 'mens' => 'Recorrência não encontrada']);
        }
        $rec->delete();
        return back()->with(['exec' => true, 'mens' => 'Recorrência removida']);
    }

    protected function voltarRec(Request $request, string $mens, bool $exec = true)
    {
        return redirect()->route('disponibilidade.index', [
            'display' => (int)$request->input('id_display'),
            'mes' => $request->input('mes', date('Y-m')),
        ])->with(['exec' => $exec, 'mens' => $mens]);
    }
}
