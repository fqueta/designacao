# Documentação do Projeto — Designação (DVM)

> Sistema de designações de estudantes para reuniões Vida e Ministério (JW).
> Última atualização: 03/10/2026. Inclui o CRUD `links_semanas` e a automação do Sincronizar com JW.

## 1. Visão geral

- **Framework:** Laravel 11 + PHP (ver `composer.json`), views Blade com tema AdminLTE (`jeroennoten/laravel-adminlte`), JS próprio em `public/js/lib.js`.
- **Banco:** MySQL. `.env` local: `DB_HOST=127.0.0.1 DB_PORT=3307 DB_DATABASE=maisaqu_gerdes`.
- **Multi-tenant por congregação:** existe o banco **central** (`maisaqu_gerdes`, tabela `congregacaos`) e um banco **tenant por congregação** (ex.: `ba` acessado via `ba.localhost:7008`). A conexão ativa é trocada por request — ver seção 2.
- **Domínio:** programas semanais (`meio-semana`, `fim-semana`), designações por parte (`designations`), publicadores/estudantes (`publicadores`), tipos de parte (`tags`), configurações (`qoptions`, `documentos`).

## 2. Multi-tenancy (ler antes de mexer no banco)

- `app/Http/Middleware/TenancyMiddleware.php`: lê o subdomínio (`Qlib::is_subdominio()`), busca a congregação em `congregacao::where('usuario', $subdominio)` e chama `Qlib::selectDefaultConnection('tenant', $arr_config)` — a partir daí **todos os Models usam o banco do tenant**.
- `app/Console/Commands/TenancyMigrateCommand.php`: `php artisan tenancy:migrate {usuario}` roda as migrations de `database/migrations/tenant` no banco do tenant. `TenancySeedCommand` faz o equivalente para seeders.
- **Migrations duplicadas:** quase toda tabela tem 2 arquivos — `database/migrations/XXXX_nome.php` (central) e `database/migrations/tenant/XXXX_nome.php` (tenant). Ao criar tabela nova, criar nos 2 lugares. As de correção idempotente usam `if (!Schema::hasTable(...))` (precedente: `2025_11_04_000001_create_links_semanas_table`).
- **Menus/permissões são por banco:** `menus` e `permissions` existem no central e em cada tenant. Mudança de menu precisa de migration nos 2 lugares (precedente: `2026_10_03_000001_add_links_semanas_menu`).

## 3. Estrutura relevante

```
app/Http/Controllers/            DocumentosController, FamiliaController, ... (CRUDs raiz)
app/Http/Controllers/admin/      designaController (sincronizar), PostController (programas),
                                 QoptionsController, TagsController, UserPermissions, EventController, GetProgramController
app/Http/Controllers/Api/        VmpController (scraping WOL -> partes)
app/Http/Controllers/            ApostilaController (scraping jw.org, uso parcial), LinksSemanasController
app/Services/                    LinkSemanaResolver (auto-descoberta de links JW)
app/Models/                      LinkSemana, designation, Post, Publicador, Tag, Qoption, Menu, Permission, ...
app/Qlib/Qlib.php                Helper central: formulario(), listaTabela(), qForm(), buscaValorDb0(),
                                 numero_semana(), link_programacao_woljw(), ver_PermAdmin(), ...
resources/views/padrao/          index.blade.php, createedit.blade.php (CRUD genérico reutilizado)
resources/views/programa/        createedit.blade.php (botões Sincronizar), edit_programas_semanais.blade.php
resources/views/qlib/            formulario.blade.php, campos_form.blade.php, listaTabela.blade.php
routes/web.php                   tudo dentro de Route::middleware(['web', TenancyMiddleware::class])
config/database.php              conexões mysql (central) e tenant
```

## 4. Padrão CRUD do projeto (seguir ao criar novos)

Todo CRUD (`documentos`, `tags`, `qoptions`, `links-semanas`) segue o mesmo molde:

