@extends('adminlte::page')
@include('title')

@section('content_header')
<div class="row mb-2">
    <div class="col-sm-6">
        <h1 class="m-0 tit-sep">{{ $titulo }}</h1>
    </div>
    <div class="col-sm-6 text-right">
        <a href="{{ route('displays.index') }}" class="btn btn-default btn-sm">
            <i class="fas fa-arrow-left"></i> Voltar
        </a>
    </div>
</div>
@stop

@section('content')
<div class="card card-primary">
    <form method="POST"
          action="{{ $display ? route('displays.update', ['id' => $display->id]) : route('displays.store') }}">
        @csrf
        @if ($display) @method('PUT') @endif

        <div class="card-body">
            @if (isset($errors) && $errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach
                </ul>
            </div>
            @endif

            <div class="form-row">
                <div class="form-group col-md-4">
                    <label for="nome"><strong>Nome</strong> <span class="text-danger">*</span></label>
                    <input type="text" name="nome" id="nome" class="form-control" required
                           maxlength="100" placeholder="ex: Cascatinha"
                           value="{{ old('nome', $display->nome ?? '') }}">
                </div>
                <div class="form-group col-md-5">
                    <label for="local"><strong>Local / referência</strong></label>
                    <input type="text" name="local" id="local" class="form-control"
                           maxlength="150" placeholder="ex: FRANK TELHAS"
                           value="{{ old('local', $display->local ?? '') }}">
                </div>
                <div class="form-group col-md-3">
                    <label for="ativo"><strong>Status</strong></label>
                    <select name="ativo" id="ativo" class="form-control">
                        <option value="s" {{ old('ativo', $display->ativo ?? 's') === 's' ? 'selected' : '' }}>Ativo</option>
                        <option value="n" {{ old('ativo', $display->ativo ?? 's') === 'n' ? 'selected' : '' }}>Inativo</option>
                    </select>
                </div>
            </div>

            <hr>
            <label><strong>Turnos do dia</strong> <span class="text-danger">*</span>
                <small class="text-muted">(horários exibidos como colunas no calendário)</small>
            </label>

            <div id="lista-turnos">
                @php
                    $turnosVelhos = old('turnos');
                    if ($turnosVelhos === null) {
                        $turnosVelhos = $display ? array_column($display->turnos(), 'label') : ['', ''];
                    }
                @endphp
                @foreach ($turnosVelhos as $i => $label)
                <div class="input-group mb-2 turno-linha">
                    <div class="input-group-prepend">
                        <span class="input-group-text bg-light text-muted">{{ $i + 1 }}</span>
                    </div>
                    <input type="text" name="turnos[]" class="form-control" maxlength="100"
                           placeholder="ex: 08:30 às 10:30h" value="{{ $label }}">
                    <div class="input-group-append">
                        <button type="button" class="btn btn-outline-danger btn-remover" title="Remover turno">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
                @endforeach
            </div>

            <button type="button" id="add-turno" class="btn btn-outline-success btn-sm">
                <i class="fas fa-plus"></i> Adicionar turno
            </button>

            <hr>
            <div class="form-group">
                <label for="rodape"><strong>Rodapé da planilha</strong>
                    <small class="text-muted">(opcional, ex: "Alterações enviar até o dia 20.")</small>
                </label>
                <input type="text" name="rodape" id="rodape" class="form-control" maxlength="255"
                       placeholder="Alterações enviar até o dia 20."
                       value="{{ old('rodape', $display ? $display->rodape() : '') }}">
            </div>
        </div>

        <div class="card-footer text-right">
            <a href="{{ route('displays.index') }}" class="btn btn-default">Cancelar</a>
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save"></i> {{ $display ? 'Atualizar' : 'Cadastrar' }}
            </button>
        </div>
    </form>
</div>
@stop

@section('css')
@include('qlib.csslib')
<style>
    .tit-sep { font-weight: bold; text-transform: uppercase; }
    .turno-linha .input-group-text { min-width: 38px; justify-content: center; }
</style>
@stop

@section('js')
@include('qlib.jslib')
<script>
$(function () {
    // Adiciona nova linha de turno
    $('#add-turno').on('click', function () {
        var n = $('#lista-turnos .turno-linha').length + 1;
        var html = '<div class="input-group mb-2 turno-linha">' +
            '<div class="input-group-prepend"><span class="input-group-text bg-light text-muted">' + n + '</span></div>' +
            '<input type="text" name="turnos[]" class="form-control" maxlength="100" placeholder="ex: 13 às 15h">' +
            '<div class="input-group-append"><button type="button" class="btn btn-outline-danger btn-remover" title="Remover turno">' +
            '<i class="fas fa-times"></i></button></div></div>';
        $('#lista-turnos').append(html);
        $('#lista-turnos .turno-linha:last input').trigger('focus');
    });

    // Remove linha de turno (não deixa ficar sem nenhuma)
    $(document).on('click', '.btn-remover', function () {
        if ($('#lista-turnos .turno-linha').length <= 1) {
            alerta('O display precisa de pelo menos um turno.', 'msg-turno', 'Atenção');
            return;
        }
        $(this).closest('.turno-linha').remove();
        renumeraTurnos();
    });

    function renumeraTurnos() {
        $('#lista-turnos .turno-linha').each(function (i) {
            $(this).find('.input-group-text').text(i + 1);
        });
    }

    // Validação antes de enviar: pelo menos um turno preenchido
    $('form').on('submit', function (e) {
        var temTurno = false;
        $('#lista-turnos input[name="turnos[]"]').each(function () {
            if ($.trim($(this).val()) !== '') temTurno = true;
        });
        if (!temTurno) {
            e.preventDefault();
            alerta('Informe ao menos um turno.', 'msg-turno', 'Atenção');
        }
    });
});
</script>
@stop
