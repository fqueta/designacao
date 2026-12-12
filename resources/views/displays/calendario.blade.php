@extends('adminlte::page')
@include('title')

@section('content_header')
<div class="row mb-2">
    <div class="col-sm-6">
        <h1 class="m-0 tit-sep">Display – {{ $display->nome }}</h1>
    </div>
    <div class="col-sm-6 text-right">
        <a href="{{ route('displays.index') }}" class="btn btn-default btn-sm">
            <i class="fas fa-arrow-left"></i> Displays
        </a>
        <a href="{{ route('disponibilidade.index', ['display' => $display->id, 'mes' => $mes]) }}" class="btn btn-outline-primary btn-sm">
            <i class="fas fa-calendar-check"></i> Disponibilidade
        </a>
        @if ($programas->count() > 1)
        <div class="btn-group">
            <button type="button" class="btn btn-outline-secondary btn-sm dropdown-toggle" data-toggle="dropdown"
                    title="Pular para outro programa">
                <i class="fas fa-exchange-alt"></i> Outros programas
            </button>
            <div class="dropdown-menu dropdown-menu-right">
                @foreach ($programas as $programa)
                <a href="{{ route('displays.calendario', ['id' => $programa->id, 'mes' => $mes]) }}"
                   class="dropdown-item {{ $programa->id == $display->id ? 'active' : '' }}">
                    {{ $programa->nome }}
                    @if ($programa->id == $display->id)
                        <span class="badge badge-light ml-1">atual</span>
                    @endif
                </a>
                @endforeach
            </div>
        </div>
        @endif
        <a href="{{ route('displays.edit', ['id' => $display->id]) }}" class="btn btn-default btn-sm">
            <i class="fas fa-pen"></i> Editar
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

{{-- Barra de navegação e ações --}}
<div class="d-flex flex-wrap align-items-center mb-3">
    <div class="btn-group mr-3">
        <a href="{{ route('displays.calendario', ['id' => $display->id, 'mes' => $mesAnt]) }}"
           class="btn btn-outline-secondary btn-sm"><i class="fas fa-chevron-left"></i> {{ date('m/Y', strtotime($mesAnt . '-01')) }}</a>
        <a href="{{ route('displays.calendario', ['id' => $display->id, 'mes' => date('Y-m')]) }}"
           class="btn btn-outline-secondary btn-sm">Hoje</a>
        <a href="{{ route('displays.calendario', ['id' => $display->id, 'mes' => $mesProx]) }}"
           class="btn btn-outline-secondary btn-sm">{{ date('m/Y', strtotime($mesProx . '-01')) }} <i class="fas fa-chevron-right"></i></a>
    </div>

    <button type="button" id="btn-auto" class="btn btn-success btn-sm mr-2">
        <i class="fas fa-magic"></i> Preencher automaticamente
    </button>
    <form method="POST" action="{{ route('disponibilidade.gerar') }}" class="mr-2"
          onsubmit="return confirm('Gerar a disponibilidade de {{ $mes }} a partir das duplas da última planilha (mesmo dia da semana + turno)? O que já existe não é duplicado.');">
        @csrf
        <input type="hidden" name="id_display" value="{{ $display->id }}">
        <input type="hidden" name="mes" value="{{ $mes }}">
        <input type="hidden" name="origem" value="calendario">
        <button type="submit" class="btn btn-outline-success btn-sm"
                title="Usa as duplas escaladas na última planilha e marca no mesmo dia da semana e turno deste mês">
            <i class="fas fa-copy"></i> Gerar do mês anterior
        </button>
    </form>
    <button type="button" id="btn-print" class="btn btn-outline-secondary btn-sm mr-2">
        <i class="fas fa-print"></i> Imprimir
    </button>

    <span class="text-muted small">
        Clique numa célula para atribuir as pessoas · clique no dia para marcar "SEM ATIVIDADES"
    </span>
</div>

{{-- Cabeçalho da planilha (como nas imagens) --}}
<div class="disp-titulo">
    Display - {{ $display->nome }}@if($display->local) / {{ $display->local }}@endif &nbsp;–&nbsp; {{ $nomeMes }}
</div>