1. **Model** em `app/Models` com `$fillable`. Se a tabela não tem `created_at/updated_at`, declarar `public $timestamps = false`. Se não tem `excluido/deletado/ativo`, **não** filtrar por eles na query (diferente dos CRUDs antigos).
2. **Controller** com: `$routa` (igual ao `url` do menu), `$label`, `$view = 'padrao'`, `$tab` (nome físico da tabela p/ `EventController`), métodos `queryX()`, `campos()`, `index/create/store/edit/update/destroy`, suporte a `ajax=s` (JSON) e `filter/limit/order/campo_order` via `$_GET`.
3. **`campos()`** — formato: `'campo' => ['label'=>..., 'active'=>bool, 'type'=>text|date|url|number|select|textarea|hidden|chave_checkbox, 'exibe_busca'=>..., 'event'=>..., 'tam'=>1-12, ...]`. Tipos `date/url/number` caem no `@else` genérico de `qlib/campos_form.blade.php` (input HTML nativo). Validação no `store/update` via `$request->validate()`.
4. **Rota:** `Route::resource('minha-rota','\App\Http\Controllers\MeuController',['parameters'=>['minha-rota'=>'id']])` dentro do grupo `tenant.auth` em `routes/web.php`.
5. **Menu + permissão:** inserir em `menus` (`url` = routa, `route` = `routa.index`, `pai` = `config` p/ área Configurações) e adicionar `routa => 's'` em `ler/ler_arquivos/create/update/delete` no JSON `permissions.id_menu` **só** dos perfis que já têm `documentos` (não liberar p/ perfis restritos). Fazer via migration central + tenant.
6. **Autorização:** `authorize('ler|create|update|delete', $this->routa)` → Gates em `app/Providers/AuthServiceProvider.php` → `Qlib::ver_PermAdmin()` lê `permissions.id_menu` do `id_permission` do usuário. Se faltar a chave, dá 403 — debugar por aí primeiro.

## 5. Fluxo "Sincronizar com JW" (ponta a ponta)

```
programa/createedit.blade.php (botão 1)
  -> public/js/lib.js sinc_partes_jw() [data-semanas + type=jw]
  -> POST /ajax/sinc-partes-jw (routes/web.php:50)
  -> designaController@sinc_partes (decodeArray dados base64)
  -> add_designacao($datas, $type)
     -> LinkSemanaResolver::resolve($data)   [seção 6]
     -> VmpController@gera_api($link, $data)  [scraping WOL, seletores #p1, h3.du-color--*]
     -> inserir_parte($vp)                   [dedup por data+numero, ignora ajudante id 28]
```

- `type=inic_fim` (botão 2) insere partes fixas início/fim, não usa JW.
- `add_designacao` aceita array de segundas-feiras ou string única; tem `sleep(2)` anti-bloqueio entre semanas.
- `Qlib::link_programacao_woljw($data)` = leitura direta `links_semanas` por `data` (override manual). O Resolver chama isso como fallback.

## 6. Tabela `links_semanas` + `LinkSemanaResolver`

