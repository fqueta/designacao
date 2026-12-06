<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Busca HTML de páginas do jw.org via Puppeteer (headless Chrome).
 *
 * O jw.org é protegido pelo AWS WAF, que exige execução de JavaScript para
 * liberar o acesso — requisições PHP (Guzzle/cURL) recebem apenas a página de
 * desafio (~2KB). Usamos um browser headless que executa o desafio e devolve
 * o HTML real (~500KB).
 *
 * Sucesso fica em cache (6h); falhas NÃO são cacheadas para permitir retry.
 */
class JwFetcher
{
    /** Cache do HTML em segundos (6 horas) */
    public const TTL = 21600;

    /**
     * @param string $url URL da página jw.org
     * @return string|null HTML real ou null em caso de falha
     */
    public static function fetch(string $url): ?string
    {
        $cacheKey = 'jw_html:' . md5($url);

        $cached = Cache::get($cacheKey);
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $html = self::fetchFresh($url);

        if (is_string($html) && $html !== '') {
            Cache::put($cacheKey, $html, self::TTL);
        }

        return $html;
    }

    /**
     * Executa o script Node.js (Puppeteer) e retorna o HTML.
     */
    protected static function fetchFresh(string $url): ?string
    {
        $script = base_path('scripts/jw_fetch.js');
        if (!file_exists($script)) {
            Log::warning('JwFetcher: script jw_fetch.js não encontrado', ['script' => $script]);
            return null;
        }

        $node = self::nodeBin();
        $errFile = tempnam(sys_get_temp_dir(), 'jwerr');

        // PUPPETEER_CACHE_DIR explícito: o browser fica dentro do projeto
        // (storage/puppeteer-cache) e assim funciona para qualquer usuário
        // (web = maisaqu, CLI/cron = root), independentemente do $HOME.
        $cacheDir = env('PUPPETEER_CACHE_DIR') ?: base_path('storage/puppeteer-cache');
        $env = 'PUPPETEER_CACHE_DIR=' . escapeshellarg($cacheDir) . ' ';

        $cmd = $env . escapeshellarg($node) . ' ' . escapeshellarg($script) . ' ' . escapeshellarg($url)
             . ' 2>' . escapeshellarg($errFile);

        $html = shell_exec($cmd);

        $err = ($errFile && file_exists($errFile)) ? trim((string)file_get_contents($errFile)) : '';
        @unlink($errFile);
        if ($err !== '') {
            Log::info('JwFetcher: stderr', ['url' => $url, 'err' => mb_substr($err, 0, 300)]);
        }

        // Valida: precisa ser HTML real (não a página de desafio do WAF)
        if (!is_string($html) || strlen($html) < 5000 || str_contains($html, 'awsWafCookieDomainList')) {
            Log::warning('JwFetcher: HTML inválido (provável WAF)', [
                'url' => $url,
                'tamanho' => is_string($html) ? strlen($html) : 0,
            ]);
            return null;
        }

        Log::info('JwFetcher: OK', ['url' => $url, 'tamanho' => strlen($html)]);
        return $html;
    }

    /**
     * Caminho do executável do Node.js (configurável via NODE_BIN no .env).
     */
    protected static function nodeBin(): string
    {
        $env = env('NODE_BIN');
        if (is_string($env) && $env !== '') {
            return $env;
        }
        foreach (['/usr/bin/node', '/usr/local/bin/node'] as $p) {
            if (is_executable($p)) {
                return $p;
            }
        }
        return 'node';
    }
}
