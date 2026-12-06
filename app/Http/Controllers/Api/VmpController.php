<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Tag;
use App\Services\JwFetcher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use PHPHtmlParser\Dom;
use GuzzleHttp\Client;
class VmpController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        // Assuming you installed from Composer:


        if($request->has('link')){
            $link = $request->get('link');
        }else{
            $link = 'https://wol.jw.org/pt/wol/meetings/r5/lp-t/2024/19';
        }
        $ret = $this->gera_api($link);
        return response()->json($ret);
    }
    /**
     * Metodo para gerar a api
     * @param string $link
     * @return array $ret
     */
    public function gera_api($link,$data=false){
        // jw.org tem AWS WAF que bloqueia requisições PHP — usa Puppeteer (headless Chrome)
        $isJWOrg = str_contains($link, 'jw.org') && !str_contains($link, 'wol.jw.org');
        $html = $isJWOrg ? JwFetcher::fetch($link) : null;

        $dom = new Dom;
        try {
            if (!empty($html)) {
                $dom->load($html);
            } else {
                // WOL (ou fallback): requisição direta como antes
                $dom->loadFromUrl($link);
            }
        } catch (\Throwable $e) {
            Log::warning('VmpController: falha ao carregar HTML', ['link' => $link, 'erro' => $e->getMessage()]);
            return ['exec' => false, 'semana' => '', 'total' => 0, 'data_programa' => $data];
        }
        // $html = $dom->outerHtml;
        $ret['exec'] = false;
        if($dom){
            $ret['exec'] = true;
        }
        // dd($data);
        $ret['semana'] = isset($dom->find('#p1')->text) ? $dom->find('#p1')->text : '';
        // dd($ret,$dom);
        $ret['total'] = 0;
        // $link_semana_atual = $dom->find('#navigationDailyTextToday a')->getAttribute('href');
        // $ret['link_semana_atual'] = $link_semana_atual;
        $ret['data_programa'] = $data;

        // Os seletores CSS são compatíveis entre WOL e jw.org (teal-700, gold-700, maroon-600)
        $arr_partes = [
            'tesouros'=>['seletor'=>'h3.du-color--teal-700'],
            'ministerio'=>['seletor'=>'h3.du-color--gold-700'],
            'vida'=>['seletor'=>'h3.du-color--maroon-600'],
        ];

        foreach ($arr_partes as $kp => $vp) {
            $pt = $this->partes_desiganacao($dom,$vp['seletor'],$kp);
            if(isset($pt['sec'])){
                $ret['partes'][$kp] = $pt['sec'];
            }
            if(isset($pt['total'])){
                $ret['total'] += $pt['total'];
            }
        }
        return $ret;
    }
    /**
     * Metodo para retornar o proximo elemeno de acomdo com o dom e o paragrado informado
     */
    public function proximo_elemento_tempo($dom,$pid=false,$type='text'){
        $np = (int)str_replace('p', '',$pid);
        $nidp = ($np+1);
        $nidp = '#p'.$nidp;
        $el = $dom->find($nidp);
        // elemento não existe no HTML (evita EmptyCollectionException)
        if(!is_object($el) || count($el) === 0){
            return '';
        }
        if($type=='html'){
            $tempo = trim(str_replace('()','',$el->innerHtml));
        }else{
            $tempo = strip_tags(trim(str_replace('()','',$el->innerHtml)));
        }
        // decodifica entidades HTML (ex: &nbsp;) e normaliza espaços — padrão igual ao WOL
        $tempo = html_entity_decode((string)$tempo, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $tempo = str_replace("\xc2\xa0", ' ', $tempo);
        $tempo = trim(preg_replace('/\s+/u', ' ', $tempo));
        return $tempo;
    }
    /**
     * Metodo para descobrir qual é o Id de uma parte
     */
    public function descobreIdParte($text){
        $idp=0;
        if($text){
            $texto = trim(@explode('.',$text)[1]);
            if($texto){
                $dp = Tag::where('nome','=',$texto)->where('ativo','=','s')->where('excluido','=','n')->where('deletado','=','n')->get();
                if($dp->count() > 0){
                    $idp = $dp[0]['id'];
                }
            }
        }
        return $idp;
    }
    /**
     * Metodo para exibir elementos dos tema
     *
     */
    public function get_partes_tema($tema,$parte){
        if($tema && $parte){
            $el_t = explode(".",$tema);
            $ret = false;
            if($parte=='numero'){
                return (int)$el_t[0];
            }else if($parte=='texto'){
                //remober o numero do tema
                if(isset($el_t[1]) && !empty($el_t[1])){
                    // $ret = trim(str_replace($el_t[0].'.','',$tema));
                    $ret = trim(substr($tema, 2));
                }
            }
            return $ret;
        }
    }
    /**
     * Metodo para exibir as partes
     *
     */
    public function partes_desiganacao($dom,$seletor,$sessaoP=false){
        $ret['exec'] = false;
        $ret['total'] = 0;
        // $ret = [];
        // dd($seletor);
        if($dom && $seletor && $sessaoP){
            $sec_sessao = $dom->find($seletor);
            if(is_object($sec_sessao)){
                // dd($sec_sessao);
                $ret['exec'] = true;
                foreach ($sec_sessao as $key => $content) {
                    $strong = $content->find('strong');
                    if(is_object($strong) && count($strong) > 0){
                        if($sessaoP=='vida'){
                            $tema = $strong->innerHtml;
                        }else{
                            $tema = $strong->text;
                        }
                    }else{
                        // jw.org: o título é texto puro no h3 (sem <strong>)
                        $tema = $content->text;
                        // remove &nbsp; (ex: número da página) e normaliza espaços
                        $tema = str_replace(["\xc2\xa0", '&nbsp;'], ' ', (string)$tema);
                        $tema = trim(preg_replace('/\s+/u', ' ', $tema));
                    }
                    $ret['sec'][$key]['tema'] = $this->get_partes_tema($tema,'texto');
                    $ret['sec'][$key]['numero'] = $this->get_partes_tema($tema,'numero');
                    $idp = $this->descobreIdParte($tema);
                    $temaP = $ret['sec'][$key]['tema'];
                    if($idp==0){
                        if($sessaoP=='tesouros'){
                            $idp = 4;
                        }elseif($sessaoP=='ministerio' || $sessaoP=='vida'){
                            $idp = 8;
                        }
                    }
                    if($sessaoP=='ministerio' || $sessaoP=='vida' && ($idp!=8)){
                        $temaP = false;
                    }

                    $ret['total']++;
                    $ret['sec'][$key]['id_designacao'] = $idp;
                    $pid = $content->getAttribute('id');
                    $ret['sec'][$key]['tempo'] = $this->proximo_elemento_tempo($dom,$pid);
                    $ret['sec'][$key]['obs'] = $temaP.' '.$ret['sec'][$key]['tempo'];
                }
            }
        }
        if($sessaoP=='tesouros' && isset($ret['sec']) && is_array($ret['sec'])){
            //na api a ordem dos tesous está invertida
            foreach ($ret['sec'] as $key => $value) {
                if(isset($value['numero'])){
                    $ret['sec'][$value['numero']-1] = $value;
                }
            };
        }
        return $ret;
    }
}
