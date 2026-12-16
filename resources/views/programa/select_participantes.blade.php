@php
    $nome_select = 'Selecionar Participante';
    $id_m = str_replace('[', '_', $name);
    $id_m = str_replace(']', '', $id_m);
    $post_type = request()->segment(1);
    $btn_troca = '';
    $btn_remove = '';
    $btn_edit_paticipante = '';
    $btn_envia = '';
    $id_parte = isset($designacao['id']) ? $designacao['id'] : 0;
    if(isset($arr[@$value])){
        $nome_select = $arr[@$value] . ' ';
        $btn_troca = '<button type="button" title="'.__('Trocar com outro participante').'" onclick="trocar_designado(this,\''.@$id_m.'\',\''.$name.'\');" class="btn btn-default btn-sm btn-troca"><i class="fa fa-refresh"></i></button>';
        $btn_remove = '<button type="button" title="'.__('Remover designado').'" onclick="remove_designado(\''.@$id_m.'\',\''.$name.'\');" class="btn btn-default btn-sm"><i class="fa fa-trash"></i></button>';
        $btn_edit_paticipante = '<button type="button" title="'.__('Editar participante').'" onclick="edit_designado(\''.@$value.'\');" class="btn btn-default btn-sm"><i class="fa fa-user"></i></button>';
        $btn_envia = '<button type="button" title="'.__('Enviar designação para whatsapp').'" onclick="gerar_link_envia(\''.$id_parte.'\')" class="btn btn-default btn-sm"><i class="fa-brands fa-whatsapp"></i></button>';
    }
@endphp
<div class="modal fade" id="{{$id_m}}" tabindex="-1" role="dialog" aria-labelledby="modelTitle{{$id_m}}" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-full-mobile" role="document">
        <div class="modal-content">
                <div class="modal-header">
                        <h5 class="modal-title">Modal title</h5>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                    </div>
            <div class="modal-body">
                <div class="container-fluid">
                    <div class="row">
                        <div class="col-md-12" id="b-{{$id_m}}">
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Fechar</button>
            </div>
        </div>
    </div>
</div>
<input type="hidden" name="{{$name}}" value="{{$value}}" /><br>
<a href="javascript:void(0)" data-toggle="modal" data-target="#{{$id_m}}" data-tipo="{{$tipo}}" data-post_type="{{$post_type}}" onclick="select_parcipante(this);" data-extensso="{{@$data_extensso}}" data-id="{{$id_parte}}" class="underline" data-campo="{{$name}}"> {!!$nome_select!!} </a>&nbsp;
{!!$btn_troca!!}
{!!$btn_edit_paticipante!!}
{!!$btn_remove!!}
{!!$btn_envia!!}

