<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Minha disponibilidade – {{ $pub->nome }}</title>
    <style>
        * { box-sizing: border-box; -webkit-tap-highlight-color: transparent; }
        body {
            margin: 0;
            font-family: -apple-system, "Segoe UI", Roboto, Arial, sans-serif;
            background: #eef2f7;
            color: #1a1a1a;
        }
        .topo {
            background: #1b4a80;
            color: #fff;
            padding: 14px 14px 10px;
            position: sticky;
            top: 0;
            z-index: 10;
            box-shadow: 0 2px 6px rgba(0,0,0,.25);
        }
        .topo h1 { margin: 0; font-size: 1.02rem; font-weight: 700; }
        .topo .sub { font-size: .78rem; opacity: .85; margin-top: 2px; }
        .mes-nav {
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: #2264b0;
            color: #fff;
            padding: 8px 10px;
            font-weight: 700;
            font-size: .95rem;
        }
        .mes-nav a {
            color: #fff;
            text-decoration: none;
            font-size: 1.3rem;
            padding: 0 12px;
            line-height: 1;
        }
        .abas {
            display: flex;
            gap: 6px;
            padding: 10px 10px 0;
            flex-wrap: wrap;
        }
        .aba {
            border: 1px solid #1b4a80;
            background: #fff;
            color: #1b4a80;
            border-radius: 20px;
            padding: 7px 14px;
            font-size: .84rem;
            font-weight: 600;
            text-decoration: none;
        }
        .aba.ativa { background: #1b4a80; color: #fff; }
        .aviso {
            margin: 10px;
            background: #fff8e1;
            border: 1px solid #ffe082;
            color: #6d4c00;
            border-radius: 8px;
            padding: 9px 12px;
            font-size: .84rem;
            line-height: 1.35;
        }
        .wrap { overflow-x: auto; padding: 0 10px 10px; }
        table.grade {
            border-collapse: collapse;
            width: 100%;
            min-width: 480px;
            background: #fff;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 1px 4px rgba(0,0,0,.08);
        }
        table.grade th {
            background: #1b4a80;
            color: #fff;
            font-size: .74rem;
            padding: 8px 4px;
            border: 1px solid #17406f;
            line-height: 1.15;
        }
        table.grade th.dia-col { width: 74px; }
        table.grade td {
            border: 1px solid #ccd6e0;
            text-align: center;
            padding: 0;
            font-size: .84rem;
        }
        td.dia {
            background: #2b6cb0;
            color: #fff;
            font-weight: 700;
            padding: 7px 4px;
            line-height: 1.15;
        }
        td.dia small { display: block; font-size: .62rem; font-weight: 600; letter-spacing: .5px; }
        td.dom .num { text-shadow: 0 0 1px #ffd54f; }

        /* Célula de turno = botão de toque */
        .cel {
            width: 100%;
            border: 0;
            background: #fff;
            color: #9aa5b1;
            padding: 10px 4px;
            font-size: 1.05rem;
            font-weight: 700;
            cursor: pointer;
            display: block;
            min-height: 46px;
        }
        .cel.marcado { background: #2e7d32; color: #fff; }
        .cel:active { transform: scale(.97); }
        .cel.enviando { opacity: .55; pointer-events: none; }

        .rodape {
            margin: 6px 10px 24px;
            text-align: center;
            font-size: .8rem;
            color: #5f6b7a;
        }
        .contador {
            margin: 0 10px;
            background: #e8f5e9;
            border: 1px solid #a5d6a7;
            color: #1b5e20;
            border-radius: 8px;
            padding: 8px 12px;
            font-size: .86rem;
            font-weight: 600;
            text-align: center;
        }
        #toast {
            position: fixed;
            bottom: 22px;
            left: 50%;
            transform: translateX(-50%);
            background: #323232;
            color: #fff;
            padding: 10px 18px;
            border-radius: 22px;
            font-size: .86rem;
            opacity: 0;
            transition: opacity .25s;
            pointer-events: none;
            z-index: 99;
            max-width: 90%;
            text-align: center;
        }
        #toast.mostra { opacity: .96; }
        .erro { color: #c62828; font-weight: 700; }

        /* Flash */
        .ok-aviso { background: #e8f5e9; border-color: #a5d6a7; color: #1b5e20; }
        .erro-aviso { background: #ffebee; border-color: #ef9a9a; color: #b71c1c; }

        /* Disponibilidade recorrente */
        .rec-card {
            margin: 12px 10px 6px;
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 1px 4px rgba(0,0,0,.08);
            padding: 12px;
        }
        .rec-card h2 { font-size: .95rem; margin: 0 0 3px; color: #1b4a80; }
        .rec-sub { font-size: .78rem; color: #5f6b7a; margin: 0 0 10px; line-height: 1.35; }
        .rec-lista { list-style: none; padding: 0; margin: 0 0 10px; }
        .rec-lista li { border-bottom: 1px solid #eef2f7; padding: 7px 0; font-size: .84rem; line-height: 1.4; }
        .rec-x {
            border: 0; background: #ffebee; color: #c62828;
            border-radius: 50%; width: 26px; height: 26px;
            font-weight: 700; font-size: 1rem; cursor: pointer;
            float: right; line-height: 1;
        }
        .rec-vazio { font-size: .82rem; color: #7a8694; margin: 0 0 10px; }
        .rec-form label { display: block; font-size: .78rem; font-weight: 600; color: #33475b; margin: 8px 0 2px; }
        .rec-form select {
            width: 100%; padding: 9px 8px; border: 1px solid #c3ced8;
            border-radius: 6px; font-size: .9rem; background: #fff; color: #1a1a1a;
        }
        .rec-form button {
            width: 100%; margin-top: 12px; padding: 11px; border: 0;
            border-radius: 6px; background: #2e7d32; color: #fff;
            font-weight: 700; font-size: .92rem;
        }
        .rec-form button:active { transform: scale(.98); }
    </style>
</head>
<body>

<div class="topo">
    <h1>{{ $pub->nome }}</h1>
    <div class="sub">Marque os dias e turnos em que está disponível</div>
</div>

<div class="mes-nav">
    <a href="{{ route('disp.index', ['token' => $token, 'mes' => $mesAnt, 'display' => optional($display)->id]) }}">&lsaquo;</a>
    <span>{{ $nomeMes }}</span>
    <a href="{{ route('disp.index', ['token' => $token, 'mes' => $mesProx, 'display' => optional($display)->id]) }}">&rsaquo;</a>
</div>

@if ($displays->count() > 1)
<div class="abas">
    @foreach ($displays as $d)
    <a class="aba {{ $display && $display->id === $d->id ? 'ativa' : '' }}"
       href="{{ route('disp.index', ['token' => $token, 'mes' => $mes, 'display' => $d->id]) }}">
        {{ $d->nome }}
    </a>
    @endforeach
</div>
@endif

@if (session('mens'))
<div class="aviso {{ session('exec', true) ? 'ok-aviso' : 'erro-aviso' }}">{{ session('mens') }}</div>
@endif

@if (!$participa)
<div class="aviso erro-aviso">
    Você está marcado como <strong>não participante</strong> do arranjo dos displays.
    Fale com o coordenador se precisar participar.
</div>
@endif

@if (!$display)
    <div class="aviso">Nenhum display ativo no momento. Tente novamente mais tarde.</div>
@else
    <div class="aviso">
        <strong>{{ $display->nome }}</strong>@if($display->local) — {{ $display->local }}@endif<br>
        Toque nas células para marcar. Toque novamente para desmarcar.
    </div>

    <div class="wrap">
        <table class="grade">
            <thead>
                <tr>
                    <th class="dia-col">DIA</th>
                    @foreach ($display->turnos() as $t)
                    <th>{{ $t['label'] }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($dias as $dia)
                <tr>
                    <td class="dia {{ $dia['eDomingo'] ? 'dom' : '' }}">
                        <span class="num">{{ str_pad($dia['dia'], 2, '0', STR_PAD_LEFT) }}</span>
                        <small>{{ $dia['sigla'] }}</small>
                    </td>
                    @foreach ($display->turnos() as $t)
                        @php
                            $chave = $display->id . '|' . $dia['data'] . '|' . $t['label'];
                            $marcado = isset($marcas[$chave]);
                        @endphp
                        <td>
                            <button type="button"
                                class="cel {{ $marcado ? 'marcado' : '' }}"
                                data-display="{{ $display->id }}"
                                data-data="{{ $dia['data'] }}"
                                data-turno="{{ $t['label'] }}"
                                onclick="alternar(this)">
                                {{ $marcado ? '✓' : '·' }}
                            </button>
                        </td>
                    @endforeach
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="contador" id="contador">
        @php
            $qtdAtual = 0;
            foreach ($marcas as $chaveM => $v) {
                if (strpos($chaveM, $display->id . '|') === 0) $qtdAtual++;
            }
        @endphp
        Você marcou <span id="qtd">{{ $qtdAtual }}</span> período(s) em {{ $nomeMes }}
    </div>

    {{-- Disponibilidade recorrente --}}
    @php
        $turnosMap = [];
        foreach ($displays as $dd) {
            $turnosMap[$dd->id] = $dd->labelsTurnos();
        }
    @endphp
    @if ($participa)
    <div class="rec-card">
        <h2>Disponibilidade recorrente</h2>
        <p class="rec-sub">
            Para padrões fixos, ex.: <strong>2 sábados por mês</strong> no turno das 11 às 13h.
            O parceiro (opcional) é escalado junto na mesma célula.
        </p>

        @if (count($recorrencias))
        <ul class="rec-lista">
            @foreach ($recorrencias as $r)
            <li>
                @if ($r['sou_dono'])
                <form method="POST"
                      action="{{ route('disp.recorrencia.remover', ['token' => $token, 'id' => $r['id']]) }}"
                      onsubmit="return confirm('Remover esta recorrência?')">
                    @csrf
                    <button type="submit" class="rec-x" title="Remover">&times;</button>
                </form>
                @endif
                <strong>{{ $r['display'] }}</strong> — {{ $r['dia'] }}, {{ $r['turno'] }}
                — <strong>{{ $r['por_mes'] }}×/mês</strong>
                @if ($r['parceiro'])
                    · com <strong>{{ $r['parceiro'] }}</strong>
                @endif
                @if (!$r['sou_dono'])
                    <br><em>Você é parceiro(a) na recorrência de {{ $r['dono'] }}.</em>
                @endif
            </li>
            @endforeach
        </ul>
        @else
        <p class="rec-vazio">Nenhuma recorrência cadastrada.</p>
        @endif

        <form method="POST" action="{{ route('disp.recorrencia.salvar', ['token' => $token]) }}" class="rec-form">
            @csrf
            <input type="hidden" name="mes" value="{{ $mes }}">

            <label for="rec-display">Display</label>
            <select name="id_display" id="rec-display">
                @foreach ($displays as $dd)
                <option value="{{ $dd->id }}" {{ $display && $display->id === $dd->id ? 'selected' : '' }}>
                    {{ $dd->nome }}@if ($dd->local) — {{ $dd->local }}@endif
                </option>
                @endforeach
            </select>

            <label for="rec-dia">Dia da semana</label>
            <select name="dia_semana" id="rec-dia">
                @foreach (\App\Models\DisplayRecorrencia::diasSemana() as $num => $nomeDia)
                <option value="{{ $num }}">{{ $nomeDia }}</option>
                @endforeach
            </select>

            <label for="rec-turno">Turno</label>
            <select name="turno" id="rec-turno"></select>

            <label for="rec-qtd">Vezes por mês</label>
            <select name="por_mes" id="rec-qtd">
                @for ($q = 1; $q <= 5; $q++)
                <option value="{{ $q }}">{{ $q }}×</option>
                @endfor
            </select>

            <label for="rec-parceiro">Parceiro (opcional — escalado junto)</label>
            <select name="id_parceiro" id="rec-parceiro">
                <option value="">— sozinho(a) —</option>
                @foreach ($publicadores as $p)
                    @if ((int)$p->id !== (int)$pub->id)
                    <option value="{{ $p->id }}">{{ $p->nome }}</option>
                    @endif
                @endforeach
            </select>

            <button type="submit">Salvar recorrência</button>
        </form>
    </div>
    @endif
@endif

<div class="rodape">
    Seu link é pessoal. Em caso de dúvida, fale com o coordenador.
</div>

<div id="toast"></div>

<script>
var TOKEN = @json($token);
var CSRF = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
var PODE_MARCAR = {{ $participa ? 'true' : 'false' }};

function toast(msg, erro) {
    var t = document.getElementById('toast');
    t.textContent = msg;
    t.className = erro ? 'mostra erro' : 'mostra';
    clearTimeout(t._timer);
    t._timer = setTimeout(function () { t.className = ''; }, 2200);
}

function alternar(btn) {
    if (!PODE_MARCAR) {
        toast('Você não está na lista de participantes dos displays.', true);
        return;
    }
    var marcado = btn.classList.contains('marcado');
    btn.classList.add('enviando');

    fetch('/disp/' + TOKEN + '/toggle', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': CSRF
        },
        body: JSON.stringify({
            id_display: btn.dataset.display,
            data: btn.dataset.data,
            turno: btn.dataset.turno
        })
    })
    .then(function (r) { return r.json(); })
    .then(function (res) {
        btn.classList.remove('enviando');
        if (!res.exec) { toast(res.mens || 'Erro ao salvar', true); return; }

        if (res.marcado) {
            btn.classList.add('marcado');
            btn.textContent = '✓';
        } else {
            btn.classList.remove('marcado');
            btn.textContent = '·';
        }
        atualizaContador();
        toast(res.mens);
    })
    .catch(function () {
        btn.classList.remove('enviando');
        toast('Falha de conexão. Tente novamente.', true);
    });
}

function atualizaContador() {
    var el = document.getElementById('qtd');
    if (!el) return;
    el.textContent = document.querySelectorAll('.cel.marcado').length;
}

/* Turnos do formulário de recorrência mudam conforme o display */
var TURNOS = @json($turnosMap);
function preencheTurnosRec() {
    var d = document.getElementById('rec-display');
    var sel = document.getElementById('rec-turno');
    if (!d || !sel) return;
    var labels = TURNOS[d.value] || [];
    sel.innerHTML = '';
    for (var i = 0; i < labels.length; i++) {
        var o = document.createElement('option');
        o.value = labels[i];
        o.textContent = labels[i];
        sel.appendChild(o);
    }
}
var recDisplay = document.getElementById('rec-display');
if (recDisplay) {
    recDisplay.addEventListener('change', preencheTurnosRec);
    preencheTurnosRec();
}
</script>
</body>
</html>
