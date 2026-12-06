@extends('adminlte::page')
@include('title')

@section('content_header')
<div class="row mb-2">
    <div class="col-sm-6">
        <h1 class="m-0 tit-sep">Displays</h1>
    </div>
    <div class="col-sm-6 text-right">
        <a href="{{ route('displays.participantes') }}" class="btn btn-outline-primary btn-sm" title="Quem pode participar dos displays">
            <i class="fas fa-user-check"></i> Participantes
        </a>
        <form action="{{ route('displays.modelo') }}" method="POST" class="d-inline"
              onsubmit="return confirm('Criar os displays do modelo padrão (Teixeiras e Cascatinha) com nome, local e turnos? Displays já existentes não são duplicados.');">
            @csrf
            <button class="btn btn-outline-success btn-sm" title="Cria os 2 displays-base de uma vez">
                <i class="fas fa-bolt"></i> Início rápido (modelo padrão)
            </button>
        </form>
        <a href="{{ route('displays.create') }}" class="btn btn-success btn-sm">
            <i class="fas fa-plus"></i> Novo display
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
<div class="card">
    <div class="card-body table-responsive p-0">
        <table class="table table-hover table-sm mb-0">
            <thead>
                <tr>
                    <th style="width:22%">Nome</th>
                    <th>Local</th>
                    <th>Turnos</th>
                    <th class="text-center" style="width:15%">Ações</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($displays as $d)
                <tr>
                    <td><strong>{{ $d->nome }}</strong></td>
                    <td>{{ $d->local ?: '—' }}</td>
                    <td>
                        @foreach ($d->turnos() as $t)
                            <span class="badge badge-info mr-1">{{ $t['label'] }}</span>
                        @endforeach
                        @if (!count($d->turnos()))
                            <span class="text-muted">sem turnos</span>
                        @endif
                    </td>
                    <td class="text-center">
                        <a href="{{ route('displays.calendario', ['id' => $d->id]) }}"
                           class="btn btn-primary btn-xs" title="Calendário">
                            <i class="fas fa-calendar"></i> Calendário
                        </a>
                        <a href="{{ route('displays.edit', ['id' => $d->id]) }}"
                           class="btn btn-default btn-xs" title="Editar">
                            <i class="fas fa-pen"></i>
                        </a>
                        <form action="{{ route('displays.destroy', ['id' => $d->id]) }}"
                              method="POST" style="display:inline"
                              onsubmit="return confirm('Excluir o display {{ $d->nome }}?');">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-danger btn-xs" title="Excluir">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="4" class="text-center text-muted py-4">
                        Nenhum display cadastrado.<br>
                        Use <strong>Início rápido (modelo padrão)</strong> para criar os displays base
                        (<strong>Teixeiras / Pq. da Lajinha</strong> e <strong>Cascatinha / FRANK TELHAS</strong>)
                        com nome, local e turnos — ou clique em "Novo display" para começar do zero.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card card-outline card-primary">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-link"></i> Disponibilidade dos publicadores</h3>
    </div>
    <div class="card-body py-2">
        <a href="{{ route('disponibilidade.index') }}" class="btn btn-outline-primary btn-sm">
            <i class="fas fa-calendar-check"></i> Gerenciar links e cobertura
        </a>
        <span class="text-muted ml-2">Envie o link pessoal de cada publicador para ele marcar os dias/turnos no celular.</span>
    </div>
</div>
@stop

@section('css')
@include('qlib.csslib')
<style>
    .tit-sep { font-weight: bold; text-transform: uppercase; }
    .btn-xs { padding: .15rem .4rem; font-size: .78rem; }
</style>
@stop

@section('js')
@include('qlib.jslib')
@stop