<div class="table-responsive">
    <table class="disp-tabela">
        <thead>
            <tr>
                <th class="disp-cal" colspan="2">CALENDÁRIO</th>
                @foreach ($turnos as $t)
                <th>{{ $t['label'] }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach ($calendario as $dia)
                @php
                    $sem = isset($semAtiv[$dia['data']]);
                @endphp
                <tr class="{{ $sem ? 'linha-sem' : '' }} {{ $dia['eDomingo'] && !$sem ? 'linha-dom' : '' }}"
                    id="dia-{{ $dia['dia'] }}">
                    <td class="cel-dia {{ $sem ? 'sem-fundo' : '' }}"
                        data-display="{{ $display->id }}" data-data="{{ $dia['data'] }}"
                        title="Clique para alternar SEM ATIVIDADES"
                        onclick="toggleDia(this)">
                        <span class="num-dia">{{ $dia['dia'] }}</span>
                    </td>
                    <td class="cel-semana {{ $sem ? 'sem-fundo' : '' }}"
                        onclick="toggleDia(document.getElementById('dia-{{ $dia['dia'] }}').querySelector('.cel-dia'))"
                        title="Clique para alternar SEM ATIVIDADES">
                        {{ strtoupper($dia['semana']) }}
                    </td>

                    @if ($sem)
                    <td class="cel-sem" colspan="{{ count($turnos) }}"
                        data-display="{{ $display->id }}" data-data="{{ $dia['data'] }}"
                        onclick="toggleDia(this)">
                        SEM ATIVIDADES
                    </td>
                    @else
                        @foreach ($turnos as $t)
                            @php
                                $chave = $dia['data'] . '|' . $t['label'];
                                $bloqCel = isset($bloqueios[$chave]);
                                $desig = $bloqCel ? null : ($cells[$chave] ?? null);
                                $rotulo = '';
                                if ($desig) {
                                    $nomes = [];
                                    foreach ($desig->pessoasIds() as $pid) {
                                        $nomes[] = $nomesPessoas[$pid] ?? ('#' . $pid);
                                    }
                                    $rotulo = implode(' / ', $nomes);
                                }
                            @endphp
                            @if ($bloqCel)
                            <td class="cel-sem-cel"
                                data-display="{{ $display->id }}"
                                data-data="{{ $dia['data'] }}"
                                data-turno="{{ $t['label'] }}"
                                title="Clique para liberar este turno"
                                onclick="toggleBloqueioCelula(this)">
                                SEM ATIVIDADES
                            </td>
                            @else
                            <td class="cel-valor {{ $desig ? 'tem-gente' : '' }}"
                                data-display="{{ $display->id }}"
                                data-data="{{ $dia['data'] }}"
                                data-turno="{{ $t['label'] }}"
                                onclick="abrirCelula(this)">
                                {{ $rotulo !== '' ? $rotulo : '–' }}
                            </td>
                            @endif
                        @endforeach
                    @endif
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

@if ($display->rodape())
<div class="disp-rodape">{{ $display->rodape() }}</div>
@endif

{{-- Modal de atribuição da célula --}}
<div class="modal fade" id="modal-celula" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="cel-titulo">Atribuir pessoas</h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div id="cel-disponiveis" class="mb-3">
                    <strong class="text-success"><i class="fas fa-check-circle"></i> Disponíveis:</strong>
                    <span id="cel-disp-lista" class="ml-1"></span>
                </div>

                <div class="form-row align-items-end">
                    @for ($i = 1; $i <= 3; $i++)
                    <div class="form-group col-md-4 mb-2 mb-md-0">
                        <label for="pessoa{{ $i }}"><strong>Pessoa {{ $i }}</strong>@if ($i === 3) <small class="text-muted">(opcional)</small>@endif</label>
                        <select id="pessoa{{ $i }}" class="form-control pessoa-select">
                            <option value="">— vazio —</option>
                            @foreach ($lista as $p)
                            <option value="{{ $p->id }}">{{ $p->nome }}</option>
                            @endforeach
                        </select>
                    </div>
                    @endfor
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-danger mr-auto" id="cel-limpar">
                    <i class="fas fa-eraser"></i> Limpar célula
                </button>
                <button type="button" class="btn btn-outline-danger mr-2" id="cel-bloquear">
                    <i class="fas fa-ban"></i> SEM ATIVIDADES
                </button>
                <button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-primary" id="cel-salvar">
                    <i class="fas fa-save"></i> Salvar
                </button>
            </div>
        </div>
    </div>
</div>
@stop

@section('css')
@include('qlib.csslib')
<style>
    .tit-sep { font-weight: bold; text-transform: uppercase; }

    /* ====== Planilha (formato das imagens) ====== */
    .disp-titulo {
        background: #2264b0;
        color: #fff;
        font-weight: bold;
        font-size: 1.05rem;
        padding: .55rem .9rem;
        border: 1px solid #1b4a80;
        border-bottom: none;
        text-transform: uppercase;
        letter-spacing: .3px;
    }
    .disp-tabela {
        width: 100%;
        border-collapse: collapse;
        background: #fff;
        font-size: .95rem;
    }
    .disp-tabela th, .disp-tabela td {
        border: 1px solid #b9b9b9;
        text-align: center;
        vertical-align: middle;
        padding: .3rem .4rem;
    }
    .disp-tabela thead th {
        background: #1b4a80;
        color: #fff;
        font-weight: bold;
        padding: .5rem .4rem;
        font-size: .92rem;
    }
    .disp-tabela th.disp-cal {
        width: 170px;
        background: #1b4a80;
    }

    /* Células do calendário (dia/semana) */
    .cel-dia, .cel-semana {
        background: #2b6cb0;
        color: #fff;
        font-weight: bold;
        cursor: pointer;
        user-select: none;
    }
    .cel-dia { width: 56px; font-size: 1.25rem; }
    .cel-semana { font-size: .82rem; letter-spacing: .5px; }
    .cel-dia:hover, .cel-semana:hover { background: #1e5aa0; }
    .cel-dia .num-dia { display: block; line-height: 1.1; }

    /* Linhas sem atividades (vermelho) */
    .linha-sem .cel-sem {
        background: #d92525;
        color: #fff;
        font-weight: bold;
        letter-spacing: 1px;
        cursor: pointer;
        padding: .45rem;
    }
    .linha-sem .cel-sem:hover { background: #b71c1c; }
    .linha-sem .cel-dia, .linha-sem .cel-semana { background: #d92525; }
    .linha-sem .cel-dia:hover, .linha-sem .cel-semana:hover { background: #b71c1c; }

    /* Célula avulsa sem atividades (ex.: 13h de terças e sábados) */
    .cel-sem-cel {
        background: #d92525;
        color: #fff;
        font-weight: bold;
        letter-spacing: 1px;
        cursor: pointer;
    }
    .cel-sem-cel:hover { background: #b71c1c; }

    /* Domingo em dia comum (leve destaque) */
    .linha-dom .cel-valor { background: #f7f9fc; }

    /* Células de valor */
    .cel-valor {
        cursor: pointer;
        min-height: 44px;
        font-size: .93rem;
        color: #111;
        background: #fff;
    }
    .cel-valor:hover { background: #e8f2fd; }
    .cel-valor.tem-gente { font-weight: 600; }

    .disp-rodape {
        background: #d92525;
        color: #fff;
        font-weight: bold;
        padding: .5rem .9rem;
        border: 1px solid #b71c1c;
        border-top: none;
        text-align: center;
        font-size: .92rem;
    }

    /* Indicador de carregando */
    .carregando { opacity: .6; pointer-events: none; }

    /* Modal de atribuição da célula */
    #modal-celula .modal-header { padding: .75rem 1.1rem; }
    #modal-celula .modal-title { font-size: 1.05rem; font-weight: 600; }
    #modal-celula .modal-body { padding: 1rem 1.1rem; }
    #modal-celula .modal-footer { padding: .65rem 1.1rem; }
    #modal-celula label { display: block; font-size: .9rem; margin-bottom: .3rem; }
    #cel-disponiveis {
        background: #f2faf5;
        border: 1px solid #d4ecdd;
        border-radius: .35rem;
        padding: .5rem .75rem;
        font-size: .9rem;
    }

    @media print {
        .content-header, .main-header, .main-sidebar, .content-wrapper > .content-header,
        #btn-auto, #btn-print, .btn-group, .mt-2, .text-muted { display: none !important; }
        .disp-tabela { font-size: .85rem; }
        body { margin: 0; }
    }
</style>
@stop

@section('js')
@include('qlib.jslib')
<script>
var CEL_ATUAL = null;

/* Selects de pessoa como combobox com busca (Select2) */
function iniciaSelect2Pessoas() {
    $('.pessoa-select').each(function () {
        if (!$(this).hasClass('select2-hidden-accessible')) {
            $(this).select2({
                dropdownParent: $('#modal-celula'),
                width: '100%',
                allowClear: true,
                placeholder: 'Buscar publicador...',
                language: {
                    noResults: function () { return 'Nenhum publicador encontrado'; },
                    searching: function () { return 'Buscando...'; }
                }
            });
        }
    });
}
$('#modal-celula').on('shown.bs.modal', iniciaSelect2Pessoas);

var URL_BLOQUEIO = '{{ route("ajax.display.bloqueio") }}';

/** Alterna uma célula (dia × turno) como SEM ATIVIDADES */
function toggleBloqueioCelula(el) {
    if (!confirm('Remover o SEM ATIVIDADES deste turno?')) return;
    var $el = $(el);
    $.post(URL_BLOQUEIO, {
        _token: '{{ csrf_token() }}',
        id_display: $el.data('display'),
        data: $el.data('data'),
        turno: $el.data('turno')
    }, function (res) {
        if (res.exec) {
            location.reload();
        } else {
            alerta(res.mens || 'Erro', 'msg-cel', 'Atenção');
        }
    }, 'json').fail(function () {
        alerta('Falha de conexão', 'msg-cel', 'Erro');
    });
}

/** Abre o modal para atribuir pessoas numa célula */
function abrirCelula(el) {
    CEL_ATUAL = el;
    var data = $(el).data('data');
    var turno = $(el).data('turno');
    var partes = data.split('-');
    var nomesSemana = ['Domingo', 'Segunda-feira', 'Terça-feira', 'Quarta-feira',
                       'Quinta-feira', 'Sexta-feira', 'Sábado'];
    var w = new Date(data + 'T12:00:00').getDay();

    $('#cel-titulo').text(parseInt(partes[2]) + '/' + partes[1] + '/' + partes[0] +
        ' (' + nomesSemana[w] + ') — ' + turno);

    // Pessoas já atribuídas
    var texto = $.trim($(el).text());
    if (texto && texto !== '–') {
        var atuais = texto.split(' / ');
        var ids = {};
        $('#pessoa1 option, #pessoa2 option, #pessoa3 option').each(function () {
            if ($(this).val()) ids[$(this).text()] = $(this).val();
        });
        for (var i = 1; i <= 3; i++) {
            var opt = atuais[i - 1] ? ids[atuais[i - 1]] : null;
            $('#pessoa' + i).val(opt || '').trigger('change');
        }
    } else {
        $('#pessoa1, #pessoa2, #pessoa3').val('').trigger('change');
    }

    // Disponíveis (quem marcou nesse dia/turno)
    var disp = window.DISP_MAPA[data + '|' + turno] || [];
    var nomesDisp = [];
    for (var j = 0; j < disp.length; j++) {
        nomesDisp.push(window.NOMES_PUB[disp[j]] || ('#' + disp[j]));
    }
    $('#cel-disp-lista').html(nomesDisp.length
        ? '<span class="badge badge-success mr-1">' + nomesDisp.join('</span><span class="badge badge-success mr-1">') + '</span>'
        : '<em class="text-muted">nenhum marcou disponibilidade</em>');

    $('#modal-celula').modal('show');
}

/** Salva a célula */
$('#cel-salvar').on('click', function () {
    if (!CEL_ATUAL) return;
    var pessoas = [];
    for (var i = 1; i <= 3; i++) {
        var v = $('#pessoa' + i).val();
        if (v) pessoas.push(v);
    }
    var $el = $(CEL_ATUAL);
    $el.addClass('carregando');

    $.post('{{ route("ajax.display.celula") }}', {
        _token: '{{ csrf_token() }}',
        id_display: $el.data('display'),
        data: $el.data('data'),
        turno: $el.data('turno'),
        pessoas: pessoas
    }, function (res) {
        $el.removeClass('carregando');
        if (res.exec) {
            var txt = res.vazio ? '–' : res.rotulo;
            $el.text(txt).toggleClass('tem-gente', !res.vazio);
            $('#modal-celula').modal('hide');
            toastRes(res.mens);
        } else {
            alerta(res.mens || 'Erro ao salvar', 'msg-cel', 'Atenção');
        }
    }, 'json').fail(function () {
        $el.removeClass('carregando');
        alerta('Falha de conexão ao salvar', 'msg-cel', 'Erro');
    });
});

/** Limpa a célula */
$('#cel-limpar').on('click', function () {
    if (!CEL_ATUAL) return;
    $('#pessoa1, #pessoa2, #pessoa3').val('').trigger('change');
    $('#cel-salvar').trigger('click');
});

/** Fecha a célula atual como SEM ATIVIDADES */
$('#cel-bloquear').on('click', function () {
    if (!CEL_ATUAL) return;
    if (!confirm('Marcar este turno como SEM ATIVIDADES? As pessoas atribuídas serão removidas.')) return;
    var $el = $(CEL_ATUAL);
    $.post(URL_BLOQUEIO, {
        _token: '{{ csrf_token() }}',
        id_display: $el.data('display'),
        data: $el.data('data'),
        turno: $el.data('turno')
    }, function (res) {
        if (res.exec) {
            location.reload();
        } else {
            alerta(res.mens || 'Erro', 'msg-cel', 'Atenção');
        }
    }, 'json').fail(function () {
        alerta('Falha de conexão', 'msg-cel', 'Erro');
    });
});

/** Alterna o dia como SEM ATIVIDADES */
function toggleDia(el) {
    var $el = $(el);
    var data = $el.data('data');
    var display = $el.data('display');
    var $tr = $el.closest('tr');
    var eraSem = $tr.hasClass('linha-sem');

    if (!eraSem && !confirm('Marcar ' + formatarData(data) + ' como SEM ATIVIDADES?')) return;
    if (eraSem && !confirm('Liberar as atividades de ' + formatarData(data) + '?')) return;

    $el.addClass('carregando');
    $.post('{{ route("ajax.display.dia") }}', {
        _token: '{{ csrf_token() }}',
        id_display: display,
        data: data
    }, function (res) {
        $el.removeClass('carregando');
        if (res.exec) {
            location.reload();
        } else {
            alerta(res.mens || 'Erro', 'msg-dia', 'Atenção');
        }
    }, 'json').fail(function () {
        $el.removeClass('carregando');
        alerta('Falha de conexão', 'msg-dia', 'Erro');
    });
}

function formatarData(data) {
    var p = data.split('-');
    return parseInt(p[2]) + '/' + p[1] + '/' + p[0];
}

/** Preenchimento automático */
$('#btn-auto').on('click', function () {
    if (!confirm('Preencher automaticamente as células vazias baseado nas disponibilidades?')) return;
    var $btn = $(this).prop('disabled', true).addClass('carregando');
    $.post('{{ route("ajax.display.auto") }}', {
        _token: '{{ csrf_token() }}',
        id_display: {{ $display->id }},
        mes: '{{ $mes }}'
    }, function (res) {
        $btn.prop('disabled', false).removeClass('carregando');
        if (res.exec) {
            alerta(res.mens, 'msg-auto', 'Preenchimento automático');
            setTimeout(function () { location.reload(); }, 1200);
        } else {
            alerta(res.mens || 'Erro', 'msg-auto', 'Atenção');
        }
    }, 'json').fail(function () {
        $btn.prop('disabled', false).removeClass('carregando');
        alerta('Falha de conexão', 'msg-auto', 'Erro');
    });
});

/** Imprimir */
$('#btn-print').on('click', function () { window.print(); });

/** Toast simples de feedback */
function toastRes(msg) {
    var $t = $('<div class="alert alert-success py-2 px-3" style="position:fixed;top:70px;right:15px;z-index:9999;box-shadow:0 2px 8px rgba(0,0,0,.2)"></div>')
        .text(msg).appendTo('body');
    setTimeout(function () { $t.fadeOut(400, function () { $t.remove(); }); }, 2500);
}

/** Dados de disponibilidade e nomes para o modal */
window.DISP_MAPA = @json($dispMap);
window.NOMES_PUB = @json($nomesTodos);
</script>
@stop
