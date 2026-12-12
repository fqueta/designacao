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
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;

/**
 * Área de Displays: locais com turnos, calendário mensal de designações
 * (pares), disponibilidade dos publicadores e preenchimento automático.
 */
class DisplaysController extends Controller
{
    public $routa = 'displays';
    public $tab = 'displays';
    public $label = 'Display';

    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * O menu "Displays" tem o pai (CRUD/calendário) e o submenu
     * "Participantes". O formulário de permissões salva as ações do
     * submenu em displays/participantes; por isso aceitamos as duas
     * chaves para não bloquear quem já recebeu uma delas.
     */
    private function authorizeDisplays($ability, $page = null)
    {
        $page = $page ?: $this->routa;
        $pages = [$page];

        if ($page === 'displays/participantes') {
            $pages[] = 'displays';
        } elseif ($page === 'displays') {
            $pages[] = 'displays/participantes';
        }

        foreach (array_unique($pages) as $permissionPage) {
            if (Gate::allows($ability, $permissionPage)) {
                return;
            }
        }

        $this->authorize($ability, $page);
    }

    // ============================ CRUD ============================

    public function index()
    {
        $this->authorizeDisplays('ler');
        $displays = Display::orderBy('nome')->get();
        return view('displays.index', [
            'displays' => $displays,
            'routa' => $this->routa,
            'titulo' => 'Displays',
        ]);
    }

    // ==================== participantes dos displays ====================

    /** GET displays/participantes — painel de qualificação */
    public function participantes(Request $request)
    {
        $this->authorizeDisplays('update', 'displays/participantes');

        $busca = trim((string)$request->input('q', ''));

        // A trava do arranjo é o interruptor "Participa" (disp_participa).
        // "Liberar" (ativo) é só acesso ao sistema; aqui só ficam de fora
        // os inativos.
        $base = Publicador::where('excluido', '=', 'n')
            ->where('deletado', '=', 'n')
            ->where('inativo', '=', 'n');

        $total = (clone $base)->count();
        $participam = (clone $base)->where('disp_participa', '=', 's')->count();
        $totalGeral = Publicador::where('excluido', '=', 'n')->where('deletado', '=', 'n')->count();

        $query = (clone $base);
        if ($busca !== '') {
            $query->where('nome', 'like', '%' . $busca . '%');
        }
        $publicadores = $query->orderBy('nome')->get(['id', 'nome', 'fun', 'inativo', 'ativo', 'disp_participa']);

        return view('displays.participantes', [
            'publicadores' => $publicadores,
            'busca' => $busca,
            'total' => $total,
            'participam' => $participam,
            'ocultos' => max(0, $totalGeral - $total),
            'titulo' => 'Participantes dos Displays',
        ]);
    }

    /** POST displays/participante — alterna um publicador (AJAX) */
    public function toggleParticipante(Request $request)
    {
        $this->authorizeDisplays('update', 'displays/participantes');
        $request->validate([
            'id' => ['required', 'integer'],
            'participar' => ['required', 'in:s,n'],
        ]);

        $pub = Publicador::where('excluido', '=', 'n')
            ->where('deletado', '=', 'n')
            ->where('inativo', '=', 'n')
            ->find($request->input('id'));
        if (!$pub) {
            return response()->json([
                'exec' => false,
                'mens' => 'Publicador inativo ou não encontrado — não entra no arranjo dos displays',
            ]);
        }

        $pub->disp_participa = $request->input('participar');
        $pub->save();

        return response()->json([
            'exec' => true,
            'participar' => $pub->disp_participa,
            'mens' => $pub->disp_participa === 's'
                ? $pub->nome . ' agora participa dos displays'
                : $pub->nome . ' não participa dos displays',
        ]);
    }

    /** POST displays/participantes-todos — marca/desmarca todos os elegíveis */
    public function participantesTodos(Request $request)
    {
        $this->authorizeDisplays('update', 'displays/participantes');
        $request->validate(['participar' => ['required', 'in:s,n']]);

        $n = Publicador::where('excluido', '=', 'n')
            ->where('deletado', '=', 'n')
            ->where('inativo', '=', 'n')
            ->update(['disp_participa' => $request->input('participar')]);

        return back()->with([
            'exec' => true,
            'mens' => $n . ' publicador(es) ' . ($request->input('participar') === 's'
                ? 'liberado(s) para os displays'
                : 'retirado(s) dos displays'),
        ]);
    }