- **Tabela:** `id, data DATE, link VARCHAR(255)`. Sem timestamps, sem `excluido/deletado/ativo`.
- **CRUD:** `/links-semanas` (menu Configurações → "Links JW (Semanas)"). Arquivos: `app/Models/LinkSemana.php`, `app/Http/Controllers/LinksSemanasController.php`, rota resource em `routes/web.php`, migrations `2026_10_03_000001_add_links_semanas_menu` (central + tenant).
- **Intervalo mínimo por parte:** tela do publicador (`config_designacao.blade.php`) tem coluna "Intervalo" (`config.designacao.intervalo_{id}`, 0–4 meses; a antiga coluna "Ultima" foi removida — valores `ultima_*` nunca eram lidos). `list_participants(..., $data_ref)` marca `em_intervalo`/`intervalo_ate` comparando `ultima_desta.data + N meses` com a data da semana (modal mostra selo amarelo, manual continua liberado); `ordenarPorAntiguidade()` joga intervalados para o fim; `designar_auto` pula intervalados. A data chega via `GET /ajax/list-participantes?data=Y-m-d` (JS extrai de `des2[DATA]...`). **Correção 07/12/2026:** a `ultima_desta` agora considera a mesma parte em **qualquer papel** (titular **ou** ajudante) e só datas **anteriores** à semana aberta. Antes, o próprio registro em edição (ou um futuro) virava "última desta" — o selo dizia "em intervalo até data+4 meses" e `repetiu há esta semana` de forma auto-referente — e uma participação anterior como ajudante não contava para a pausa (caso Francisco Siqueira / "Cultivando o interesse": ajudante em 28/09/2026, titular em 04/01/2027 com intervalo de 4 meses; agora bloqueado até 28/01/2027). **Correção 10/12/2026:** o intervalo também olha para **frente** (`mapProx` em `list_participants`): uma designação futura dentro do prazo bloqueia, pois o automático é acionado semana a semana e pode ser gerado fora de ordem.
- **Histórico do publicador (07/12/2026):** card na edição (`publicadores/{id}/edit`, partial `publicadores.config_designacao`) lista **todas** as designações do irmão como titular ou ajudante, da mais recente para a mais antiga, com data/dia, reunião, parte/sessão, papel, nº e observação; marca as futuras e tem contador, filtro local e rolagem. A consulta é `PublicadoresController::historicoDesignacoes($id)` (join `tags`; exclui as linhas-espelho `id_designacao=28` para não duplicar o ajudante, pois a parte principal já guarda `id_ajudante`). A tela de cadastro mostra o card vazio.
- **Intervalo mínimo de 1 mês para irmãs (10/12/2026):** no cadastro/edição de publicadora (`genero=f`), o select de intervalo não oferece "Sem intervalo" e assume 1 mês quando a chave está 0/ausente; `PublicadoresController::garantirIntervaloMinimoFeminino()` normaliza no `store`/`update` (partes visíveis 9,10,11,12,28 + qualquer `intervalo_*` existente zerado). Backfill aplicado nas 74 publicadoras não excluídas do tenant `ba` (70 ativas + 4 inativas); irmãos não foram alterados. Backup dos configs antes da mudança: `/tmp/opencode/publicadoras_config_antes_2026-12-10.json`.
- **Intervalo padrão de 4 meses para irmãos (10/12/2026):** nas 28 partes masculinas da tela (meio de semana + fim de semana), quando a chave `intervalo_*` está ausente o campo assume 4 meses; `PublicadoresController::garantirIntervaloMasculinoPadrao()` preenche apenas as chaves ausentes no `store`/`update` e preserva valores existentes (0 escolhido manualmente, 1, 2, 3 ou 4). Backfill aplicado nos 48 irmãos não excluídos do tenant `ba` (44 ativos + 4 inativos): 453 zeros elevados para 4 e 853 chaves ausentes criadas com 4; valores 1/2/3 preservados (ex.: Francisco 6/13=2, Marcos 28=2, Wesley 28=1). O publicador 139 ficou com as 28 partes em 4. A opção "Sem intervalo" continua disponível para escolha manual. Backup: `/tmp/opencode/publicadores_masculinos_config_antes_2026-12-10.json`.
- **Alternância e ocupação:** `list_participants` marca `repetiu_recente`/`repetiu_ha` (mesma parte dentro de `qoption('alternancia_semanas')`, padrão 4 semanas), `vezes_6m` (COUNT bulk por parte, desempate de variedade) e `ja_nesta_data` {numero, parte} (bulk em `designations` data=X, ambos os papéis + espelhos 28). Ordenação: livres → nunca-fez → antiguidade → variedade → tiebreaks; bloqueados no fim. Modal: selos vermelho/azul + `confirm()` em `select_m_paraticipante` via `data-avisos`. `designar_auto` pula bloqueados com aviso motivado (`motivosBloqueio`/`textoMotivos`).
- **Intervalo do ajudante (10/12/2026):** a checagem do papel Ajudante (tag 28) passou a considerar as linhas principais (`id_ajudante`) e não apenas o espelho `id_designacao=28`, que o preenchimento automático não cria. `arr_historico` ganhou `ajudante_partes`; `contaVezesParte` conta `id_ajudante`; `list_participants` bloqueia designação futura dentro do intervalo (`mapProx`). Corrigido o caso Jeferson Lopes: mantida a designação de 04/01/2027 e substituídas as de 11/01/2027 (Jeniffer Porfirio) e 18/01/2027 (Maria Barba), que estavam dentro dos 4 meses. A regra de mesmo sexo (abaixo) depois removeu essas duas ajudantes; as vagas de 11/01 e 18/01 ficaram vazias por não haver irmão livre.
- **Nome e Ajudante do mesmo sexo (10/12/2026):** é proibido designar Nome e Ajudante de sexos diferentes. `escolheAjudante()` não faz mais fallback para o sexo oposto: se não houver candidato do mesmo sexo livre, a vaga fica vazia para escolha manual. O modal do ajudante envia `id_designado_ref` e `list_participants(..., $genero_ref)` filtra a lista; `salvar_designacao2()` também limpa a combinação inválida se o Nome for trocado depois do Ajudante (aviso no retorno). Auditoria no tenant `ba`: 0 pares mistos e 0 violações futuras de intervalo. Ajustes de janeiro: removidos os pares mistos Waldir/Jeniffer (11/01) e Wellington/Maria (18/01); Jeniffer (118) foi realocada para 18/01 parte 6 (Emanuelly) e Maria (46) para 25/01 parte 4 (Iolanda); corrigidos os intervalos de Wanderclayson (11/01 e 18/01), Bianca (18/01 e 25/01), Enzo (11/01, Áudio) e Fernando (25/01, Áudio). As vagas de ajudante 11/01 (partes 4, 5 e Áudio), 18/01 (partes 4 e 5) e 25/01 (Áudio) ficaram vazias porque não havia candidato do mesmo sexo livre no prazo. Marcos Aurélio em 04/01 (Microfone volante, tag 20) **não** era violação: o intervalo da própria tag 20 é 4 meses e a designação anterior dele nessa parte foi 24/08/2026; o alerta anterior usou por engano o intervalo 28 (2 meses). Backup antes dos ajustes: `/tmp/opencode/designacoes_janeiro_antes_mesmo_sexo_2026-12-10.json`.
- **Performance do auto:** `list_participants` tem cache estático por request (chave com id efetivo — ajudante 28 reaproveita), `confere_ultima_parte` sincroniza 1x por pessoa, modo `$resumido` no auto (sem confere, `limit` 1) e `set_time_limit(180)` no endpoint. Medido no tenant ba: 41s → ~24s por semana cheia.
- **Designação automática:** botão "(3) Designar automaticamente" no card de cada semana (`edit_programas_semanais.blade.php` + `designar_auto()` em `lib.js`) → `POST /ajax/designar-auto` → `designaController@designar_auto` (só vagas vazias da semana, sem repetir pessoa, ajudante obrigatoriamente do mesmo sexo — sem fallback; espelhos 28 gerados no save).
- **Troca rápida:** botão ⇄ em cada participante (`select_participantes.blade.php` + `trocar_designado()` em `lib.js`, reescrito — o original nunca funcionou): 1º clique arma, 2º valida via `POST /ajax/validar-troca` (checagem cruzada do `aceita`, 2 reads) e troca os dois campos + rótulos, disparando o save padrão.
- **Resolver** (`app/Services/LinkSemanaResolver.php::resolve($data Y-m-d): ?string`):
  1. Banco primeiro — só link contendo `/wol/d/` vale como cache (manual tem prioridade; links `/meetings/` legados são ignorados e regravados).
  2. Data passada sem link → não inventa (retorna banco/fallback).
  3. Hoje/futura sem link → `discoverViaLibrary()`: raspa `https://wol.jw.org/pt/wol/library/r5/lp-t/todas-as-publicações/apostilas/apostila-vida-e-ministério-{ano}/{mês-slug}` (Guzzle + `symfony/dom-crawler`, já dependências), casa o texto da semana (`parseWeekText()` entende `2-8 de novembro`, `30 de novembro–6 de dezembro`, `28 de dezembro de 2026–3 de janeiro de 2027` — 1ª data = segunda) com `$data`; tenta o mês da data e depois o mês anterior (semanas de dezembro aparecem na página de novembro); valida o `/d/` (HTTP 200 + marcas `vida e minist/tesouros/apostila`) e grava `updateOrCreate`.
