@extends('adminlte::page')
@include('title')

@section('content_header')
<div class="row mb-2">
    <div class="col-sm-6">
        <h1 class="m-0 tit-sep">Disponibilidade</h1>
    </div>
    <div class="col-sm-6 text-right">
        <a href="{{ route('displays.participantes') }}" class="btn btn-outline-primary btn-sm" title="Quem pode participar dos displays">
            <i class="fas fa-user-check"></i> Participantes
        </a>
        <a href="{{ route('displays.index') }}" class="btn btn-default btn-sm">
            <i class="fas fa-arrow-left"></i> Displays
        </a>
    </div>
</div>
@stop

@section('content')
@if (session('mens'))
<div class="alert alert-{{ session('exec', true) ? 'success' : 'danger' }} alert-dismissible fade show" role="alert">
    {{ session('mens') }}
    <button type="button" class="close" data-dismiss="alert" aria-label="Fechar"><span aria-hidden="true">&times;</span></button>
</div>
@endif
{{-- Cobertura: quem já marcou por display/mês --}}
<div class="card card-primary">
    <div class="card-header">
        <h3 class="card-title">
            <i class="fas fa-chart-bar"></i> Cobertura das disponibilidades
            @if ($display) — {{ $display->nome }} @endif
        </h3>
        <div class="card-tools">
            @if ($displays->count())
            <form method="GET" action="{{ route('disponibilidade.index') }}" class="form-inline">
                <select name="display" class="form-control form-control-sm mr-1" onchange="this.form.submit()">
                    @foreach ($displays as $d)
                    <option value="{{ $d->id }}" {{ $display && $display->id === $d->id ? 'selected' : '' }}>
                        {{ $d->nome }}
                    </option>
                    @endforeach
                </select>
                <input type="hidden" name="mes" value="{{ $mes }}">
            </form>
            @endif
        </div>
    </div>
    <div class="card-body">
        @if (!$displays->count())
            <p class="text-muted mb-0">Nenhum display ativo cadastrado ainda.</p>
        @else
        <div class="d-flex align-items-center mb-3">
            <div class="btn-group mr-3">
                <a href="{{ route('disponibilidade.index', ['display' => $display->id, 'mes' => $mesAnt]) }}"
                   class="btn btn-outline-secondary btn-sm"><i class="fas fa-chevron-left"></i> {{ date('m/Y', strtotime($mesAnt . '-01')) }}</a>
                <a href="{{ route('disponibilidade.index', ['display' => $display->id, 'mes' => $mesProx]) }}"
                   class="btn btn-outline-secondary btn-sm">{{ date('m/Y', strtotime($mesProx . '-01')) }} <i class="fas fa-chevron-right"></i></a>
            </div>
            <span class="badge {{ $totalMarcaram > 0 ? 'badge-success' : 'badge-secondary' }} p-2">
                {{ $totalMarcaram }} publicador(es) marcaram disponibilidade neste mês
            </span>
            <div class="ml-auto d-flex align-items-center">
                <form method="POST" action="{{ route('disponibilidade.gerar') }}" class="mr-2"
                      onsubmit="return confirm('Gerar a disponibilidade de {{ $mes }} a partir das duplas da última planilha (mesmo dia da semana + turno)? O que já existe não é duplicado.');">
                    @csrf
                    <input type="hidden" name="id_display" value="{{ $display->id }}">
                    <input type="hidden" name="mes" value="{{ $mes }}">
                    <input type="hidden" name="origem" value="disponibilidade">
                    <button type="submit" class="btn btn-outline-success btn-sm"
                            title="Usa as duplas escaladas na última planilha e marca no mesmo dia da semana e turno deste mês">
                        <i class="fas fa-copy"></i> Gerar do mês anterior
                    </button>
                </form>
                <a href="{{ route('displays.calendario', ['id' => $display->id, 'mes' => $mes]) }}"
                   class="btn btn-primary btn-sm">
                    <i class="fas fa-calendar"></i> Abrir calendário
                </a>
            </div>
        </div>

        <p class="text-muted small mb-2">
            <i class="fas fa-info-circle"></i>
            <strong>Gerar do mês anterior:</strong> abra o mês que deseja preencher e o botão copia as duplas
            escaladas na última planilha para o mesmo dia da semana e turno. O que já existe não é duplicado.
        </p>

        <div class="alert alert-light border small py-2 mb-2">
            <i class="fas fa-info-circle text-primary"></i>
            A contagem abaixo mostra apenas as <strong>marcações de disponibilidade</strong> feitas pelos
            publicadores através dos links pessoais. As pessoas que já estão <strong>designadas no calendário</strong>
            não entram automaticamente nesta contagem.
        </div>

        <div class="table-responsive">
            <table class="table table-sm table-bordered text-center mb-0" style="min-width: 520px">
                <thead>
                    <tr class="bg-primary text-white">
                        <th style="width: 90px">Dia</th>
                        @foreach ($display->turnos() as $t)
                        <th>{{ $t['label'] }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($dias as $dia)
                    <tr>
                        <td class="text-left font-weight-bold bg-light">
                            {{ str_pad($dia['dia'], 2, '0', STR_PAD_LEFT) }}
                            <small class="text-muted">({{ $dia['sigla'] }})</small>
                        </td>
                        @foreach ($display->turnos() as $t)
                            @php
                                $chave = $dia['data'] . '|' . $t['label'];
                                $n = $cobertura[$chave] ?? 0;
                            @endphp
                            <td class="{{ $n > 0 ? 'bg-success text-white font-weight-bold' : ($n === 0 ? 'text-muted' : '') }}">
                                {{ $n > 0 ? $n : '–' }}
                            </td>
                        @endforeach
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <small class="text-muted d-block mt-2">
            Número de publicadores disponíveis em cada célula · detalhes e atribuição no
            <a href="{{ route('displays.calendario', ['id' => $display->id, 'mes' => $mes]) }}">calendário</a>
        </small>
        @endif
    </div>
</div>

{{-- Escalas já definidas no calendário (não são disponibilidade) --}}
@if ($display)
<div class="card card-outline card-info">
    <div class="card-header">
        <h3 class="card-title">
            <i class="fas fa-users"></i>
            Designados no calendário — {{ $display->nome }}
            ({{ date('m/Y', strtotime($mes . '-01')) }})
        </h3>
        <div class="card-tools d-flex align-items-center">
            <span class="badge badge-info p-2 mr-2">
                {{ $totalDesignados }} pessoa(s) · {{ count($designacoesCalendario) }} designação(ões)
            </span>
            <a href="{{ route('displays.calendario', ['id' => $display->id, 'mes' => $mes]) }}"
               class="btn btn-outline-primary btn-sm">
                <i class="fas fa-calendar"></i> Abrir calendário
            </a>
        </div>
    </div>
    <div class="card-body">
        <p class="text-muted small mb-2">
            <i class="fas fa-info-circle"></i>
            Estas são as duplas/pessoas <strong>já escaladas no calendário</strong>. Elas não significam
            que marcaram disponibilidade; a contagem de disponibilidade está no quadro acima.
        </p>

        @if (count($designacoesCalendario))
        <div class="table-responsive" style="max-height: 520px; overflow-y: auto;">
            <table class="table table-sm table-bordered table-striped mb-0">
                <thead class="thead-light" style="position: sticky; top: 0; z-index: 2;">
                    <tr>
                        <th style="width: 110px">Data</th>
                        <th style="width: 150px">Dia</th>
                        <th style="width: 150px">Turno</th>
                        <th>Designados</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($designacoesCalendario as $d)
                    <tr>
                        <td class="text-nowrap font-weight-bold">
                            {{ date('d/m/Y', strtotime($d['data'])) }}
                        </td>
                        <td class="text-nowrap">{{ $d['semana'] }}</td>
                        <td class="text-nowrap">{{ $d['turno'] }}</td>
                        <td>
                            @forelse ($d['nomes'] as $nome)
                                <span class="badge badge-light border mr-1 mb-1">{{ $nome }}</span>
                            @empty
                                <span class="text-muted">—</span>
                            @endforelse
                            @if (!empty($d['obs']))
                                <div class="small text-muted mt-1">{{ $d['obs'] }}</div>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @else
        <p class="text-muted mb-0">
            Nenhuma pessoa designada neste calendário para
            {{ date('m/Y', strtotime($mes . '-01')) }}.
        </p>
        @endif
    </div>
</div>
@endif

{{-- Disponibilidade recorrente do display selecionado --}}
@if ($display)
<div class="card card-warning">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-redo"></i> Disponibilidade recorrente — {{ $display->nome }}</h3>
    </div>
    <div class="card-body">
        <p class="text-muted small mb-2">
            Padrões fixos (ex.: <strong>2 sábados/mês, 11 às 13h</strong>). O botão
            <strong>Preencher automático</strong> do calendário reserva as datas do mês
            e escala o par junto na mesma célula.
        </p>

        @if (count($recorrencias))
        <div class="table-responsive mb-3">
            <table class="table table-sm table-bordered mb-0">
                <thead class="thead-light">
                    <tr>
                        <th>Publicador</th>
                        <th>Parceiro (junto)</th>
                        <th>Dia</th>
                        <th>Turno</th>
                        <th class="text-center">Vezes/mês</th>
                        <th class="text-center" style="width:70px">Ação</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($recorrencias as $r)
                    <tr>
                        <td><strong>{{ $r['dono'] }}</strong></td>
                        <td>{{ $r['parceiro'] ?: '—' }}</td>
                        <td>{{ $diasSemana[$r['dia']] ?? '?' }}</td>
                        <td>{{ $r['turno'] }}</td>
                        <td class="text-center">{{ $r['por_mes'] }}×</td>
                        <td class="text-center">
                            <form method="POST"
                                  action="{{ route('disponibilidade.recorrencia.remover', ['id' => $r['id']]) }}"
                                  onsubmit="return confirm('Remover esta recorrência?')">
                                @csrf
                                <button class="btn btn-outline-danger btn-xs" title="Remover">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @else
        <p class="text-muted small">Nenhuma recorrência cadastrada para este display.</p>
        @endif

        <form method="POST" action="{{ route('disponibilidade.recorrencia.salvar') }}" class="form-inline flex-wrap">
            @csrf
            <input type="hidden" name="mes" value="{{ $mes }}">
            <input type="hidden" name="id_display" value="{{ $display->id }}">

            <select name="id_publicador" class="form-control form-control-sm mr-1 mb-1" required>
                <option value="">Publicador...</option>
                @foreach ($publicadores as $p)
                <option value="{{ $p->id }}">{{ $p->nome }}</option>
                @endforeach
            </select>

            <select name="id_parceiro" class="form-control form-control-sm mr-1 mb-1">
                <option value="">Parceiro (opcional)</option>
                @foreach ($publicadores as $p)
                <option value="{{ $p->id }}">{{ $p->nome }}</option>
                @endforeach
            </select>

            <select name="dia_semana" class="form-control form-control-sm mr-1 mb-1" required>
                @foreach ($diasSemana as $num => $nomeDia)
                <option value="{{ $num }}">{{ $nomeDia }}</option>
                @endforeach
            </select>

            <select name="turno" class="form-control form-control-sm mr-1 mb-1" required>
                @foreach ($display->turnos() as $t)
                <option value="{{ $t['label'] }}">{{ $t['label'] }}</option>
                @endforeach
            </select>

            <select name="por_mes" class="form-control form-control-sm mr-1 mb-1" required>
                @for ($q = 1; $q <= 5; $q++)
                <option value="{{ $q }}">{{ $q }}×/mês</option>
                @endfor
            </select>

            <button class="btn btn-warning btn-sm mb-1">
                <i class="fas fa-plus"></i> Adicionar
            </button>
        </form>
    </div>
</div>
@endif

{{-- Links pessoais --}}
<div class="card card-success">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-link"></i> Links pessoais dos publicadores</h3>
        <div class="card-tools">
            <button type="button" class="btn btn-sm btn-outline-light" onclick="copiarTodos()">
                <i class="fas fa-copy"></i> Copiar todos os links
            </button>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="input-group m-2" style="max-width: 420px">
            <input type="text" id="filtro-pub" class="form-control" placeholder="Filtrar por nome...">
            <div class="input-group-append">
                <span class="input-group-text"><i class="fas fa-search"></i></span>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover table-sm mb-0" id="tabela-links">
                <thead>
                    <tr>
                        <th>Publicador</th>
                        <th class="d-none d-md-table-cell">Link</th>
                        <th class="text-center" style="width: 170px">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($publicadores as $p)
                    @php $url = url('/disp/' . $p->disp_token); @endphp
                    <tr>
                        <td><strong>{{ $p->nome }}</strong></td>
                        <td class="d-none d-md-table-cell">
                            <small class="text-muted link-txt">{{ $url }}</small>
                        </td>
                        <td class="text-center">
                            <button type="button" class="btn btn-outline-primary btn-xs"
                                    onclick="copiar('{{ $url }}')" title="Copiar link">
                                <i class="fas fa-copy"></i> Copiar
                            </button>
                            <button type="button" class="btn btn-outline-success btn-xs"
                                    onclick="abrirLink('{{ $url }}')" title="Abrir para testar">
                                <i class="fas fa-external-link-alt"></i> Abrir
                            </button>
                            <a href="whatsapp://send?text={{ rawurlencode('Olá! Abra este link para marcar sua disponibilidade nos displays: ' . $url) }}"
                               class="btn btn-outline-success btn-xs" title="Enviar por WhatsApp">
                                <i class="fab fa-whatsapp"></i>
                            </a>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if (!$publicadores->count())
        <p class="text-muted text-center py-4 mb-0">Nenhum publicador ativo cadastrado.</p>
        @endif
    </div>
    <div class="card-footer text-muted small">
        O link é pessoal e secreto — quem tiver o link marca a disponibilidade daquele publicador.
        Envie cada link apenas para o dono.
    </div>
</div>
@stop

@section('css')
@include('qlib.csslib')
<style>
    .tit-sep { font-weight: bold; text-transform: uppercase; }
    .btn-xs { padding: .15rem .4rem; font-size: .78rem; }
    .link-txt { word-break: break-all; }
</style>
@stop

@section('js')
@include('qlib.jslib')
<script>
function copiar(texto) {
    navigator.clipboard.writeText(texto).then(function () {
        toastRes('Link copiado!');
    }).catch(function () {
        var t = document.createElement('textarea');
        t.value = texto; document.body.appendChild(t);
        t.select(); document.execCommand('copy'); document.body.removeChild(t);
        toastRes('Link copiado!');
    });
}

function copiarTodos() {
    var linhas = [];
    $('#tabela-links tbody tr').each(function () {
        var nome = $(this).find('td:first strong').text();
        var link = $(this).find('.link-txt').text();
        if (nome && link) linhas.push(nome + ': ' + link);
    });
    if (!linhas.length) { toastRes('Nenhum link para copiar'); return; }
    copiar(linhas.join('\n'));
}

function abrirLink(url) {
    window.open(url, '_blank');
}

// Filtro por nome
$('#filtro-pub').on('input', function () {
    var q = $(this).val().toLowerCase();
    $('#tabela-links tbody tr').each(function () {
        $(this).toggle($(this).find('td:first').text().toLowerCase().indexOf(q) > -1);
    });
});

function toastRes(msg) {
    var $t = $('<div class="alert alert-success py-2 px-3" style="position:fixed;top:70px;right:15px;z-index:9999;box-shadow:0 2px 8px rgba(0,0,0,.2)"></div>')
        .text(msg).appendTo('body');
    setTimeout(function () { $t.fadeOut(400, function () { $t.remove(); }); }, 2000);
}
</script>
@stop