    public function create()
    {
        $this->authorizeDisplays('create');
        return view('displays.form', [
            'display' => null,
            'routa' => $this->routa,
            'titulo' => 'Novo Display',
        ]);
    }

    /** /displays/{id} → abre o calendário do mês atual */
    public function show($id)
    {
        return redirect()->route('displays.calendario', ['id' => $id]);
    }

    public function store(Request $request)
    {
        $this->authorizeDisplays('create');
        $dados = $this->validar($request);
        $display = Display::create($dados);
        return $this->resposta($request, $display, 'Display cadastrado com sucesso!');
    }

    /**
     * Início rápido (1ª semeadura): cria os displays do modelo padrão.
     * POST /displays/modelo — idempotente (não duplica nome+local).
     */
    public function aplicarModelo()
    {
        $this->authorizeDisplays('create');
        $ret = Display::aplicarModeloPadrao();

        if ($ret['criados']) {
            $mens = 'Modelo aplicado: ' . $ret['criados'] . ' display(s) criado(s)';
            if ($ret['existentes']) {
                $mens .= ' (' . $ret['existentes'] . ' já existia(m))';
            }
            $mens .= '.';
        } else {
            $mens = 'Modelo padrão já estava aplicado (' . $ret['existentes'] . ' display(s) existente(s)).';
        }

        return redirect()->route('displays.index')->with(['exec' => true, 'mens' => $mens]);
    }

    public function edit($id)
    {
        $this->authorizeDisplays('update');
        $display = Display::find($id);
        if (!$display) {
            return redirect()->route($this->routa . '.index')
                ->with(['exec' => false, 'mens' => 'Display não encontrado']);
        }
        return view('displays.form', [
            'display' => $display,
            'routa' => $this->routa,
            'titulo' => 'Editar Display: ' . $display->nome,
        ]);
    }

    public function update(Request $request, $id)
    {
        $this->authorizeDisplays('update');
        $display = Display::find($id);
        if (!$display) {
            return $this->resposta($request, null, 'Display não encontrado', false);
        }
        $dados = $this->validar($request, $id);
        $display->update($dados);
        return $this->resposta($request, $display, 'Display atualizado com sucesso!');
    }

    public function destroy($id)
    {
        $this->authorizeDisplays('delete');
        $display = Display::find($id);
        if (!$display) {
            return $this->resposta(request(), null, 'Display não encontrado', false);
        }
        $display->delete();
        return $this->resposta(request(), $display, 'Display excluído com sucesso!');
    }

    /** Valida e monta os dados (turnos viram JSON em config) */
    protected function validar(Request $request, $id = null)
    {
        $request->validate([
            'nome' => ['required', 'string', 'max:100'],
            'local' => ['nullable', 'string', 'max:150'],
            'turnos' => ['required', 'array', 'min:1', 'max:8'],
            'turnos.*' => ['required', 'string', 'max:100'],
        ]);

        $turnos = [];
        $ordem = 1;
        foreach (array_values($request->input('turnos', [])) as $label) {
            $label = trim($label);
            if ($label === '') {
                continue;
            }
            $turnos[] = ['label' => $label, 'ordem' => $ordem];
            $ordem++;
        }

        return [
            'nome' => trim($request->input('nome')),
            'local' => trim((string)$request->input('local')) ?: null,
            // array puro: o cast 'array' do model cuida do json_encode
            'config' => [
                'turnos' => $turnos,
                'rodape' => trim((string)$request->input('rodape')) ?: null,
            ],
            'ativo' => $request->input('ativo', 's') === 'n' ? 'n' : 's',
        ];
    }

    /** Responde JSON (ajax=s) ou redirect */
    protected function resposta(Request $request, $model, $mens, $exec = true)
    {
        $ret = ['exec' => $exec, 'mens' => $mens];
        if ($request->input('ajax') === 's') {
            return response()->json($ret);
        }
        return redirect()->route($this->routa . '.index', $ret);
    }

    // ========================= CALENDÁRIO =========================

