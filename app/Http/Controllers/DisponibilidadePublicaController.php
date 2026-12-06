<?php

namespace App\Http\Controllers;

use App\Models\Display;
use App\Models\DisplayDisponibilidade;
use App\Models\DisplayRecorrencia;
use App\Models\Publicador;
use Illuminate\Http\Request;

/**
 * Marcação de disponibilidade via link pessoal (sem login).
 * O publicador abre /disp/{token} no celular e marca seus dias/turnos.
 */
class DisponibilidadePublicaController extends Controller
{
    /** Busca o publicador pelo token (ou 404) */
    protected function porToken(string $token): Publicador
    {
        if (!preg_match('/^[a-f0-9]{48}$/', $token)) {
            abort(404);
        }
        $pub = Publicador::where('disp_token', $token)->first();
        if (!$pub) {
            abort(404);
        }
        return $pub;
    }

    /** Elegível para o arranjo: participa, ativo (Liberar) e não inativo */
    protected function elegivel(Publicador $pub): bool
    {
        return ($pub->disp_participa ?? 's') === 's'
            && ($pub->ativo ?? 's') === 's'
            && ($pub->inativo ?? 'n') === 'n';
    }

    /**
     * GET /disp/{token}?mes=YYYY-MM
     */
    public function index($token, Request $request)
    {
        $pub = $this->porToken($token);

        $mes = $request->input('mes', date('Y-m'));
        if (!preg_match('/^\d{4}-\d{2}$/', $mes)) {
            $mes = date('Y-m');
        }
        [$ano, $m] = explode('-', $mes);
        $m = (int)$m;
        $ano = (int)$ano;

        $displays = Display::where('ativo', 's')->orderBy('nome')->get();

        // Marcas do publicador no mês: "id_display|Y-m-d|turno" => true
        $inicio = sprintf('%04d-%02d-01', $ano, $m);
        $fim = date('Y-m-t', strtotime($inicio));
        $marcas = [];
        foreach (DisplayDisponibilidade::where('id_publicador', $pub->id)
            ->whereBetween('data', [$inicio, $fim])->get() as $d) {
            $marcas[$d->id_display . '|' . $d->data->format('Y-m-d') . '|' . $d->turno] = true;
        }

        // Qual display abrir por padrão (o primeiro ativo)
        $displayId = (int)$request->input('display', optional($displays->first())->id);
        $display = $displays->firstWhere('id', $displayId) ?: $displays->first();

        // Publicadores ativos e qualificados (para escolher o parceiro da recorrência)
        $publicadores = Publicador::where('excluido', '=', 'n')
            ->where('deletado', '=', 'n')
            ->where('inativo', '=', 'n')
            ->where('ativo', '=', 's')
            ->where('disp_participa', '=', 's')
            ->orderBy('nome')
            ->get(['id', 'nome']);
        $nomes = $publicadores->pluck('nome', 'id');

        // Recorrências do publicador (como dono ou parceiro)
        $recorrencias = [];
        foreach (DisplayRecorrencia::ativas()
            ->where(function ($q) use ($pub) {
                $q->where('id_publicador', $pub->id)->orWhere('id_parceiro', $pub->id);
            })
            ->orderBy('id_display')->orderBy('dia_semana')->orderBy('turno')
            ->get() as $r) {
            $d = $displays->firstWhere('id', $r->id_display);
            if (!$d) {
                continue; // display inativo/excluído
            }
            $recorrencias[] = [
                'id' => $r->id,
                'id_display' => $r->id_display,
                'display' => $d->nome,
                'dia' => DisplayRecorrencia::diasSemana()[$r->dia_semana] ?? '?',
                'turno' => $r->turno,
                'por_mes' => $r->por_mes,
                'sou_dono' => (int)$r->id_publicador === (int)$pub->id,
                'dono' => $nomes[$r->id_publicador] ?? '?',
                'parceiro' => $r->id_parceiro ? ($nomes[$r->id_parceiro] ?? '?') : null,
            ];
        }

        return view('disp.index', [
            'pub' => $pub,
            'displays' => $displays,
            'display' => $display,
            'publicadores' => $publicadores,
            'recorrencias' => $recorrencias,
            'participa' => $this->elegivel($pub),
            'mes' => $mes,
            'ano' => $ano,
            'm' => $m,
            'mesAnt' => date('Y-m', strtotime($inicio . ' -1 month')),
            'mesProx' => date('Y-m', strtotime($inicio . ' +1 month')),
            'nomeMes' => $this->nomeMes($m) . '/' . $ano,
            'marcas' => $marcas,
            'dias' => $this->diasDoMes($ano, $m),
            'token' => $token,
        ]);
    }

