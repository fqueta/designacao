<?php

namespace App\Http\Controllers;

use App\Http\Controllers\admin\designaController;
use App\Http\Controllers\admin\TagsController;
use stdClass;
use Illuminate\Http\Request;
use App\Qlib\Qlib;
use App\Models\User;
use App\Models\grupo;
use App\Models\Publicador;
use App\Models\Tag;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PublicadoresController extends Controller
{
    protected $user;
    public $routa;
    public $label;
    public $view;
    public function __construct(User $user)
    {
        // $this->middleware('auth');
        $this->user = $user;
        $this->routa = 'publicadores';
        $this->label = 'Publicador';
        $this->view = 'padrao';
    }
    public function queryPublicador($get=false,$config=false)
    {
        $ret = false;
        $get = isset($_GET) ? $_GET:[];
        $ano = date('Y');
        $mes = date('m');
        //$todasFamilias = Familia::where('excluido','=','n')->where('deletado','=','n');
        $config = [
            'limit'=>isset($get['limit']) ? $get['limit']: 150,
            'order'=>isset($get['order']) ? $get['order']: 'desc',
        ];

        $publicador =  Publicador::where('excluido','=','n')->where('deletado','=','n')->orderBy('id',$config['order']);
        //$publicador =  DB::table('publicadores')->where('excluido','=','n')->where('deletado','=','n')->orderBy('id',$config['order']);

        $publicador_totais = new stdClass;
        $campos = isset($_SESSION['campos_publicadores_exibe']) ? $_SESSION['campos_publicadores_exibe'] : $this->campos();
        $tituloTabela = 'Lista de todos cadastros';
        $arr_titulo = false;
        if(isset($get['term'])){
            //Autocomplete
            $get['filter']['nome'] = $get['term'];
        }
        if(isset($get['filter'])){
                $titulo_tab = false;
                $i = 0;
                foreach ($get['filter'] as $key => $value) {
                    if(!empty($value)){
                        if($key=='id'){
                            $publicador->where($key,'LIKE', $value);
                            $titulo_tab .= 'Todos com *'. $campos[$key]['label'] .'% = '.$value.'& ';
                            $arr_titulo[$campos[$key]['label']] = $value;
                        }else{
                            $publicador->where($key,'LIKE','%'. $value. '%');
                            if($campos[$key]['type']=='select'){
                                $value = $campos[$key]['arr_opc'][$value];
                            }
                            $arr_titulo[$campos[$key]['label']] = $value;
                            $titulo_tab .= 'Todos com *'. $campos[$key]['label'] .'% = '.$value.'& ';
                        }
                        $i++;
                    }
                }
                if($titulo_tab){
                    $tituloTabela = 'Lista de: &'.$titulo_tab;
                                //$arr_titulo = explode('&',$tituloTabela);
                }
                $fm = $publicador;
                if($config['limit']=='todos'){
                    $publicador = $publicador->get();
                }else{
                    $publicador = $publicador->paginate($config['limit']);
                }
        }else{
            $fm = $publicador;
            if($config['limit']=='todos'){
                $publicador = $publicador->get();
            }else{
                $publicador = $publicador->paginate($config['limit']);
            }
        }
        $publicador_totais->todos = $fm->count();
        $publicador_totais->esteMes = $fm->whereYear('created_at', '=', $ano)->whereMonth('created_at','=',$mes)->get()->count();
        $publicador_totais->ativos = $fm->where('ativo','=','s')->get()->count();
        $publicador_totais->inativos = $fm->where('ativo','=','n')->get()->count();
        $ret['publicador'] = $publicador;
        $ret['publicador_totais'] = $publicador_totais;
        $ret['arr_titulo'] = $arr_titulo;
        $ret['campos'] = $campos;
        $ret['config'] = $config;
        $ret['tituloTabela'] = $tituloTabela;
        $ret['config']['resumo'] = [
            'todos_registro'=>['label'=>'Todos cadastros','value'=>$publicador_totais->todos,'icon'=>'fas fa-calendar'],
            'todos_mes'=>['label'=>'Cadastros recentes','value'=>$publicador_totais->esteMes,'icon'=>'fas fa-calendar-times'],
            'todos_ativos'=>['label'=>'Cadastros ativos','value'=>$publicador_totais->ativos,'icon'=>'fas fa-check'],
            'todos_inativos'=>['label'=>'Cadastros inativos','value'=>$publicador_totais->inativos,'icon'=>'fas fa-archive'],
        ];
        return $ret;
    }
    public function queryPublicador2()
    {
        $meses = Qlib::Meses();
        $userLogado = Auth::user();
        $user = $userLogado->id;
        $campos = isset($_SESSION['campos_publicadores_exibe']) ? $_SESSION['campos_publicadores_exibe'] : $this->campos();
        if(isset($_GET['term'])){
            //Autocomplete
            $_GET['filter']['nome'] = $_GET['term'];
        }
        if(isset($_GET['filter'])){
            //Qlib::lib_print($campos);
            $compleSql="WHERE ativo='s'";
            //dd($_GET['filter']);
            foreach ($_GET['filter'] as $key => $valor) {
                $key = str_replace('[','',$key);
                if(is_array($valor)){
                    $compleOr = false;
                    $i=0;
                    foreach ($valor as $k => $v) {
                        if($i==0){
                            $or = ' AND (';
                            $and = false;
                        }else{
                            $or = false;
                            $and = 'OR';
                        }
                        if($key=='priv'){
                            $campo_bus = 'pioneiro';
                        }elseif($key=='func'){
                            $campo_bus = 'fun';
                        }
                        if($k==0 && $key=='priv'){
                            $compleOr .="$or $and $campo_bus=''";
                            $i++;
                        }elseif($key=='tags'){
                            $compleOr .="$or $and $key LIKE '%\"$v\"%'";
                            $i++;
                        }else{
                            $compleOr .="$or $and $campo_bus='$v'";
                            $i++;
                        }
                    }
                    if($compleOr){
                        $compleOr .= ')';
                    }
                    $compleSql .= $compleOr;
                }else{
                    /*
                    if(isset($campos[$key]['type']) && $campos[$key]['type']=='select'){
                        $arr_titulo[$campos[$key]['label']] = isset($campos[$key]['arr_opc'][$valor])?$campos[$key]['arr_opc'][$valor]:false;
                    }else{
                        $arr_titulo[$campos[$key]['label']]=$valor;
                    }*/
                    if($key=='inativo'&&$valor!=''){
                        $compleSql .=" AND inativo='$valor'";
                    }elseif($key=='id_grupo'&&$valor!=''){
                        $compleSql .=" AND id_grupo='$valor'";
                    }else{
                        if(!empty($valor))
                        $compleSql .=" AND $key LIKE '%$valor%'";
                    }
                }
            }


        }else{
            //$usuarios = usuario::OrderBy('nome','asc')->get();
            $compleSql = false;
        }
        $sql = "SELECT * FROM publicadores $compleSql ORDER BY nome ASC";
        $usuarios = DB::select($sql);
        //Verificação de envio de relatorio
        // if($usuarios){
        //     $GerenciarRelatorios = new GerenciarRelatorios($this->user);
        //     foreach ($usuarios as $k => $val) {
        //         if(isset($val->config)){
        //             $val->config=Qlib::lib_json_array($val->config);
        //         }
        //         $usuarios[$k]->relatorio = $GerenciarRelatorios->verificarRelatorioMensal(['id_publicador'=>$val->id]);
        //         $usuarios[$k]->compilado = $GerenciarRelatorios->verificarRelatorioMensal(['id_publicador'=>$val->id,'tipo'=>'compilado']);
        //         if($usuarios[$k]->compilado){
        //             $usuarios[$k]->class = 'text-success';
        //             $usuarios[$k]->status = 'Compilado';
        //         }elseif($usuarios[$k]->relatorio){
        //             $usuarios[$k]->class = 'text-warning';
        //             $usuarios[$k]->status = 'Enviado';
        //         }else{
        //             $usuarios[$k]->status = 'Pendente';
        //             $usuarios[$k]->class = 'text-danger';
        //         }
        //         if(!empty($val->tags) && $val->tags!='[]'){
        //             $arr_tags = Qlib::lib_json_array($val->tags);
        //             $ta_html = false;
        //             $tm = '<span class="badge badge-primary">{tag}</span> ';
        //             foreach ($arr_tags as $kt => $vt) {
        //                 if(isset($campos['tags[]']['arr_opc'])){
        //                     $vt = $campos['tags[]']['arr_opc'][$vt];
        //                 }
        //                 $ta_html .= str_replace('{tag}',$vt,$tm);
        //             }
        //             $usuarios[$k]->tags_html = $ta_html;
        //         }else{
        //             $usuarios[$k]->tags_html = false;
        //         }
        //     }
        // }
        $grupos = grupo::all();
        $title = 'Todos os publicadores';
        $titulo = $title;
        //dd($usuarios);
        $view = isset($_GET['view']) ? $_GET['view'] : 'index';
        $dt = Qlib::anoTeocratico();
        $mes_atual = isset($_GET['m']) ? $_GET['m'] : $dt['mes'];
        $ano = isset($_GET['ano']) ? $_GET['ano'] : $dt['ano'];
        $mes = $mes_atual;
        // if($mes == '01'){
        //     $mes = '12';
        //     $ano = (date('Y') - 1);
        // }else{
        //     $mes--;
        // }
        // $controllerRelatorio = new GerenciarRelatorios($this->user);
        // $id_grupo = isset($_GET['fil']['id_grupo'])?$_GET['fil']['id_grupo']:false;
        // $estatisticas = $controllerRelatorio->estatisticas($mes,$ano,$id_grupo);
        $ret['publicador'] = $usuarios;
        $ret['grupos'] = $grupos;
        $ret['campos'] = $campos;
        return $ret;
    }
    //Metodo para montar um array contendo os ddi que estão na api do aeroclubejf
    public function get_ddi(){
        $ret = false;
        $link_ddi = 'https://api.aeroclubejf.com.br/api/ddi';
		$js_ddi = file_get_contents($link_ddi);
		$ret = Qlib::lib_json_array($js_ddi);
        return $ret;
    }
    /**
     * Metodo para gerar um select de ddi
     * @return string $input_ddi em html
     */
    public function ger_select_ddi($config=false){
        $arr_ddi = $this->get_ddi();
        $label = isset($config['label']) ? $config['label'] : '';
        $dados = isset($config['dados']) ? $config['dados'] : [];
        $ddi = isset($dados['config']['ddi']) ? $dados['config']['ddi'] : 55;
        $telefonezap = isset($dados['config']['telefonezap']) ? $dados['config']['telefonezap'] : '';
        $tmsel1 = '<select name="{name}" class="{class}" {event} id="{id}">{option}</select>';
		$tmsel2 = '<option value="{value}" {selected}>{option_label}</option>';
        $class_form = 'form-control';
		if($arr_ddi && is_array($arr_ddi)){
            // self::lib_print($arr_ddi);
            if($tmsel1 && $tmsel2){
                $opt = false;
                foreach ($arr_ddi as $ki => $vi) {
                    $opt .= str_replace('{value}',$vi['ddi'],$tmsel2);
                    $option_label = $vi['pais'].' +'.$vi['ddi'];
                    $selected = false;
                    if($vi['ddi']==$ddi){
                        $selected = 'selected';
                    }
                    $opt = str_replace('{option_label}',$option_label,$opt);
                    $opt = str_replace('{selected}',$selected,$opt);
                }
            }
            $input_zap = str_replace('{option}',$opt,$tmsel1);
            $input_zap = str_replace('{name}','config[ddi]',$input_zap);
            $input_zap = str_replace('{id}','ddi',$input_zap);
            $cont_tel = '<input type="tel" value="'.$telefonezap.'" name="config[telefonezap]" required onblur="mask(this,clientes_mascaraTelefone);" onkeypress="mask(this,clientes_mascaraTelefone);" class="form-control" placeholder="Whatsapp" />';
            $tms = '<div class="row"><div class="col-12"><label>'.$label.'</label></div><div class="col-3 pr-0">{cont_ddi}</div><div class="col-9 pl-0">{cont_tel}</div></div>';
            $input_zap = str_replace('{cont_ddi}',$input_zap,$tms);
            $input_zap = str_replace('{cont_tel}',$cont_tel,$input_zap);
            $input_zap = str_replace('{class}',$class_form,$input_zap);
            $input_zap = str_replace('{event}','',$input_zap);
        }else{
            $input_zap = false;
        }
        return $input_zap;
    }
    public function campos($dados=false,$tipoDesigancao=false){
        $telddi = $this->ger_select_ddi([
            'label' => 'Celular',
            'dados' => $dados,
        ]);
        $ddi = isset($dados['config']['ddi']) ? $dados['config']['ddi'] : '';
        $telefonezap = isset($dados['config']['telefonezap']) ? $dados['config']['telefonezap'] : '';

        $telddi_show = '<div class="col-12"><label>Celular:</label> '.$ddi.''.$telefonezap.'</div>';
        $partes_fim_semana = (new designaController)->get_partes_fim_semana();
        // Histórico completo (somente na edição, quando há id).
        $historico = !empty($dados['id']) ? $this->historicoDesignacoes($dados['id']) : collect();
        return [
            'id'=>['label'=>'Id','active'=>true,'type'=>'hidden','exibe_busca'=>'d-none','event'=>'','tam'=>'2'],
            'token'=>['label'=>'token','active'=>false,'type'=>'hidden','exibe_busca'=>'d-none','event'=>'','tam'=>'2'],
            'nome'=>['label'=>'Nome do Publicador(a)','active'=>true,'placeholder'=>'Ex.: Jonh Bar','type'=>'text','exibe_busca'=>'d-none','event'=>'','tam'=>'12'],
            // 'endereco'=>['label'=>'Endereço Completo','active'=>false,'placeholder'=>'Ex.: Rua Almir Sathler 01 Ap 25 N18 Teixeiras','type'=>'text','exibe_busca'=>'d-block','event'=>'','tam'=>'12'],
            // 'data_nasci'=>['label'=>'Data de nascimento','cp_busca'=>'','active'=>false,'type'=>'date','tam'=>'3','exibe_busca'=>'d-none','event'=>''],
            // 'data_batismo'=>['label'=>'Data de batismo','cp_busca'=>'','active'=>false,'type'=>'date','tam'=>'3','exibe_busca'=>'d-none','event'=>''],
            'telddi'=>['label'=>'Telefone com ddi','active'=>false,'tam'=>'9','script'=>$telddi,'script_show'=>$telddi_show,'type'=>'html_script','class_div'=>''],
            // 'tel'=>['label'=>'Telefone','active'=>true,'type'=>'tel','tam'=>'3','exibe_busca'=>'d-none','event'=>'onblur=mask(this,clientes_mascaraTelefone); onkeypress=mask(this,clientes_mascaraTelefone);'],
            'genero'=>[
                'label'=>'Sexo',
                'active'=>false,
                'type'=>'select',
                'arr_opc'=>['m'=>'Masculino','f'=>'Feminino'],
                'event'=>'',
                'tam'=>'3',
                'exibe_busca'=>true,
                'option_select'=>false,
                'class'=>'',
            ],
            // 'inativo'=>[
            //     'label'=>'Situação',
            //     'active'=>false,
            //     'type'=>'select',
            //     //'arr_opc'=>['n'=>'Ativo','s'=>'Inativo','i'=>'Inrregular'],
            //     'arr_opc'=>['n'=>'Ativo','s'=>'Inativo'],
            //     'event'=>'',
            //     'tam'=>'3',
            //     'exibe_busca'=>true,
            //     'option_select'=>false,
            //     'class'=>'',
            // ],
            // 'id_grupo'=>[
            //     'label'=>'Grupo de campo',
            //     'active'=>false,
            //     'type'=>'select',
            //     'arr_opc'=>Qlib::sql_array("SELECT id,grupo FROM grupos WHERE ativo='s'",'grupo','id'),
            //     'event'=>'',
            //     'tam'=>'3',
            //     'exibe_busca'=>true,
            //     'option_select'=>false,
            //     'class'=>'',
            // ],
            // 'pioneiro'=>[
            //     'label'=>'Privilêgio',
            //     'active'=>true,
            //     'type'=>'select',
            //     'arr_opc'=>['p'=>'Publicador','pa'=>'P.Auxiliar','pr'=>'P.Regular',],
            //     'event'=>'',
            //     'tam'=>'3',
            //     'exibe_busca'=>true,
            //     'option_select'=>false,
            //     'class'=>'',
            // ],
            'fun'=>[
                'label'=>'Designação',
                'active'=>false,
                'type'=>'select',
                'arr_opc'=>['anc'=>'Ancião','sm'=>'S.Ministerial',],
                'event'=>'',
                'tam'=>'3',
                'exibe_busca'=>true,
                'option_select'=>true,
                'class'=>'',
            ],
            // 'tipo'=>[
            //     'label'=>'Esperança',
            //     'active'=>false,
            //     'type'=>'select',
            //     'arr_opc'=>['o.o'=>'Outras ovelhas','u'=>'Ungido',],
            //     'event'=>'',
            //     'tam'=>'2',
            //     'exibe_busca'=>true,
            //     'option_select'=>false,
            //     'class'=>'',
            // ],
            // 'tags[]'=>[
            //     'label'=>'Etiqueta',
            //     'active'=>false,
            //     'type'=>'select_multiple',
            //     //'arr_opc'=>Qlib::sql_array("SELECT id,nome FROM tags WHERE ativo='s' AND pai='1'",'nome','id'),
            //     'arr_opc'=>[
            //         'inrregular'=>'Inrregular',
            //         'sem_revisitas_6meses'=>'Sem Revisitas a 6 meses',
            //     ],
            //     'exibe_busca'=>'d-block',
            //     'event'=>'',
            //     'class'=>'',
            //     'option_select'=>false,
            //     'tam'=>'10',
            //     'cp_busca'=>'tags]['
            // ],
            'obs'=>['label'=>'Observação','active'=>false,'type'=>'textarea','exibe_busca'=>'d-block','event'=>'','tam'=>'12'],
            'ativo'=>['label'=>'Liberar','active'=>true,'type'=>'chave_checkbox','value'=>'s','valor_padrao'=>'s','exibe_busca'=>'d-none','event'=>'','tam'=>'3','arr_opc'=>['s'=>'Sim','n'=>'Não']],
            'disp_participa'=>['label'=>'Displays','active'=>true,'type'=>'chave_checkbox','value'=>'s','valor_padrao'=>'s','exibe_busca'=>'d-none','event'=>'','tam'=>'3','arr_opc'=>['s'=>'Sim','n'=>'Não']],
            'config[designacao]'=>['label'=>'Designação','active'=>false,'type'=>'html','exibe_busca'=>'d-none','event'=>'','tam'=>'12','script'=>'publicadores.config_designacao','dados'=>['value'=>@$dados['config'],'tipoDesigancao'=>$tipoDesigancao,'d'=>$dados,'partes_fim_semana'=>$partes_fim_semana,'historico'=>$historico],'script_show'=>'publicadores.show_config_designacao'],

        ];
    }
    /**
     * Histórico completo de designações do publicador (titular ou ajudante).
     * Exclui as linhas-espelho do ajudante (id_designacao=28), que duplicam
     * a participação já gravada no id_ajudante da parte principal.
     */
    public function historicoDesignacoes($id=null)
    {
        $id = (int) $id;
        if ($id <= 0) {
            return collect();
        }
        return DB::table('designations as d')
            ->join('tags as t', 't.id', '=', 'd.id_designacao')
            ->where('d.excluido', '=', 'n')
            ->where('d.deletado', '=', 'n')
            ->where('d.id_designacao', '<>', 28)
            ->where(function ($q) use ($id) {
                $q->where('d.id_designado', '=', $id)
                  ->orWhere('d.id_ajudante', '=', $id);
            })
            ->orderBy('d.data', 'desc')
            ->orderBy('d.id', 'desc')
            ->get([
                'd.id',
                'd.data',
                'd.numero',
                'd.id_designacao',
                'd.id_designado',
                'd.id_ajudante',
                'd.sessao',
                'd.post_type',
                'd.obs',
                't.nome as parte',
            ]);
    }
    /**
     * Para irmãs (genero=f), garante intervalo mínimo de 1 mês nas partes
     * que aparecem no cadastro (mesmo filtro de tipoDesignacao) e eleva
     * qualquer intervalo já configurado que esteja em 0.
     */
    protected function garantirIntervaloMinimoFeminino($config)
    {
        if (is_string($config)) {
            $config = json_decode($config, true) ?: [];
        }
        if (!is_array($config)) {
            $config = [];
        }
        if (!isset($config['designacao']) || !is_array($config['designacao'])) {
            $config['designacao'] = [];
        }
        $tags = Tag::where('excluido', '=', 'n')
            ->where('deletado', '=', 'n')
            ->where('ativo', '=', 's')
            ->where('config', 'LIKE', '%"post_type":"meio-semana"%')
            ->where('config', 'LIKE', '%"t_p":"estudante"%')
            ->whereNotIn('id', [6, 7, 8, 13])
            ->pluck('id');
        foreach ($tags as $tid) {
            $k = 'intervalo_' . $tid;
            if (!isset($config['designacao'][$k]) || (int)$config['designacao'][$k] < 1) {
                $config['designacao'][$k] = 1;
            }
        }
        foreach ($config['designacao'] as $k => $v) {
            if (strpos((string)$k, 'intervalo_') === 0 && (int)$v < 1) {
                $config['designacao'][$k] = 1;
            }
        }
        return $config;
    }
    /**
     * IDs das partes que um irmão pode receber (meio de semana + fim de semana).
     */
    protected function idsPartesMasculinas()
    {
        $meio = Tag::where('excluido', '=', 'n')
            ->where('deletado', '=', 'n')
            ->where('ativo', '=', 's')
            ->where('config', 'LIKE', '%"post_type":"meio-semana"%')
            ->pluck('id')
            ->all();
        $fim = array_keys((new designaController)->get_partes_fim_semana());
        return array_values(array_unique(array_map('intval', array_merge($meio, $fim))));
    }
    /**
     * Para irmãos (genero=m), partes sem intervalo configurado assumem 4 meses.
     * Não sobrescreve valores existentes (0 escolhido manualmente, 1, 2, 3 ou 4).
     */
    protected function garantirIntervaloMasculinoPadrao($config)
    {
        if (is_string($config)) {
            $config = json_decode($config, true) ?: [];
        }
        if (!is_array($config)) {
            $config = [];
        }
        if (!isset($config['designacao']) || !is_array($config['designacao'])) {
            $config['designacao'] = [];
        }
        foreach ($this->idsPartesMasculinas() as $tid) {
            $k = 'intervalo_' . $tid;
            if (!array_key_exists($k, $config['designacao'])) {
                $config['designacao'][$k] = 4;
            }
        }
        return $config;
    }
    public function index(User $user)
    {
        $this->authorize('is_admin', $user);
        $meses = Qlib::Meses();
        $title = 'Publicadores Cadastrados';
        $titulo = $title;
        $queryPublicador = $this->queryPublicador($_GET);
        $queryPublicador['config']['exibe'] = 'html';
        $routa = $this->routa;
        $dt = Qlib::anoTeocratico();
        $mes_atual = isset($_GET['m']) ? $_GET['m'] : $dt['mes'];
        $ano = isset($_GET['ano']) ? $_GET['ano'] : $dt['ano'];
        $mes = $mes_atual;
        // if($mes == '01'){
        //     $mes = '12';
        //     // $ano = (date('Y') - 1);
        // }else{
        //     $mes--;
        // }
        // $controllerRelatorio = new GerenciarRelatorios($this->user);
        // $id_grupo = isset($_GET['fil']['id_grupo'])?$_GET['fil']['id_grupo']:false;
        // $estatisticas = $controllerRelatorio->estatisticas($mes,$ano,$id_grupo);
        $estatisticas = false;
        if(isset($_GET['term'])){
            $ret = false;
            $ajax = 's';
            if($queryPublicador['publicador']){
                foreach ($queryPublicador['publicador'] as $key => $v) {
                    $ret[$key]['value'] = $v['nome'];
                    $ret[$key]['id'] = $v['id'];
                    $ret[$key]['dados'] = $v;
                    //$ret[$v['id']]['dados'] = $v;
                }
            }
        }else{
            $ret = [
                'dados'=>$queryPublicador['publicador'],
                'title'=>$title,
                'titulo'=>$titulo,
                'campos_tabela'=>$queryPublicador['campos'],
                //'publicador_totais'=>$queryPublicador['publicador_totais'],
                //'titulo_tabela'=>$queryPublicador['tituloTabela'],
                //'arr_titulo'=>$queryPublicador['arr_titulo'],
                'config'=>$queryPublicador['config'],
                'routa'=>$routa,
                'ano'=>$ano,
                'view'=>$this->view,'meses'=>$meses,'mes_atual'=>$mes,'estatisticas'=>$estatisticas,
                'i'=>0,
            ];
        }
        if(isset($ajax)&&$ajax=='s'){
            return response()->json($ret);
        }else{
            return view($this->view.'.index',$ret);
        }
    }
    public function create(User $user)
    {
        //$this->authorize('create', $this->routa);
        $title = 'Cadastrar publicador';
        $titulo = $title;
        $config = [
            'ac'=>'cad',
            'frm_id'=>'frm-publicadores',
            'route'=>$this->routa,
        ];
        $value = [
            'token'=>uniqid(),
        ];
        $campos = $this->campos();
        // dump($this->view);
        return view($this->view.'.createedit',[
            'config'=>$config,
            'title'=>$title,
            'titulo'=>$titulo,
            'campos'=>$campos,
            'value'=>$value,
        ]);
    }
    public function store(Request $request)
    {
        $validatedData = $request->validate([
            'nome' => ['required','string','unique:publicadores'],
        ]);
        $userLogado = Auth::user();
        $user = $userLogado->id;

        $dados = $request->all();
        $ajax = isset($dados['ajax'])?$dados['ajax']:'n';
        $dados['ativo'] = isset($dados['ativo'])?$dados['ativo']:'n';
        $dados['disp_participa'] = isset($dados['disp_participa'])?$dados['disp_participa']:'n';
        $dados['autor'] = isset($dados['autor'])?$dados['autor']:$user;
        if (($dados['genero'] ?? '') === 'f') {
            $dados['config'] = $this->garantirIntervaloMinimoFeminino($dados['config'] ?? []);
        }
        //dd($dados);

        $salvar = Publicador::create($dados);
        if (($dados['genero'] ?? '') === 'm') {
            $cfgNovo = $this->garantirIntervaloMasculinoPadrao($salvar->config ?? []);
            if ($cfgNovo != ($salvar->config ?? [])) {
                $salvar->config = $cfgNovo;
                $salvar->save();
            }
        }
        $route = $this->routa.'.index';
        $ret = [
            'mens'=>$this->label.' cadastrada com sucesso!',
            'color'=>'success',
            'idCad'=>$salvar->id,
            'exec'=>true,
            'dados'=>$dados
        ];

        if($ajax=='s'){
            $ret['return'] = route($route).'?idCad='.$salvar->id;
            $ret['redirect'] = route($this->routa.'.edit',['id'=>$salvar->id]);
            return response()->json($ret);
        }else{
            return redirect()->route($route,$ret);
        }
    }

    public function show($id)
    {
        //
    }

    public function tipoDesignacao($publicador=null,$config=false)
    {
        $get = $config ?$config: ['filter'=>['pai'=>1],'campo_order'=>'ordem','order'=>'ASC'];
        $ret = false;
        if($get){
            // $ret = (new TagsController($this->user))->queryTag($get);
            $ret = Tag::where('excluido','=','n')
            ->where('deletado','=','n')
            ->where('ativo','=','s')
            ->where('config','LIKE','%"post_type":"meio-semana"%')
            ->orderBy('ordem','ASC');
            if($publicador){
                $pub = Publicador::Find($publicador);
                if($pub->count() > 0){
                    $pub = $pub->toArray();
                    if($pub['genero']=='m' && $pub['fun']=='anc'){
                        //se for anciao
                    }elseif($pub['genero']=='m' && $pub['fun']=='sm'){
                        //se for servo ministerial
                    }elseif($pub['genero']=='m'){
                        //se for varão batizado
                        $ret = $ret
                        ->where('id','!=','2')
                        ->where('id','!=','4')
                        ->where('id','!=','5')
                        ->where('id','!=','8');

                    }elseif($pub['genero']=='f'){
                        //é irmã so pode partes de estudantes
                        //Id 6 é da leitura da biblia
                        $ret = $ret
                        ->where('id','!=','6')
                        ->where('id','!=','7')
                        ->where('id','!=','8')
                        ->where('id','!=','13')
                        ->where('config','LIKE','%"t_p":"estudante"%');
                    }
                }
                $ret = $ret->get();
            }else{
                // $ret = Tag::where('excluido','=','n')
                // ->where('deletado','=','n')
                // ->where('config','LIKE','%"post_type":"meio-semana"%')
                // ->where('config','LIKE','%"t_p":"estudante"%')
                // ->orderBy('ordem','ASC');
                $ret = $ret
                ->where('config','LIKE','%"t_p":"estudante"%');
                $ret = $ret->get();
            }
            // if($ret->count()){
            //     $ret = $ret->toArray();
            // }
        }

        return $ret;
    }
    public function edit($publicador,User $user)
    {
        $id = $publicador;
        $dados = Publicador::where('id',$id)->get();
        $routa = 'publicadores';
        //$this->authorize('ler', $this->routa);

        if(!empty($dados)){
            $title = 'Editar Cadastro de publicadores';
            $titulo = $title;
            $dados[0]['ac'] = 'alt';
            if(isset($dados[0]['config'])){
                $dados[0]['config'] = Qlib::lib_json_array($dados[0]['config']);
            }
            $listFiles = false;
            $tipoDesignacao = $this->tipoDesignacao($publicador);
            $campos = $this->campos($dados[0],$tipoDesignacao);
            /*
            if(isset($dados[0]['token'])){
                $listFiles = _upload::where('token_produto','=',$dados[0]['token'])->get();
            }*/
            $config = [
                'ac'=>'alt',
                'frm_id'=>'frm-publicadores',
                'route'=>$this->routa,
                'id'=>$id,
                'dados'=>$tipoDesignacao,
            ];
            if(isset($tipoDesignacao)){
                $_GET["tipoDesignacao"] = $tipoDesignacao;
            }
            $ret = [
                'value'=>$dados[0],
                'config'=>$config,
                'title'=>$title,
                'titulo'=>$titulo,
                'listFiles'=>$listFiles,
                'campos'=>$campos,
                'exec'=>true,
            ];
            // dump($ret);
            return view($this->view.'.createedit',$ret);
        }else{
            $ret = [
                'exec'=>false,
            ];
            return redirect()->route($this->view.'.index',$ret);
        }
    }

    public function update(Request $request, $id)
    {
        $validatedData = $request->validate([
            'nome' => ['required'],
        ]);
        $data = [];
        $dados = $request->all();
        $ajax = isset($dados['ajax'])?$dados['ajax']:'n';
        foreach ($dados as $key => $value) {
            if($key!='_method'&&$key!='_token'&&$key!='ac'&&$key!='ajax'){
                if($key=='data_batismo' || $key=='data_nasci'){
                    if($value=='0000-00-00' || $value=='00/00/0000'){
                    }else{
                        //$data[$key] = Qlib::dtBanco($value);
                        $data[$key] = $value;
                    }
                }elseif($key == 'renda_familiar') {
                    $value = str_replace('R$','',$value);
                    $data[$key] = Qlib::precoBanco($value);
                }else{
                    $data[$key] = $value;
                }
            }
        }
        $userLogadon = Auth::id();
        $data['ativo'] = isset($data['ativo'])?$data['ativo']:'n';
        $data['disp_participa'] = isset($data['disp_participa'])?$data['disp_participa']:'n';
        $data['autor'] = $userLogadon;
        $data['tags'] = isset($data['tags'])?$data['tags']:[];

        $generoAtual = $data['genero'] ?? Publicador::where('id',$id)->value('genero');
        if ($generoAtual === 'f') {
            $data['config'] = $this->garantirIntervaloMinimoFeminino($data['config'] ?? []);
        } elseif ($generoAtual === 'm') {
            $data['config'] = $this->garantirIntervaloMasculinoPadrao($data['config'] ?? []);
        }

        if(isset($dados['config'])){
            $dados['config'] = Qlib::lib_array_json($dados['config']);
        }
        // if(!$data['data_nasci']){
        //     unset($data['data_nasci']);
        // }
        // if(!$data['data_batismo']){
        //     unset($data['data_batismo']);
        // }
        $atualizar=false;
        if(!empty($data)){
            $atualizar=Publicador::where('id',$id)->update($data);
            $route = $this->routa.'.index';
            $ret = [
                'exec'=>$atualizar,
                'id'=>$id,
                'mens'=>'Salvo com sucesso!',
                'color'=>'success',
                'idCad'=>$id,
                'return'=>$route,
            ];
        }else{
            $route = $this->routa.'.edit';
            $ret = [
                'exec'=>false,
                'id'=>$id,
                'mens'=>'Erro ao receber dados',
                'color'=>'danger',
            ];
        }
        if($ajax=='s'){
            $ret['return'] = route($route).'?idCad='.$id;
            return response()->json($ret);
        }else{
            return redirect()->route($route,$ret);
        }
    }

    public function destroy($id,Request $request)
    {
        //$this->authorize('delete', $this->routa);
        $config = $request->all();
        $ajax =  isset($config['ajax'])?$config['ajax']:'n';
        $routa = 'publicadores';
        if (!$post = Publicador::find($id)){
            if($ajax=='s'){
                $ret = response()->json(['mens'=>'Registro não encontrado!','color'=>'danger','return'=>route($this->view.'.index')]);
            }else{
                $ret = redirect()->route($this->view.'.index',['mens'=>'Registro não encontrado!','color'=>'danger']);
            }
            return $ret;
        }

        Publicador::where('id',$id)->delete();
        if($ajax=='s'){
            $ret = response()->json(['mens'=>__('Registro '.$id.' deletado com sucesso!'),'color'=>'success','return'=>route($this->routa.'.index')]);
        }else{
            $ret = redirect()->route($routa.'.index',['mens'=>'Registro deletado com sucesso!','color'=>'success']);
        }
        return $ret;
    }
}
