<?php

namespace App\Http\Controllers;

use App\Models\Display;
use App\Models\DisplayDisponibilidade;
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

        return view('disp.index', [
            'pub' => $pub,
            'displays' => $displays,
            'display' => $display,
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