    /**
     * Calendário mensal do display (formato das planilhas).
     * GET /displays/{id}/calendario?mes=YYYY-MM
     */
    public function calendario($id, Request $request)
    {
        $this->authorizeDisplays('ler');
        $display = Display::find($id);
        if (!$display) {
            return redirect()->route($this->routa . '.index')
                ->with(['exec' => false, 'mens' => 'Display não encontrado']);
        }

        $mes = $request->input('mes', date('Y-m'));
        if (!preg_match('/^\d{4}-\d{2}$/', $mes)) {
            $mes = date('Y-m');
        }
        [$ano, $m] = explode('-', $mes);
        $m = (int)$m;
        $ano = (int)$ano;

        $diasNoMes = cal_days_in_month(CAL_GREGORIAN, $m, $ano);
        $inicio = sprintf('%04d-%02d-01', $ano, $m);
        $fim = sprintf('%04d-%02d-%02d', $ano, $m, $diasNoMes);

        // Designações do mês: chave "Y-m-d|turno"
        $cells = [];
        $idsPessoas = [];
        $desigs = DisplayDesignacao::where('id_display', $display->id)
            ->whereBetween('data', [$inicio, $fim])
            ->get();
        foreach ($desigs as $d) {
            $cells[$d->data->format('Y-m-d') . '|' . $d->turno] = $d;
            foreach ($d->pessoasIds() as $pid) {
                $idsPessoas[] = $pid;
            }
        }

        // Dias SEM ATIVIDADES: "Y-m-d" => tipo
        $semAtiv = [];
        $dias = DisplayDia::where('id_display', $display->id)
            ->whereBetween('data', [$inicio, $fim])
            ->get();
        foreach ($dias as $dia) {
            $semAtiv[$dia->data->format('Y-m-d')] = $dia->tipo;
        }

        // Células SEM ATIVIDADES: "Y-m-d|turno" => true
        $bloqueios = [];
        foreach (DisplayBloqueio::where('id_display', $display->id)
            ->whereBetween('data', [$inicio, $fim])->get() as $b) {
            $bloqueios[$b->data->format('Y-m-d') . '|' . $b->turno] = true;
        }

        // Nomes das pessoas designadas
        $nomesPessoas = Publicador::whereIn('id', array_unique($idsPessoas))
            ->pluck('nome', 'id');

        // Disponibilidades do mês: "Y-m-d|turno" => [ids]
        $dispMap = [];
        $disps = DisplayDisponibilidade::where('id_display', $display->id)
            ->whereBetween('data', [$inicio, $fim])
            ->get();
        foreach ($disps as $dp) {
            $chave = $dp->data->format('Y-m-d') . '|' . $dp->turno;
            $dispMap[$chave][] = (int)$dp->id_publicador;
        }

        // Lista de publicadores ativos (para os selects do modal)
        $lista = $this->listaPublicadores();
        $nomesTodos = $lista->pluck('nome', 'id');

        // Remove dos "Disponíveis" quem foi desqualificado para os displays
        $participantes = $lista->pluck('id')->flip()->all();
        foreach ($dispMap as $chaveDisp => $idsDisp) {
            $dispMap[$chaveDisp] = array_values(array_filter($idsDisp, function ($pid) use ($participantes) {
                return isset($participantes[$pid]);
            }));
        }

        // Monta os dias do calendário
        $semanaDias = ['Domingo', 'Segunda-feira', 'Terça-feira', 'Quarta-feira', 'Quinta-feira', 'Sexta-feira', 'Sábado'];
        $calendario = [];
        for ($dia = 1; $dia <= $diasNoMes; $dia++) {
            $dataStr = sprintf('%04d-%02d-%02d', $ano, $m, $dia);
            $ts = strtotime($dataStr);
            $calendario[] = [
                'dia' => $dia,
                'data' => $dataStr,
                'semana' => $semanaDias[(int)date('w', $ts)],
                'eDomingo' => ((int)date('w', $ts) === 0),
                'semAtividades' => isset($semAtiv[$dataStr]),
            ];
        }

        // Mês anterior/próximo para navegação
        $mesAnt = date('Y-m', strtotime($inicio . ' -1 month'));
        $mesProx = date('Y-m', strtotime($inicio . ' +1 month'));

        $programas = Display::where('ativo', 's')->orderBy('nome')->get();

        return view('displays.calendario', [
            'display' => $display,
            'programas' => $programas,
            'turnos' => $display->turnos(),
            'calendario' => $calendario,
            'cells' => $cells,
            'semAtiv' => $semAtiv,
            'bloqueios' => $bloqueios,
            'nomesPessoas' => $nomesPessoas,
            'nomesTodos' => $nomesTodos,
            'dispMap' => $dispMap,
            'lista' => $lista,
            'mes' => $mes,
            'mesAnt' => $mesAnt,
            'mesProx' => $mesProx,
            'nomeMes' => $this->nomeMes($m) . ' de ' . $ano,
            'routa' => $this->routa,
            'titulo' => 'Display – ' . $display->nome,
        ]);
    }