    /**
     * POST /disp/{token}/toggle — alterna a marcação de uma célula.
     */
    public function toggle($token, Request $request)
    {
        $pub = $this->porToken($token);

        if (!$this->elegivel($pub)) {
            return response()->json([
                'exec' => false,
                'mens' => 'Você não está na lista de participantes dos displays. Fale com o coordenador.',
            ]);
        }

        $request->validate([
            'id_display' => ['required', 'integer'],
            'data' => ['required', 'date'],
            'turno' => ['required', 'string', 'max:100'],
        ]);

        $display = Display::find($request->input('id_display'));
        if (!$display || $display->ativo !== 's') {
            return response()->json(['exec' => false, 'mens' => 'Display não encontrado']);
        }

        $turno = $request->input('turno');
        if (!in_array($turno, $display->labelsTurnos(), true)) {
            return response()->json(['exec' => false, 'mens' => 'Turno inválido']);
        }

        $query = DisplayDisponibilidade::where('id_publicador', $pub->id)
            ->where('id_display', $display->id)
            ->where('data', $request->input('data'))
            ->where('turno', $turno);

        if ($query->exists()) {
            $query->delete();
            return response()->json(['exec' => true, 'marcado' => false, 'mens' => 'Removido']);
        }

        DisplayDisponibilidade::create([
            'id_publicador' => $pub->id,
            'id_display' => $display->id,
            'data' => $request->input('data'),
            'turno' => $turno,
        ]);
        return response()->json(['exec' => true, 'marcado' => true, 'mens' => 'Marcado!']);
    }

    /**
     * POST /disp/{token}/recorrencia — publicador cria/atualiza uma
     * disponibilidade recorrente ("2 sábados/mês, 11 às 13h").
     */
    public function salvarRecorrencia($token, Request $request)
    {
        $pub = $this->porToken($token);

        if (!$this->elegivel($pub)) {
            return back()->with([
                'exec' => false,
                'mens' => 'Você não está na lista de participantes dos displays. Fale com o coordenador.',
            ]);
        }

        $request->validate([
            'id_display' => ['required', 'integer'],
            'id_parceiro' => ['nullable', 'integer'],
            'dia_semana' => ['required', 'integer', 'between:0,6'],
            'turno' => ['required', 'string', 'max:100'],
            'por_mes' => ['required', 'integer', 'between:1,5'],
        ]);

        $display = Display::find($request->input('id_display'));
        if (!$display || $display->ativo !== 's') {
            return back()->with(['exec' => false, 'mens' => 'Display não encontrado']);
        }
        if (!in_array($request->input('turno'), $display->labelsTurnos(), true)) {
            return back()->with(['exec' => false, 'mens' => 'Turno inválido']);
        }

        $parceiro = $request->input('id_parceiro') ? (int)$request->input('id_parceiro') : null;
        if ($parceiro === (int)$pub->id) {
            $parceiro = null;
        }
        if ($parceiro && !Publicador::whereKey($parceiro)
            ->where('excluido', 'n')->where('deletado', 'n')->exists()) {
            return back()->with(['exec' => false, 'mens' => 'Parceiro não encontrado']);
        }

        DisplayRecorrencia::updateOrCreate(
            [
                'id_display' => $display->id,
                'id_publicador' => $pub->id,
                'id_parceiro' => $parceiro,
                'dia_semana' => (int)$request->input('dia_semana'),
                'turno' => $request->input('turno'),
            ],
            [
                'por_mes' => (int)$request->input('por_mes'),
                'ativo' => 's',
            ]
        );

        return back()->with(['exec' => true, 'mens' => 'Disponibilidade recorrente salva!']);
    }

    /**
     * POST /disp/{token}/recorrencia/{id}/remover — remove uma recorrência
     * (só o dono; o parceiro apenas visualiza).
     */
    public function removerRecorrencia($token, $id)
    {
        $pub = $this->porToken($token);
        $rec = DisplayRecorrencia::find($id);
        if (!$rec) {
            return back()->with(['exec' => false, 'mens' => 'Recorrência não encontrada']);
        }
        if ((int)$rec->id_publicador !== (int)$pub->id) {
            abort(403, 'Somente o dono pode remover a recorrência.');
        }
        $rec->delete();
        return back()->with(['exec' => true, 'mens' => 'Recorrência removida']);
    }

    /** Dias do mês com semana e domingo */
    protected function diasDoMes(int $ano, int $m): array
    {
        $total = cal_days_in_month(CAL_GREGORIAN, $m, $ano);
        $semanaDias = ['DOM', 'SEG', 'TER', 'QUA', 'QUI', 'SEX', 'SÁB'];
        $semanaLonga = ['Domingo', 'Segunda-feira', 'Terça-feira', 'Quarta-feira', 'Quinta-feira', 'Sexta-feira', 'Sábado'];
        $dias = [];
        for ($d = 1; $d <= $total; $d++) {
            $ts = strtotime(sprintf('%04d-%02d-%02d', $ano, $m, $d));
            $w = (int)date('w', $ts);
            $dias[] = [
                'dia' => $d,
                'data' => sprintf('%04d-%02d-%02d', $ano, $m, $d),
                'sigla' => $semanaDias[$w],
                'semana' => $semanaLonga[$w],
                'eDomingo' => ($w === 0),
            ];
        }
        return $dias;
    }

    protected function nomeMes(int $m): string
    {
        $meses = [
            1 => 'JAN', 2 => 'FEV', 3 => 'MAR', 4 => 'ABR',
            5 => 'MAI', 6 => 'JUN', 7 => 'JUL', 8 => 'AGO',
            9 => 'SET', 10 => 'OUT', 11 => 'NOV', 12 => 'DEZ',
        ];
        return $meses[$m] ?? '';
    }
}
