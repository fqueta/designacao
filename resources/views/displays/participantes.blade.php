@extends('adminlte::page')
@include('title')

@section('content_header')
<div class="row mb-2">
    <div class="col-sm-6">
        <h1 class="m-0 tit-sep">Participantes dos Displays</h1>
    </div>
    <div class="col-sm-6 text-right">
        <a href="{{ route('disponibilidade.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-calendar-check"></i> Disponibilidade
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

<div class="card card-primary card-outline">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-user-check"></i> Quem pode participar do arranjo dos displays</h3>
        <div class="card-tools">
            <form method="POST" action="{{ route('displays.participantes.todos') }}" class="d-inline"
                  onsubmit="return confirm('Liberar TODOS os publicadores ativos para os displays?');">
                @csrf
                <input type="hidden" name="participar" value="s">
                <button class="btn btn-success btn-sm">
                    <i class="fas fa-check-double"></i> Marcar todos
                </button>
            </form>
            <form method="POST" action="{{ route('displays.participantes.todos') }}" class="d-inline"
                  onsubmit="return confirm('Retirar TODOS os publicadores ativos dos displays? Eles deixarão de aparecer nas listas e no preenchimento automático.');">
                @csrf
                <input type="hidden" name="participar" value="n">
                <button class="btn btn-outline-danger btn-sm">
                    <i class="fas fa-ban"></i> Desmarcar todos
                </button>
            </form>
        </div>
    </div>
    <div class="card-body">
        <div class="d-flex flex-wrap align-items-center justify-content-between mb-2">
            <p class="text-muted small mb-0">
                Use o interruptor <strong>Participa</strong> para definir quem entra no arranjo dos displays.
                <a href="#ajuda-participantes" data-toggle="collapse" class="ml-1">
                    <i class="fas fa-question-circle"></i> Como funciona
                </a>
            </p>
            @if (($ocultos ?? 0) > 0)
            <span class="text-muted small">
                <i class="fas fa-eye-slash"></i> {{ $ocultos }} inativo(s) oculto(s)
            </span>
            @endif
        </div>

        <div class="collapse mb-3" id="ajuda-participantes">
            <div class="alert alert-light border small py-2 mb-0">
                Quem estiver com o interruptor desligado <strong>não</strong> aparece nas listas de atribuição do calendário,
                <strong>não</strong> entra no preenchimento automático (inclusive recorrências), <strong>não</strong>
                recebe link de disponibilidade e, se abrir o link antigo, vê o calendário somente para leitura.
                Já atribuído em alguma célula? Ao salvar a célula ele será removido.
                Publicadores <strong>inativos</strong> não aparecem na lista; o selo
                <span class="badge badge-secondary">sem acesso</span> apenas indica que o cadastro está com
                <strong>Liberar = Não</strong> (acesso ao sistema) e não impede o arranjo.
            </div>
        </div>

        <div class="row align-items-center mb-3">
            <div class="col-md-6">
                <form method="GET" action="{{ route('displays.participantes') }}" class="form-inline">
                    <div class="input-group input-group-sm" style="max-width: 340px">
                        <input type="text" name="q" value="{{ $busca }}" class="form-control"
                               placeholder="Pesquisar por nome...">
                        <div class="input-group-append">
                            <button class="btn btn-default"><i class="fas fa-search"></i></button>
                        </div>
                    </div>
                    @if ($busca !== '')
                    <a href="{{ route('displays.participantes') }}" class="btn btn-link btn-sm ml-1">limpar</a>
                    @endif
                </form>
            </div>
            <div class="col-md-6 text-md-right mt-2 mt-md-0">
                <div class="btn-group btn-group-sm" role="group" aria-label="Filtro rápido">
                    <button type="button" class="btn btn-outline-secondary active filtro-part" data-filtro="todos" id="badge-total">
                        Todos ({{ $total }})
                    </button>
                    <button type="button" class="btn btn-outline-success filtro-part" data-filtro="s" id="badge-participam">
                        Participam ({{ $participam }})
                    </button>
                    <button type="button" class="btn btn-outline-danger filtro-part" data-filtro="n" id="badge-fora">
                        Fora ({{ $total - $participam }})
                    </button>
                </div>
            </div>
        </div>

        <div class="table-responsive tabela-participantes-wrap">
            <table class="table table-sm table-hover table-striped mb-0 tabela-participantes">
                <thead class="thead-light">
                    <tr>
                        <th>Nome do publicador(a)</th>
                        <th style="width:150px">Privilégio</th>
                        <th style="width:170px">Situação</th>
                        <th class="text-center" style="width:120px">Participa</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($publicadores as $p)
                    <tr data-participa="{{ $p->disp_participa === 's' ? 's' : 'n' }}">
                        <td><strong>{{ $p->nome }}</strong></td>
                        <td>
                            @if ($p->fun === 'anc') Ancião
                            @elseif ($p->fun === 'sm') S. Ministerial
                            @else <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td>
                            @if ($p->inativo === 's')
                            <span class="badge badge-danger">Inativo</span>
                            @elseif ($p->inativo === 'i')
                            <span class="badge badge-warning">Irregular</span>
                            @else
                            <span class="badge badge-success">Ativo</span>
                            @endif
                            @if ($p->ativo !== 's')
                            <span class="badge badge-secondary" title="Liberar = Não (apenas acesso ao sistema)">sem acesso</span>
                            @endif
                        </td>
                        <td class="text-center">
                            <div class="custom-control custom-switch custom-switch-on-success custom-switch-off-danger">
                                <input type="checkbox" class="custom-control-input chk-part"
                                       id="part-{{ $p->id }}" data-id="{{ $p->id }}"
                                       {{ $p->disp_participa === 's' ? 'checked' : '' }}>
                                <label class="custom-control-label" for="part-{{ $p->id }}"></label>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4" class="text-center text-muted py-4">
                            Nenhum publicador encontrado{{ $busca !== '' ? ' para "' . $busca . '"' : '' }}.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@stop

