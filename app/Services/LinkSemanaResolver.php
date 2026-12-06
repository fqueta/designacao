<?php

namespace App\Services;

use App\Models\LinkSemana;
use App\Qlib\Qlib;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Resolve o link de uma semana para sincronizar com o JW, gravando em links_semanas de forma automática.
 *
 * Estratégia:
 *  1. Se já existe link em links_semanas para a data, usa ele (manual tem prioridade;
 *     links /meetings/ antigos são ignorados e regravados).
 *  2. Se a data é passada, não tenta descobrir (retorna o que houver no banco).
 *  3. Se é hoje/futura, descobre o link raspando primeiro a biblioteca WOL (wol.jw.org);
 *     se o WOL não tiver a semana ainda (ex.: meses futuros), tenta como fallback o
 *     site jw.org (www.jw.org/pt/biblioteca/jw-apostila-do-mes/...).
 *     O formato /meetings/{ano}/{semana} NÃO é usado: ele abre uma página de índice
 *     que o VmpController não consegue extrair partes.
 */
class LinkSemanaResolver
{
    public static function resolve(string $data): ?string
    {
        $data = trim($data);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $data)) {
            return null;
        }

        // 1) Banco primeiro — qualquer link salvo vale como cache (manual tem prioridade)
        try {
            $saved = LinkSemana::where('data', $data)->value('link');
        } catch (\Throwable $e) {
            Log::warning('LinkSemanaResolver: erro ao consultar LinkSemana', ['erro' => $e->getMessage()]);
            $saved = Qlib::buscaValorDb0('links_semanas', 'data', $data, 'link');
        }
        if (!empty($saved)) {
            Log::info('LinkSemanaResolver: link encontrado no banco', ['saved' => $saved, 'data' => $data]);
            return $saved;
        }

        // 2) Só automatiza hoje/futuras
        if ($data < date('Y-m-d')) {
            return (!empty($saved) ? $saved : null) ?: (Qlib::link_programacao_woljw($data) ?: null);
        }

        // 3) Descobre o link — tenta WOL primeiro, depois jw.org como fallback
        $found = self::discoverViaLibrary($data);
        if ($found && self::validate($found)) {
            try {
                LinkSemana::updateOrCreate(['data' => $data], ['link' => $found]);
            } catch (\Throwable $e) {
                Log::warning('LinkSemanaResolver: falha ao salvar link automático (WOL)', [
                    'data' => $data, 'link' => $found, 'erro' => $e->getMessage(),
                ]);
            }
            return $found;
        }

        if (!$found) {
            Log::warning('LinkSemanaResolver: semana não encontrada na biblioteca WOL', ['data' => $data]);
        }

        // Fallback: tenta o site jw.org quando o WOL ainda não publicou a semana
        $foundJW = self::discoverViaJWOrg($data);
        if ($foundJW && self::validate($foundJW)) {
            try {
                LinkSemana::updateOrCreate(['data' => $data], ['link' => $foundJW]);
            } catch (\Throwable $e) {
                Log::warning('LinkSemanaResolver: falha ao salvar link automático (jw.org)', [
                    'data' => $data, 'link' => $foundJW, 'erro' => $e->getMessage(),
                ]);
            }
            return $foundJW;
        }

        if (!$foundJW) {
            Log::warning('LinkSemanaResolver: semana não encontrada no jw.org', ['data' => $data]);
        }

        return null;
    }

    /**
     * Raspa a página mensal da apostila na biblioteca WOL e retorna o link /d/ da semana.
     * Tenta o mês da data e, se não achar, o mês anterior (ex.: semanas de dezembro
     * listadas também na página de novembro).
     */
    public static function discoverViaLibrary(string $data): ?string
    {
        $ts = strtotime($data);
        if (!$ts) {
            return null;
        }
        $ano = (int) date('Y', $ts);
        $mes = (int) date('n', $ts);

        $tentativas = [[$ano, $mes]];
        $prevTs = strtotime('-1 month', $ts);
        $tentativas[] = [(int) date('Y', $prevTs), (int) date('n', $prevTs)];

        foreach ($tentativas as [$a, $m]) {
            $link = self::findInMonthPage($data, $a, $m);
            if ($link) {
                return $link;
            }
            sleep(1);
        }

        return null;
    }

    protected static function findInMonthPage(string $data, int $ano, int $mes): ?string
    {
        $slug = self::monthSlug($mes);
        if (!$slug) {
            return null;
        }
        $url = "https://wol.jw.org/pt/wol/library/r5/lp-t/todas-as-publicações/apostilas/apostila-vida-e-ministério-{$ano}/{$slug}";

        try {
            // Cache de 12h: o conteúdo da apostila mensal não muda; num sync de N
            // semanas do mesmo mês, baixa a página 1x em vez de Nx (menos throttle).
            // Conteúdo global (não é por tenant), chave sem tenant é intencional.
            // Falhas (404 = apostila ainda não publicada) NÃO são cacheadas.
            $key = "wol_lib_{$ano}_{$mes}";
            $html = Cache::get($key);
            if ($html === null) {
                $response = self::http()->get($url);
                if ($response->getStatusCode() !== 200) {
                    return null;
                }
                $html = (string) $response->getBody();
                Cache::put($key, $html, 43200);
            }
            if (!$html) {
                return null;
            }
            $crawler = new Crawler($html, $url);

            $achados = $crawler->filter('a')->each(function (Crawler $node) {
                $href = $node->attr('href');
                if (!$href || !preg_match('#^/pt/wol/d/r5/lp-t/\d+$#', $href)) {
                    return null;
                }
                $texto = trim($node->text());
                // Ignora a capa da apostila (link /d/ do mês inteiro)
                if ($texto === '' || stripos($texto, 'apostila') !== false) {
                    return null;
                }
                return ['href' => $href, 'texto' => $texto];
            });

            foreach (array_filter($achados) as $item) {
                $segunda = self::parseWeekText($item['texto'], $ano, $mes);
                if ($segunda === $data) {
                    return 'https://wol.jw.org' . $item['href'];
                }
            }
        } catch (\Throwable $e) {
            Log::warning('LinkSemanaResolver: erro ao raspar biblioteca WOL', [
                'url' => $url, 'erro' => $e->getMessage(),
            ]);
        }

        return null;
    }

    /**
     * Converte "2-8 de novembro" / "30 de novembro–6 de dezembro" /
     * "28 de dezembro de 2026–3 de janeiro de 2027" na segunda-feira Y-m-d.
     * A primeira data do intervalo é sempre a segunda da semana.
     */
    public static function parseWeekText(string $texto, int $anoRef, int $mesRef): ?string
    {
        $t = mb_strtolower(trim($texto), 'UTF-8');
        $t = str_replace(['–', '—', '−'], '-', $t);
        $t = (string) preg_replace('/\s+/', ' ', $t);

        if (!preg_match('/^(\d{1,2})\s*(?:[-–—]\s*\d{1,2})?\s+de\s+([a-zãõçéêíû]+)(?:\s+de\s+(\d{4}))?/u', $t, $m)) {
            return null;
        }
        $dia = (int) $m[1];
        $mesNum = self::monthNumber($m[2]);
        if (!$mesNum) {
            return null;
        }
        $ano = isset($m[3]) && $m[3] !== '' ? (int) $m[3] : $anoRef;
        // Ex.: data de janeiro listada como "29 de dezembro–4 de janeiro" (sem ano explícito)
        if ((!isset($m[3]) || $m[3] === '') && $mesNum >= 11 && $mesRef <= 2) {
            $ano = $anoRef - 1;
        }

        if (!checkdate($mesNum, $dia, $ano)) {
            return null;
        }

        return sprintf('%04d-%02d-%02d', $ano, $mesNum, $dia);
    }

    public static function monthSlug(int $mes): ?string
    {
        return [
            1 => 'janeiro', 2 => 'fevereiro', 3 => 'março', 4 => 'abril',
            5 => 'maio', 6 => 'junho', 7 => 'julho', 8 => 'agosto',
            9 => 'setembro', 10 => 'outubro', 11 => 'novembro', 12 => 'dezembro',
        ][$mes] ?? null;
    }

    protected static function monthNumber(string $nome): ?int
    {
        $map = [
            'janeiro' => 1, 'fevereiro' => 2, 'marco' => 3, 'março' => 3, 'abril' => 4,
            'maio' => 5, 'junho' => 6, 'julho' => 7, 'agosto' => 8,
            'setembro' => 9, 'outubro' => 10, 'novembro' => 11, 'dezembro' => 12,
        ];
        $nome = trim($nome);
        return $map[$nome] ?? null;
    }

    protected static function http(): Client
    {
        return new Client([
            'timeout' => 30,
            'connect_timeout' => 15,
            'headers' => [
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36',
                'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,image/apng,*/*;q=0.8',
                'Accept-Language' => 'pt-BR,pt;q=0.9,en-US;q=0.8,en;q=0.7',
                'Accept-Encoding' => 'gzip, deflate, br',
                'Connection' => 'keep-alive',
                'Upgrade-Insecure-Requests' => '1',
                'Sec-Fetch-Dest' => 'document',
                'Sec-Fetch-Mode' => 'navigate',
                'Sec-Fetch-Site' => 'none',
                'Sec-Fetch-User' => '?1',
                'Cache-Control' => 'max-age=0',
            ],
            'allow_redirects' => true,
            'http_errors' => false,
        ]);
    }

    /**
     * Valida que a URL realmente abre a página do artigo da semana na WOL.
     */
    protected static function validate(string $url): bool
    {
        // jw.org: protegido por AWS WAF (requisição PHP recebe 202/desafio).
        // Valida via Puppeteer — o HTML fica em cache e é reaproveitado
        // depois pelo VmpController::gera_api (evita baixar 2x).
        if (str_contains($url, 'jw.org') && !str_contains($url, 'wol.jw.org')) {
            return JwFetcher::fetch($url) !== null;
        }

        try {
            $response = self::http()->get($url);
            if ($response->getStatusCode() !== 200) {
                return false;
            }
            $html = mb_strtolower((string) $response->getBody(), 'UTF-8');
            // Marca típica da página do artigo semanal (vale para /d/).
            foreach (['vida e minist', 'tesouros', 'nossa vida', 'apostila'] as $mark) {
                if (str_contains($html, $mark)) {
                    return true;
                }
            }
            return false;
        } catch (\Throwable $e) {
            Log::warning('LinkSemanaResolver: erro HTTP ao validar WOL', [
                'url' => $url, 'erro' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Raspa a página mensal da apostila no jw.org e retorna o link da semana.
     * URL exemplo: https://www.jw.org/pt/biblioteca/jw-apostila-do-mes/janeiro-fevereiro-2027-mwb/
     */
    public static function discoverViaJWOrg(string $data): ?string
    {
        $ts = strtotime($data);
        if (!$ts) {
            return null;
        }
        $ano = (int) date('Y', $ts);
        $mes = (int) date('n', $ts);

        // O jw.org organiza por bimestre: janeiro-fevereiro, março-abrir, etc.
        $bimestre = (int) ceil($mes / 2);
        $mesInicio = ($bimestre - 1) * 2 + 1;
        $mesFim = $mesInicio + 1;

        $slugInicio = self::monthSlug($mesInicio);
        $slugFim = self::monthSlug($mesFim);
        if (!$slugInicio || !$slugFim) {
            return null;
        }

        $url = "https://www.jw.org/pt/biblioteca/jw-apostila-do-mes/{$slugInicio}-{$slugFim}-{$ano}-mwb/";

        try {
            Log::info('LinkSemanaResolver: tentando jw.org', ['url' => $url, 'data' => $data]);

            // O jw.org tem AWS WAF que bloqueia requisições PHP — usa Puppeteer
            // (headless Chrome) para executar o desafio e obter o HTML real.
            $html = JwFetcher::fetch($url);

            if (!$html) {
                Log::warning('LinkSemanaResolver: jw.org não retornou HTML válido (Puppeteer)', ['url' => $url]);
                return null;
            }

            $crawler = new Crawler($html, $url);

            $achados = $crawler->filter('a')->each(function (Crawler $node) use ($data, $ano) {
                $href = $node->attr('href');
                if (!$href) {
                    return null;
                }
                $texto = trim($node->text());
                // Procura por links do tipo "4-10 de janeiro" (texto do <h2> no jw.org)
                if (!preg_match('/^\d{1,2}[-–]\d{1,2}\s+de\s+[a-zãõçéêíû]+(\s+de\s+\d{4})?$/u', $texto)) {
                    return null;
                }
                $segunda = self::parseWeekTextJWOrg($texto, $ano);
                Log::info('LinkSemanaResolver: jw.org link encontrado', ['texto' => $texto, 'segunda' => $segunda, 'data' => $data, 'href' => $href]);
                if ($segunda === $data) {
                    return $href;
                }
                return null;
            });

            $filtrados = array_filter($achados);
            Log::info('LinkSemanaResolver: jw.org links filtrados', ['total' => count($filtrados)]);

            foreach ($filtrados as $link) {
                if (str_starts_with($link, 'http')) {
                    return $link;
                }
                return 'https://www.jw.org' . $link;
            }
        } catch (\Throwable $e) {
            Log::warning('LinkSemanaResolver: erro ao raspar jw.org', [
                'url' => $url, 'erro' => $e->getMessage(),
            ]);
        }

        return null;
    }

    /**
     * Extrai a segunda-feira de um texto do jw.org tipo:
     * "4-10 de janeiro" (apenas a data, sem prefixo)
     * Também aceita com ano: "4-10 de janeiro de 2027"
     */
    public static function parseWeekTextJWOrg(string $texto, int $anoRef): ?string
    {
        $t = mb_strtolower(trim($texto), 'UTF-8');
        $t = str_replace(['–', '—', '−'], '-', $t);
        $t = (string) preg_replace('/\s+/', ' ', $t);

        // Formato real do jw.org: "4-10 de janeiro" ou "4-10 de janeiro de 2027"
        if (!preg_match('/^(\d{1,2})\s*[-–]\s*(\d{1,2})\s+de\s+([a-zãõçéêíû]+)(?:\s+de\s+(\d{4}))?/u', $t, $m)) {
            return null;
        }

        $dia = (int) $m[1];
        $mesNum = self::monthNumber($m[3]);
        $ano = isset($m[4]) && $m[4] !== '' ? (int) $m[4] : $anoRef;

        if (!$mesNum || !checkdate($mesNum, $dia, $ano)) {
            return null;
        }

        return sprintf('%04d-%02d-%02d', $ano, $mesNum, $dia);
    }
}