- **Por que não gerar `/meetings/{ano}/{semana}`:** abre página de índice que o `gera_api` não extrai (`total=0`). Tentativa anterior fez isso e foi descartada.
- **Limite real:** só funciona p/ meses que a WOL já publicou (verificado: até dez/2026; jan/2027+ retorna null até a organização publicar). Sem link, o sync registra `Sem link JW para a data X` em vez de falhar silencioso.

## 7. Comandos operacionais

```powershell
php artisan migrate                          # central
php artisan migrate:status                   # conferir batches
php artisan tenancy:migrate ba               # tenant da congregação 'ba' (troque o usuário)
php artisan route:list --name=links-semanas  # conferir rotas do CRUD
php -l app/Services/LinkSemanaResolver.php   # sintaxe
# Teste de parse/descoberta (scripts temporários em $env:TEMP\opencode, apagar depois):
php artisan tinker --execute='...'           # cuidado: aspas no PowerShell; prefira script com bootstrap/app.php + Kernel::bootstrap()
```

Logs de falha do resolver: `storage/logs/laravel.log` (`LinkSemanaResolver: ...`).

## 8. Pegadinhas — status (03/10/2026: quase todas resolvidas)

- [x] `Qlib.php` emitia `DEPRECATED` (parâmetro opcional antes de obrigatório em `dados_tab()` e `valorTabDb()`). **Resolvido:** defaults `= null` adicionados — chamadas existentes passam todos os args, comportamento idêntico.
- [x] `link_programacao_woljw()` fazia `str_replace('{ano}/{semana}')` inútil p/ links `/d/`. **Resolvido:** early-return quando o link contém `/wol/d/` (+ guard `is_string` p/ `$tl=false` do banco vazio).
- [x] Virada de ano (`dia>29 && semana>50 => ano++` errava ex.: `2025-12-29` → `/2025/1`). **Resolvido:** usa `date('o', strtotime($data))` (ano ISO-8601) em `link_programacao_woljw()` e `link_programacao_jworg()` — verificado: `2025-12-29 → /2026/1`, `2021-01-01 → /2020/53`. (Na prática o Resolver nem usa esse template, só a página da biblioteca.)
- [x] Throttle da WOL em syncs de N semanas. **Amenizadado:** página mensal cacheada em arquivo por 12h (`wol_lib_{ano}_{mes}`); sync de 8 semanas do mesmo mês = 1 download. Falhas 404 (apostila não publicada) **não** são cacheadas. Mantidos `sleep()` e timeouts.
- [ ] `TesteController@index` tem chamadas comentadas de debug — inofensivo (rota exige auth `tenant.auth`), manter como referência.

