<?php

namespace App\Http\Controllers;

use App\Models\Display;
use App\Models\DisplayBloqueio;
use App\Models\DisplayDesignacao;
use App\Models\DisplayDia;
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

        // Publicadores não inativos que participam do arranjo (com link pessoal)
        $publicadores = Publicador::where('excluido', '=', 'n')
            ->where('deletado', '=', 'n')
            ->where('inativo', '=', 'n')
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
        $designacoesCalendario = [];
        $totalDesignados = 0;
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

            // Escalas já definidas no calendário (seção separada da disponibilidade)
            $ordemTurnos = array_flip($display->labelsTurnos());
            $designacoesMes = DisplayDesignacao::where('id_display', $display->id)
                ->whereBetween('data', [$inicio, $fim])
                ->get()
                ->sortBy(function ($d) use ($ordemTurnos) {
                    $ordem = $ordemTurnos[$d->turno] ?? 999;
                    return $d->data->format('Y-m-d') . '|' . str_pad((string)$ordem, 3, '0', STR_PAD_LEFT);
                })
                ->values();

            $idsDesignados = [];
            foreach ($designacoesMes as $desig) {
                foreach ($desig->pessoasIds() as $pid) {
                    $idsDesignados[$pid] = true;
                }
            }
            $nomesDesignados = Publicador::whereIn('id', array_keys($idsDesignados))
                ->pluck('nome', 'id');
            $totalDesignados = count($idsDesignados);

            $diasSemana = DisplayRecorrencia::diasSemana();
            foreach ($designacoesMes as $desig) {
                $nomesPessoas = [];
                foreach ($desig->pessoasIds() as $pid) {
                    $nomesPessoas[] = $nomesDesignados[$pid] ?? ('#' . $pid);
                }
                $data = $desig->data->format('Y-m-d');
                $designacoesCalendario[] = [
                    'data' => $data,
                    'semana' => $diasSemana[(int)date('w', strtotime($data))] ?? '',
                    'turno' => $desig->turno,
                    'nomes' => $nomesPessoas,
                    'obs' => $desig->obs,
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
            'designacoesCalendario' => $designacoesCalendario,
            'totalDesignados' => $totalDesignados,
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

    /**
     * POST disponibilidade/gerar — copia as duplas escaladas na última
     * planilha para o mês aberto, no mesmo dia da semana + turno.
     * Ex.: 1ª quinta de dezembro (3 turnos) → 1ª quinta do mês alvo.
     */
    public function gerarDoMesAnterior(Request $request)
    {
        $this->authorize('update', $this->routa);

        $request->validate([
            'id_display' => ['required', 'integer'],
            'mes' => ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            'origem' => ['nullable', 'in:disponibilidade,calendario'],
        ]);

        $display = Display::find($request->input('id_display'));
        if (!$display || $display->ativo !== 's') {
            return $this->voltarGerar($request, 'Display não encontrado', false, null);
        }

        [$ano, $m] = explode('-', $request->input('mes'));
        $inicio = sprintf('%04d-%02d-01', (int)$ano, (int)$m);
        $fim = date('Y-m-t', strtotime($inicio));

        // Última data designada antes do mês alvo
        $ultimaData = DisplayDesignacao::where('id_display', $display->id)
            ->where('data', '<', $inicio)
            ->max('data');
        if (!$ultimaData) {
            return $this->voltarGerar($request,
                'Não há designações anteriores a ' . $request->input('mes') . ' para gerar a disponibilidade.', false);
        }
        $origemMes = substr((string)$ultimaData, 0, 7);
        $iniOrigem = $origemMes . '-01';
        $fimOrigem = date('Y-m-t', strtotime($iniOrigem));

        $designacoes = DisplayDesignacao::where('id_display', $display->id)
            ->whereBetween('data', [$iniOrigem, $fimOrigem])
            ->get();

        // Só gera para quem é elegível ao arranjo (trava = disp_participa)
        $elegiveis = Publicador::where('excluido', '=', 'n')
            ->where('deletado', '=', 'n')
            ->where('inativo', '=', 'n')
            ->where('disp_participa', '=', 's')
            ->pluck('id')->flip();

        $turnos = $display->labelsTurnos();

        // SEM ATIVIDADES já marcados no mês alvo (dias inteiros + células)
        $diasSemAlvo = [];
        foreach (DisplayDia::where('id_display', $display->id)
            ->where('tipo', '=', 'sem_atividades')
            ->whereBetween('data', [$inicio, $fim])->pluck('data') as $d) {
            $diasSemAlvo[substr((string)$d, 0, 10)] = true;
        }
        $bloqAlvo = [];
        foreach (DisplayBloqueio::where('id_display', $display->id)
            ->whereBetween('data', [$inicio, $fim])->get() as $b) {
            $bloqAlvo[$b->data->format('Y-m-d') . '|' . $b->turno] = true;
        }

        $totalDias = (int)cal_days_in_month(CAL_GREGORIAN, (int)$m, (int)$ano);
        $primeiroDiaSemana = (int)date('w', strtotime($inicio));

        // Mesma data no mês alvo: mesmo dia da semana + ocorrência
        // (ex.: 1ª quinta → 1ª quinta)
        $mapearData = function (string $dataOrigem) use ($ano, $m, $totalDias, $primeiroDiaSemana) {
            $semana = (int)date('w', strtotime($dataOrigem));
            $ocorrencia = intdiv((int)date('j', strtotime($dataOrigem)) - 1, 7) + 1;
            $deslocamento = ($semana - $primeiroDiaSemana + 7) % 7;
            $dia = 1 + $deslocamento + 7 * ($ocorrencia - 1);
            if ($dia > $totalDias) {
                return null;
            }
            return sprintf('%04d-%02d-%02d', (int)$ano, (int)$m, $dia);
        };

        // Leva o "SEM ATIVIDADES" (células e dias inteiros) da última planilha
        $copiadasCel = 0;
        $copiadosDia = 0;
        foreach (DisplayBloqueio::where('id_display', $display->id)
            ->whereBetween('data', [$iniOrigem, $fimOrigem])->get() as $b) {
            $dataAlvo = $mapearData($b->data->format('Y-m-d'));
            if (!$dataAlvo || !in_array($b->turno, $turnos, true)) {
                continue;
            }
            $copiadasCel += DisplayBloqueio::insertOrIgnore([[
                'id_display' => $display->id,
                'data' => $dataAlvo,
                'turno' => $b->turno,
                'tipo' => 'sem_atividades',
            ]]);
            $bloqAlvo[$dataAlvo . '|' . $b->turno] = true;
        }
        // Dias inteiros: copia só fechamentos recorrentes (mesmo dia da semana
        // 2+ vezes no mês de origem); feriado isolado (ex.: 25/12) não vira
        // uma data aleatória no mês seguinte.
        $diasOrigem = DisplayDia::where('id_display', $display->id)
            ->where('tipo', '=', 'sem_atividades')
            ->whereBetween('data', [$iniOrigem, $fimOrigem])->pluck('data');
        $semPorSemana = [];
        foreach ($diasOrigem as $d) {
            $w = (int)date('w', strtotime(substr((string)$d, 0, 10)));
            $semPorSemana[$w] = ($semPorSemana[$w] ?? 0) + 1;
        }
        foreach ($diasOrigem as $d) {
            $dataOrigem = substr((string)$d, 0, 10);
            $w = (int)date('w', strtotime($dataOrigem));
            if (($semPorSemana[$w] ?? 0) < 2) {
                continue; // feriado isolado
            }
            $dataAlvo = $mapearData($dataOrigem);
            if (!$dataAlvo) {
                continue;
            }
            $copiadosDia += DisplayDia::insertOrIgnore([[
                'id_display' => $display->id,
                'data' => $dataAlvo,
                'tipo' => 'sem_atividades',
            ]]);
            $diasSemAlvo[$dataAlvo] = true;
        }

        $alvos = [];
        $puladasSem = 0;      // data/célula sem atividades no mês alvo
        $puladasEleg = 0;     // pessoa fora do arranjo hoje
        $puladasTurno = 0;    // turno removido da configuração
        $puladasSemana = 0;   // mês alvo não tem a mesma ocorrência do dia

        foreach ($designacoes as $desig) {
            $data = $desig->data->format('Y-m-d');
            $dataAlvo = $mapearData($data);
            if (!$dataAlvo) {
                $puladasSemana++;
                continue;
            }
            if (isset($diasSemAlvo[$dataAlvo]) || isset($bloqAlvo[$dataAlvo . '|' . $desig->turno])) {
                $puladasSem++;
                continue;
            }
            if (!in_array($desig->turno, $turnos, true)) {
                $puladasTurno++;
                continue;
            }

            foreach ($desig->pessoasIds() as $pid) {
                if (!$elegiveis->has($pid)) {
                    $puladasEleg++;
                    continue;
                }
                $alvos[$pid . '|' . $display->id . '|' . $dataAlvo . '|' . $desig->turno] = [
                    'id_publicador' => (int)$pid,
                    'id_display' => $display->id,
                    'data' => $dataAlvo,
                    'turno' => $desig->turno,
                    'created_at' => now(),
                ];
            }
        }

        $novas = 0;
        foreach (array_chunk(array_values($alvos), 200) as $lote) {
            $novas += DisplayDisponibilidade::insertOrIgnore($lote);
        }
        $jaExistiam = count($alvos) - $novas;

        $mens = $novas . ' disponibilidade(s) gerada(s) para ' . $request->input('mes') .
            ' a partir da planilha de ' . $origemMes . '.';
        $detalhes = [];
        if ($jaExistiam > 0) {
            $detalhes[] = $jaExistiam . ' já existia(m)';
        }
        if ($puladasSem > 0) {
            $detalhes[] = $puladasSem . ' célula(s) em dia sem atividades';
        }
        if ($puladasEleg > 0) {
            $detalhes[] = $puladasEleg . ' de publicador(es) fora do arranjo';
        }
        if ($puladasTurno > 0) {
            $detalhes[] = $puladasTurno . ' célula(s) de turno removido';
        }
        if ($puladasSemana > 0) {
            $detalhes[] = $puladasSemana . ' célula(s) sem a mesma semana no mês';
        }
        if ($detalhes) {
            $mens .= ' Ignoradas: ' . implode(', ', $detalhes) . '.';
        }
        if ($novas === 0 && $jaExistiam === 0) {
            $mens = 'Nenhuma disponibilidade pôde ser gerada para ' . $request->input('mes') .
                ' a partir da planilha de ' . $origemMes . '. ' . implode(', ', $detalhes) . '.';
        }

        $estrutura = [];
        if ($copiadasCel > 0) {
            $estrutura[] = $copiadasCel . ' célula(s)';
        }
        if ($copiadosDia > 0) {
            $estrutura[] = $copiadosDia . ' dia(s) inteiro(s)';
        }
        if ($estrutura) {
            $mens .= ' Estrutura SEM ATIVIDADES copiada: ' . implode(' + ', $estrutura) . '.';
        }

        return $this->voltarGerar($request, $mens, true, $display);
    }

    protected function voltarGerar(Request $request, string $mens, bool $exec = true, ?Display $display = null)
    {
        $displayId = $display ? $display->id : (int)$request->input('id_display');
        $mes = $request->input('mes', date('Y-m'));

        if ($request->input('origem') === 'calendario') {
            return redirect()->route('displays.calendario', [
                'id' => $displayId,
                'mes' => $mes,
            ])->with(['exec' => $exec, 'mens' => $mens]);
        }

        return redirect()->route('disponibilidade.index', [
            'display' => $displayId,
            'mes' => $mes,
        ])->with(['exec' => $exec, 'mens' => $mens]);
    }
}
