@php
    $aceita = isset($dados['value']['designacao']['aceita']) ? $dados['value']['designacao']['aceita'] : [];
    $designacao_cfg = isset($dados['value']['designacao']) && is_array($dados['value']['designacao']) ? $dados['value']['designacao'] : [];
    $tipoDesigancao = isset($dados['tipoDesigancao']) ? $dados['tipoDesigancao'] : [];
    $d = isset($dados['d'])?$dados['d'] : [];
    $partes_fim_semana = isset($dados['partes_fim_semana'])?$dados['partes_fim_semana'] : [];
    $genero = isset($d['genero']) ? $d['genero'] : '';
    $intervalo_opcs = [0=>'Sem intervalo', 1=>'1 mês', 2=>'2 meses', 3=>'3 meses', 4=>'4 meses'];
    if ($genero === 'f') {
        // Irmãs: intervalo mínimo de 1 mês em todas as designações visíveis.
        unset($intervalo_opcs[0]);
    }
    $historico = isset($dados['historico']) ? $dados['historico'] : [];
    $id_publicador = isset($d['id']) ? (int)$d['id'] : 0;
    $sessoes_label = [
        'inicio' => 'Início',
        'tesouros' => 'Tesouros da Bíblia',
        'ministerio' => 'Ministério',
        'vida' => 'Vida Cristã',
        'final' => 'Final',
    ];
    $dias_semana = ['Dom','Seg','Ter','Qua','Qui','Sex','Sáb'];
@endphp
<div class="row">
    <div class="col-md-6">
        <div class="card card-secondary">
            <div class="card-header">
                {{__('Designação de meio de semana')}}
            </div>
            <div class="card-body">
                <small>
                    {{__('Designações aceitas por este participante')}}
                </small>
                @if (isset($tipoDesigancao) && is_object($tipoDesigancao))
                    <table class="table table-hover">
                        <thead>
                                <tr>
                                    <th>#</th>
                                    <th>{{__('Designação')}}</th>
                                    <th>{{__('Intervalo')}}</th>
                                    {{-- <th>{{__('Sala')}}</th> --}}
                                </tr>
                        </thead>
                        <tbody>
                            @foreach ($_GET["tipoDesignacao"] as $k=>$v)
                                @php
                                    $checked = false;
                                    if(in_array($v->id,$aceita)){
                                        $checked = 'checked';
                                    }
                                @endphp
                                <tr>
                                    <td><input type="checkbox" {{$checked}} name="config[designacao][aceita][]" value="{{$v->id}}" id="aceita_{{$v->id}}"></td>
                                    <td>{{$v->nome}}</td>
                                    <td>
                                        @php
                                            $int_tem = isset($designacao_cfg['intervalo_'.$v->id]);
                                            $int_sel = $int_tem ? (int)$designacao_cfg['intervalo_'.$v->id] : 0;
                                            if ($genero === 'm' && !$int_tem) { $int_sel = 4; }
                                            if ($genero === 'f' && $int_sel < 1) { $int_sel = 1; }
                                        @endphp
                                        <select name="config[designacao][intervalo_{{$v->id}}]" id="intervalo_{{$v->id}}" class="form-control form-control-sm" title="Intervalo mínimo entre duas execuções desta parte">
                                            @foreach ($intervalo_opcs as $ik=>$il)
                                                <option value="{{$ik}}" @if($int_sel===$ik) selected @endif>{{$il}}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    {{-- <td>{{__('Sala')}}</td> --}}
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>
    </div>
    @if ($genero=='m')
        <div class="col-md-6">
            <div class="card card-primary">
                <div class="card-header">
                    {{__('Designação de meio de fim de semana')}}
                </div>
                <div class="card-body">
                    <small>
                        {{__('Designações aceitas por este participante')}}
                    </small>

                    @if (isset($partes_fim_semana) && is_array($partes_fim_semana))
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>{{__('Designação')}}</th>
                                    <th>{{__('Intervalo')}}</th>
                                    {{-- <th>{{__('Sala')}}</th> --}}
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($partes_fim_semana as $id=>$vsf)
                                    @php
                                        $checked = false;
                                        if(in_array($id,$aceita)){
                                            $checked = 'checked';
                                        }
                                    @endphp
                                <tr>
                                    <td><input type="checkbox" {{$checked}} name="config[designacao][aceita][]" value="{{$id}}" id="aceita_{{$id}}"></td>
                                    <td>{{$vsf}}</td>
                                    <td>
                                        @php
                                            $int_tem = isset($designacao_cfg['intervalo_'.$id]);
                                            $int_sel = $int_tem ? (int)$designacao_cfg['intervalo_'.$id] : 0;
                                            if ($genero === 'm' && !$int_tem) { $int_sel = 4; }
                                        @endphp
                                        <select name="config[designacao][intervalo_{{$id}}]" id="intervalo_{{$id}}" class="form-control form-control-sm" title="Intervalo mínimo entre duas execuções desta parte">
                                            @foreach ($intervalo_opcs as $ik=>$il)
                                                <option value="{{$ik}}" @if($int_sel===$ik) selected @endif>{{$il}}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </div>
            </div>
        </div>
    @endif
