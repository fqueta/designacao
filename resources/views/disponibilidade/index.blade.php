@extends('adminlte::page')
@include('title')

@section('content_header')
<div class="row mb-2">
    <div class="col-sm-6">
        <h1 class="m-0 tit-sep">Disponibilidade</h1>
    </div>
    <div class="col-sm-6 text-right">
        <a href="{{ route('displays.index') }}" class="btn btn-default btn-sm">
            <i class="fas fa-arrow-left"></i> Displays
        </a>
    </div>
</div>
@stop

@section('content')
{{-- Cobertura: quem já marcou por display/mês --}}
<div class="card card-primary">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-chart-bar"></i> Cobertura das disponibilidades</h3>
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
                   class="btn btn-outline-secondary btn-sm"><i class="fas fa-chevron-left"></i> {{ $mesAnt }}</a>
                <a href="{{ route('disponibilidade.index', ['display' => $display->id, 'mes' => $mesProx]) }}"
                   class="btn btn-outline-secondary btn-sm">{{ $mesProx }} <i class="fas fa-chevron-right"></i></a>
            </div>
            <span class="badge badge-success p-2">
                {{ $totalMarcaram }} publicador(es) marcaram disponibilidade neste mês
            </span>
            <a href="{{ route('displays.calendario', ['id' => $display->id, 'mes' => $mes]) }}"
               class="btn btn-primary btn-sm ml-auto">
                <i class="fas fa-calendar"></i> Abrir calendário
            </a>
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
