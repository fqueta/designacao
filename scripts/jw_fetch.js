#!/usr/bin/env node
/**
 * Busca HTML do jw.org via Puppeteer (headless Chrome) — contorna AWS WAF.
 *
 * Uso:
 *   PUPPETEER_CACHE_DIR=/caminho node scripts/jw_fetch.js <url>
 *
 * Saída (stdout): HTML real da página.
 * Erros vão para stderr com exit code != 0.
 *
 * Códigos de saída:
 *   0 = sucesso
 *   2 = uso incorreto
 *   3 = timeout global (60s)
 *   4 = HTML inválido (desafio WAF ou HTTP >= 400)
 *   1 = erro inesperado
 */
'use strict';

const path = require('path');
const fs = require('fs');

// Browser localizado dentro do projeto (storage/puppeteer-cache).
// Definido ANTES de carregar o puppeteer para funcionar com qualquer
// usuário (web = maisaqu, CLI/cron = root), sem depender do $HOME.
if (!process.env.PUPPETEER_CACHE_DIR) {
    const local = path.resolve(__dirname, '..', 'storage', 'puppeteer-cache');
    if (fs.existsSync(local)) {
        process.env.PUPPETEER_CACHE_DIR = local;
    }
}

const puppeteer = require('puppeteer');

const url = process.argv[2];

if (!url) {
    console.error('Uso: node scripts/jw_fetch.js <url>');
    process.exit(2);
}

// timeout total de 60s
const timer = setTimeout(() => {
    console.error('Timeout: jw_fetch.js excedeu 60s');
    process.exit(3);
}, 60000);

const sleep = (ms) => new Promise((r) => setTimeout(r, ms));

/** Lê o HTML atual da página, tolerando recargas em andamento (WAF). */
async function safeContent(page) {
    for (let i = 0; i < 3; i++) {
        try {
            return await page.content();
        } catch (e) {
            // "Execution context was destroyed" = página recarregando; espera e tenta de novo
            await sleep(1500);
        }
    }
    return '';
}

/** Indica se o HTML atual ainda é a página de desafio do AWS WAF. */
function isChallenge(html) {
    return !html || html.length < 5000 || html.includes('awsWafCookieDomainList');
}

(async () => {
    let browser;
    try {
        browser = await puppeteer.launch({
            headless: 'new',
            args: [
                '--no-sandbox',
                '--disable-setuid-sandbox',
                '--disable-dev-shm-usage',
                '--disable-blink-features=AutomationControlled',
                '--lang=pt-BR,pt',
            ],
        });

        const page = await browser.newPage();

        await page.setUserAgent(
            'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36'
        );
        await page.setViewport({ width: 1366, height: 768 });
        await page.setExtraHTTPHeaders({ 'Accept-Language': 'pt-BR,pt;q=0.9,en;q=0.8' });

        // Oculta sinais de automação
        await page.evaluateOnNewDocument(() => {
            Object.defineProperty(navigator, 'webdriver', { get: () => undefined });
        });

        const resp = await page.goto(url, { waitUntil: 'networkidle2', timeout: 45000 });
        const status = resp ? resp.status() : 0;
        if (status >= 400) {
            console.error('Falha: HTTP ' + status + ' para ' + url);
            process.exitCode = 4;
            return;
        }

        // O desafio do WAF pode recarregar a página sozinho — tenta até 4x
        let html = '';
        for (let tentativa = 0; tentativa < 4; tentativa++) {
            html = await safeContent(page);

            if (!isChallenge(html)) {
                break; // HTML real obtido
            }

            if (tentativa === 0) {
                // dá tempo do challenge.js executar (costuma recarregar a página)
                await page
                    .waitForNavigation({ waitUntil: 'networkidle2', timeout: 12000 })
                    .catch(() => {});
            } else {
                await sleep(1500);
                // se ainda no desafio, força um reload
                await page.reload({ waitUntil: 'networkidle2', timeout: 25000 }).catch(() => {});
            }
        }

        if (isChallenge(html)) {
            console.error('Falha: HTML parece ser desafio do WAF (tamanho=' + html.length + ')');
            process.exitCode = 4;
        } else {
            process.stdout.write(html);
        }
    } catch (err) {
        console.error('Erro: ' + (err && err.message ? err.message : err));
        process.exitCode = 1;
    } finally {
        if (browser) {
            await browser.close().catch(() => {});
        }
        clearTimeout(timer);
    }
})();