</div>

<div class="row mt-3">
    <div class="col-12">
        <div class="card card-outline card-info">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-history mr-1"></i>
                    {{__('Histórico de designações')}}
                    @if(count($historico))
                        <span class="badge badge-info ml-1" title="{{ count($historico) }} {{__('designações')}}">{{ count($historico) }}</span>
                    @endif
                </h3>
                <div class="card-tools">
                    <button type="button" class="btn btn-tool" data-card-widget="collapse" title="{{__('Recolher')}}">
                        <i class="fas fa-minus"></i>
                    </button>
                </div>
            </div>
            <div class="card-body">
                @if(count($historico))
                    <div class="form-group mb-2">
                        <input type="text" id="filtro-hist-{{ $id_publicador }}" class="form-control form-control-sm" placeholder="{{__('Filtrar por data, parte, reunião, observação...')}}" autocomplete="off" onkeydown="if(event.key === 'Enter'){ event.preventDefault(); }">
                    </div>
                    <div class="table-responsive" style="max-height: 430px; overflow-y: auto;">
                        <table class="table table-sm table-striped table-hover mb-0" id="hist-design-{{ $id_publicador }}">
                            <thead class="thead-light" style="position: sticky; top: 0; z-index: 2;">
                                <tr>
                                    <th style="width: 100px;">{{__('Data')}}</th>
                                    <th style="width: 135px;">{{__('Reunião')}}</th>
                                    <th>{{__('Parte / observação')}}</th>
                                    <th style="width: 90px;">{{__('Papel')}}</th>
                                    <th style="width: 55px;" class="text-center">{{__('Nº')}}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($historico as $item)
                                    @php
                                        $dt = \Carbon\Carbon::parse($item->data);
                                        $ehFuturo = $dt->isFuture();
                                        $ehTitular = ((int)$item->id_designado === (int)$id_publicador);
                                        $sessao_label = !empty($item->sessao) ? ($sessoes_label[$item->sessao] ?? $item->sessao) : '';
                                    @endphp
                                    <tr class="{{ $ehFuturo ? 'table-warning' : '' }}">
                                        <td class="text-nowrap">
                                            <div>{{ $dt->format('d/m/Y') }}</div>
                                            <small class="text-muted">{{ $dias_semana[$dt->dayOfWeek] ?? '' }}</small>
                                            @if($ehFuturo)
                                                <span class="badge badge-warning ml-1">{{__('futuro')}}</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if($item->post_type === 'fim-semana')
                                                <span class="badge badge-primary">{{__('Fim de semana')}}</span>
                                            @elseif($item->post_type === 'meio-semana')
                                                <span class="badge badge-info">{{__('Meio de semana')}}</span>
                                            @else
                                                <span class="badge badge-light">{{ $item->post_type }}</span>
                                            @endif
                                        </td>
                                        <td>
                                            <div><strong>{{ $item->parte }}</strong></div>
                                            @if($sessao_label)
                                                <small class="text-muted">{{ $sessao_label }}</small>
                                            @endif
                                            @if(!empty($item->obs))
                                                <div class="small text-muted text-truncate d-block" style="max-width: 520px;" title="{{ $item->obs }}">
                                                    {{ \Illuminate\Support\Str::limit($item->obs, 110) }}
                                                </div>
                                            @endif
                                        </td>
                                        <td>
                                            @if($ehTitular)
                                                <span class="badge badge-primary">{{__('Titular')}}</span>
                                            @else
                                                <span class="badge badge-secondary">{{__('Ajudante')}}</span>
                                            @endif
                                        </td>
                                        <td class="text-center">{{ $item->numero ?: '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="text-muted mb-0">{{__('Nenhuma designação registrada para este participante.')}}</p>
                @endif
            </div>
        </div>
    </div>
</div>
@if(count($historico))
<script>
(function(){
    var inp = document.getElementById('filtro-hist-{{ $id_publicador }}');
    var tbl = document.getElementById('hist-design-{{ $id_publicador }}');
    if(!inp || !tbl || !tbl.tBodies.length){ return; }
    inp.addEventListener('input', function(){
        var q = (this.value || '').toLowerCase().trim();
        var rows = tbl.tBodies[0].rows;
        for(var i = 0; i < rows.length; i++){
            rows[i].style.display = (q === '' || rows[i].innerText.toLowerCase().indexOf(q) !== -1) ? '' : 'none';
        }
    });
})();
</script>
@endif