## 9. Área Displays (planilhas mensais + disponibilidade)

- **Tabelas (tenant):** `displays` (nome, local, `config` JSON `{"turnos":[{"label","ordem"}],"rodape"}`, ativo), `display_designacoes` (data × turno(label) × pessoa1..3 + autor), `display_dias` (dia `sem_atividades` → linha vermelha), `display_bloqueios` (data × turno `sem_atividades` → célula vermelha), `display_disponibilidades` (publicador × data × turno).
- **Rotas:** `resource displays` + `displays/{id}/calendario`, AJAX `ajax/display-celula|dia|bloqueio|auto`, admin `disponibilidade` (links/WhatsApp/cobertura), públicas `GET /disp/{token}` + `POST /disp/{token}/toggle` (throttle 120/min, sem login).
- **Link pessoal:** coluna `publicadores.disp_token` (hex48, backfill na migration) via `Publicador::garantirDispToken()`; coordenador manda o link no WhatsApp — o publicador marca disponibilidade por dia+turno.
- **Disponibilidade recorrente (06/12/2026):** tabela `display_recorrencias` (`id_display`, `id_publicador`, `id_parceiro` opcional, `dia_semana` 0=Dom..6=Sáb, `turno`, `por_mes` 1–5, `ativo`). Ex.: "Fernando + Patrícia, 2 sábados/mês, 11 às 13h, Cascatinha" + "1 quarta/mês, 13 às 15h, Teixeiras". Cadastro nos **dois lugares**: página pública `/disp/{token}` (`POST disp/{token}/recorrencia`, remoção só pelo dono) e painel `disponibilidade` (`POST disponibilidade/recorrencia`). O `preencherAuto` ganhou a **fase 2**: para cada regra, conta as células do mês já atendidas, reserva as datas que faltam do dia da semana (espalhadas pelo mês, ignorando `sem_atividades` e células cheias) e escala **o par junto** na mesma célula; regras recíprocas (dono e parceiro cadastram a mesma) são agrupadas por dia/turno/membros (cota = maior `por_mes`, sem dobrar). Reexecutar é idempotente.
- **Participantes dos displays (06/12/2026):** coluna `publicadores.disp_participa` enum('s','n') default 's' (a migration relaxa o `sql_mode` no ALTER por causa do `created_at` "0000-00-00" dos bancos antigos). Painel **Displays → Participantes** (`GET displays/participantes`; botões também em Displays e Disponibilidade) com busca, contadores, interruptor por publicador (AJAX `POST displays/participante`) e **Marcar/Desmarcar todos** (`POST displays/participantes-todos`). Quem está **fora**: não aparece nos selects do calendário, no "Disponíveis", no preenchimento automático (inclusive recorrências), não recebe link de disponibilidade (painel/cobertura também filtram); no link antigo vê aviso e não consegue marcar nem criar recorrência; salvar uma célula remove quem estiver fora. A elegibilidade é **somente** `inativo=n` + `disp_participa=s` — a coluna **Liberar** (`ativo`) não bloqueia mais o arranjo (decisão de 07/12/2026: "podemos remover a trava de liberar e considerar a trava display sim"). O **próprio painel** lista todos os não inativos (participando ou fora) para poder alternar; os inativos do cadastro nem aparecem (aviso mostra quantos ficaram de fora), não podem ser alternados pelo AJAX nem entram no Marcar/Desmarcar todos. O **link público** também exige só `inativo=n` + `disp_participa=s` (quem tem `ativo=n` mas participa pode marcar). A coluna **Displays** também aparece na lista/edição de publicadores (`campos()`), com fallback `n` quando o switch não é enviado.
- **Gerar disponibilidade do mês anterior (06/12/2026):** botão **Gerar do mês anterior** no painel `disponibilidade` e no calendário (`POST disponibilidade/gerar`, ability `update`). Pega o **mês mais recente com designações antes do mês aberto** e, para cada célula escalada, cria `display_disponibilidades` no mês alvo no **mesmo dia da semana + ocorrência** (ex.: 1ª quinta → 1ª quinta) e no mesmo turno. Só gera para pessoa elegível (`inativo=n` + `disp_participa=s`, **sem** exigir `ativo=s`); ignora datas/células `sem_atividades` (tabelas `display_dias` e `display_bloqueios`), turnos removidos da config, ocorrências que não existem no mês alvo e usa `insertOrIgnore` (idempotente). **Também copia a estrutura vermelha** da última planilha: células (`display_bloqueios`) e dias inteiros (`display_dias`) são mapeados para o mesmo dia da semana + ocorrência no mês alvo (ex.: 13h de terças/sábados; domingos). Para os dias inteiros, só copia fechamentos **recorrentes** (o mesmo dia da semana aparece 2+ vezes como SEM ATIVIDADES no mês de origem); feriado isolado (ex.: 25/12) não é replicado numa data aleatória do mês seguinte. Ex.: 3/12/2026 (1ª quinta, 3 turnos, dupla 19+50) → 7/1/2027 nos 3 turnos. O flash informa quantas disponibilidades foram criadas/já existiam, quantas células foram ignoradas e quantos dias/células SEM ATIVIDADES foram copiados; `origem=calendario|disponibilidade` decide o redirect.
- **SEM ATIVIDADES por célula (07/12/2026):** tabela `display_bloqueios` (`id_display`, `data`, `turno`, `tipo`, único por dia+turno) para a barra vermelha **por turno** (ex.: coluna 13h de terças e sábados, como nas planilhas de dez/2026). O calendário carrega os bloqueios do mês e pinta a célula de vermelho "SEM ATIVIDADES"; clicar nela pede confirmação e libera o turno. No modal da célula, o botão **SEM ATIVIDADES** fecha o turno (remove antes as pessoas atribuídas). AJAX `POST ajax/display-bloqueio` (ability `update`). `preencherAuto` ignora células bloqueadas nas duas fases (inclusive recorrências); o botão **Gerar do mês anterior** copia os bloqueios por dia da semana + ocorrência. O dia inteiro continua em `display_dias` (linha vermelha).
- **Lista de atribuição (06/12/2026):** `listaPublicadores()` = `excluido=n`, `deletado=n`, `inativo=n`, `disp_participa=s` (**sem** filtro `ativo=s`; a coluna Liberar não bloqueia mais). Os selects **Pessoa 1–3** do modal são **Select2 com busca** (`dropdownParent: #modal-celula`, `allowClear`), inicializados em `shown.bs.modal`; `salvarCelula` revalida no servidor (`inativo=n` + `disp_participa=s`) e recusa quem está fora. Na base atual (07/12/2026): 110 participantes elegíveis entre os 114 não inativos (4 fora, 8 inativos ocultos).
- **Permissões:** menus id 14 `displays` (raiz, perfis `documentos|qoptions|users|publicadores`) e id 15 `disponibilidade` (liberado a todos os perfis).
- **Modelo padrão (início rápido):** `Display::MODELO_PADRAO` (Teixeiras / Pq. da Lajinha — 09 às 11h, 11 às 13h, 13 às 15h; Cascatinha / FRANK TELHAS — 08:30 às 10:30h, 10:30 às 12:30h, 13 às 15h; rodapé "Alterações enviar até o dia 20."). Botão **Início rápido (modelo padrão)** em `/displays` → `POST displays/modelo` (`aplicarModelo`), idempotente por nome+local. Seeder opcional: `DisplaysModeloSeeder` (não incluída no DatabaseSeeder — locais são da congregação).
- **Migrations:** rodar nos DOIS bancos — `php artisan migrate` (central) e `php artisan tenancy:migrate ba` (tenant). Há cópias em `database/migrations/tenant/`.
- [x] **`config` do display deve ser passado como ARRAY** ao model (`cast array` faz json_encode — string gera double-encode).
- [x] **Ordem de middleware (06/12/2026):** `Authenticate` rodava ANTES de `TenancyMiddleware` (prioridade do Laravel), validando a sessão na conexão **central** → users só-existentes no tenant (ids 3–6) eram rejeitados com redirect ao login. **Resolvido:** `TenancyMiddleware` inserido em `$middlewarePriority` (`app/Http/Kernel.php`) logo antes de `AuthenticatesRequests`. Ordem final: `… StartSession, ShareErrors, Tenancy, Authenticate, SubstituteBindings, TenantAuth`.