    // ======================= AJAX (células) =======================

    /**
     * Salva/limpa a atribuição de uma célula (data x turno).
     * POST: id_display, data, turno, pessoas[] (0 a 3 ids)
     */
    public function salvarCelula(Request $request)
    {
        $this->authorizeDisplays('update');
        $request->validate([
            'id_display' => ['required', 'integer'],
            'data' => ['required', 'date'],
            'turno' => ['required', 'string', 'max:100'],
        ]);

        $display = Display::find($request->input('id_display'));
        if (!$display) {
            return response()->json(['exec' => false, 'mens' => 'Display não encontrado']);
        }
        if (!in_array($request->input('turno'), $display->labelsTurnos(), true)) {
            // Evita linha órfã com label antigo (ex.: aba aberta antes de renomear o turno)
            return response()->json(['exec' => false, 'mens' => 'Turno inválido']);
        }

        $brutos = array_values(array_filter(array_map('intval', (array)$request->input('pessoas', []))));
        $ids = array_slice(array_unique($brutos), 0, 3);
        // Só publicadores existentes, não inativos e qualificados para os
        // displays, preservando a ordem escolhida (evita célula "#id")
        $existentes = Publicador::whereIn('id', $ids)
            ->where('inativo', '=', 'n')
            ->where('disp_participa', '=', 's')
            ->pluck('id')->all();
        $ids = array_values(array_intersect($ids, $existentes));
        if (count($brutos) && !count($ids)) {
            return response()->json(['exec' => false, 'mens' => 'Publicador não encontrado, inativo ou fora da lista de participantes dos displays']);
        }

        $dados = [
            'id_display' => (int)$request->input('id_display'),
            'data' => $request->input('data'),
            'turno' => $request->input('turno'),
            'autor' => Auth::id(),
        ];
        for ($i = 1; $i <= 3; $i++) {
            $dados['pessoa' . $i] = isset($ids[$i - 1]) ? $ids[$i - 1] : null;
        }

        if (count($ids) === 0) {
            // Sem pessoas → remove a célula
            DisplayDesignacao::where('id_display', $dados['id_display'])
                ->where('data', $dados['data'])
                ->where('turno', $dados['turno'])
                ->delete();
            return response()->json(['exec' => true, 'mens' => 'Célula limpa', 'vazio' => true]);
        }

        DisplayDesignacao::updateOrCreate(
            [
                'id_display' => $dados['id_display'],
                'data' => $dados['data'],
                'turno' => $dados['turno'],
            ],
            $dados
        );

        $nomes = Publicador::whereIn('id', $ids)->pluck('nome', 'id');
        $rotulo = implode(' / ', array_map(function ($i) use ($nomes) {
            return $nomes[$i] ?? ('#' . $i);
        }, $ids));

        return response()->json(['exec' => true, 'mens' => 'Atribuído: ' . $rotulo, 'rotulo' => $rotulo]);
    }

    /**
     * Alterna o dia como "SEM ATIVIDADES" (linha vermelha).
     * POST: id_display, data
     */
    public function toggleDia(Request $request)
    {
        $this->authorizeDisplays('update');
        $request->validate([
            'id_display' => ['required', 'integer'],
            'data' => ['required', 'date'],
        ]);

        if (!Display::find($request->input('id_display'))) {
            return response()->json(['exec' => false, 'mens' => 'Display não encontrado']);
        }

        $existe = DisplayDia::where('id_display', $request->input('id_display'))
            ->where('data', $request->input('data'))
            ->first();

        if ($existe) {
            $existe->delete();
            return response()->json(['exec' => true, 'ativado' => false, 'mens' => 'Dia liberado']);
        }

        DisplayDia::create([
            'id_display' => $request->input('id_display'),
            'data' => $request->input('data'),
            'tipo' => 'sem_atividades',
        ]);
        return response()->json(['exec' => true, 'ativado' => true, 'mens' => 'Dia marcado como SEM ATIVIDADES']);
    }

