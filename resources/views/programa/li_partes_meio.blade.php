@if(isset($designacao['id_designacao']) && $designacao['id_designacao']!=28)
<li class="list-group-item" id="{{$v1}}_{{$k_sessao}}_{{$ordem}}" data-li_id="{{@$designacao['id']}}">
    @php
        $name = 'des2['.$v1.'][partes][' . $k_sessao . '][' . $ordem . ']';
        $token = !empty($designacao['token']) ? $designacao['token'] : uniqid();
        $ehSomVideo = \App\Http\Controllers\admin\designaController::isSomVideo(@$designacao['id_designacao']);
    @endphp
    {{-- {{dd($designacao,$name)}} --}}
    <div class="row">
        <input type="hidden" name="{{$name.'[token]'}}" inp="token" value="{{$token}}">
        <input type="hidden" name="{{$name.'[id]'}}" value="{{@$designacao['id']}}">
        <input type="hidden" name="{{$name.'[ordem]'}}" value="{{$ordem}}">
        @can('is_dev')
            <div class="" style="position: absolute;right: 10px;top: 2px;">
                <small>
                    #{{$designacao['id']}}&nbsp;
                </small>
            </div>
        @endcan
        <div class="col-md-2">
            <label>Numero</label>
            <input type="number" value="{{@$designacao['numero']}}" class="form-control" name="{{$name.'[numero]'}}" id="">
        </div>

        <div class="col-md-4">
            <label>Designação</label>
            @include('programa.select_designacao',[
                'arr' => $config['conf']['arr_desiganacao'],
                'name' => $name.'[id_designacao]',
                'value'=>@$designacao['id_designacao'],
            ])
        </div>
        <div class="col-md-5">
            <label class="lbl-nome">{{ $ehSomVideo ? 'Meio de semana' : 'Nome' }}</label>
            {{-- <input type="text" class="form-control" value="{{@$designacao['config']['nome_designado']}}" name="{{$name.'[nome_designado]'}}" id=""> --}}
            @include('programa.select_participantes',[
                'arr' => $arr_participantes,
                'name' => $name.'[id_designado]',
                'data_extensso' => App\Qlib\Qlib::dataExtensso($v1),
                'value'=>@$designacao['id_designado'],
                'tipo'=>'id_designado',
            ])
        </div>
        <div class="col-md-1 text-right pt-3 mt-3">
            <button type="button" onclick="remove_designacao('{{@$designacao['id']}}');" class="btn btn-danger btn-block"><i class="fas fa-times"></i></button>
        </div>

        <div class="row w-100 mr-0 ml-0">
            @if($k_sessao!='tesouros' && $k_sessao!='inicio' && $k_sessao!='vida' && !\App\Http\Controllers\admin\designaController::parteSemAjudante(@$designacao['id_designacao']))
                <div class="col-md-4 d-ajudante">
                        <label class="lbl-ajudante">{{ $ehSomVideo ? 'Fim de semana' : 'Ajudante' }}</label>
                        @include('programa.select_participantes',[
                            'arr' => $arr_participantes,
                            'name' => $name.'[id_ajudante]',
                            'data_extensso' => App\Qlib\Qlib::dataExtensso($v1),
                            'value'=>@$designacao['id_ajudante'],
                            'tipo'=>'id_ajudante',
                            'dados'=>@$designacao,
                        ])
                </div>
            @endif
            <div class="col-md-8">
                <label for="tema">Tema</label>
                <input class="form-control" type="text" name="{{$name}}[obs]" value="{{@$designacao['obs']}}" id="">
            </div>
        </div>
    </div>
</li>
@endif