@section('css')
@include('qlib.csslib')
<style>
.tabela-participantes-wrap { max-height: 68vh; overflow-y: auto; }
.tabela-participantes thead th { position: sticky; top: 0; z-index: 2; }
</style>
@stop

@section('js')
@include('qlib.jslib')
<script>
var CSRF = '{{ csrf_token() }}';
var URL_TOGGLE = '{{ route('displays.participante.toggle') }}';

function aviso(msg, erro) {
    var el = document.getElementById('toast-part');
    if (!el) {
        el = document.createElement('div');
        el.id = 'toast-part';
        el.style.cssText = 'position:fixed;right:16px;top:70px;z-index:99999;padding:10px 16px;border-radius:6px;color:#fff;font-weight:600;font-size:.86rem;box-shadow:0 2px 8px rgba(0,0,0,.25);transition:opacity .3s;max-width:320px;';
        document.body.appendChild(el);
    }
    el.style.background = erro ? '#c62828' : '#2e7d32';
    el.textContent = msg;
    el.style.opacity = '1';
    clearTimeout(el._t);
    el._t = setTimeout(function () { el.style.opacity = '0'; }, 2600);
}

var filtroAtual = 'todos';

function aplicarFiltro() {
    document.querySelectorAll('.tabela-participantes tbody tr[data-participa]').forEach(function (tr) {
        if (filtroAtual === 'todos' || tr.dataset.participa === filtroAtual) {
            tr.style.display = '';
        } else {
            tr.style.display = 'none';
        }
    });
}

function atualizaContadores() {
    var marcados = document.querySelectorAll('.chk-part:checked').length;
    var total = document.querySelectorAll('.chk-part').length;
    var bp = document.getElementById('badge-participam');
    var bf = document.getElementById('badge-fora');
    var bt = document.getElementById('badge-total');
    if (bt) bt.textContent = 'Todos (' + total + ')';
    if (bp) bp.textContent = 'Participam (' + marcados + ')';
    if (bf) bf.textContent = 'Fora (' + (total - marcados) + ')';
}

document.querySelectorAll('.filtro-part').forEach(function (btn) {
    btn.addEventListener('click', function () {
        document.querySelectorAll('.filtro-part').forEach(function (b) { b.classList.remove('active'); });
        this.classList.add('active');
        filtroAtual = this.dataset.filtro;
        aplicarFiltro();
    });
});

document.querySelectorAll('.chk-part').forEach(function (chk) {
    chk.addEventListener('change', function () {
        var el = this;
        var participar = el.checked ? 's' : 'n';
        el.disabled = true;
        fetch(URL_TOGGLE, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': CSRF
            },
            body: JSON.stringify({ id: el.dataset.id, participar: participar })
        })
        .then(function (r) { return r.json(); })
        .then(function (res) {
            el.disabled = false;
            if (!res.exec) {
                el.checked = !el.checked;
                aviso(res.mens || 'Erro ao salvar', true);
                return;
            }
            aviso(res.mens);
            var tr = el.closest('tr');
            if (tr) tr.dataset.participa = participar;
            atualizaContadores();
            aplicarFiltro();
        })
        .catch(function () {
            el.disabled = false;
            el.checked = !el.checked;
            aviso('Falha de conexão. Tente novamente.', true);
        });
    });
});
</script>
@stop