    /**
     * Alterna uma célula (dia × turno) como "SEM ATIVIDADES".
     * POST: id_display, data, turno
     */
    public function toggleBloqueioCelula(Request $request)
    {
        $this->authorizeDisplays('update');
        $request->validate([
            'id_display' => ['required', 'integer'],
            'data' => ['required', 'date'],
            'turno' => ['required', 'string', 'max:100'],
        ]);

        $display = Display::find($request->input('id_display'));
        if (!$display) {
            return response()->json(['exec' => false, 'mens' => 'Display não encontrado']);
        }
        if (!in_array($request->input('turno'), $display->labelsTurnos(), true)) {
            return response()->json(['exec' => false, 'mens' => 'Turno inválido']);
        }

        $chave = [
            'id_display' => $display->id,
            'data' => $request->input('data'),
            'turno' => $request->input('turno'),
        ];

        $existe = DisplayBloqueio::where($chave)->first();
        if ($existe) {
            $existe->delete();
            return response()->json(['exec' => true, 'ativado' => false, 'mens' => 'Turno liberado']);
        }

        DisplayBloqueio::create($chave + ['tipo' => 'sem_atividades']);
        // Se havia alguém atribuído, a célula fechada deixa de ter designação
        DisplayDesignacao::where($chave)->delete();

        return response()->json(['exec' => true, 'ativado' => true, 'mens' => 'Turno marcado como SEM ATIVIDADES']);
    }

