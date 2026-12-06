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
        <p class="text-muted small mb-2">
            A trava do arranjo é o interruptor <strong>Participa</strong>. Quem estiver com ele
            desligado <strong>não</strong> aparece nas listas de atribuição do calendário,
            <strong>não</strong> entra no preenchimento automático (inclusive recorrências), <strong>não</strong>
            recebe link de disponibilidade e, se abrir o link antigo, vê o calendário somente para leitura.
            Já atribuído em alguma célula? Ao salvar a célula ele será removido.
            Publicadores <strong>inativos</strong> não aparecem na lista; o selo
            <span class="badge badge-secondary">sem acesso</span> apenas indica que o cadastro está com
            <strong>Liberar = Não</strong> (acesso ao sistema) e não impede o arranjo.
        </p>

        @if (($ocultos ?? 0) > 0)
        <div class="alert alert-light border small py-2 mb-3">
            <i class="fas fa-eye-slash text-muted"></i>
            <strong>{{ $ocultos }}</strong> cadastro(s) <strong>inativo(s)</strong>
            não aparecem nesta tela.
        </div>
        @endif

        <div class="row mb-3">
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
                <span class="badge badge-success" id="badge-participam">{{ $participam }} participam</span>
                <span class="badge badge-secondary" id="badge-fora">{{ $total - $participam }} fora</span>
                <span class="badge badge-light border">total {{ $total }}</span>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-sm table-hover table-striped mb-0">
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
                    <tr>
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

@section('js')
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

function atualizaContadores() {
    var marcados = document.querySelectorAll('.chk-part:checked').length;
    var total = document.querySelectorAll('.chk-part').length;
    var bp = document.getElementById('badge-participam');
    var bf = document.getElementById('badge-fora');
    if (bp) bp.textContent = marcados + ' participam';
    if (bf) bf.textContent = (total - marcados) + ' fora';
}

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
            atualizaContadores();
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