    /**
     * Preenche automaticamente as células vazias do mês com base na
     * disponibilidade (2 pessoas por turno, priorizando quem tem menos turnos).
     * POST: id_display, mes (YYYY-MM)
     */
    public function preencherAuto(Request $request)
    {
        $this->authorizeDisplays('update');
        $request->validate([
            'id_display' => ['required', 'integer'],
            'mes' => ['required', 'regex:/^\d{4}-\d{2}$/'],
        ]);

        $display = Display::find($request->input('id_display'));
        if (!$display) {
            return response()->json(['exec' => false, 'mens' => 'Display não encontrado']);
        }

        [$ano, $m] = explode('-', $request->input('mes'));
        $m = (int)$m;
        $ano = (int)$ano;
        $diasNoMes = cal_days_in_month(CAL_GREGORIAN, $m, $ano);
        $inicio = sprintf('%04d-%02d-01', $ano, $m);
        $fim = sprintf('%04d-%02d-%02d', $ano, $m, $diasNoMes);

        $turnos = $display->labelsTurnos();
        if (!count($turnos)) {
            return response()->json(['exec' => false, 'mens' => 'Este display não tem turnos configurados']);
        }

        // Dias SEM ATIVIDADES do mês
        $diasBloq = DisplayDia::where('id_display', $display->id)
            ->whereBetween('data', [$inicio, $fim])
            ->pluck('data')->map(function ($d) {
                return $d->format('Y-m-d');
            })->flip()->all();

        // Células SEM ATIVIDADES do mês: "Y-m-d|turno" => true
        $bloqCel = [];
        foreach (DisplayBloqueio::where('id_display', $display->id)
            ->whereBetween('data', [$inicio, $fim])->get() as $b) {
            $bloqCel[$b->data->format('Y-m-d') . '|' . $b->turno] = true;
        }

        // Células já preenchidas
        $preenchidas = DisplayDesignacao::where('id_display', $display->id)
            ->whereBetween('data', [$inicio, $fim])
            ->get()->keyBy(function ($d) {
                return $d->data->format('Y-m-d') . '|' . $d->turno;
            });

        // Disponibilidades do mês: "Y-m-d|turno" => [ids]
        $dispMap = [];
        foreach (DisplayDisponibilidade::where('id_display', $display->id)
            ->whereBetween('data', [$inicio, $fim])->get() as $dp) {
            $dispMap[$dp->data->format('Y-m-d') . '|' . $dp->turno][] = (int)$dp->id_publicador;
        }

        // Carga de cada pessoa no mês (designações já existentes)
        $carga = [];
        foreach ($preenchidas as $cel) {
            foreach ($cel->pessoasIds() as $pid) {
                $carga[$pid] = ($carga[$pid] ?? 0) + 1;
            }
        }

        $listaAtivos = $this->listaPublicadores()->pluck('id')->flip()->all();

        $criadas = 0;
        for ($dia = 1; $dia <= $diasNoMes; $dia++) {
            $dataStr = sprintf('%04d-%02d-%02d', $ano, $m, $dia);
            if (isset($diasBloq[$dataStr])) {
                continue;
            }
            foreach ($turnos as $turno) {
                $chave = $dataStr . '|' . $turno;
                if (isset($bloqCel[$chave])) {
                    continue; // célula marcada SEM ATIVIDADES
                }
                if (isset($preenchidas[$chave])) {
                    continue; // já tem atribuição
                }
                $candidatos = $dispMap[$chave] ?? [];
                // só ativos e sem atribuição nesse dia em outro turno? (permitido repetir no dia)
                $candidatos = array_values(array_filter($candidatos, function ($pid) use ($listaAtivos) {
                    return isset($listaAtivos[$pid]);
                }));
                if (!count($candidatos)) {
                    continue;
                }
                // menor carga primeiro (empate: menor id)
                usort($candidatos, function ($a, $b) use ($carga) {
                    $ca = $carga[$a] ?? 0;
                    $cb = $carga[$b] ?? 0;
                    if ($ca !== $cb) {
                        return $ca <=> $cb;
                    }
                    return $a <=> $b;
                });
                $escolhidos = array_slice($candidatos, 0, 2);
                if (!count($escolhidos)) {
                    continue;
                }

                $dados = [
                    'id_display' => $display->id,
                    'data' => $dataStr,
                    'turno' => $turno,
                    'autor' => Auth::id(),
                ];
                for ($i = 1; $i <= 3; $i++) {
                    $dados['pessoa' . $i] = isset($escolhidos[$i - 1]) ? $escolhidos[$i - 1] : null;
                }
                DisplayDesignacao::updateOrCreate(
                    ['id_display' => $display->id, 'data' => $dataStr, 'turno' => $turno],
                    $dados
                );
                foreach ($escolhidos as $pid) {
                    $carga[$pid] = ($carga[$pid] ?? 0) + 1;
                }
                $criadas++;
            }
        }

        // ---------- Fase 2: disponibilidades recorrentes ----------
        // Ex.: "Fernando + Patrícia, 2 sábados/mês, 11 às 13h" → reserva
        // as datas do mês e atribui o par junto (sempre juntos na célula).
        $recCriadas = 0;
        $regrasRec = DisplayRecorrencia::ativas()
            ->where('id_display', $display->id)->get();

        if ($regrasRec->count()) {
            // Recarrega as células (a fase 1 pode ter criado algumas)
            $celulas = DisplayDesignacao::where('id_display', $display->id)
                ->whereBetween('data', [$inicio, $fim])->get()->keyBy(function ($d) {
                    return $d->data->format('Y-m-d') . '|' . $d->turno;
                });

            // Agrupa regras equivalentes (mesmo dia/turno/membros) para não
            // preencher em dobro quando dono e parceiro cadastram a mesma regra.
            $grupos = [];
            foreach ($regrasRec as $r) {
                if (!in_array($r->turno, $turnos, true)) {
                    continue;
                }
                $membros = array_values(array_filter($r->membrosIds(), function ($pid) use ($listaAtivos) {
                    return isset($listaAtivos[$pid]);
                }));
                if (!count($membros)) {
                    continue;
                }
                $ordenados = $membros;
                sort($ordenados);
                $chave = $r->dia_semana . '|' . $r->turno . '|' . implode(',', $ordenados);
                if (!isset($grupos[$chave])) {
                    $grupos[$chave] = [
                        'dia_semana' => (int)$r->dia_semana,
                        'turno' => $r->turno,
                        'membros' => $membros, // dono primeiro
                        'por_mes' => 0,
                    ];
                }
                $grupos[$chave]['por_mes'] = max($grupos[$chave]['por_mes'], (int)$r->por_mes);
            }

            foreach ($grupos as $g) {
                // datas candidatas do dia da semana no mês (fora dos bloqueados)
                $candidatas = [];
                for ($dia = 1; $dia <= $diasNoMes; $dia++) {
                    $dataStr = sprintf('%04d-%02d-%02d', $ano, $m, $dia);
                    if (isset($diasBloq[$dataStr])) {
                        continue;
                    }
                    if (isset($bloqCel[$dataStr . '|' . $g['turno']])) {
                        continue;
                    }
                    if ((int)date('w', strtotime($dataStr)) !== $g['dia_semana']) {
                        continue;
                    }
                    $candidatas[] = $dataStr;
                }
                if (!count($candidatas)) {
                    continue;
                }

                // Quota já cumprida no mês? (célula com algum membro)
                $jaFeitas = 0;
                $datasOcupadas = [];
                foreach ($celulas as $cel) {
                    if ($cel->turno !== $g['turno']) {
                        continue;
                    }
                    $dataCel = $cel->data->format('Y-m-d');
                    if ((int)date('w', strtotime($dataCel)) !== $g['dia_semana']) {
                        continue;
                    }
                    if (count(array_intersect($g['membros'], $cel->pessoasIds()))) {
                        $jaFeitas++;
                        $datasOcupadas[$dataCel] = true;
                    }
                }
                $falta = $g['por_mes'] - $jaFeitas;
                if ($falta <= 0) {
                    continue;
                }

                $livres = array_values(array_diff($candidatas, array_keys($datasOcupadas)));
                if (!count($livres)) {
                    continue;
                }
                $n = count($livres);
                $qtd = min($falta, $n);

                // Ordem: espalhada pelo mês (ex.: 1º e último sábado); o
                // restante fica como reserva caso alguma data não caiba.
                $ordem = [];
                for ($i = 0; $i < $qtd; $i++) {
                    $idx = $qtd === 1 ? intdiv($n, 2) : (int)round($i * ($n - 1) / ($qtd - 1));
                    $ordem[$idx] = true;
                }
                $ordemFinal = array_keys($ordem);
                for ($i = 0; $i < $n; $i++) {
                    if (!in_array($i, $ordemFinal, true)) {
                        $ordemFinal[] = $i;
                    }
                }

                $feitas = 0;
                foreach ($ordemFinal as $idx) {
                    if ($feitas >= $falta) {
                        break;
                    }
                    $dataStr = $livres[$idx];
                    $chaveCel = $dataStr . '|' . $g['turno'];
                    $desig = $celulas[$chaveCel] ?? null;
                    $atuais = $desig ? $desig->pessoasIds() : [];
                    $pessoas = array_values(array_unique(array_merge($atuais, $g['membros'])));
                    if (count($pessoas) > 3) {
                        continue; // não cabe o par junto nesta célula
                    }

                    $dados = [
                        'id_display' => $display->id,
                        'data' => $dataStr,
                        'turno' => $g['turno'],
                        'autor' => Auth::id(),
                    ];
                    for ($i = 1; $i <= 3; $i++) {
                        $dados['pessoa' . $i] = isset($pessoas[$i - 1]) ? $pessoas[$i - 1] : null;
                    }
                    $celulas[$chaveCel] = DisplayDesignacao::updateOrCreate(
                        ['id_display' => $display->id, 'data' => $dataStr, 'turno' => $g['turno']],
                        $dados
                    );
                    $recCriadas++;
                    $feitas++;
                }
            }
        }

        $partes = [];
        if ($criadas > 0) {
            $partes[] = $criadas . ' célula(s) por disponibilidade';
        }
        if ($recCriadas > 0) {
            $partes[] = $recCriadas . ' por recorrência';
        }

        $mens = 'Nenhuma célula vazia com disponibilidade registrada';
        if (count($partes)) {
            $mens = implode(' + ', $partes) . ' preenchida(s) automaticamente';
        } elseif ($regrasRec->count() > 0) {
            $mens = 'Nenhuma célula nova (recorrências do mês já cumpridas)';
        }

        return response()->json([
            'exec' => true,
            'criadas' => $criadas + $recCriadas,
            'mens' => $mens,
        ]);
    }

    // ========================== helpers ==========================

    /** Publicadores não inativos e marcados como participantes dos displays */
    protected function listaPublicadores()
    {
        return Publicador::where('excluido', '=', 'n')
            ->where('deletado', '=', 'n')
            ->where('inativo', '=', 'n')
            ->where('disp_participa', '=', 's')
            ->orderBy('nome')
            ->get(['id', 'nome', 'genero']);
    }

    protected function nomeMes(int $m): string
    {
        $meses = [
            1 => 'JANEIRO', 2 => 'FEVEREIRO', 3 => 'MARÇO', 4 => 'ABRIL',
            5 => 'MAIO', 6 => 'JUNHO', 7 => 'JULHO', 8 => 'AGOSTO',
            9 => 'SETEMBRO', 10 => 'OUTUBRO', 11 => 'NOVEMBRO', 12 => 'DEZEMBRO',
        ];
        return $meses[$m] ?? '';
    }
}
