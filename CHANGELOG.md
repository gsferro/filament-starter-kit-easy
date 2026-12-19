# Changelog

Formato baseado em [Keep a Changelog](https://keepachangelog.com/pt-BR/1.1.0/);
versionamento [SemVer](https://semver.org/lang/pt-BR/).

## [Unreleased]

### Segurança

- `composer audit` zerado: `laravel/ai` 0.10 → 1.6 (advisory PKSA-q4kk-fdbg-szk2, download de anexo remoto sem
  limite de tamanho), `fomvasss/laravel-ai-tasks` 3.24 → 3.41 (o `TenantResolver` não confia mais no cabeçalho
  de tenant por padrão) e `composer update` dos demais pacotes com aviso. Os seis pacotes abandonados da era
  laravel-lang 6 continuam listados (`--abandoned=report`), sem vulnerabilidade.
- O CI roda `composer audit --locked --abandoned=report` e falha com advisory novo.
- Pisos do `composer.json` acima das versões com advisory: `filament/filament` `^5.12.1`,
  `marjose123/filament-lockscreen` `^3.6` (contornos da trava por chamada Livewire e por caminho do painel) e
  `hoceineel/filament-quick-action-dock` `^0.2.1`.

### Alterado

- Guardrails dos agentes portados para o laravel/ai 1.x, onde o middleware do agente roda a cada passo de geração
  e a memória de conversa grava a mensagem ANTES dele (e grava também o turno que falha). As guardas que julgam a
  mensagem — orçamento, regex de prompt injection, classificador local e redator de PII — implementam
  `App\Ai\Guardrails\GuardaDeEntrada` e rodam em `AgenteBase::prompt()`/`stream()`, antes do SDK: a PII crua e a
  mensagem recusada não chegam ao provider nem a `agent_conversation_messages`. O filtro de saída e o
  `AiAuditMiddleware` rodam a cada passo; o log de auditoria passa a ter um par iniciado/concluído por passo, com
  `passo`, `tokens_entrada` e `tokens_saida`.
- `ai_runs.tokens_in` grava só a entrada não cacheada, como o próprio ai-tasks (o `inputTokens` do 1.x inclui o
  cache), e o custo usa a tarifa do modelo.
- Comentários e citações de vendor atualizados para o Filament 5.12, o filament-lockscreen 3.6 e o Laravel 13.48.
- Bloqueio de sessão no lockscreen 3.6: a trava passou a ter chave por guard e usuário, e o pacote agora trava
  também a chamada Livewire e o pedido que não é GET. O desbloqueio pelo login social usa `LockState::unlock()` (só
  zerar a chave antiga deixava a sessão travada), e a página guardada para a volta ignora chamada Livewire e
  pedido que não é GET.
- Dock: o `hoceineel/filament-quick-action-dock` 0.2.1 já mede a altura pela área visível, e a cópia corrigida
  do bundle (`public/js/kit/quick-action-dock.js`) saiu, com `DockDeAtalhos::servirScriptCorrigido()`.
- Dashboard dinâmico 1.2: o dashboard pessoal de quem é excluído fica na exclusão lógica (a restauração o
  devolve) e só sai na definitiva. Revê o ADR-07 de `status-e-exclusao-logica-de-usuario`.

### Atualizando

- **Antes do `kit:update`**, suba as dependências que o código novo exige:
  `composer require "laravel/ai:^1.3" "fomvasss/laravel-ai-tasks:^3.39" "filament/filament:^5.12.1"
  "marjose123/filament-lockscreen:^3.6" "hoceineel/filament-quick-action-dock:^0.2.1"` e um `composer update` (o `kit:update`
  não mexe no seu `composer.json`; sem isso o agente quebra com `TypeError` no middleware e o login social
  com `Class "LockState" not found`). Depois do
  `kit:update`, rode `php artisan filament:assets` (o Filament 5.12 traz assets novos).
- **Rode `php artisan migrate`**: `upgrade_agent_conversation_messages_to_steps` (o backfill do guia oficial do
  laravel/ai 1.0: `tool_calls`/`tool_results` viram `steps`, `approval_state` vira `status`; aprovação de
  ferramenta pendente de antes da migração se perde) e `add_cost_rates_to_ai_runs_table`. A
  `add_user_id_to_ai_runs_table` do ai-tasks fica de fora de propósito: o `ai_runs` guarda o identificador solto
  (RD-06), e o pacote trata a coluna como opcional.
- O `public/js/kit/quick-action-dock.js` que um `kit:update` anterior trouxe não é mais servido: pode apagar.
- Provider Bedrock: o SDK da AWS saiu das dependências do laravel/ai; quem usa roda
  `composer require aws/aws-sdk-php`.
- Guardrail próprio: o que julga a mensagem implementa `GuardaDeEntrada` (`inspecionar()`) e usa `RepassaOPasso`;
  o que age na resposta recebe `handle(PendingStep $passo, Closure $next)`. Middleware no formato
  `handle(AgentPrompt $prompt, Closure $next)` quebra com `TypeError` no 1.x.

## [0.57.0] - 2026-11-26

**Mapa interativo do kit** e **catálogo único de features**. Cada painel, sem e com o tenant ativo, e os
fluxos do kit viram diagramas interativos gerados do código pelo archify, com a prova de cada ligação; o
roteiro de features passa a ser o catálogo único, com 50 features novas. Wiki:
`wikis/specs/feat/mapa-interativo-do-kit/`.

### Adicionado

- Página **Mapa interativo do kit** no site (`/pt/referencia/mapa-interativo/` e `/en/…`), linkada pelo README:
  - por painel e modo: a árvore do que o painel registra (conferida contra o painel vivo), o resumo por domínio
    de feature, os mapas de cada domínio e, no `/app`, o comparativo sem → com tenant;
  - os fluxos: sequências (login, 2FA, login social, recuperação de senha, bloqueio de sessão, convites, troca
    de organização, chat e ledger de IA, exceções), os workflows de `kit:install`, `kit:update` e
    `kit:tenancy`, os ciclos de vida de conta, convite e sessão, os fluxos de dados (configurações e IA), o
    modelo de dados, as classes, a linha do tempo das versões e os tempos de instalação e de CI;
  - cada peça mostra as F-nn que entrega, e cada ligação traz a prova — o arquivo e o trecho do código —
    num card, com o passaporte da peça levando à linha no GitHub, no commit publicado;
  - a peça condicional — só disponível com tenant ou com uma chave desligada de fábrica, como o `TenantResource`,
    os hubs, o dashboard dinâmico e o chat do assistente — leva a marca da condição no desenho e no card "Condições de disponibilidade", e
    só entra no diagrama do modo em que abre: o `/admin` e o `/app` têm diagramas sem e com tenant onde o
    conjunto muda, e um comparativo sem → com cada.
- O modelo versionado do mapa (`site/mapa/pecas.json` e `ligacoes.json`, a prova como âncora de trecho, nunca
  número de linha), o gerador `site/mapa/gerar.mjs`, que roda no fim do `npm run build` do site, e o
  posicionador `site/mapa/posicionar.mjs`, só de desenvolvimento. Os dois recusam, com a mensagem `[mapa]` que
  nomeia o culpado, o que não podem usar — JSON quebrado, peça fora do modelo, condição de disponibilidade ou
  `modos` de diagrama que não se leem, ligação sem prova, prova cujo
  trecho não está no arquivo ou só aparece em comentário, pasta de saída com o que o gerador não gerou —, antes
  de baixar o archify e de apagar a saída; só o layout, que o archify confere ao renderizar, fica para depois.
- O archify entra pelo download raso de um commit fixo (`site/mapa/archify.mjs`), conferido antes de usar;
  nenhuma dependência npm nova.
- `site/verifica-mapa.mjs`: o CI do site abre os diagramas nos dois idiomas e confere, contra a fonte, as
  peças e os rótulos, a prova de cada ligação, a busca, o passaporte e a interface no idioma da página; audita
  um diagrama de cada tipo, idioma e tema e reprova violação `serious`/`critical` do WCAG 2.1 AA, tolerando
  só dois defeitos do próprio archify, reconhecidos pela regra e pelo elemento; e reprova erro de console.
- Rule `.ai/rules/catalogo-de-features.md`: feature nova entra no roteiro nos dois idiomas, o número só
  cresce, e a peça nova entra no mapa com as F-nn que entrega.

### Alterado

- O **roteiro de features** vira o catálogo único: F-72 a F-121 (as features que o código, as páginas, o
  README e os pacotes entregavam sem número), a coluna **Origem** (pacote, código próprio, ou pacote com
  customização própria) em todas as tabelas e 16 trechos defasados corrigidos sem trocar número — entre eles
  a rota do perfil na F-07 em inglês.
- A referência de pacotes passa a listar os 91 pacotes dos manifestos (faltavam quatro).
- O `pages.yml` só publica a partir da `main`: o mapa liga cada prova ao commit do build, e um dispatch de
  outro ramo publicaria links para um commit que some com o ramo.
- Os jobs `qualidade` e `cobertura` do CI instalam o Node 24: as guardas do mapa rodam o gerador e o
  posicionador num clone descartável do repositório.

### Corrigido

- O job `telas` falhava de forma intermitente na varredura de acessibilidade do `/app`: o axe media
  o contraste durante a transição de opacidade com que o Filament faz entrar o `.fi-main-ctn`, e o
  texto escuro saía `#d0d0d0` sobre `#fafafa`. `comTelaAssentada()` (`tests/Pest.php`) espera as
  animações finitas terminarem antes de cada `assertNoAccessibilityIssues()`.

### Atualizando

- Nada a instalar, migrar, publicar ou semear: nenhuma migration, settings, dependência PHP ou JS, asset nem
  arquivo de `app/`, `config/` (fora o marcador), `resources/` ou `routes/` mudou. O site (`site/`, `docs/`) e o
  CI ficam fora do pacote (`export-ignore`) e fora de `KitUpdate::CAMINHOS_DO_KIT`.
- O `kit:update` traz `.ai/rules/catalogo-de-features.md` (nova; só se aplica no repositório do kit),
  `.ai/rules/index.md`, `wikis/glossario.md`, `tests/Pest.php` (os helpers das guardas do mapa), os cinco
  arquivos de teste do mapa (`tests/Kit/MapaInterativo*Test.php` e `tests/Tenancy/MapaInterativoTenancyTest.php`)
  e citações de linha em `tests/Kit/KitArteTest.php`, `tests/Kit/LinkDoPainelSemTenancyTest.php` e
  `tests/Browser/RoteiroDoKitTest.php`.
- **Teto de pulados fora da árvore do kit: 1173 → 1612 (+439)**, medido com `--log-junit` numa extração do
  `git archive` de `579cbc51` (os testes da release), só nos arquivos novos — todos os casos pulam pela guarda
  `naArvoreDoKit()`: `MapaInterativoCatalogoTest` 64, `MapaInterativoDiagramasTest` 148,
  `MapaInterativoPublicacaoTest` 65, `MapaInterativoTest` 135 e `MapaInterativoTenancyTest` 27.
- Roteiro: `wikis/atualizacoes/v0.57.0.md`.

### Defaults mudados

- nenhum

### Validação local dos quatro cenários (2026-11-26)

- **Os quatro cenários de `wikis/checklist-de-release.md`** rodaram em 2026-11-26 **sobre a tag publicada** `v0.57.0`
  (anterior `v0.56.0`), em `validacao-v0.57.0/` fora da árvore do kit. O `kit:update --all` dos cenários 3 e 4 aplicou
  **14 arquivos (6 novos no kit e 8 modificados)**, a lista de "Atualizando" acima, presentes nos quatro. Sem migration:
  `Nothing to migrate` no `migrate --force` dos cenários 3 e 4.

  | Cenário | Saída de `php artisan test --testsuite=Kit,Tenancy --parallel --processes=4 --compact` | `kit.version` | tenancy |
  |---|---|---|---|
  | 1 `novo-sem-tenant` — `create-project` `v0.57.0` | `{"tool":"pest","result":"passed","tests":6728,"passed":5116,"assertions":26371,"duration_ms":1011147,"skipped":1612}` | `0.57.0` | `NAO` |
  | 2 `novo-com-tenant` — `create-project` `v0.57.0` + `kit:tenancy --force` | `{"tool":"pest","result":"passed","tests":6728,"passed":5116,"assertions":26371,"duration_ms":1014595,"skipped":1612}` | `0.57.0` | `SIM` |
  | 3 `velho-sem-tenant` — `create-project` `v0.56.0` + `kit:update --all` + `filament:assets` + `migrate --force` | `{"tool":"pest","result":"passed","tests":6728,"passed":5116,"assertions":26371,"duration_ms":1015754,"skipped":1612}` | `0.57.0` | `NAO` |
  | 4 `velho-com-tenant` — `create-project` `v0.56.0` + `kit:tenancy --force` + commit + `kit:update --all` + `filament:assets` + `migrate --force` | `{"tool":"pest","result":"passed","tests":6728,"passed":5116,"assertions":26371,"duration_ms":1075879,"skipped":1612}` | `0.57.0` | `SIM` |

  **Teto de pulados: 1612, e não 1600.** A conta da release partia do 1161 que o roteiro da `v0.56.0` anunciava, número
  que não tinha sido medido sobre uma tag (não houve cenários entre a `v0.52.0` e a `v0.56.0`). Medido agora na tag
  publicada `v0.56.0`, na mesma máquina e com o mesmo comando, mais `--log-junit`:
  `{"tool":"pest","result":"passed","tests":6289,"passed":5116,"assertions":26371,"duration_ms":1005267,"skipped":1173}`,
  39 arquivos com pulados. A `v0.57.0` soma exatamente os 439 dos cinco arquivos do mapa (medidos com `--log-junit` no
  cenário 1: 64, 148, 65, 135 e 27), e fora deles os testes da `v0.56.0` e da `v0.57.0` só diferem em citações de
  linha, sem skip novo. O roteiro `wikis/atualizacoes/v0.57.0.md` servido pela tag ainda diz 1600: quem atualiza da
  `v0.56.0` e vê **1612** está dentro do esperado. O da `v0.56.0` diz 1161, e o efetivo é 1173.

## [0.56.0] - 2026-11-19

Opção para **permitir ou bloquear o "+" no e-mail do cadastro** (`fulano+loja@gmail.com` cai na caixa de
`fulano@gmail.com`, então uma caixa só rende cadastros sem fim). Wiki: `wikis/specs/feat/email-com-mais/`.

### Adicionado

- Opção **Permitir "+" no e-mail ao cadastrar**, na aba Registro de `/admin/configuracoes-da-aplicacao`
  (seção "E-mail com "+"") e em `KIT_EMAIL_PERMITIR_MAIS`. Nasce **ligada**: nada muda até o admin desligá-la.
  Desligada, recusam o "+" antes do "@", com a mesma mensagem:
  - o cadastro aberto (`/app/register` e `/cadastro`), também pela guarda de `RegistroAberto::registrar()`;
  - o convite para conta nova, um a um e em massa (no lote, o endereço sai com o motivo próprio e os outros seguem);
  - a tela de usuários do `/admin` e do `/app`, ao criar e ao trocar o e-mail;
  - o login social que criaria uma conta (o aviso diz o motivo, e não a recusa genérica de convite);
  - a troca de e-mail no perfil (`App\Livewire\InformacoesPessoais`, registrado como `personal_info` nos três painéis).
- Leitor único `App\Support\EmailComMais`.
- `tests/Kit/EmailComMaisTest.php` (CT-01..CT-31) e casos em `tests/Tenancy`.

### Alterado

- Desligada, o convite para conta nova com "+" enviado antes de desligar não se aceita mais: quem abre o link (ou entra pelo login social com ele) vê o motivo e o pedido de um convite sem o "+", o Reenviar some e o lembrete o pula — revogue e convide o endereço sem o "+".
- **O badge de cobertura nasce do CI, não de um JSON commitado.** O job `cobertura` grava o JSON a
  partir da medição (`kit:cobertura --write`), e o job novo `badge` o publica no branch órfão
  `badges` — só na `main` e só depois do `cobertura` verde. O `.github/badges/cobertura.json` saiu do
  repositório, os READMEs apontam o endpoint do shields.io para o branch `badges`, e a tabela
  "Qualidade" e a página de cobertura deixaram de escrever o percentual à mão. Antes, toda PR que
  cruzava um ponto percentual deixava a `main` vermelha até alguém commitar o número novo.
  `[CT-20]` e `[CT-49]` mudaram de contrato junto.
- O job `telas` guarda as telas dos cenários de navegador que falharem (`actions/upload-artifact`,
  pinada por SHA, 7 dias).
- O job `telas` deixou de falhar de forma intermitente nos logins e no cadastro pela tela: o campo de
  senha do Filament vive num componente Alpine assíncrono (`x-load`), e ao inicializar depois do
  `fill()` ele apagava a senha digitada. `comLivewirePronto()` (`tests/Pest.php`) espera esse estado
  antes de digitar.

### Não muda

- Conta que já tem "+" continua entrando e salvando o perfil; convite para um e-mail que já é de uma conta passa
  (não cria conta, só vincula).
- Só um "desligado" explícito bloqueia (`false`, `0`, `off`, `no`): a chave ausente ou vazia permite.
- Os comandos `kit:install` e `kit:admin` ficam fora (são do operador da instalação).

### Atualizando

- **Rode `php artisan migrate`**: a migration de settings `2026_11_19_100000_add_email_permitir_mais_to_kit_settings`
  cria a opção, semeada do `.env` (ausente = permitido). Sem ela, o settings do kit acusa a propriedade que falta
  (`MissingSettings`) e o boot passa a ler TODAS as opções da tela do `.env`, não só esta — rode o `migrate` antes de
  usar o painel.
- Os helpers `registrarAberto()`, `conviteCom()`, `aceitarConvite()` e `conviteSocialPara()` passaram para o
  `tests/Pest.php`: quem tinha cópia própria nos testes recebe o arquivo novo e remove a cópia.
- Roteiro: `wikis/atualizacoes/v0.56.0.md`.

### Defaults mudados

- nenhum

## [0.55.1] - 2026-11-18

Débitos de verificação G, H, J e K da aparência das telas de acesso (v0.53). Nada muda no comportamento, exceto
a correção de acessibilidade abaixo. Wiki: `wikis/specs/feat/debitos-da-aparencia-das-telas/`.

### Corrigido

- **Acessibilidade das telas de acesso**: o alternador de tema (claro/escuro/sistema) das telas de login, recuperação
  de senha e cadastro tinha botões `menuitemradio` sem o `menu` pai, e o axe acusava `aria-required-parent`
  (crítico) em todas elas. A sobrescrita
  `resources/views/vendor/filament-auth-designer/components/partials/theme-toggle.blade.php` dá ao wrapper o
  `role="menu"` (o rótulo "Tema" fica no grupo de dentro, do Filament). Viaja com o `kit:update`.

### Adicionado

- `tests/Browser/AcessibilidadeDasTelasDeAcessoTest.php`: axe nas três telas, nos dois layouts (clássico e painel de
  marca) e nos dois temas; o percurso por teclado no clássico; e a transição entre as telas com "reduzir movimento"
  no sistema, que não anima.
- CT-110..CT-113 em `tests/Kit/AparenciaDasTelasPorTelaTest.php`, da revisão adversarial dos casos do Adendo 4
  (transição entre as telas): o painel desliza e o formulário espera, o CSS global não declara a transição, o
  cadastro segue a opção do login, o valor gravado `0`/vazio, e a volta para o login na lista de destinos.
- CT-114 em `tests/Kit/AparenciaDasTelasDeAcessoTest.php`: a sobrescrita do alternador tem de ser o partial do
  pacote instalado mais o `role="menu"` — uma mudança do pacote não fica escondida atrás da cópia.
- O helper `visitaComMovimentoReduzido()` passa para o `tests/Pest.php`.

### Atualizando

- Só arquivos: a sobrescrita do partial, os testes e o `tests/Pest.php`. Sem migration, dependência ou asset novo.
  Roteiro: `wikis/atualizacoes/v0.55.1.md`.

### Defaults mudados

- nenhum

## [0.55.0] - 2026-11-18

Item 8.2 do roadmap: **dependências declaradas × usadas**, como relatório. Duas dependências de
desenvolvimento novas; nada muda em runtime. Wiki: `wikis/specs/feat/verificacao-de-dependencias/`.

### Adicionado

- `maglnet/composer-require-checker` e `icanhazstring/composer-unused` no `require-dev`, e os scripts
  `composer deps:check` (as duas), `deps:unused` e `deps:require`. Ficam FORA do `composer test`.
- No CI, o job `qualidade` roda as duas e publica a saída no resumo do job, **sem reprovar** (decisão do
  mantenedor: só relatório).
- `composer-unused.php` na raiz: exclui só os 4 pacotes que o kit usa por um caminho que a ferramenta não
  enxerga (`anselmokossa/filament-sentinel`, `laravel/pulse`, `laravel/reverb`, `spatie/laravel-backup`), cada um com o motivo. Viaja com o `kit:update`.
- A triagem de 2026-11-18 em `wikis/qualidade-de-codigo.md`: **4 pacotes sem uso**
  (`awcodes/filament-badgeable-column`, `lara-zeus/progress`, `livewire/blaze` — instalado sem nenhum `@blaze` —,
  `syriable/filament-activitylog`) e **181
  símbolos** de dependências só transitivas usadas direto e de oito extensões PHP não declaradas, com as
  recomendações. Nenhuma dependência de produção mudou.

### Atualizando

- **A instalação de desenvolvimento passa a exigir a extensão PHP `sodium`**: o `composer-require-checker` 4.24 depende do `php-standard-library`, que a exige, e limita o PHP a 8.4 e 8.5. No Windows, descomente `extension=sodium` no `php.ini`. A versão 4.17 (sem essa dependência) foi testada e recusada: ela rebaixaria o `symfony/console` de produção de 8.1 para 7.4. Quem instala com `--no-dev` não é afetado.
- `composer require --dev "maglnet/composer-require-checker:^4.16" "icanhazstring/composer-unused:^0.9"` —
  o `kit:update` traz o `composer-unused.php` e relata a diferença do `composer.json`, sem aplicá-la. Os
  três scripts `deps:*` entram à mão no `composer.json` do projeto (copie do kit).

### Dependências

Incluídas nesta release (PRs do dependabot com a CI verde, mais o Pest, aplicado à mão porque o PR
entrou em conflito com o lock):

- `nunomaduro/collision` 8.9.5 → 8.9.6 (#200), `livewire/blaze` 1.0.19 → 1.0.21 (#195),
  `spatie/laravel-backup` 10.3.3 → 10.4.0 (#198), `concurrently` 10.0.6 → 10.0.7 (#199),
  `driftingly/rector-laravel` 2.5.0 → 2.7.3 (#196)
- `pestphp/pest` 5.1.1 → **5.3.7** (no lugar do #197): a 5.3.5 do PR quebrava o `--parallel`
  (`TypeError` no `WrapperRunner::getTestFiles()`); a 5.3.6 corrigiu, e a suíte Kit em paralelo passa
  com a 5.3.7 (5.390 testes, 0 falhas). Sobe junto o PHPUnit 13.3 → 13.4

### Defaults mudados

- nenhum

## [0.54.0] - 2026-11-18

Item 1 do roadmap: **preferências de aparência por usuário**. Três migrations (duas de tabela, uma de
settings); a aparência de quem não escolhe nada não muda. Wiki: `wikis/specs/feat/preferencias-de-aparencia/`.

### Adicionado

- Seção **Aparência** no Meu perfil dos três painéis: cada pessoa escolhe densidade do layout, tamanho da
  fonte, cor primária (da lista de cores do kit) e o modo do menu lateral ao recolher. Cada campo começa
  em "Padrão", e a escolha é uma só por pessoa, valendo nos três painéis. Gravada em `users.aparencia`
  (JSON, fora do `$fillable`); lida sempre reduzida ao vocabulário — valor ilegível cai no padrão, sem erro.
- Na aba **Aplicação** de *Configurações da aplicação*, a seção nova **Aparência dos painéis**: a chave
  *Cada pessoa pode escolher a própria aparência* (`aparencia_por_usuario`, ligada) e dois padrões novos
  da instalação — **tamanho da fonte** (`pequena`, `normal`, `grande`, `muito-grande`; redeclara as
  variáveis `--text-*` no mesmo `<style>` do `--spacing`) e **menu lateral ao recolher** (`icones`, o de
  sempre, ou `oculto`, que esconde tudo e põe o botão de reabrir no topo). A densidade do layout mudou de
  *Comportamento dos painéis* para esta seção.
- Com organizações: interruptor **Liberar a aparência pessoal** no cadastro da organização
  (`tenants.aparencia_por_usuario`, **desligado**), visível só com a chave da instalação ligada. Dentro de
  `/app/{organização}`, a escolha da pessoa só vale com as duas chaves ligadas; onde vale, a cor da pessoa
  vence a da organização.
- `wikis/candidatas-a-pacote.md`: o que o kit implementou no próprio código e pode virar plugin Filament
  independente, com arquivos, acoplamento ao kit e esforço de extrair. As preferências de aparência são
  a primeira candidata.
- `App\Support\AparenciaDoUsuario` (o decisor único: "a escolha pessoal vale aqui?" e o valor efetivo
  de cada preferência), `App\Support\TamanhoDaFonte` e `App\Support\ModoDoMenu`.

### Atualizando

- `php artisan migrate` (três migrations: `users.aparencia`, `tenants.aparencia_por_usuario` e os três
  campos novos do settings).
- **A chave da instalação nasce ligada**: logo depois da atualização, todo mundo vê a seção "Aparência"
  no Meu perfil. Nada muda na tela de ninguém até a pessoa escolher. Para não oferecer a escolha,
  desligue em *Configurações da aplicação* → *Aplicação* → *Aparência dos painéis*, ou
  `KIT_APARENCIA_POR_USUARIO=false` antes do `migrate`.
- Projeto que mudou à mão `->sidebarCollapsibleOnDesktop()`, `->sidebarWidth()` ou o `bootUsing` dos
  providers de painel revisa o diff: as três linhas passaram a ler `AparenciaDoUsuario`.

### Defaults mudados

- nenhum para quem não escolhe nada: fonte `normal` e menu `icones` reproduzem o comportamento anterior

## [0.53.2] - 2026-11-17

Correção do item 9 do roadmap: excluir pela tela um papel que tinha convite respondia **500**. Sem
migration e sem default mudado. Wiki: `wikis/specs/feat/excluir-papel-com-convites/`.

### Corrigido

- Excluir um papel com convite **Pendente** é recusado com o aviso "Papel com convite pendente", que
  lista os e-mails pendentes de cada papel (até cinco por papel, depois "e mais N"). Nada é apagado.
  Vale nas três exclusões da tela de papéis — a ação da linha, a do cabeçalho da edição e a exclusão
  em massa, que não exclui nenhum papel da seleção se um deles está bloqueado.
- Convites **Aceitos, Recusados ou Expirados** não bloqueiam mais a exclusão: saem junto com o papel,
  um a um, e cada remoção fica em `/infra/audits`.
- Quem pode excluir papéis mas não pode ver convites (`ViewAny:Convite`) vê só a quantidade de
  convites pendentes, sem e-mail, e o aviso pede que procure quem administra os convites.
- A regra mora em `Role::delete()` e é atômica: se qualquer passo falhar — inclusive um convite
  criado ou reenviado no meio —, nada muda; o papel mantém permissões, usuários e convites. Antes
  disso, o `deleting` do spatie já desligava permissões e usuários do papel antes de o banco recusar.
- `Convite::pendentes()` (scope) passa a ser a regra única de "pendente", usada pela caixa de
  entrada, pela busca do token e pela exclusão do papel.

### Atualizando

- Nada a rodar além de aplicar os arquivos. Teste do projeto que simulava "o papel do convite sumiu"
  com `$papel->delete()` precisa apagar pela query (`apagarPapelPelaQuery()` em `tests/Pest.php`),
  porque o model agora recusa papel com convite pendente.

### Defaults mudados

- nenhum

## [0.53.1] - 2026-11-15

A v0.53.1 é a entrega da v0.53.0. A tag `v0.53.0` foi publicada por engano no commit da v0.52.1 e o Packagist, que não deixa uma versão estável mudar de conteúdo, guardou essa referência: quem instalou a v0.53.0 pelo `composer create-project` recebeu o código da v0.52.1, com o marcador `0.52.1`. A tag `v0.53.0` voltou a esse commit e não deve ser usada; este roteiro vai direto da v0.52.1 para a v0.53.1.

A v0.53.1 traz a **aparência das telas de acesso** escolhida na tela, com preview e por organização. Duas migrations, as duas vazias: as telas continuam idênticas até alguém escolher o painel de marca. Wiki: `wikis/specs/feat/aparencia-das-telas-de-acesso/tela-de-login-personalizavel/`.

### Adicionado

- Aparência das telas de acesso escolhida na tela (`wikis/specs/feat/aparencia-das-telas-de-acesso/`): a aba
  **Telas de acesso** de *Configurações da aplicação* troca o layout das telas de autenticação vestidas pelo Auth Designer nos três
  painéis — login, cadastro, recuperação e redefinição de senha, confirmação de e-mail, dois fatores e bloqueio de
  sessão — entre o **clássico** (o de sempre, o default) e o **painel de marca**: o formulário de um lado e, do
  outro, um painel arredondado de largura escolhida (30% a 70%, o `mediaSize` do Auth Designer) com cor ou arte de
  fundo, a logo num selo claro, um destaque no meio (a logo grande ou uma imagem PNG/JPEG/WebP enviada), uma
  ilustração de rede de pontos parada ou em movimento (com botão de pausar e respeito a "reduzir movimento"), cor
  própria da ilustração e duas frases opcionais. No celular o painel vira uma faixa curta acima do formulário,
  só com a logo ou o nome da aplicação. **Uma aparência por tela**: login, cadastro e "esqueci a senha" têm
  seções próprias no editor ("Igual ao login" ou a sua; na organização, login e cadastro), e cada uma pode ter outro lado, outra largura ou outro
  layout. A frase e o apoio aceitam a formatação do rodapé da tela de login (Markdown seguro: negrito,
  itálico, tachado, link). O fundo de cor oferece a cor primária (padrão do Filament) ou uma cor própria, e
  há fundo em gradiente (duas cores e três direções, com os textos numa faixa escura legível). Login social
  e desafio anti-robô continuam no formulário em qualquer layout. **Transição entre as telas** (View Transitions
  API, sem JavaScript novo, ligada por padrão, uma opção no login): do login para o cadastro ou o "esqueci a
  senha", o painel desliza para o lado da outra tela e o formulário aparece aos poucos; só em computador e sem
  "reduzir movimento". Um **preview** mostra login, recuperação de
  senha e cadastro com as alterações ainda não salvas, em largura de computador e de celular, sem autenticar nem
  enviar nada. Com organizações, o formulário de cada uma ganha a seção **Telas de acesso**: usar a aparência
  padrão ou ter a sua, que vale no login com `?org=`, no cadastro e no bloqueio de sessão dela. Camada no kit,
  sobre o `caresome/filament-auth-designer`, sem pacote novo nem layout publicado. Documentação:
  `docs/{pt,en}/autenticacao/aparencia-das-telas.md`.

### Atualizando

- Rode `php artisan migrate` (settings `aparencia_das_telas` e a coluna `tenants.aparencia_das_telas`, as duas
  vazias) e `php artisan filament:assets` (CSS do kit). As telas continuam idênticas até alguém escolher outro
  layout. O `kit:update` passa a trazer `app/Filament/Pages/Auth/TelaRedefinirSenha.php` (registrada nos três
  providers) e `TelaVerificacaoDeEmail.php` (no `/app`, o único painel com a confirmação de e-mail no ar) — a
  redefinição de senha e a confirmação de e-mail eram as páginas do pacote: quem mudou à mão o bloco
  `AuthDesignerPlugin` dos providers revisa o diff.

### Defaults mudados

- nenhum

## [0.52.1] - 2026-11-13

A v0.52.1 corrige o cadastro por convite que terminava em **403** com o login unificado desligado quando o
papel do convite é de outro painel que não o `/app` (#191), fecha os bumps de dependência abertos pelo
dependabot (#177, #180 a #190) com os ajustes de análise estática que eles exigiram, e publica o primeiro
roteiro de atualização escrito antes da tag. Nada a instalar nem migrar. Wiki:
`wikis/specs/fix/convite-painel-do-papel/`.

### Corrigido

- Em relação ao código que chegou a sair na tag `v0.53.0`, achados no teste manual (Playwright, com login social
  e reCAPTCHA, com e sem organizações): entrar no painel pelo login com a transição ligada não registra mais
  uma promessa rejeitada ("Transition was aborted because of invalid state") — a página que sai pula a
  transição para um destino que não participa dela; e desligar "Usar a aparência padrão" no formulário da
  organização não gera mais "Livewire Entangle Error" no console.

- Cadastro por convite com o login unificado **desligado** não termina mais em 403 quando o papel do convite
  é de outro painel (#191, `wikis/specs/fix/convite-painel-do-papel/`). O link do convite é sempre o cadastro
  do `/app`, e o `RespostaDeCadastro` caía no painel corrente depois de descartar a URL pretendida
  inacessível: um convite `infra` (ou `admin` sem organização) terminava no `/app`, que a conta não acessa.
  Agora, quando o painel corrente é inacessível e não sobra pretendida acessível, a conta vai ao painel que
  acessa (o default, se for um deles, senão o primeiro na ordem dos painéis — `DestinoAposLogin::painelSemEscolha()`);
  sem nenhum painel acessível, a sessão é encerrada e a pessoa volta ao login com o aviso "Sua conta não tem
  acesso a nenhum painel.", o mesmo da escolha de painel do modo ligado. Com o painel corrente
  acessível, nada muda. O modo ligado já não tinha o defeito.
- No cadastro, a URL pretendida de um painel com organização só vale se a conta acessa a organização da URL:
  `/app/outra` para quem só é da `acme` era aceita e terminava em 404 do Filament. Rotas do painel fora da
  organização (verificação de e-mail, login) continuam aceitas. O login unificado e o social não mudam.
- `larastan/larastan` 3.15 e `laravel/framework` 13.42 passaram a anotar `Seeder::$command` como anulável: os
  seeders do kit (`DashboardPadraoSeeder`, `DemoTenancySeeder`, `ShieldPermissionsSeeder` e
  `SeederDeOnboardingDeTenancy`) usam `$this->command?->`, e um seeder chamado sem comando (por exemplo,
  `app(Seeder::class)->run()`) não estoura mais ao avisar. O `kit:cobertura` perdeu duas checagens
  `is_string()` que o tipo novo do `argument()`/`option()` tornou redundantes.

### Alterado

- Nota de deploy em *Configuração global do Filament* (pt/en): com o `DocumentRoot` na raiz do projeto, o
  Apache aplica `DirectorySlash` em `/app` (um diretório do Laravel) e a regra de barra final do
  `public/.htaccess` monta `/public/app`. O conserto é apontar o `DocumentRoot` para `public/`, ou
  `DirectorySlash Off` no `.htaccess` da raiz.
- Dependências (dependabot): `laravel/framework` 13.36.0 → 13.42.0 (#184), `spatie/laravel-settings` 3.9.0 →
  3.10.2 (#177), `larastan/larastan` 3.13.0 → 3.15.0 (#185), `rector/rector` 2.7.0 → 2.8.4 (#183),
  `laravel/pint` 1.30.5 → 1.32.3 (#182), `vite` 8.3.4 → 8.3.8 (#187), `laravel-vite-plugin` 3.2.0 → 3.2.1
  (#186), `tailwindcss` e `@tailwindcss/vite` 4.3.3 → 4.3.5 (#188, #190), `playwright` 1.64.1 → 1.65.0
  (#189), `actions/setup-node` 7.0.0 → 7.1.0 (#181) e `shivammathur/setup-php` 2.37.2 → 2.40.0 (#180).

### Adicionado

- Roteiro de atualização por agente (`wikis/specs/feat/roteiro-de-atualizacao/`): toda publicação, release ou
  hotfix, passa a ter um prompt em `wikis/atualizacoes/vX.Y.Z.md` que um agente segue para levar um projeto da
  versão anterior para a nova usando o `kit:update` como ferramenta — o que muda, os cuidados, as decisões que são
  do dono do projeto (cada default mudado vira pergunta, com a recomendação da release e o default seguro sem
  resposta), os passos com evidência, a conferência e as paradas. O contrato das nove seções está em
  `wikis/atualizacoes/README.md`; o primeiro roteiro é o `v0.52.0.md` (origem `v0.51.2`, link na `main`, porque nasceu
  depois da tag). O agente lê o roteiro pela URL raw
  `https://raw.githubusercontent.com/gsferro/filament-starter-kit-easy/v{versão}/wikis/atualizacoes/v{versão}.md`,
  confere também o arquivo na `main` e, na dúvida, para; uma cópia do roteiro da versão instalada viaja em
  `wikis/agentes-e-skills.md` ("Atualizar o projeto pelo agente"). A guarda `tests/Kit/RoteiroDeAtualizacaoTest.php`
  reprova no CI da `main` o commit de versão sem roteiro válido, o workflow de release reprova a tag sem o roteiro
  ou sem as nove seções, e o `wikis/checklist-de-release.md` ganha a etapa pré-release obrigatória (com a lista
  `### Defaults mudados` da seção da versão neste arquivo) e o cenário pós-release com agente em sessão nova.
  Nada muda no código da aplicação nem no `kit:update`.

### Atualizando

- Nada a instalar nem migrar. Rode `composer install` e `npm install` para trazer as versões novas do
  `composer.lock` e do `package-lock.json`. Quem mudou à mão o `app/Http/Responses/RespostaDeCadastro.php`
  ou o `app/Support/DestinoAposLogin.php` revisa o diff.

### Defaults mudados

- nenhum

## [0.52.0] - 2026-10-23

### Adicionado

- Tutorial guiado nos três painéis (`wikis/specs/feat/onboarding-guiado/`), sobre o
  `wallacemartinss/filament-onboarding`: jornadas de primeiros passos com checklist flutuante, tours por
  feature e a página **Primeiros passos** (`/{painel}/onboarding`). Nasce **desligado**: o interruptor
  *Usar o tutorial guiado* fica na aba Aplicação de `/admin/configuracoes-da-aplicacao`, semeado por
  `KIT_ONBOARDING=false`. Desligado, o checklist, os tours, a página e a autoria de jornadas e
  condições (no `/admin`) somem e respondem **404**, inclusive numa tela já aberta. Ligado, quem vê
  é quem tem `View:PrimeirosPassos`. O conteúdo vem de `php artisan db:seed --class=OnboardingSeeder`
  (fora do `DatabaseSeeder`, idempotente): um seeder filho por feature em `database/seeders/Onboarding/`,
  21 sempre e 6 só com multi-organização. Cada passo aparece só para quem abre a tela dele no painel, e
  o passo de uma feature desligada (dock, bloqueio de tela, dashboard dinâmico, hub, agentes de IA,
  central de comandos) sai do checklist e do percentual até ela voltar. O passo do dashboard dinâmico
  aparece só para quem pode montá-lo (`Manage:Dashboard`). `kit:install --onboarding` (ou o "sim" na
  pergunta interativa) semeia sem ligar o interruptor; uma falha nessa semeadura não interrompe a
  instalação, que mostra o resumo com a senha e o comando para semear depois. A rule
  `.ai/rules/onboarding.md` e o `tests/Kit/InventarioDeOnboardingTest.php` exigem um seeder filho (ou
  uma isenção declarada) para toda tela de painel nova. Revisão do diff em duas rodadas (`/code-review
  high` e passe de eixos): 5 achados viraram premissa, caso de teste e correção (P-20 a P-24), e os
  demais foram corrigidos direto ou rejeitados com motivo. O quality gate, com o kit servido, pegou mais três
  (P-25, P-26 e a página "Primeiros passos" que dava 500 depois do primeiro passo concluído, porque o
  `Date::use(CarbonImmutable)` do kit quebrava o retorno tipado do pacote): a view publicada da página passou a
  ser do kit, e o acesso a cada tela do checklist é decidido uma vez por request. Nos ciclos 3 e 4, o contraste do
  botão primário, do texto secundário e do rótulo "Concluída" passou ao AA nos dois temas (variáveis
  `--fio-theme-*` do pacote no CSS do kit) e o checklist aberto passou a fechar com Esc, mesmo com a tecla
  repetida.

### Atualizando

- Rode `php artisan migrate` (settings `onboarding_habilitado`). O `kit:update` **não** entrega o
  `config/logging.php`, que é seu: o canal de log `onboarding` é declarado pelo `KitServiceProvider`,
  no molde do seu canal `ai`, quando o seu arquivo não o tem. O `kit:update` passa a trazer
  `resources/views/vendor/filament-onboarding` (a página "Primeiros passos" corrigida): quem customizou essas views
  revisa o diff. Para semear o conteúdo: `php artisan db:seed --class=OnboardingSeeder`.

### Defaults mudados

- tutorial guiado desligado
- jornadas do tutorial não semeadas
- idiomas da autoria pt_BR e en

### Pré-validação do candidato, antes da tag (2026-10-23)

- **Cenários 1 e 2 de `wikis/checklist-de-release.md`** sobre o candidato `a373df4e`, em `validacao-v0.52.0-pre/` fora da
  árvore do kit, montados por `git archive` (o mesmo `export-ignore` do Packagist) + `composer install` +
  `post-root-package-install` + `post-create-project-cmd`. Os cenários 3 e 4 dependem do `kit:update` achar a tag no
  remoto e rodam sobre a tag publicada.

  | Cenário | Saída de `php artisan test --testsuite=Kit,Tenancy --parallel --processes=4 --compact` | `kit.version` | tenancy |
  |---|---|---|---|
  | 1 `novo-sem-tenant` | `{"tool":"pest","result":"failed","tests":5331,"passed":4388,"assertions":22077,"duration_ms":873509,"failed":1,"skipped":942,"risky":2}` | `0.52.0` | `NAO` |
  | 2 `novo-com-tenant` + `kit:tenancy --force` | `{"tool":"pest","result":"failed","tests":5331,"passed":4388,"assertions":22077,"duration_ms":866091,"failed":1,"skipped":942,"risky":2}` | `0.52.0` | `SIM` |

  **A falha (igual nos dois) era do teste, não do kit:** o `[CT-67]` de `tests/Kit/OnboardingGuiadoInstalacaoTest.php`
  rodava o `kit:install` num diretório novo com a `config('kit.admin.password')` do host. Na árvore do kit ela é a
  senha padrão publicada, e o comando gera outra; num projeto instalado ela já é forte, nada é gerado e o resumo
  (corretamente) não imprime senha — o caso esperava o resumo com a senha gerada. Corrigido zerando a config no
  helper do caso; conferido nos dois lados: `{"result":"passed","tests":7,"passed":7}` na árvore do kit e no
  `novo-sem-tenant` da pré-validação.

  **Pulados: 942 (teto 939, +3), justificados caso a caso**, todos de `OnboardingGuiadoInstalacaoTest` e guardados por
  `naArvoreDoKit()`: `[CT-39]` lê `.ai/rules/` (1) e `[CT-42]` lê `docs/pt` e `docs/en` (2) — diretórios que não viajam
  no `create-project`.

### Validação local dos quatro cenários (2026-10-23)

- **Os quatro cenários de `wikis/checklist-de-release.md`** rodaram em 2026-10-23 **sobre a tag publicada** `v0.52.0`
  (anterior `v0.51.2`), em `validacao-v0.52.0/` fora da árvore do kit. O `kit:update --all` dos cenários 3 e 4 aplicou
  **161 arquivos (56 novos no kit e 105 modificados)**, entre eles a view autoral
  `resources/views/vendor/filament-onboarding/pages/progress.blade.php` e o `database/seeders/OnboardingSeeder.php`,
  presentes nos quatro. Migration de settings `2026_10_21_100000_add_onboarding_to_kit_settings`: `DONE` no
  `migrate --force` dos cenários 3 e 4.

  | Cenário | Saída de `php artisan test --testsuite=Kit,Tenancy --parallel --processes=4 --compact` | `kit.version` | tenancy |
  |---|---|---|---|
  | 1 `novo-sem-tenant` — `create-project` `v0.52.0` | `{"tool":"pest","result":"passed","tests":5331,"passed":4389,"assertions":22080,"duration_ms":759195,"skipped":942,"risky":2}` | `0.52.0` | `NAO` |
  | 2 `novo-com-tenant` — `create-project` `v0.52.0` + `kit:tenancy --force` | `{"tool":"pest","result":"passed","tests":5331,"passed":4389,"assertions":22080,"duration_ms":871895,"skipped":942,"risky":2}` | `0.52.0` | `SIM` |
  | 3 `velho-sem-tenant` — `create-project` `v0.51.2` + `kit:update --all` + `filament:assets` + `migrate --force` | `{"tool":"pest","result":"passed","tests":5331,"passed":4389,"assertions":22080,"duration_ms":739258,"skipped":942,"risky":2}` | `0.52.0` | `NAO` |
  | 4 `velho-com-tenant` — `create-project` `v0.51.2` + `kit:tenancy --force` + commit + `kit:update --all` + `filament:assets` + `migrate --force` | `{"tool":"pest","result":"passed","tests":5331,"passed":4389,"assertions":22080,"duration_ms":772071,"skipped":942,"risky":2}` | `0.52.0` | `SIM` |

  **A primeira suíte do cenário 4 teve 1 erro de ambiente, não do kit:** `[CT-01]` de
  `tests/Kit/QualidadeDeCodigoTest.php` estourou o limite de 60 s do `phpstan dump-parameters --json` com a máquina
  carregada pelos quatro processos (`4388` passaram). Isolado, o arquivo passou (`29` passaram, `14118` ms); a suíte
  inteira rodada de novo é a linha da tabela.

  **Teto de pulados confirmado: 942**, igual ao da pré-validação: +3 sobre o 939 da `v0.51.2`, justificados acima.

## [0.51.2] - 2026-10-20

### Corrigido

- O botão do dock de atalhos não desce mais para fora da tela no desktop
  (`wikis/specs/fix/dock-altura-do-viewport/`). O `hoceineel/filament-quick-action-dock` mede a altura
  do viewport por `window.innerHeight` — a largura já usa `documentElement.clientWidth` —, e num Chrome
  desktop medido o `innerHeight` veio 867 (igual ao `outerHeight`) com a área visível de 780: cada
  reposicionamento (resize, polling do Livewire) levava o `bottom-center` para y = 787, abaixo da borda, e o
  botão "nascia e sumia"; movê-lo à mão disfarçava. O kit serve `public/js/kit/quick-action-dock.js`, o
  bundle do pacote com essa única medida trocada pelo `clientHeight`, no lugar do original
  (`DockDeAtalhos::servirScriptCorrigido()`); a correção cobre o posicionamento, a direção de abertura do
  menu e o primeiro paint. Issue e PR upstream: HoceineEl/filament-quick-action-dock#2 e #3.
- Fixtures de teste sem namespace geravam 12 avisos `does not comply with psr-4` no
  `composer install --optimize-autoloader` de quem instala (#170): as 12 classes foram para arquivos
  próprios com namespace, e `tests/Kit/FixturesComNamespaceTest.php` reprova declaração nomeada sem
  namespace ou fora do PSR-4 em `tests/`.

### Alterado

- `anselmokossa/filament-sentinel` 1.2.1 → 1.3.0 (#168): a página 403 passa a dizer quando a pessoa TEM a
  permissão da página e a recusa veio de outro lugar. As views e as traduções do sentinel que o kit publica
  (publish cru, nunca editadas) foram republicadas da 1.3.0. Débito declarado: essas cópias cruas poderiam
  sair — o pacote serviria as próprias —, mas apagá-las muda o que o kit instala, e o `kit:update` não as
  apagaria nos projetos já atualizados.
- `mike-bronner/laravel-model-caching` 13.1.10 → 13.2.0 (#169) e `playwright` 1.64.0 → 1.64.1 (#167).

### Atualizando

- Nada a instalar nem migrar. O `kit:update` traz a cópia corrigida do script do dock em `public/js/kit/` —
  não a edite; depois de um `composer update` do pacote do dock, rode a suíte do kit, que acusa a cópia
  defasada com o comando que a regenera.

### Validação

- Casos novos: `tests/Browser/DockAlturaDoViewportTest.php` 3/3 (o CT-B01 fica vermelho com o bundle original do
  pacote — botão embaixo em 863 com a área visível até 800 — e verde com a cópia), `tests/Kit/DockScriptCorrigidoTest.php`
  2/2, `tests/Kit/FixturesComNamespaceTest.php` 2/2 (as duas guardas provadas com violações temporárias). Suíte local
  `Kit` 4397/4402 antes de corrigir duas citações dos diagramas (depois, `DiagramasDaArquiteturaTest` +
  `CitacoesDeCodigoTest` 531/531), `Tenancy` 639/639. PHPStan nível 8: 0 erros. `filacheck`: ok. A CI pegou um
  defeito só de Linux na guarda nova (`dirname()` com `\`), corrigido antes do merge.
- `/code-review high`: 9 achados, 8 corrigidos — entre eles os dois que derrubaram a 1ª versão da correção do dock (o
  embrulho do `Alpine.data` deixava a direção do menu e o primeiro paint com o `innerHeight`) — e 1 rejeitado com motivo
  (as cópias cruas do sentinel, débito acima).

### Validação local dos quatro cenários (2026-10-20)

- **Os quatro cenários de `wikis/checklist-de-release.md`** rodaram em 2026-10-20 **sobre a tag publicada** `v0.51.2`
  (anterior `v0.51.1`), em `validacao-v0.51.2/` fora da árvore do kit. **Liso** nos seis critérios. A cópia corrigida do
  dock (`public/js/kit/quick-action-dock.js`) está presente e servida nos quatro, e o `composer dump-autoload --optimize`
  de cada projeto instalado dá **0** avisos `does not comply with psr-4` (#170). O `kit:update` dos cenários 3 e 4 aplicou
  **16 arquivos novos e 15 modificados** — entre os novos a cópia do dock, que só chega por `public/js/kit` em
  `CAMINHOS_DO_KIT`, e as 12 fixtures — e marcou `config/kit.php` em `0.51.2`; sem migration nova.

  | Cenário | Saída de `php artisan test --testsuite=Kit,Tenancy --parallel --compact` | `kit.version` | tenancy |
  |---|---|---|---|
  | 1 `novo-sem-tenant` — `create-project` `v0.51.2` | `{"tool":"pest","result":"passed","tests":5041,"passed":4102,"assertions":19401,"duration_ms":506885,"skipped":939,"risky":2}` | `0.51.2` | `NAO` |
  | 2 `novo-com-tenant` — `create-project` `v0.51.2` + `kit:tenancy --force` | `{"tool":"pest","result":"passed","tests":5041,"passed":4102,"assertions":19401,"duration_ms":499710,"skipped":939,"risky":2}` | `0.51.2` | `SIM` |
  | 3 `velho-sem-tenant` — `create-project` `v0.51.1` + `kit:update --all` + `filament:assets` + `migrate --force` | `{"tool":"pest","result":"passed","tests":5041,"passed":4102,"assertions":19401,"duration_ms":509891,"skipped":939,"risky":2}` | `0.51.2` | `NAO` |
  | 4 `velho-com-tenant` — `create-project` `v0.51.1` + `kit:tenancy --force` + commit + `kit:update --all` + `filament:assets` + `migrate --force` | `{"tool":"pest","result":"passed","tests":5041,"passed":4102,"assertions":19401,"duration_ms":500111,"skipped":939,"risky":2}` | `0.51.2` | `SIM` |

  **Teto de pulados confirmado: 939**, idêntico ao da `v0.51.1` — os casos novos rodam todos fora da árvore do kit.

## [0.51.1] - 2026-10-20

### Corrigido

- Desbloqueio da sessão volta à página em que a pessoa estava (`wikis/specs/feat/desbloqueio-volta-a-pagina/`):
  depois do bloqueio por inatividade, a senha (e a volta do provedor social da mesma conta) levava a
  `/`, a página pública de boas-vindas — o `marjose123/filament-lockscreen` só guarda a página no
  bloqueio manual. Agora vale a régua do *intended* do Laravel: a URL interceptada, com a query, ou a
  última pedida com a sessão já travada. Sem página, a raiz do painel (no `/app`, a organização da
  sessão, se ainda acessível). `App\Http\Middleware\BloquearSessaoComRetorno` substitui o `Locker`
  do pacote por bind no container.
- Tela de bloqueio aberta com a sessão já destravada volta ao painel: a guarda lia a existência da
  marca `lockscreen`, que o pacote grava `false` ao destravar.
- Pedido JSON com a sessão travada não troca mais a página guardada pelo `Referer`; duplo envio da
  senha volta duas vezes à página; logout forçado do limite de tentativas não deixa página para o
  próximo login; outra conta que entra pela tela (provedor ou link de confirmação de vínculo) não
  herda a página de quem travou.

### Validação

- Casos da feature: `tests/Kit/BloqueioDeSessaoTest.php` 75/75 e `tests/Tenancy/BloqueioComRetornoTenancyTest.php`
  5/5; suítes adjacentes de login social, login unificado, vínculo, identidade e docs 490/490. Suíte local
  `Kit` 4385/4395 sobre o commit da revisão do diff (os 7 vermelhos eram o Blueprint ligado temporariamente,
  duas citações deslocadas e os números dos READMEs, todos corrigidos), `Tenancy` 639/639. PHPStan nível 8:
  0 erros. `filacheck`: 17/17.
- Mutação por amostragem manual (o `pest --mutate` não mede no Windows): 8 mutantes do middleware, da tela de
  bloqueio e do login social, 8 mortos pelo CT previsto — um deles só depois de o CT-27 ganhar uma URL própria
  para o pedido JSON.
- Revisão do diff por três revisores cegos (`/code-review`, passe de eixos e `codex exec`): 13 achados, 9
  viraram caso de teste antes da correção, 4 rejeitados com motivo; re-revisão única com 2 achados novos,
  fechados do mesmo jeito. Conformidade com o plano pelo Filament Blueprint (`reviewing-filament-plans`): 62
  de 67 obrigações conformes na primeira passada, o resto fechado depois. Quality gate: APROVADO COM DÉBITO
  no ciclo 2. Wiki: `wikis/specs/feat/desbloqueio-volta-a-pagina/`.

### Atualizando

- Nada a instalar nem migrar. O `kit:update` traz `app/Http/Middleware/BloquearSessaoComRetorno.php` e o
  bind dele no `AppServiceProvider`; quem customizou a `TelaBloqueio` ou trocou o middleware de bloqueio
  revisa o diff.

### Validação local dos quatro cenários (2026-10-20)

- **Os quatro cenários de `wikis/checklist-de-release.md`** (create-project e `kit:update`, com e sem
  tenancy) rodaram em 2026-10-20 **sobre a tag publicada** `v0.51.1` (anterior `v0.51.0`), em
  `validacao-v0.51.1/` fora da árvore do kit. **Liso** nos seis critérios. O arquivo novo
  (`app/Http/Middleware/BloquearSessaoComRetorno.php`) e o bind dele no `AppServiceProvider` estão
  presentes nos quatro. O `kit:update` dos cenários 3 e 4 aplicou **5 arquivos novos e 13 modificados** e
  marcou `config/kit.php` em `0.51.1`; sem migration nova (`Nothing to migrate`). Os 2 "risky" por cenário
  são os mesmos da release anterior.

  | Cenário | Saída de `php artisan test --testsuite=Kit,Tenancy --parallel --compact` | `kit.version` | tenancy |
  |---|---|---|---|
  | 1 `novo-sem-tenant` — `create-project` `v0.51.1` | `{"tool":"pest","result":"passed","tests":5037,"passed":4098,"assertions":19393,"duration_ms":550759,"skipped":939,"risky":2}` | `0.51.1` | `NAO` |
  | 2 `novo-com-tenant` — `create-project` `v0.51.1` + `kit:tenancy --force` | `{"tool":"pest","result":"passed","tests":5037,"passed":4098,"assertions":19393,"duration_ms":629722,"skipped":939,"risky":2}` | `0.51.1` | `SIM` |
  | 3 `velho-sem-tenant` — `create-project` `v0.51.0` + `kit:update --all` + `filament:assets` + `migrate --force` | `{"tool":"pest","result":"passed","tests":5037,"passed":4098,"assertions":19393,"duration_ms":551181,"skipped":939,"risky":2}` | `0.51.1` | `NAO` |
  | 4 `velho-com-tenant` — `create-project` `v0.51.0` + `kit:tenancy --force` + commit + `kit:update --all` + `filament:assets` + `migrate --force` | `{"tool":"pest","result":"passed","tests":5037,"passed":4098,"assertions":19393,"duration_ms":545870,"skipped":939,"risky":2}` | `0.51.1` | `SIM` |

  **Teto de pulados confirmado: 939**, idêntico ao da `v0.51.0` nos quatro — nenhum caso novo guardado por
  `naArvoreDoKit()` (os 60 testes a mais desta release rodam todos fora da árvore do kit). A 1ª rodada foi
  descartada: o git desta máquina não tem identidade fora da árvore do kit, todo commit dos cenários falhou e,
  com ele, o `kit:tenancy` e o `kit:update` (que recusa árvore suja e sai com código 0); a suíte também não
  rodou, porque `--log-junit` junto de `--compact` fez o paratest imprimir o uso. A rodada válida exporta
  `GIT_AUTHOR_*`/`GIT_COMMITTER_*` e lê os pulados do JSON do Pest.

## [0.51.0] - 2026-10-19

### Adicionado

- Agentes de IA ligados pelo settings, por painel (`wikis/specs/feat/agentes-ia-no-settings/`): a aba
  Aplicação de `/admin/configuracoes-da-aplicacao` ganha a seção *Agentes de IA* com o interruptor
  *Usar agentes de IA* e a lista *Painéis onde o chat do Assistente aparece* (vazia = nenhum, como o
  dock), semeados por `KIT_AGENTES_IA` e `KIT_AGENTES_IA_PAINEIS` — os dois nascem desligados. Com o
  uso desligado, o catálogo `/admin/agentes-ia` some do menu, do hub, da busca ⌘K e do catálogo do
  dock e responde **404** mesmo com a permissão (inclusive numa tela já aberta), o grupo de widgets
  *Agentes de IA* some do dashboard do `/admin` e o chat não é montado em painel nenhum; um chat já
  aberto recusa a próxima ação com 404. Nada é apagado ao desligar. Decisor por request
  `App\Support\AgentesDeIa`, sem consulta ao banco.

### Alterado

- O chat do Assistente deixa de ser fixo no `/app`: o render hook passa a ser global
  (`ConfiguraFilamentGlobal::configuraChatDoAssistente()`) e os painéis vêm da lista do settings; o
  recuo do botão "voltar ao topo" segue a presença do chat em vez do id do painel.
- `kit:info` passa a listar as duas propriedades novas; `phpunit.xml` fixa `KIT_AGENTES_IA=false` e
  `KIT_AGENTES_IA_PAINEIS=` para a suíte medir o kit de fábrica.
- Documentação: as visões salvas e o carregamento contínuo de tabela (v0.49.0) entram nos dois
  READMEs ("O que já vem pronto" e tabela "Documentação completa") e na visão geral de Recursos
  do site; a página de configurações do site documenta a chave fixa das abas (`?tab=identidade`…
  `?tab=aplicacao`) e o link antigo `?tab=…::data::tab` abrindo na primeira aba, e
  "Atualizando o projeto" ganha a nota da v0.50.0 (nada a instalar nem migrar).

### Validação

- Suíte local `Kit,Tenancy --parallel`: 4.977 testes (4.974 verdes, 3 pulados, 0 vermelhos; +127 sobre a
  baseline de 4.850). Navegador (`--testsuite=Browser`): 164 execuções, 126 verdes, 37 pulados (as mesmas
  guardas da release anterior), 1 colisão de cache de views com outro processo, verde ao rerodar sozinho
  (CT-B01, 2/2). PHPStan nível 8: 0 erros. `filacheck`: 17/17.
- Mutação por amostragem manual (o `pest --mutate` não mede no Windows): 8 mutantes do decisor, do trait,
  do chat, dos widgets, do Resource e do resolvedor de tenant, 8 mortos pelo CT previsto.
- Revisão do diff por dois revisores cegos (`/code-review` e passe de eixos): 12 achados — 7 corrigidos,
  2 viraram caso de teste antes da correção (CT-27, CT-28), 3 rejeitados com motivo. Revisão adversarial
  dos casos de teste: 23 achados, 22 aplicados. Wiki da feature:
  `wikis/specs/feat/agentes-ia-no-settings/`.

- **Os quatro cenários de `wikis/checklist-de-release.md`** (create-project e `kit:update`, com e sem
  tenancy) rodaram em 2026-10-19/20 **sobre a tag publicada** `v0.51.0` (anterior `v0.50.0`), em
  `validacao-v0.51.0/` fora da árvore do kit, pelo `cenarios.sh` da sessão (um log por cenário;
  `create-project` de 15 a 18 min cada nesta máquina pelo antivírus no primeiro acesso aos arquivos).
  Conferência independente dos logs contra a tabela do checklist por `codex exec --yolo -s read-only`,
  sem o contexto da sessão: **liso** nos seis critérios. Os três arquivos novos
  (`app/Support/AgentesDeIa.php`, `app/Filament/Concerns/ExigeAgentesDeIaLigados.php`,
  `database/settings/2026_10_19_100000_add_agentes_ia_to_kit_settings.php`) presentes nos quatro;
  settings `[agentes_ia_habilitado, agentes_ia_paineis]` = `[false,[]]` e `kit:info` com
  "Agentes Ia Habilitado .. não / Agentes Ia Paineis .. —" nos quatro. O `kit:update` dos cenários 3 e
  4 listou e aplicou **45 arquivos** (7 novos, 38 modificados) e marcou `config/kit.php` em `0.51.0`;
  os 8 arquivos do diff `v0.50.0..v0.51.0` que ele não entrega são `wikis/specs/` (export-ignore e
  exclusão do `KitUpdate`, deliberadas). Os 2 "risky" por cenário são os mesmos 2 da suíte na
  árvore do kit (acima); o JUnit não os identifica.

  | Cenário | Saída de `php artisan test --testsuite=Kit,Tenancy --parallel --compact` | `kit.version` | tenancy | migration nova |
  |---|---|---|---|---|
  | 1 `novo-sem-tenant` — `create-project` `v0.51.0` | `{"tool":"pest","result":"passed","tests":4977,"passed":4038,"assertions":19037,"duration_ms":547861,"skipped":939,"risky":2}` | `0.51.0` | `NAO` | rodou no `kit:install` |
  | 2 `novo-com-tenant` — `create-project` `v0.51.0` + `kit:tenancy --force` | `{"tool":"pest","result":"passed","tests":4977,"passed":4038,"assertions":19037,"duration_ms":528663,"skipped":939,"risky":2}` | `0.51.0` | `SIM` | rodou no `kit:install` (`…-tenancy.log:104` DONE) |
  | 3 `velho-sem-tenant` — `create-project` `v0.50.0` + `kit:update --all` + `filament:assets` + `migrate --force` | `{"tool":"pest","result":"passed","tests":4977,"passed":4038,"assertions":19037,"duration_ms":497491,"skipped":939,"risky":2}` | `0.51.0` | `NAO` | `2026_10_19_100000_add_agentes_ia_to_kit_settings .. 10.47ms DONE` |
  | 4 `velho-com-tenant` — `create-project` `v0.50.0` + `kit:tenancy --force` + commit + `kit:update --all` + `filament:assets` + `migrate --force` | `{"tool":"pest","result":"passed","tests":4977,"passed":4038,"assertions":19037,"duration_ms":483653,"skipped":939,"risky":2}` | `0.51.0` | `SIM` | `2026_10_19_100000_add_agentes_ia_to_kit_settings .. 10.72ms DONE` |

  **Teto local novo: 939**, medido com `--log-junit` no cenário 1 (`novo-sem-tenant-junit.xml`, 4.977
  casos, 939 `<skipped>`) e idêntico na saída dos quatro, **33 arquivos**. Aumento de **15 sobre o teto
  924** da `v0.47.1` — as três releases seguintes (`v0.48.0`, `v0.49.0`, `v0.50.0`) não rodaram os
  cenários, então o `+15` acumula as duas: **+11** em `tests/Kit/ConfiguracoesDoKitDocumentacaoTest.php`
  (`v0.50.0`: CT-02, CT-19 e correções do step 9 da wiki de configurações — README PT/EN, `docs/`,
  `CHANGELOG.md`, `.ai/rules`; 7 guardas, datasets 2+2+2+1+8+1+1 = 17) e **+4** em
  `tests/Kit/PacotesRodada3Test.php` (arquivo novo da `v0.49.0`: `docs/` PT/EN, capturas em `art/`,
  CSS fonte × publicado; 3 guardas, 2+1+1 = 4). Todas são `->skip(fn () => ! naArvoreDoKit(), …)`
  (sentinela `.github`) sobre verificações documentais e de artefatos da árvore mantenedora; nenhuma
  encobre falha funcional, e nenhum outro arquivo mudou de contagem. Decomposição completa:

  | Arquivo | Pulados |
  |---|---|
  | `tests/Kit/AcoesPinadasPorShaTest.php` | 2 |
  | `tests/Kit/AnexosPrivadosDocumentacaoTest.php` | 8 |
  | `tests/Kit/ArquiteturaDoCodigoTest.php` | 1 |
  | `tests/Kit/BlueprintForaDoPacoteTest.php` | 1 |
  | `tests/Kit/ChecklistDeReleaseTest.php` | 22 |
  | `tests/Kit/CitacoesDeCodigoTest.php` | 3 |
  | `tests/Kit/CoberturaDeTestesTest.php` | 20 |
  | `tests/Kit/ConfiguracoesDoKitDocumentacaoTest.php` | 17 |
  | `tests/Kit/ConstraintDeDependenciaTest.php` | 1 |
  | `tests/Kit/DeployDockerLocalTest.php` | 3 |
  | `tests/Kit/DeployMultiambienteDockerTest.php` | 72 |
  | `tests/Kit/DiagramasDaArquiteturaTest.php` | 528 |
  | `tests/Kit/DuasRotasDeEntregaTest.php` | 3 |
  | `tests/Kit/GuardasDosDiagramasTest.php` | 47 |
  | `tests/Kit/HostLocalTest.php` | 3 |
  | `tests/Kit/KitInfoTest.php` | 2 |
  | `tests/Kit/KitUpdateTest.php` | 8 |
  | `tests/Kit/LoginSocialGoogleTest.php` | 8 |
  | `tests/Kit/LoginSocialProvedoresTest.php` | 21 |
  | `tests/Kit/LogoDarkModeTest.php` | 4 |
  | `tests/Kit/MysqlNoDockerTest.php` | 4 |
  | `tests/Kit/PacotesRodada3Test.php` | 4 |
  | `tests/Kit/PageHeaderTest.php` | 3 |
  | `tests/Kit/ProxiesConfiaveisTest.php` | 1 |
  | `tests/Kit/QualidadeDeCodigoTest.php` | 2 |
  | `tests/Kit/RaizDeUrlRegistradaTest.php` | 1 |
  | `tests/Kit/RecorteDaCoberturaTest.php` | 2 |
  | `tests/Kit/RedeDeDocumentacaoTest.php` | 20 |
  | `tests/Kit/SiteDeDocumentacaoTest.php` | 68 |
  | `tests/Kit/SituacaoDaContaDocumentacaoTest.php` | 2 |
  | `tests/Kit/UnificaLogoDoTenantTest.php` | 2 |
  | `tests/Kit/UploadLimiteETiposDocumentacaoTest.php` | 6 |
  | `tests/Tenancy/DiagramasDaArquiteturaTenancyTest.php` | 50 |
  | **Total** | **939** |

### Atualizando

- Rode `php artisan migrate` depois do `kit:update`: a migration de settings semeia `agentes_ia_habilitado`
  e `agentes_ia_paineis` a partir de `KIT_AGENTES_IA` e `KIT_AGENTES_IA_PAINEIS` — **desligado e vazia** por
  padrão. **O chat do Assistente some do `/app` até alguém ligar** o uso e marcar o `/app` na aba Aplicação
  de `/admin/configuracoes-da-aplicacao` (ou pôr `KIT_AGENTES_IA=true` e `KIT_AGENTES_IA_PAINEIS=app` no
  `.env` antes da migration). O catálogo `/admin/agentes-ia` também só existe com o uso ligado. Nada é
  apagado. Quem tem teste próprio sobre o catálogo ou o chat liga o uso no arranjo com
  `ligarAgentesDeIa()` de `tests/Pest.php`; os helpers da pilha de botões flutuantes
  (`abrirPainelDaPilha()`, `moverDockDaPilha()`, `rolarPaginaDaPilha()`, `MEDIR_PILHA_FLUTUANTE`)
  passaram a viver em `tests/Pest.php`.

## [0.50.0] - 2026-10-15

### Alterado

- Tela de configurações reorganizada: aba "Kit" renomeada "Aplicação"; campos em seções com ícone,
  colapsáveis, com estado lembrado por navegador; abas carregadas ao abrir (`deferLoading` do Filament).
  As abas ganharam chave fixa (`?tab=identidade`, `?tab=tabelas`…): link ou favorito antigo com
  `?tab=…::data::tab` passa a abrir na primeira aba.

### Validação

- Suíte local `Kit --parallel`: 4.219 testes (4.214 verdes, 3 pulados; os dois vermelhos foram a citação
  deslocada pelos helpers novos de `tests/Pest.php`, corrigida, e o CT-19 da rule de seções, verde depois
  da rule); `Tenancy --parallel`: 631 verdes. Navegador: 9 execuções novas (CT-B01…CT-B06) e os três
  cenários da tela migrados para os ids aninhados, todos verdes; capturas da tela regravadas.
- Mutação por amostragem manual (o `pest --mutate` não mede no Windows): 4 mutantes da Page, 4 mortos
  pelo matador previsto. HTML inicial da tela: 37 KB contra 391 KB com as seis abas carregadas.
- Revisão do diff por dois revisores cegos: 1 Blocker (três testes de navegador não migrados), 2 Major,
  3 Minor — todos corrigidos antes do quality gate.

### Atualizando

- Nada a instalar nem migrar: a mudança é só na Page `app/Filament/Admin/Pages/ConfiguracoesDoKit.php`,
  nos testes e nas rules. Quem customizou a Page revisa o diff que o `kit:update` mostra (campos agora
  dentro de `secao()` e abas dentro de `aba()`); quem tem teste próprio sobre a tela usa os helpers
  `chaveDoCampo()`/`carregarAba()` de `tests/Pest.php` (`.ai/rules/testes.md`). Links e favoritos com
  `?tab=…::data::tab` passam a abrir na primeira aba.

## [0.49.0] - 2026-10-15

### Adicionado

- Visões salvas de tabela (`sehsah/filament-remember-table`): o botão *Visões* nas dez listagens do kit
  grava filtros, busca, ordenação, agrupamento e colunas com nome, por usuário e por organização,
  com visão padrão, compartilhamento opcional e `?view=` na URL. Nasce desligado; liga-se na aba
  Tabelas de `/admin/configuracoes-da-aplicacao` (`KIT_TABELA_VISOES_SALVAS`,
  `KIT_TABELA_VISOES_COMPARTILHADAS`). Exige a permissão `Usar:VisoesDeTabela` para salvar e
  gerenciar (nas instalações novas, só os papéis de administração). Traduções pt-BR do pacote em
  `lang/vendor/filament-remember-table/`.
- Carregamento contínuo de tabela (`asignua/filament-infinite-scroll`): rolagem infinita ou botão
  "Carregar mais" em toda tabela dos três painéis, um bloco do tamanho de "Linhas por página" por
  vez, teto de 500 linhas. Nasce em paginação; muda-se na mesma aba (`KIT_TABELA_CARREGAMENTO`).
- `happenv-com/filament-phpstan-macros` (dev): o PHPStan entende os macros de componente do
  Filament registrados em provider — o `infiniteScroll()` é chamado direto, sem exceção.
- Página nova no site, `recursos/visoes-de-tabela-e-carregamento` (pt/en), com capturas e GIF nos
  dois temas; dossiê dos cinco pacotes avaliados (dois ficaram fora: `spiggle/list-view` e
  `happenv-com/filament-saved-views`) em `wikis/specs/feat/estudo-de-pacotes-rodada-3/`.

### Corrigido

- Dropdown das ações do cabeçalho da página abria por baixo do campo de busca da tabela (o
  `asmit/resized-column` eleva o cabeçalho da tabela a `z-index: 21`, acima dos `20` do painel
  de dropdown do Filament): `resources/css/filament/kit.css` sobe o painel para `22`, ainda abaixo
  do chrome do Filament. Visível com o botão *Visões*, mas valia para qualquer `ActionGroup` do
  cabeçalho.
- `tests/Kit/GraficosDoDashboardTest.php` caía com `Undefined array key "labels"` só na suíte
  inteira: a chave de permissão do widget é estática no Shield e ficava resolvida por um teste
  anterior, e o Filament 5.10 passou a autorizar o widget antes do `mount()`. O usuário do teste
  agora é o super-admin do Shield e o helper confere `assertOk()` antes de ler as opções.

### Alterado

- Filament atualizado de 5.8.2 para 5.10.2 (dentro de `^5.8.1`): o `infinite-scroll` depende do
  render hook `TablesRenderHook::CONTENT_AFTER`, que só existe a partir do 5.10.

### Validação

- Suíte local `Kit --parallel`: 4.144 testes (4.139 verdes, 3 pulados), só os dois contadores do
  README reprovados e corrigidos (badge 2.179 (2.177 antes de CT-B02 e da captura escura da aba), 188/219 arquivos de teste); `Tenancy --parallel`:
  616 verdes. Navegador: CT-B01 (carregamento contínuo) verde; `composer art` 36/38 (2 pulos
  anteriores).
- Mutação: o `pest --mutate` deu 406/406 (100 %) nas cinco classes de regra, mas o quality gate
  provou que o número não vale no Windows (o `--filter` do mutante é truncado acima de ~8 KB e o
  plugin conta "No tests executed!" como morto); a remedição por chunks também falhou a
  certificação. Vale a amostragem manual do trait `VisoesDeTabela` (4 mutantes mortos pelos CTs
  previstos, 1 equivalente) e a falsificabilidade dos CT-79/80/81 do step 9. Score completo é
  débito para Linux/CI (`wikis/specs/feat/estudo-de-pacotes-rodada-3/`, `03`, Verificação Final).
- Revisão do diff (step 9): 4 achados do passe de eixos e 3 da revisão cega, 2 confirmados com
  CT que falhava antes do fix (`hidden()` em vez de `visible()` nas Actions do pacote; aliases do
  trait protegidos, porque alias público vira método `$wire`).
- Quality gate da feature: ver `wikis/specs/feat/estudo-de-pacotes-rodada-3/estudo-de-pacotes-rodada-3/06-relatorio-qa.md`.
- Os quatro cenários de `wikis/checklist-de-release.md` (create-project e `kit:update`, com e
  sem tenancy) não foram executados neste fechamento.

### Atualizando

- Quem atualiza pelo `kit:update` precisa instalar os dois pacotes à mão, **antes de qualquer outro
  comando**: `composer require sehsah/filament-remember-table:^1.0 asignua/filament-infinite-scroll:^1.0`
  (e `composer require --dev happenv-com/filament-phpstan-macros` para o PHPStan), depois
  `php artisan filament:assets`, `php artisan migrate --force` (tabela `remember_table_views`) e os
  dois seeders (`ShieldPermissionsSeeder`, `PapeisSeeder`) pela permissão `Usar:VisoesDeTabela`.
  Sem o `remember-table`, todo `php artisan` falha no boot: as dez listagens usam o trait do pacote
  (`App\Filament\Concerns\VisoesDeTabela`). Tornar o pacote opcional, como o dock ficou na
  v0.48.1, é débito da próxima evolução.

## [0.48.1] - 2026-10-15

### Alterado

- Dock de atalhos: os favoritos aparecem agrupados por painel, cada grupo com o nome do painel
  como separador (o mesmo rótulo do Panel Switch); dentro de cada grupo, na ordem escolhida pelo
  usuário. A ordem gravada não muda. No layout barra, o separador é a linha vertical entre os
  grupos. Wiki `dock-de-acoes-rapidas`, Adendo 6.
- Dock de atalhos com multi-tenant: os favoritos do painel da aplicação ficam um grupo por
  organização, com o separador "{painel} · {organização}", na ordem em que cada organização
  aparece entre os favoritos, sem consulta nova. Cada favorito mostra no tooltip o caminho para
  onde leva. Wiki `pilha-de-botoes-flutuantes`, Adendos 7 e 8.

### Corrigido

- Projeto atualizado pelo `kit:update` sem o pacote do dock (`hoceineel/filament-quick-action-dock`)
  volta a subir. O `composer.json` nunca é aplicado no update, e na v0.48.0 todo comando morria no
  boot dos painéis com `Class "HoceineEl\QuickActionDock\QuickActionDockPlugin" not found`, antes de o
  usuário conseguir rodar o `composer require` que o próprio update pede. Agora os painéis sobem sem
  o dock, e a seção "Dock de atalhos" da aba Kit de `/admin/configuracoes-da-aplicacao` diz o que
  falta instalar.
- Botões flutuantes do canto inferior direito em pilha: com o dock de atalhos nesse canto (ou solto
  sobre o lugar dos botões), o chat do assistente sobe para logo acima do dock e o "Voltar ao topo"
  para acima do chat, centralizados no mesmo eixo e a 16 px um do outro. Antes, o dock cobria o
  "Voltar ao topo" (e o chat, no `/app`). Com o leque do dock aberto ali, os dois somem até ele
  fechar; no layout barra, ficam visíveis acima da barra. Sem o dock, as alturas não mudam, e o "Voltar ao topo" fica a 30 px da borda, no eixo do chat. Wiki
  `pilha-de-botoes-flutuantes`.
- O chat do assistente volta a aparecer no `/app`: desde o esqueleto do kit ele não tinha estilo
  nos painéis, e o botão saía como um `<button>` cru no fim da página, fora da tela. Botão e
  slide-over ganham a folha `assistente-chat.css`, escopada no componente e no tema do painel,
  com o título a pelo menos 4,5:1 de contraste nos dois temas.
- Dock de atalhos e chat do assistente deixam de ser entregues na tela de bloqueio
  (`/screen/lock`), nas telas de login (dos painéis e unificado, inclusive a escolha de painel) e
  nas telas do Auth Designer (recuperar senha, cadastro, convite, dois fatores). Numa sessão
  bloqueada, o dock mostrava os favoritos e o chat os títulos das conversas a quem estivesse diante
  da tela. Destravar devolve os dois.

### Documentação

- `recursos/dock-de-atalhos` (pt/en): a pilha dos botões flutuantes no canto inferior direito, as
  telas sem dock nem chat, o grupo por organização e o tooltip com o caminho.

- `comecar/atualizando-o-projeto` (pt/en) registra o `composer require` do pacote do dock para quem
  atualiza para a v0.48.0.
- `wikis/checklist-de-release.md`: os cenários 3 e 4 seguem o passo de dependência nova
  (`composer require` + `filament:assets`) quando o relatório do `kit:update` listar pacote novo.

## [0.48.0] - 2026-10-14

### Adicionado

- Dock de atalhos por usuário (`hoceineel/filament-quick-action-dock`): botão flutuante com até 10
  favoritos de qualquer painel, só de telas que o usuário pode abrir, gerenciados num slideover
  e adicionáveis pela opção "Adicionar esta página". Exige a permissão `Usar:Dock` (nas instalações
  novas, só os papéis de administração) e nasce sem painel ligado; painéis, layout e estilo
  padrão ficam na aba Kit de `/admin/configuracoes-da-aplicacao` (`KIT_DOCK_PAINEIS`). Página nova no site, `recursos/dock-de-atalhos` (pt/en), com
  animação e capturas.
- Dock no tema escuro: a superfície do dock e dos itens acompanha o tema do painel (inclusive o
  escolhido no próprio painel), com capturas e GIF em tema escuro na página do dock.

### Corrigido

- `.claude/agents` sincronizado com os agentes das skills (`.ai/skills/*/agents`): o
  `AgentesDaEsteiraTest` reprovava o CI desde a atualização das skills.
- A captura `infra-hub` declara o tema claro: no `composer art` ela roda depois das capturas
  escuras e herdava o modo escuro.

### Validação

- PR #160 com CI verde em todos os jobs (qualidade, telas, site, instalação, segurança).
- Suíte local `Unit,Feature,Kit,Tenancy --parallel`: 4.443 testes, só a falha pré-existente de
  `AgentesDaEsteiraTest`, corrigida neste release. Navegador: CT-B01 e CT-B02 verdes.
- Mutação de `App\Support\DockDeAtalhos` (Kit + Tenancy): 396 mutantes, 0 sobreviventes
  cobertos, 31 não cobertos (92,17 %) — débito registrado na wiki da feature.
- Quality gate da feature: APROVADO COM DÉBITO (`wikis/specs/main/dock-de-acoes-rapidas/06-relatorio-qa.md`).
- Os quatro cenários de `wikis/checklist-de-release.md` (create-project e `kit:update`, com e
  sem tenancy) não foram executados neste fechamento.

### Atualizando

- Quem atualiza pelo `kit:update` precisa instalar o pacote do dock à mão, antes de qualquer outro
  comando: `composer require hoceineel/filament-quick-action-dock:^0.2`, `php artisan
  filament:assets` e `php artisan migrate --force`. Sem o pacote, todo `php artisan` falha no boot
  (achado da validação pós-publicação; corrigido na versão seguinte).

## [0.47.2] - 2026-10-10

### Corrigido

- O CI de navegador e `composer test:browser` criam `public/storage` antes dos testes.
  As logos públicas deixam de cair na rota assinada do disco privado em um checkout limpo.
- O teste da logo da organização na tela de bloqueio usa o seletor da logo unificada
  e verifica o carregamento da imagem, sem exigir a classe reservada ao par claro/escuro.
- Badge e percentuais dos READMEs PT/EN atualizados para 85%, conforme os 85,33% medidos
  pelo CI da v0.47.1 (8.926 de 10.460 statements; execução `38008122914`).

### Validação local

- Quatro casos reproduziram HTTP 403 sem `public/storage`; o teste com `.fi-logo-light`
  reproduziu timeout mesmo com o link presente. Após as correções, os dois arquivos de
  navegador passaram: 14 testes, 96 assertions.
- Checks afetados de versão, badge e documentação: 24 testes, 112 assertions.
  Pint, `composer validate --no-check-publish` e `git diff --check` passaram.
- A medição de cobertura acima pertence ao CI anterior. O CI completo desta versão
  será conferido antes da publicação da release no GitHub; as tags anteriores permanecem intactas.

## [0.47.1] - 2026-10-09

### Corrigido

- Logo unificado permanece visível no tema escuro da tela de bloqueio. Sem clara própria utilizável,
  a organização unificada usa o par completo da instalação, mesmo com escura antiga gravada.
- Atualização invalida cache antigo de settings sem apagar configurações do banco. Testes do seletor
  isolam sua variável de ambiente também em `$_SERVER`.
- Launcher Windows preserva filtros compostos, caminhos com caracteres especiais e saída real dos
  testes. `kit:update` entrega o launcher; pontuação de mutação anterior foi invalidada e reavaliada.
- Limpeza dos testes de instalação e arte limitada ao processo proprietário: suítes concorrentes
  deixam de apagar fixtures umas das outras.
- Wikis, matrizes de requisitos/testes, referências de código e documentação PT/EN reconciliadas.

### Validação local antes da publicação

Correções desta versão. Quatro cenários locais concluídos em 2026-10-09. Artefato
com `export-ignore`, `composer create-project --no-install --no-scripts` pelo repositório local,
dependências e assets reutilizados; não comprova resolução nova de dependências ou Packagist.
Atualizações partiram de v0.46.0, executaram `kit:update --from=v0.46.0 --no-branch --all
--no-interaction` contra repositório temporário e `migrate --force --no-interaction`. Tenancy
foi ativada antes do update nos cenários correspondentes e permaneceu ligada. Versão 0.47.0
confirmada nos quatro; tag v0.47.0 original permaneceu intacta. A versão do artefato local
não significa publicação destas correções.

Fechamento da v0.47.1: marcador e exemplos PT/EN atualizados; tag v0.47.0 preservada.
Testes focados de logos e cabeçalho reexecutados: 101 verdes, 518 assertions.
Mutação real registrada no QA: 42 mutantes, 37 mortos, cinco sobreviventes, 88,10%;
a medição anterior de 100% foi invalidada. Os resultados dos quatro cenários acima
continuam sendo evidência do artefato local em 0.47.0, não de instalação pelo Packagist.

Comando da suíte inicial (dois processos no cenário 1, quatro nos demais):

```text
php artisan test --testsuite=Kit,Tenancy --parallel --processes=N --no-tia --compact --log-junit=storage/framework/testing/release-review.xml
```

Contagens medidas pelo JUnit; a coluna inicial preserva as falhas encontradas.

| Cenário | Inicial: casos / verdes / falhas+erros / pulados | Assertions iniciais | Reexecução afetada |
|---|---|---|---|
| Instalação sem tenancy | 4249 / 3320 / 5 / 924 | 14957 | 163 verdes, 30 pulados, 536 assertions, zero falhas |
| Instalação com tenancy | 4250 / 3317 / 9 / 924 | 14906 | 70 verdes, 2 pulados, 397 assertions, zero falhas |
| Atualização sem tenancy | 4250 / 3324 / 2 / 924 | 14970 | 70 verdes, 2 pulados, 397 assertions, zero falhas |
| Atualização com tenancy | 4250 / 3326 / 0 / 924 | 14974 | 70 verdes, 2 pulados, 397 assertions, zero falhas |

Falhas iniciais: cinco na arte do cenário 1; nove na arte/instalação do cenário 2;
duas no cenário 3 (instalação e timeout de 60 s do PHPStan); zero no cenário 4.
Limpeza global por glob apagava fixtures de outras suítes: helpers agora incluem PID na
criação e na limpeza. Dois processos compartilharam o mesmo diretório temporário depois
da correção, com **43 testes/236 assertions verdes cada**. Timeout do PHPStan não foi
relaxado; o arquivo completo passou na reexecução com menor concorrência.

Reexecução dos cenários 2–4:

```text
php artisan test tests/Kit/KitArteTest.php tests/Kit/ResumoDoKitInstallTest.php tests/Kit/QualidadeDeCodigoTest.php --no-tia --compact --log-junit=storage/framework/testing/release-rerun.xml
{"tool":"pest","result":"passed","tests":72,"passed":70,"assertions":397,"skipped":2}
```

Cenário 1 recebeu também a entrada nova do launcher em `KitUpdate::CAMINHOS_DO_KIT`
e reexecutou os dois arquivos de entrega/launcher:

```text
php artisan test tests/Kit/KitArteTest.php tests/Kit/ResumoDoKitInstallTest.php tests/Kit/QualidadeDeCodigoTest.php tests/Kit/KitUpdateTest.php tests/Kit/CoberturaDeTestesTest.php --no-tia --compact --log-junit=storage/framework/testing/release-rerun.xml
{"tool":"pest","result":"passed","tests":193,"passed":163,"assertions":536,"skipped":30}
```

A suíte integral não foi repetida após os ajustes finais do arnês; arquivos afetados foram
reexecutados. Cenário 1 iniciou antes da inclusão do launcher na lista e por isso conta um
caso a menos; a nova linha do dataset foi coberta na reexecução. No cenário 4 a suíte
integral inicial passou; reexecução confirmou os ajustes posteriores do arnês.

**Teto local candidato: 924**, medido em todos os quatro JUnits, **32 arquivos**. Aumento de
**dois sobre o teto histórico 922**: CT-09 de `UnificaLogoDoTenantTest`, duas linhas PT/EN
que leem `docs/`, excluído do artefato. Não foram adicionados skips para encobrir falhas.
Decomposição completa, idêntica entre os quatro cenários:

| Arquivo | Pulados |
|---|---|
| `tests/Kit/AcoesPinadasPorShaTest.php` | 2 |
| `tests/Kit/AnexosPrivadosDocumentacaoTest.php` | 8 |
| `tests/Kit/ArquiteturaDoCodigoTest.php` | 1 |
| `tests/Kit/BlueprintForaDoPacoteTest.php` | 1 |
| `tests/Kit/ChecklistDeReleaseTest.php` | 22 |
| `tests/Kit/CitacoesDeCodigoTest.php` | 3 |
| `tests/Kit/CoberturaDeTestesTest.php` | 20 |
| `tests/Kit/ConfiguracoesDoKitDocumentacaoTest.php` | 6 |
| `tests/Kit/ConstraintDeDependenciaTest.php` | 1 |
| `tests/Kit/DeployDockerLocalTest.php` | 3 |
| `tests/Kit/DeployMultiambienteDockerTest.php` | 72 |
| `tests/Kit/DiagramasDaArquiteturaTest.php` | 528 |
| `tests/Kit/DuasRotasDeEntregaTest.php` | 3 |
| `tests/Kit/GuardasDosDiagramasTest.php` | 47 |
| `tests/Kit/HostLocalTest.php` | 3 |
| `tests/Kit/KitInfoTest.php` | 2 |
| `tests/Kit/KitUpdateTest.php` | 8 |
| `tests/Kit/LoginSocialGoogleTest.php` | 8 |
| `tests/Kit/LoginSocialProvedoresTest.php` | 21 |
| `tests/Kit/LogoDarkModeTest.php` | 4 |
| `tests/Kit/MysqlNoDockerTest.php` | 4 |
| `tests/Kit/PageHeaderTest.php` | 3 |
| `tests/Kit/ProxiesConfiaveisTest.php` | 1 |
| `tests/Kit/QualidadeDeCodigoTest.php` | 2 |
| `tests/Kit/RaizDeUrlRegistradaTest.php` | 1 |
| `tests/Kit/RecorteDaCoberturaTest.php` | 2 |
| `tests/Kit/RedeDeDocumentacaoTest.php` | 20 |
| `tests/Kit/SiteDeDocumentacaoTest.php` | 68 |
| `tests/Kit/SituacaoDaContaDocumentacaoTest.php` | 2 |
| `tests/Kit/UnificaLogoDoTenantTest.php` | 2 |
| `tests/Kit/UploadLimiteETiposDocumentacaoTest.php` | 6 |
| `tests/Tenancy/DiagramasDaArquiteturaTenancyTest.php` | 50 |
| **Total** | **924** |

## [0.47.0] - 2026-10-09

### Adicionado

- **Uma logo só, nos dois temas, por organização** (`tenants.unifica_logo`, toggle no formulário da
  organização — aparece só quando a marca da instalação está separada): ligado, a logo enviada cobre
  o tema claro e o escuro e a empresa não é obrigada a enviar uma segunda imagem para o dark não
  mostrar a `logo_dark` da instalação. Desligado, o campo da variante escura aparece. Backfill:
  organização que já tinha `logo_dark` gravada nasce com o toggle desligado — separação existente
  não é desfeita por update; sem `logo_dark`, nasce unificada e o dark passa a mostrar a clara dela
  (mudança de tela intencional, é o comportamento pedido).

## [0.46.0] - 2026-10-08

### Adicionado

- **Ocultar o seletor de organização quando houver uma só** (aba **Kit** das configurações,
  `kit.tenancy.ocultar_seletor_unico`, semeado por `KIT_TENANCY_OCULTAR_SELETOR_UNICO`, default
  `false`): ligado, o bloco inteiro do topo da barra lateral do `/app` — avatar, rótulo e nome —
  some para quem tem acesso a uma única organização ativa. A decisão é por request: a Closure de
  `tenantMenu()` delega a `App\Support\SeletorDeOrganizacao`, que conta por
  `Filament::getUserTenants()` — a mesma lista do seletor, só ativas, e todas as ativas para o
  `master_global`. Só aparência: `canAccessTenant()` e o link direto não mudam. Sem a
  multi-organização ligada o interruptor nem aparece na tela.

## [0.45.4] - 2026-10-07

### Corrigido

- **Análise estática da correção do `alt` da v0.45.3** (`app/Support/CabecalhoDoPainel.php`): os shapes
  de tipo do memo por request (`entrada()`/`resolverEntrada()`) ganham as chaves `alt` e
  `logo_da_organizacao`, e o método privado `logos()`, que ficou sem chamador, sai. Sem mudança de
  comportamento: o CI da `main` reprovava em PHPStan sobre a v0.45.3, e com isto `phpstan analyse`
  volta a 0 erros. A tag `v0.45.3` foi publicada no commit do bump (`1cd21fe`), antes da correção e da
  seção de validação dela; as duas viajam nesta tag.

### Validação antes da tag

- Mudança só de tipos e docblock (`git diff v0.45.3 v0.45.4 -- app` = `CabecalhoDoPainel.php`);
  `phpstan analyse` 0 erros; `CabecalhoDoPainelTenancyTest`, `CabecalhoDoPainelTest`, `LogoDarkModeTest`,
  `CitacoesDeCodigoTest` e `QualidadeDeCodigoTest`: 170/170. CI da `main` sobre `7050a4e`: `qualidade`,
  `telas` e `instalacao` verdes. Teto de pulados 922 (cenário 1 da v0.45.3, sem teste novo nem skip
  novo desde então)

## [0.45.3] - 2026-10-07

### Corrigido

- **O `alt` da logo da organização no topo do `/app` é o nome da organização** (débito QA-08 da wiki
  `wikis/specs/fix/logo-dark-do-tenant/`, P-06 revista no Adendo 2): o Filament põe no `alt` da `<img>`
  da marca simples o nome da marca do painel, e com a logo da organização no lugar a imagem descrevia
  outra marca. Agora `CabecalhoDoPainel` entrega o par da organização num `Htmlable` (a mesma blade da
  composição, só com a logo) com o `alt` = nome da organização, nas duas formas da marca, como a tela de
  bloqueio já fazia; organização sem logo segue com a imagem e o `alt` da instalação.

### Validação antes da tag

Patch e não minor: uma correção (o `alt` da logo da organização), sem chave nova nem migration. O
`checklist-de-release` pede os quatro cenários a cada tag, e o cenário 1 foi simulado pela mesma rota da
`v0.43.0` à `v0.45.2`: extração por `git archive` (que aplica o `export-ignore` como o Packagist aplica —
`docs/` e `wikis/specs/` ausentes, conferido) + `composer install` + `.env` +
`kit:install --create-project --no-npm --no-interaction`.

- **Cenário 1, simulado** (extração de `1cd21fe`, o commit do bump; a árvore só difere da etiquetada no
  CHANGELOG): `config('kit.version')` = `0.45.3`;
  `php artisan test --testsuite=Kit,Tenancy --parallel --processes=2 --compact --log-junit` →
  `{"result":"passed","tests":4212,"passed":3290,"assertions":14857,"duration_ms":1370892,"skipped":922}`
  — **4.212 testes, 3.290 passaram, 14.857 asserções, 922 pulados, 0 falhas**, 22,8 min com 2 processos
  (a máquina rodava os testes de browser do kit ao mesmo tempo)
- **Teto de pulados: 922 → 922 (+0)**, decomposição por arquivo (`--log-junit`) contra o junit da
  `v0.45.2`: 31 arquivos nos dois e nenhuma linha mudou — o CT-58 novo (`CabecalhoDoPainelTenancyTest`)
  é HTTP e roda no projeto instalado
- **Browser, na árvore do kit**: `IdentidadeVisualTest` (CT-B01 da logo, 4 linhas), `CabecalhoDoPainelTest`,
  `LogoDarkModeTest` e `RodapeNaDobraTest` rodados sobre `1cd21fe` antes da tag; o resultado está na
  release do GitHub
- **CI no Linux**: a tag dispara o `release.yml`; o job `cobertura` da `main` roda depois do push e o
  número entra no PR de documentação dos cenários 2, 3 e 4, que rodam sobre a tag publicada

## [0.45.2] - 2026-10-07

### Alterado

- **O recado da aba Login volta ao cartão do formulário de login**, abaixo dos botões, como era antes
  da v0.39.0 (PR #150, wiki `wikis/specs/fix/rodape-separado/`): o pedido foi que a junção com a assinatura no
  rodapé da página não ficou boa e os dois rodapés ficam separados. A assinatura automática não muda.

### Corrigido

- **O topo do `/app/{organização}` usa a logo da organização, clara e escura, trocando com o tema**
  (PR #151, wiki `wikis/specs/fix/logo-dark-do-tenant/`): antes só a tela de bloqueio consultava a variante
  escura da organização, e o topo mostrava sempre a da instalação. Agora a marca simples e a
  composição do cabeçalho usam o par da organização aberta, com queda por variante para o da
  instalação; `/admin`, `/infra` e `/app` sem organização seguem com a da instalação. Reverte a
  P-12 do `cabecalho-do-painel` só para o `/app` com organização aberta. A regra de queda passa a
  ser `IdentidadeDoKit::logosPara()`, a mesma da tela de bloqueio. Quem já tem organização com logo
  enviada vê a marca do topo dela mudar no update (apagar a logo da organização devolve a da
  instalação).

### Validação antes da tag

Patch e não minor: as duas correções (#150, #151) e duas Project Rules; sem chave nova nem migration. O
`checklist-de-release` pede os quatro cenários a cada tag, e o cenário 1 foi simulado pela mesma rota da
`v0.43.0` à `v0.45.1`: extração por `git archive` (que aplica o `export-ignore` como o Packagist aplica —
`docs/` e `wikis/specs/` ausentes, conferido) + `composer install` + `.env` +
`kit:install --create-project --no-npm --no-interaction`.

- **Cenário 1, simulado** (extração de `b0360ed`, o commit das rules, logo depois do bump `135dbaa`; a
  árvore só difere da etiquetada no CHANGELOG e no checklist): `config('kit.version')` = `0.45.2`;
  `php artisan test --testsuite=Kit,Tenancy --parallel --processes=2 --compact --log-junit` →
  `{"result":"passed","tests":4210,"passed":3288,"assertions":14838,"duration_ms":928666,"skipped":922}`
  — **4.210 testes, 3.288 passaram, 14.838 asserções, 922 pulados, 0 falhas**, 15,5 min com 2 processos
- **Teto de pulados: 920 → 922 (+2)**, decomposição por arquivo (`--log-junit`) contra o junit da
  `v0.45.1`, 31 arquivos nos dois e nenhuma outra linha mudou: **+2** em `tests/Kit/LogoDarkModeTest.php`
  — as duas linhas (pt, en) do CT-55 da wiki `logo-dark-do-tenant`, que leem `docs/` e pulam por
  `naArvoreDoKit()` no projeto instalado. Era o número que o quality gate da feature previu
- **CI no Linux**: os jobs `qualidade`, `site`, `telas` e `instalacao` dos PRs #150 (`0065cb6`) e #151
  (`86e600f`, já rebaseado sobre o #150) verdes; a árvore mergeada rodou local 779 testes de backend e 18
  de browser das duas features. O job `cobertura` da `main` roda depois do push e o número entra no PR
  de documentação dos cenários 2, 3 e 4, que rodam sobre a tag publicada

## [0.45.1] - 2026-10-07

### Corrigido

- **`kit:update` passa a entregar os overrides de view que o kit escreveu** (#148, PR #149, wiki
  `wikis/specs/fix/kit-update-views-vendor/`): `resources/views/vendor` não estava em
  `KitUpdate::CAMINHOS_DO_KIT`, então o override da lock-screen com o par de logos claro/escuro
  (v0.43.0) chegava a quem instalava e nunca a quem atualizava — `LogoDarkModeTest` CT-16 falhava
  6 vezes num projeto v0.42.0 → v0.44.0. Entram na lista as cinco pastas **autorais** — `asmit-resized-column`,
  `command-center`, `filament-auth-designer`, `filament-captcha`, `filament-clear-cache` —, pasta
  inteira; as sete pastas que são publish cru de pacote (`ai-tasks`, `authentication-log`,
  `filament-composer-release-notifier`, `filament-jobs-monitor`, `filament-onboarding`,
  `filament-sentinel`, `pulse`) ficam fora de propósito, senão o update sobrescreveria customização
  do projeto. Autoral é decidido por **conteúdo** — a view difere de toda view de mesmo caminho relativo
  nos pacotes instalados —, e a varredura de `tests/Kit/KitUpdateTest.php`, que até aqui pulava
  `resources/views/vendor` inteiro, passa a reprovar nos dois sentidos: pasta autoral fora da lista e
  pasta crua dentro dela. Para quem já editou uma dessas cinco pastas no próprio projeto, o próximo
  `kit:update` passa a **oferecer** a view do kit no diff, como faz com toda pasta da lista. Duas
  consequências para a entrega: as dez views autorais ganham uma linha de comentário Blade nesta versão,
  para que a classe **antiga** do `kit:update` — a que roda na primeira rodada de quem atualiza, e que
  compara tag com tag — as liste em qualquer origem (medido: projeto na v0.45.0 sem o override recebe
  `media.blade.php` na primeira rodada); e `KitUpdate::arquivosAlterados()` passa a comparar **com a
  árvore do projeto** todo caminho que entrou na lista depois da versão de origem
  (`caminhosNovosNaLista()`), para a próxima pasta que entrar na lista não depender desse toque; e
  arquivo que o projeto **não tem** passa a sair como "novo no kit" ainda que tenha mudado entre as tags
  (`rotularDiff()` olha a árvore), que é o rótulo que o `--only-new` aplica — na primeira rodada a partir
  de uma versão anterior, que roda a classe antiga, a view ausente ainda aparece como "modificado": aplique
  pelo modo interativo ou com `--all`.

### Validação antes da tag

Patch e não minor: só a correção do #148, sem chave nova nem migration. O `checklist-de-release` pede os
quatro cenários a cada tag, e o cenário 1 foi simulado pela mesma rota da `v0.43.0` à `v0.45.0`: extração
por `git archive` (que aplica o `export-ignore` como o Packagist aplica — `docs/` e `wikis/specs/` ausentes,
conferido) + `composer install` + `.env` + `kit:install --create-project --no-npm --no-interaction`.

- **Cenário 1, simulado** (extração de `7221dd3`, o commit do bump): `config('kit.version')` = `0.45.1`;
  `php artisan test --testsuite=Kit,Tenancy --parallel --processes=2 --compact --log-junit` →
  `{"result":"passed","tests":4161,"passed":3241,"assertions":14537,"duration_ms":908213,"skipped":920}`
  — **4.161 testes, 3.241 passaram, 14.537 asserções, 920 pulados, 0 falhas**, 15,1 min com 2 processos
- **Teto de pulados: 914 → 920 (+6)**, decomposição por arquivo (`--log-junit`) contra o junit da
  `v0.45.0`, 31 arquivos nos dois e nenhuma outra linha mudou: **+6** em `tests/Kit/KitUpdateTest.php`, os
  seis casos novos do #148 guardados por `naArvoreDoKit()` ou pela tag anterior — CT-06, CT-07 e CT-08
  (a varredura autoral × publish cru lê a árvore pelo `git ls-files`), CT-11 (o CHANGELOG), CT-14 (a
  entrada-pasta extrai o arquivo aninhado) e CT-18 (cada view autoral difere da tag anterior — exige a tag
  `v0.45.0` no checkout). Era o número previsto no `03` da wiki antes de medir, e foi medido mesmo assim
- **Caminho de atualização, medido na wiki**: `kit:update --dry-run` numa extração `v0.45.0` sem o override
  da lock-screen lista `media.blade.php` na primeira rodada (classe antiga) e o rotula "novo no kit" com a
  classe nova e `--from=0.45.0` — logs `e2e-*.log` citados no `03` de `wikis/specs/fix/kit-update-views-vendor/`
- **CI no Linux**: o job `qualidade` do PR #149 sobre a branch deu verde na segunda rodada (a primeira pegou
  as contagens do README e um helper entre `it()` de `RedeDeDocumentacaoTest`); o job `cobertura` da `main`
  para o squash `22088ca` roda depois do push e o número entra no PR de documentação dos cenários 2, 3 e 4

## [0.45.0] - 2026-10-06

### Adicionado

- **Deploy opt-in de vários ambientes no mesmo servidor, atrás do Traefik** (#147, wiki
  `wikis/specs/feat/deploy-multiambiente-docker/`): um override de exemplo em
  `docker/traefik/docker-compose.override.yml` — copiado para a raiz do checkout, o Compose o carrega
  sozinho — põe o `nginx` na rede externa do Traefik com os labels do docker provider (router e
  service nomeados pelo `COMPOSE_PROJECT_NAME`, únicos por ambiente; `traefik.docker.network`
  obrigatório; `TRAEFIK_HOST` sem default, o Compose recusa subir sem ela), com o bloco do Reverb pelo
  mesmo hostname comentado entre marcadores (recortado por `/app/<REVERB_APP_KEY>` e
  `/apps/<REVERB_APP_ID>`, obrigatórias — `PathPrefix(/app)` roubaria o painel `/app`) e os
  `VITE_REVERB_*` repassados como `build.args` em lista (só os definidos no `.env` chegam). O
  `Dockerfile.laravel` aceita esses quatro argumentos no estágio `assets` como `ARG` **sem default e
  sem `ENV`** — não passados, ficam ausentes e a imagem é a de hoje. Chave nova `TRUSTED_PROXIES`
  (`kit.proxies_confiaveis` em `config/kit.php`, aplicada em `KitServiceProvider::boot()` por
  `TrustProxies::at()` — **não** no `bootstrap/app.php`, cujo closure roda antes de o `.env` ser
  carregado): lista de IPs/CIDRs ou `*`; **ausente = nenhum proxy**, como sempre; item que não é
  IP/CIDR e os coringas `*`, `**`, `REMOTE_ADDR`, `PRIVATE_SUBNETS`/`private_ranges` dentro de lista
  são descartados por `App\Support\ProxiesConfiaveis` com um `warning` no canal `configuracoes`,
  para o Laravel honrar o TLS terminado no proxy sem cair nem abrir confiança por erro de digitação;
  com a configuração em cache vale o valor cacheado, como toda chave. Bloco pronto no `.env.docker`
  (todo comentado), que passa a viajar pelo `kit:update`; `/docker-compose.override.yml` no `.gitignore`. O `docker-compose.yml` base, o
  `nginx.conf` e o `deploy_docker_local.sh` não mudam, e um golden textual do base
  (`tests/Kit/fixtures/docker-compose.v0.44.0.yml`, a cópia da `v0.44.0`; o teste gera a configuração
  dos dois lados com o mesmo CLI e compara) passa a guardar isso — regenerá-lo é copiar o base de
  novo, de propósito, com uma linha aqui. Página nova no site, `operacao/deploy-docker-multiambiente` (pt/en): mecanismo
  central, o encaixe no Traefik (inclusive o aviso de nome de serviço global na rede
  compartilhada), passo a passo, as quatro `FORWARD_*` obrigatórias e distintas por ambiente com
  bind em `127.0.0.1` e a matriz, as duas rotas do Reverb, um checkout por ambiente com os três
  `.env`, as opções B/C/D e as armadilhas.

### Validação antes da tag

Minor e não patch: feature nova, opt-in, sem quebra de API — sem o override e sem as chaves novas no
`.env`, `docker compose config`, a imagem e a lista de proxies confiáveis são os da `v0.44.0`. O
`checklist-de-release` pede os quatro cenários a cada tag, e o cenário 1 foi simulado pela mesma rota
da `v0.43.0` e da `v0.44.0`: extração por `git archive` (que aplica o `export-ignore` como o Packagist
aplica — `docs/` e `wikis/specs/` ausentes, conferido) + `composer install` + `.env` +
`kit:install --create-project --no-npm --no-interaction`.

- **Cenário 1, simulado** (extração de `968dadf`, o commit do bump; a árvore é idêntica à do squash
  `052f84b` na `main`, `git diff --stat` vazio): `config('kit.version')` = `0.45.0`;
  `php artisan test --testsuite=Kit,Tenancy --parallel --processes=2 --compact --log-junit` →
  `{"result":"passed","tests":4119,"passed":3205,"assertions":14470,"duration_ms":952672,"skipped":914}`
  — **4.119 testes, 3.205 passaram, 14.470 asserções, 914 pulados, 0 falhas**, 15,9 min com 2 processos
  (a primeira rodada, com 4 processos e 1 GB de memória livre no host, falhou em `QualidadeDeCodigoTest`
  e `KitArteTest` porque `phpstan` e `docker compose version` não conseguiram nascer — `0xC0000142` — e
  por isso foi descartada e refeita)
- **Teto de pulados: 841 → 914 (+73)**, decomposição por arquivo (`--log-junit`) contra o junit da
  `v0.44.0`, 29 → 31 arquivos e nenhuma outra linha mudou: **+72** em
  `tests/Kit/DeployMultiambienteDockerTest.php` (os CTs guardados por `naArvoreDoKit()`: CT-04, CT-27 a
  CT-32, CT-34, CT-41, CT-42, CT-46 e CT-47 — página do site pt/en, README, CHANGELOG, `.gitignore`/git,
  o golden da `v0.44.0` e o canário do CI, que não viajam no `create-project`; os 18 CTs guardados só por
  `composeDisponivel()` **rodaram**, porque o Compose existe na máquina) e **+1** em
  `tests/Kit/ProxiesConfiaveisTest.php` (CT-48, o `bootstrap/app.php` do kit, que o projeto instalado edita)
- **CI no Linux**: o job `qualidade` do PR #147 sobre `968dadf` deu 4.116 passaram e 6 pulados — os testes
  que chamam `docker compose config` rodaram no `ubuntu-latest`
- **Cobertura no Linux**: o job `cobertura` da `main` para `052f84b` roda depois do push; o número entra no
  PR de documentação dos cenários 2, 3 e 4, que rodam sobre a tag publicada, como a `v0.44.0` fez

## [0.44.0] - 2026-10-05

### Adicionado

- **Cabeçalho dos painéis personalizável pelas Configurações da aplicação** (#146, wiki
  `wikis/specs/feat/cabecalho-do-painel/`): a aba **Identidade** fecha com a seção **Cabeçalho dos
  painéis** — três interruptores compõem a marca do topo, nesta ordem, **nome do projeto | nome do
  painel | logo da marca**; um quarto mostra o **nome do usuário** à esquerda do avatar; e um seletor
  escolhe o que vai abaixo dele, **perfil** (o papel no painel corrente, no rótulo do menu do avatar)
  ou **e-mail**. **Tudo nasce desligado**: com os cinco no default, os três painéis renderizam
  exatamente o que renderizavam. No painel do negócio com organização aberta, o segmento do painel
  mostra o nome dela; sem organização, o `/app` omite o segmento quando repetiria o nome do projeto.
  A logo é a da instalação (clara e escura, com o swap nativo); sem logo enviada, o segmento é
  omitido e, se nada resolver, a marca volta à de sempre. As telas de autenticação (login, 2FA,
  verificação de e-mail, bloqueio) ficam com a marca de hoje. O bloco do usuário some abaixo de
  768 px. A composição substitui a marca onde o Filament a desenha — topbar e, em tela estreita com
  a barra aberta, o topo da barra lateral, numa linha só, com reticências. Cinco chaves no `.env`
  (`KIT_CABECALHO_*`) semeiam a primeira gravação. Documentado em
  `docs/{pt,en}/recursos/configuracoes-do-kit.md`; "marca composta" e "bloco do usuário" no glossário.
- **`User::papelNoPainelCorrente()`**: a pergunta "com que papel estou aqui" (painel corrente +
  organização aberta + `master_global` vencendo) ganhou um método só, usado pelo badge do menu do
  usuário e pelo cabeçalho — as duas cópias já divergiam. Chave de organização não numérica fecha
  para `null` em vez de abrir o filtro.
- **Três Project Rules** (`.ai/rules/`): `css-filament.md` — regra fora de camada vence o `:where()`
  em `@layer` do Filament, nunca declarar `display` na imagem do swap `fi-logo-light`/`fi-logo-dark`;
  `testes.md` — caso que lê `docs/`, README ou o site por path **interpolado** pula fora da árvore (o
  CT-11 só pega literal; segunda recorrência da classe, depois do `HostLocalTest` da v0.38.0);
  `models.md` — `papelNoPainelCorrente()` é a fonte única do papel exibido.

### Corrigido

- **`storage/gerar-logos-demo.php` no `.gitignore`**: script local que gera as duas logos de
  demonstração (clara/escura) para testar a identidade por tema à mão; não viaja.

### Qualidade

- A feature nasceu com 35 casos de teste de backend e 3 de navegador derivados do requisito, com
  revisão adversarial (35 achados, 2 blockers fechados antes de existir código) e quality gate em três
  ciclos. Quatro casos nasceram vermelhos e pegaram defeito real antes do merge: array enviado no
  select (`TypeError` na settings), swap da logo vencido por `display` fora de camada, as linhas do
  `.env.example`, e a composição aparecendo em tela de autenticação depois de um update Livewire
  (guarda por nome de rota não cobre `default-livewire.update`). Mutação em `CabecalhoDoPainel`:
  86,41 % (89 testados; sobreviventes só no texto do `warning`). READMEs: 74 features especificadas,
  175/204 arquivos de teste, badge de 1.893 casos.

### Validação antes da tag

Minor e não patch: feature nova, sem quebra de API — com as cinco opções no default o kit renderiza o
que renderizava. O `checklist-de-release` pede os quatro cenários a cada tag, e o cenário 1 foi
simulado pela mesma rota da `v0.43.0`: extração por `git archive` (que aplica o `export-ignore` como o
Packagist aplica — `docs/` e `wikis/specs/` ausentes, conferido) + `composer install` + `.env` +
`kit:install --create-project --no-npm --no-interaction`.

- **Cenário 1, simulado** (extração de `7ed0b87`, o commit do bump desta versão): `config('kit.version')`
  = `0.44.0`; `php artisan test --testsuite=Kit,Tenancy --parallel --processes=4 --compact --log-junit` →
  `{"result":"passed","tests":3912,"passed":3071,"assertions":13694,"duration_ms":550090,"skipped":841}`
  — **3.912 testes, 3.071 passaram, 13.694 asserções, 841 pulados, 0 falhas**, 9,2 min
- **Teto de pulados: 841, sem mudança** — decomposição por arquivo (`--log-junit`) idêntica à da
  `v0.43.0`, arquivo a arquivo (29 arquivos, 0 diferenças): os 83 testes novos do cabeçalho rodam
  inteiros no projeto instalado (nenhum lê `docs/`, README ou site), e os 3 CT-B ficam fora da suíte
  `Kit,Tenancy` por desenho
- **Cobertura no Linux**: o job `cobertura` da `main` para `4ee5013` (o merge do #146) roda depois do
  push; o número entra no PR de documentação dos cenários 2, 3 e 4, que rodam sobre a tag publicada,
  como a `v0.43.0` fez

## [0.43.0] - 2026-10-05

### Adicionado

- **Logo da marca por tema — variante escura para a instalação e para a organização** (#145,
  wiki `wikis/specs/feat/logo-dark-mode/`): a aba **Identidade** ganha o interruptor **Uma logo
  só, nos dois temas**, que nasce LIGADO — instalação existente não muda de cara com o update.
  Desligado, a marca separa em **Logo da marca** (tema claro, fundo claro recomendado) e **Logo
  para o tema escuro** (fundo transparente recomendado), obrigatórias **entre si**; a organização
  ganha o par `logo` / `logo_dark` em `/admin/organizacoes`. Os três painéis passam a declarar
  `darkModeBrandLogo()`, e a tela de bloqueio resolve por variante (`tenant.logo_dark ??
  kit.logo_dark`, caindo para a clara). **Quem troca a imagem é o navegador**, pela classe `dark`
  do `<html>` e as classes nativas `fi-logo-light`/`fi-logo-dark` do Filament — zero CSS novo, e
  o servidor nunca precisa conhecer o tema "Sistema". A logo da tela de bloqueio deixou de usar
  `fi-auth-media` (que a distorcia em `cover`): sai centrada e contida; a arte do login continua
  `cover`. Documentado em `docs/{pt,en}/recursos/configuracoes-do-kit.md`, com screenshots em
  `art/logo-tema-{claro,escuro}.png`. QA: APROVADO COM DÉBITO (0 blocker, 0 major), mutation
  score 92,45 %.
- **Duas Project Rules novas**: `app.md` — URL pública de arquivo do disco é
  `asset('storage/'.$caminho)`, nunca `Storage::url()` (terceira recorrência do bug de host
  divergente, agora em `IdentidadeDoKit::doDisco()`); `testes-browser.md` — `inDarkMode()` /
  `inLightMode()` do `pest-plugin-browser` só valem no load da página: uma visita por tema.

### Corrigido

- **`IdentidadeDoKit::doDisco()` devolvia URL congelada em `APP_URL`** (#145, RD-01): com host
  divergente (proxy, staging, o servidor do `pest-plugin-browser` em `127.0.0.1:porta`) a `<img>`
  da logo e do favicon saía quebrada enquanto o resto da página carregava. Agora `asset()`, como
  `Tenant::urlDaLogo()` já fazia.
- **O exemplo do rótulo de versão das páginas de configurações ficou em `kit 0.42.0`** (#144):
  a release 0.42.1 bumpou `config/kit.php` e o CHANGELOG, mas não o quarto arquivo da rodada, e
  o CT-25 do `SiteDeDocumentacaoTest` ficou vermelho na `main` — e, por tabela, em todo PR do
  Dependabot aberto desde então. Nesta release o exemplo diz `kit 0.43.0`.
- **17 citações `arquivo:símbolo:linha` deslocadas pelo próprio diff da logo** (#145): os
  `darkModeBrandLogo()` nos três providers, as chaves novas de `config/kit.php` e o
  `urlDaLogoEscura()` do `Tenant` empurraram âncoras citadas nas docs pt/en e em `TenantHeader`;
  o CT-26 pegou, e as 17 foram reancoradas por varredura mecânica. Os READMEs passaram a contar
  **61** migrations e **73** features especificadas.
- **O único CT-B que lia a logo da tela de bloqueio procurava `.fi-auth-media`** (#145):
  `tests/BrowserTenancy/IdentidadeVisualTest.php` reprovou no job `telas` por `Timeout 45000ms`
  — a classe saiu da logo de propósito. Seletor reancorado em `.fi-logo-light`; a regressão da
  wiki tinha listado `tests/Kit` e esquecido `tests/BrowserTenancy`.

### Dependências

- `laravel/framework` 13.33.0 → **13.34.0** (#141), `laravel/boost` 2.9.1 → **2.10.1** (#143),
  `stechstudio/filament-impersonate` 5.6.0 → **5.6.1** (#142),
  `prodstarter/filament-notification-center` 1.0.1 → **1.1.0** (#139), `vite` 8.3.1 → **8.3.2**
  (#137) e `@laravel/multiplex` 0.4.4 → **0.4.5** (#138).
- `mortalkiller/filament-page-header` 2.1.5 → **2.4.3** (#140): três minors opt-in e sem mudança
  de API em runtime (posicionamento de ações, navegação no header, releases de documentação). O
  bump moveu `getPageHeaderSchemaClass()` da linha 50 para a 65 de `HasPageHeader.php`, e as dez
  citações do kit (as páginas e os headers de `Users` e `Tenants`, `CabecalhoDeUsuario`,
  `wikis/receitas.md`) foram reancoradas no mesmo PR — foi o CT-26 que acusou.

### Validação antes da tag

Minor e não patch: feature nova (a logo por tema) e sete bumps de dependência, sem quebra de API.
O `checklist-de-release` pede os quatro cenários a cada tag, e o cenário 1 foi simulado pela mesma
rota da `v0.42.0`: extração por `git archive` (que aplica o `export-ignore` como o Packagist aplica —
`docs/` e `wikis/specs/` ausentes, conferido) + `composer install` + `.env` + `kit:install
--create-project --no-npm --no-interaction`.

- **Primeira rodada (extração de `78521e3`, o commit do bump)**: `php artisan test --testsuite=Kit,Tenancy
  --parallel --processes=4 --compact` → `{"result":"failed","tests":3829,"passed":2988,"assertions":13143,
  "duration_ms":852883,"errors":2,"skipped":839}` — os 2 erros eram o **CT-20 do `LogoDarkModeTest`**
  (pt e en) fazendo `file_get_contents(docs/{pt,en}/recursos/configuracoes-do-kit.md)`: a classe
  *"teste que viaja lendo arquivo que não viaja"* do checklist, que nenhum gate dentro da árvore
  alcança. Correção em `f2ef831`: `->skip(fn () => ! naArvoreDoKit(), …)`, a guarda dos vizinhos
- **Segunda rodada (mesma extração, com o `skip` aplicado — a árvore desta tag menos o registro desta
  seção e os assets republicados do page-header)**: `{"result":"passed","tests":3829,"passed":2988,
  "assertions":13143,"duration_ms":623347,"skipped":841}` — **3.829 testes, 2.988 passaram, 13.143
  asserções, 841 pulados, 0 falhas**, 10,4 min
- **Teto de pulados: 838 → 841 (+3)**, decomposto por arquivo com `--log-junit` dentro da extração,
  não por estimativa:
  - **+2** `tests/Kit/LogoDarkModeTest.php` CT-20 (pt, en): o `skip` acima — o caso lê `docs/`, que não viaja
  - **+1** `tests/Kit/DiagramasDaArquiteturaTest.php` 527 → 528: a linha de dataset `DG-17` acrescentada
    no #136 (`v0.42.1`, que não re-mediu o teto); o arquivo inteiro pula fora da árvore
  - os demais arquivos com pulados batem com a decomposição da `v0.42.0` (528 + 50 + 47 dos diagramas
    + 216 dos outros 26 arquivos = 841, sem resíduo)
- **Cobertura no Linux**: o job `cobertura` da `main` para `c6d900d` (o merge do #145) ainda rodava quando
  a tag saiu; `qualidade`, `telas`, `instalacao` e `seguranca` verdes no mesmo run. O número entra no PR
  de documentação dos cenários 2, 3 e 4, que rodam sobre a tag publicada, como a `v0.42.0` fez

## [0.42.1] - 2026-10-02

### Corrigido

- **Instrução do banco não populado unificada** (#127): banner, aviso de conexão e resumo do
  `kit:install` imprimem a mesma orientação — `defina KIT_ADMIN_PASSWORD no .env` e só então
  `php artisan migrate --seed`. O `db:seed` que aparecia antes falha em banco sem migrations
  (`no such table: roles`), que é exatamente o cenário da instrução.
- **Reinstalação não gera, grava nem imprime senha que o seeder não usa** (#128): com um
  administrador já semeado, o `kit:install` não gera senha nova — o `UsuarioAdminSeeder` sai
  cedo sem sincronizar credencial, então a senha impressa era morta. Se a credencial existente
  ainda é o padrão publicado, o kit avisa e mostra o caminho (`php artisan kit:admin`).
- **`--force-recreate` na instrução de Postgres inacessível** (#132): o aviso ensina
  `docker compose up -d --force-recreate` — o `env_file` só é lido na criação do container, e
  um `up -d` comum deixaria um `KIT_ADMIN_PASSWORD` novo sem valer no Postgres. A documentação
  de instalação avançada (pt/en) traz a mesma nota.
- **`.env` com valor entre aspas espalhado em várias linhas** (#133): `definirLinhaNoEnv()`
  cobria só a primeira linha física do valor multilinha e deixava a continuação órfã — o
  `Dotenv::parse()` lançava `InvalidFileException` e o app não subia. A substituição agora cobre
  o valor inteiro.
- **Hint do prompt de senha condizente com `--no-seed`** (#131): com a flag ligada o prompt não
  promete senha impressa no fim — nada será gerado nessa execução.
- **Quadros do `install.gif` sem faixa vazia e sem WARN de ambiente** (#134): cada quadro é
  capturado na própria altura de conteúdo, e `KitArte` igualiza as dimensões via GD antes do
  ffmpeg — que descarta quadros de tamanho divergente sem erro. O aviso de ambiente (terminal
  sem interação) saiu da transcrição da fixture.

### Testes

- **CT-121 compara a instrução por igualdade** (#129): o recorte `defina ... migrate --seed`
  do banner e do resumo é comparado por valor, não por propriedades soltas — divergência no
  meio dos textos não passa mais.
- **Fato do DG-17 confere a origem, e fallback do CT-11 resolve o rótulo publicado** (#130):
  um mutante que esconda `docs/` no rótulo do nó de origem é reprovado; o caso sem id no mapa
  de casos de uso procura o nó pelo rótulo do diagrama em vez de um literal que nunca existiu.

## [0.42.0] - 2026-09-30

### Alterado

- **As skills de `gsferro/laravel-ai-skills` na 4.0.0**: `feature-wiki` 3.5.1 → 4.0.0,
  `feature-test-design` 1.14.0 → 1.16.0, `feature-quality-gate` 1.5.1 → 1.7.0,
  `requirement-to-rule` 1.2.0 → 1.4.0, e a nova **`feature-tickets` 1.0.0**, que fatia a wiki em
  tickets quando o plano não cabe numa sessão (só por `/feature-tickets`). A `feature-wiki`
  renumerou os steps -- a derivação do `04`/`05` virou o **7**, o 8 é o fatiamento, e 6.5 → 9,
  7 → 10, 8 → 11, 9 → 12 -- e as skills passaram a trazer `references/` e `scripts/`. Os cinco
  sub-agentes `fw-*` de `.claude/agents/` foram recopiados: agora declaram um hook `PreToolUse`
  que roda `guarda-subagente.sh` e nega, antes de a ferramenta rodar, a leitura e a edição fora
  do perfil de cada um. **No Windows o hook pede o Git Bash**: sem ele, o agente nega toda
  ferramenta e a sessão cai no fallback `general-purpose`. Quem já instalou recebe tudo pelo
  `kit:update`, que já entrega `.ai/skills`, `.claude`, `.agents` e `.junie`; depois, reabra a
  sessão do Claude Code

### Adicionado

- **Vinte diagramas da arquitetura, em Mermaid, no README e no site** (wiki
  `feat/diagramas-da-arquitetura`). O README ganha um, o DG-01 (a arquitetura em camadas: navegador,
  os três painéis, acesso por papel, IA, fila, cache e os serviços opcionais), e um link para a
  página nova **`referencia/arquitetura-em-diagramas`**, que traz o DG-01, os casos de uso por papel
  (DG-02), a regra de acesso ao painel (DG-03), o ER do núcleo (DG-13) e o índice dos vinte. Os
  outros moram ao lado do texto que explicam: login por senha e 2FA, sessão autenticada, login
  unificado, retorno do login social, convite do envio ao aceite, estados da conta e do convite
  (`autenticacao/`); o assistente de IA do prompt ao ledger `ai_runs` (`operacao/roteiro-de-features`);
  o mapa do `/infra`, tela, tabela e quem grava (`recursos/trilhas-de-infraestrutura`); de onde vem a
  configuração (`recursos/configuracoes-do-kit`); a instalação por dentro e os containers por profile
  (`comecar/instalacao-avancada`); o `kit:update` e as duas rotas de entrega
  (`comecar/atualizando-o-projeto`); o que roda em segundo plano (`operacao/desenvolvendo-o-kit`); e a
  requisição em `/app/{tenant}` (`recursos/multi-tenancy`). Nos dois idiomas, com `accTitle`/`accDescr`
  em todo bloco e sem cor fixa; o que só existe com uma chave desligada por padrão leva a chave no próprio
  elemento (recusar convite, o vínculo à organização, a conta pendente), e o índice da página usa o título
  de cada bloco. A página credita o GitDiagram por link, como visão gerada por IA e não verificada, sem
  embutir
- **Cada diagrama tem guarda**: `tests/Kit/DiagramasDaArquiteturaTest.php` (527 casos),
  `tests/Kit/GuardasDosDiagramasTest.php` (47) e `tests/Tenancy/DiagramasDaArquiteturaTenancyTest.php` (50)
  leem cada bloco publicado em pt e en, com extratores que reconhecem toda forma de seta e de mensagem do
  Mermaid 11.17.2, e o comparam com o código -- painéis registrados, `roles.painel` semeado,
  `canAccessPanel()` executado, a pilha de middleware, o schema migrado, a ordem do `handle()` do
  `kit:install` e do `kit:update`, o `docker-compose.yml`, o plugin de bloqueio de cada painel, os eventos
  do agendador e o status de `GET /app/{tenant}`. O opcional é conferido por elemento e pela chave exata, e
  o texto de cada bloco, pelo idioma dele. Quando o código muda e o diagrama não, a suíte fica vermelha. Os
  extratores moram em `tests/Pest.php`, uma vez cada
- **O site renderiza os diagramas**: `astro-mermaid` 2.1 e `mermaid` fixado em **11.17.2**, a mesma
  versão do GitHub, em `site/package.json` (nunca na raiz). O tema segue o claro/escuro do site, e o
  rótulo de aresta do tema escuro ganhou fundo mais escuro em `site/src/styles/kit.css` para passar no
  AA (era 4,43:1, é 6,46:1). O `verifica-acessibilidade.mjs` espera cada bloco virar SVG antes do axe,
  reprova bloco que não renderiza e confere que cada página tem exatamente tantos SVG quantos blocos a
  fonte declara, nos dois temas, e que o diagrama troca de cor quando o leitor troca o tema. **O diagrama
  sai no tamanho natural**: nenhum encolhe abaixo de 12 px de fonte efetiva (antes, 13 dos 20 ficavam abaixo
  de 10 px, e um a 2,2 px), e o que não cabe na coluna rola dentro do próprio bloco, sem a página rolar --
  só no CSS do site; os blocos e o GitHub não mudam. O conferidor mede os dois, a 1280 × 900 e a 390 × 844
- **Job `site` no CI de pull request**: `npm ci`, build, `verifica-links.mjs` e
  `verifica-acessibilidade.mjs`, só quando o PR toca `docs/` ou `site/`, com as actions pinadas por
  SHA e `permissions: contents: read`. O `pages.yml` só roda depois do merge -- um diagrama quebrado
  por um `;` numa nota só apareceu porque o build foi rodado à mão
- **O `kit:arte` monta um GIF por clipe** (`CLIPES`): além do `fluxo-import-export.gif` de sempre, a
  busca ⌘K (`busca-spotlight.gif`), o login unificado até a escolha de painel (`login-unificado.gif`)
  e os três níveis de densidade (`densidade.gif`), capturados no `CapturaDeArteTest` (`KIT_ART=1`).
  Sem dependência nova, e vídeo fica de fora. As páginas de busca e idioma, login unificado e
  configurações mostram os seus GIFs
- **`wikis/glossario.md`**: o glossário do projeto que a `feature-wiki` 4.0.0 pede, com os termos que a
  feature dos diagramas decidiu -- Aceito e Expirado (en: Accepted, Expired), Excluída (en: Deleted, com o
  identificador sem acento), organização × tenant no texto en, e "sem vínculo" (en: no link)
- **`tests/Kit/AgentesDaEsteiraTest.php`**: os agentes de `.claude/agents/` são idênticos aos de
  `.ai/skills/*/agents/`, o script do hook existe onde o hook o procura, e as skills, os agentes e
  o script estão cobertos pelo `kit:update`. A cópia dos agentes é à mão e esquecê-la não dava erro
  nenhum -- a sessão seguia com o agente da versão anterior, sem o hook. Provado vermelho com os
  agentes da 3.x e com `.claude` fora de `CAMINHOS_DO_KIT`

### Corrigido

- **O guia de agentes de IA e `wikis/agentes-e-skills.md` descreviam o ciclo da 3.x**: sem a
  revisão do diff, sem a reconciliação, sem os sub-agentes, com "nove skills" e com uma
  `feature-wiki` que escrevia "quatro arquivos". Agora seguem a numeração 4.0.0, nos dois idiomas.
  E caíram duas afirmações falsas sobre as cópias de Caveman e Ponytail: que `.claude/skills/`
  ficava de fora e que nenhuma das três estava no `boost.json` -- as três estão, e o
  `boost:update` as sincroniza em todos os espelhos
- **O README e o `install.gif` diziam que a senha do administrador é `password`**, que a instalação
  não usa desde o #100: ela gera uma senha aleatória (ou usa a de `KIT_ADMIN_PASSWORD`) e a imprime
  uma vez. O `install.gif` foi refeito a partir da saída real do `kit:install` de um
  `create-project` da v0.41.1, com a senha mascarada
- **O resumo do `kit:install` dizia `password (padrão do kit)` justamente quando a senha é gerada**.
  Agora a linha diz o que aconteceu -- digitada, já definida em `KIT_ADMIN_PASSWORD`, ou gerada e
  impressa no fim --, senha digitada que o kit recusa (`password`, só espaços) não aparece como "a que
  você digitou", e com `--no-seed` banner e resumo dão a mesma instrução: definir
  `KIT_ADMIN_PASSWORD` no `.env` e só então rodar `php artisan db:seed`
- **Valor com barra invertida no `.env` derrubava o `kit:install` no meio da customização**: o
  `SubstituicaoEmArquivo` gravava a `\` sem escapar, e a leitura do resumo quebrava depois de nome,
  banco e e-mail já gravados
- **A gravação no `.env` trocava só a primeira linha da chave, e podia ser a comentada**: com a chave
  ativa duas vezes (edição à mão), a segunda ficava com o valor velho -- e é a última que o Dotenv e o
  Laravel leem --; com um `# APP_NAME=` comentado antes da ativa, o comentário é que virava a linha
  gravada; `export CHAVE=` e `CHAVE = valor` não eram reconhecidos e ganhavam uma segunda definição no
  fim. Agora `SubstituicaoEmArquivo::definirLinhaNoEnv()` troca **toda** linha que o Dotenv lê como a
  chave e nenhuma comentada, descomenta no lugar quando só há a comentada, anexa quando não há nenhuma,
  e vale para todo gravador do kit (nome, senha, banco, `APP_URL`, `KIT_TENANCY`, `KIT_DEMO`). A
  quebra de linha num valor digitado vira um espaço, sem injetar chave (Adendo 7 da wiki, RQ-50 e RQ-51)
- **O `kit:arte` truncava o GIF publicado quando o ffmpeg falhava no meio**: ele escrevia direto no
  arquivo de `art/` com `-y`. Agora monta num temporário ao lado e só troca por `rename()` quando o
  processo termina bem; uma exceção num clipe não aborta os outros, e o aviso separa "o ffmpeg falhou"
  de "não consegui publicar"
- **Outras afirmações falsas**: o README e `pacotes-instalados` listavam passkeys como recurso (estão
  desligadas: o Breezy nasce com `$passkeys = false` e nenhum painel chama `enablePasskeys()`); o
  `composer dev` era "servidor + fila + vite" e também sobe o Reverb; `routes/console.php` e o roteiro
  de features diziam que o `schedule:work` vem no `composer dev` (não vem); e seis docblocks
  contradiziam o código -- o acesso ao `/app` é por papel, a temperatura do catálogo de agentes ainda
  não chega ao provider, o `InfraPanelProvider` citava linhas vazias do `KitServiceProvider`, o
  onboarding só tem autoria no `/admin`, e o `kit:install` pode parar numa falha de infraestrutura

### Medido

- **Os GIFs em `art/`** (`ls -l art/*.gif`; sem teto de peso, por decisão do mantenedor):
  `busca-spotlight.gif` **60.692 bytes** (2 quadros, 3,34 s), `login-unificado.gif` **159.179**
  (2 quadros, 3,34 s), `densidade.gif` **132.112** (3 quadros, 5 s), `fluxo-import-export.gif`
  **108.568** (era 105.452) e `install.gif` **116.347** (era 347.561; 4 quadros, 6,67 s, 1000 × 1484, com
  a altura medida no último quadro). O `art/` inteiro passa de 9.209.455 para **9.344.194 bytes** (a soma de
  `git ls-files art/` no disco)
- **O `mermaid` no site**: cerca de 700 KB de JS a mais, carregado só nas páginas com diagrama
- **Cobertura de `app/`**: **84 %** (84,76 %, 8.533 de 10.067 statements), medida pelo job `cobertura` da `main`
  em 2026-09-30, depois das guardas dos diagramas — era 82 %. Badge, README e a página de qualidade
  acompanham (`[CT-49]`)

### Pendente

- Dívidas declaradas da revisão do diff dos diagramas, no `03` da wiki: com o banco **inacessível**,
  a nota do banner e o aviso do `conferirConexao()` dão instruções que se contradizem e nenhuma
  funciona sozinha; e, de antes deste trabalho, reinstalar sobre um administrador que já existe com
  `password` imprime uma senha gerada que não vale -- o `UsuarioAdminSeeder` não toca admin existente

### Validação antes da tag

Minor e não patch: feature nova (os vinte diagramas com guarda, o site com Mermaid) e uma mudança de
comportamento no `kit:install` (a gravação no `.env` troca toda linha ativa da chave, RQ-50..RQ-53),
sem quebra de API. O `checklist-de-release` pede os quatro cenários a cada tag, e o cenário 1 foi
simulado pela mesma rota da `v0.41.0` e da `v0.41.1`: extração por `git archive` (que aplica o
`export-ignore` como o Packagist aplica — `docs/` e `wikis/specs/` ausentes, conferido) +
`composer install` + `.env` + `kit:install --create-project --no-interaction`.

- **Cenário 1, simulado** (extração de `236491e`, o commit do bump desta versão): `config('kit.version')`
  = `0.42.0`; `php artisan test --testsuite=Kit,Tenancy --parallel --processes=4 --compact` →
  `{"result":"passed","tests":3800,"passed":2962,"assertions":12997,"duration_ms":893597,"skipped":838}`
  — **3.800 testes, 2.962 passaram, 12.997 asserções, 838 pulados, 0 falhas**, 14,9 min
- **Teto de pulados: 214 → 838 (+624)**, decomposto por causa **medindo** cada arquivo dentro da
  extração (`php artisan test {arquivo} --compact`), não por estimativa — os três arquivos são as
  guardas dos diagramas, que leem `docs/`, o README e o site, que não viajam, e pulam inteiros fora
  da árvore do kit pela sentinela `naArvoreDoKit()` no `beforeEach` (ADR-06 da wiki):
  - **+527** `tests/Kit/DiagramasDaArquiteturaTest.php`, novo (527 casos, 527 pulados)
  - **+50** `tests/Tenancy/DiagramasDaArquiteturaTenancyTest.php`, novo (50 casos, 50 pulados)
  - **+47** `tests/Kit/GuardasDosDiagramasTest.php`, novo (47 casos, 47 pulados)
  - os outros dois arquivos novos, `tests/Kit/KitArteTest.php` e `tests/Kit/ResumoDoKitInstallTest.php`,
    e os casos novos de `CustomizadorDaInstalacaoTest` **rodam** no projeto instalado (0 pulados a
    mais): 527 + 50 + 47 = 624 = 838 − 214, sem resíduo
- **Cobertura no Linux**: o job `cobertura` da `main` mediu **84,76 %** (8.533 de 10.067 statements) em
  `1385188`, *"Badge confere e o piso foi respeitado"*, com o badge em 84 %
- **Cenários 2, 3 e 4**: rodam sobre a tag publicada, e o registro vem num PR de documentação, como
  a `v0.41.1` fez

## [0.41.1] - 2026-09-27

### Adicionado

- **O README diz o que a suíte precisa para rodar** -- e nada disso é necessário para instalar
  ou usar o kit: as extensões PHP que o CI instala (`sqlite3`, `pdo_sqlite`, `bcmath`, `intl`,
  `zip`, e `pcntl` fora do Windows), o **PCOV** para `composer test:coverage`, `pest --mutate` e o
  TIA, os navegadores do **Playwright** para `composer test:browser` e `composer art`, e o
  `pestw.cmd` para o `--mutate` no Windows. O bloco de comandos ganhou `test:coverage`,
  `test:kit:serial`, `test:browser`, `types:check` e `art`, que existiam no `composer.json` e não
  estavam documentados. Nos dois idiomas

### Corrigido

- **O job `cobertura` do CI estava vermelho nos três últimos pushes em `main`** (`cee3bcd`,
  `a85ab0a`, `f6f91cd`): o Linux media **82,05 %** e o badge commitado dizia 81 %. Remedido no
  Windows em 2026-09-26: **82,12 %** (8.214 de 10.003 statements, 1.935 s em série com PCOV).
  Badge, README e a página de qualidade passam a dizer **82 %**, o `[CT-49]` os trava juntos. A
  folga no Linux é de 4 statements acima de 82,00 -- Windows mede 7 a mais, a mesma diferença da
  amostra de 2026-09-25 -- e o badge só absorve a diferença de plataforma enquanto o decimal do
  Windows não cai em [N,00; N,07)
- **A página de qualidade afirmava uma lacuna que já tinha fechado**: `app/Policies` a 23 %, quando
  a medição dá **100 %** (222 de 222 statements) desde os cenários que o quality gate pediu em
  `7263853`. E o tempo local do `composer test:coverage` passou de "~25 min" para os **~32 min**
  medidos em 20 núcleos, em pt, en e nos comentários do `ci.yml`

### Medido

- Mutation score remedido, igual ao publicado: `KitCobertura` 158 mutantes, **100 %**, 33 s;
  `CustomizadorDaInstalacao` 225 mutantes, 4 sobreviventes (`:470`, equivalentes), **98,22 %**,
  40 s; `app/Policies` 4 mutantes, 100 %
- **TIA em run completo** (`php vendor/bin/pest --tia`, série, com Browser): frio com `--fresh`
  **2.423 s**; quente, sem diff, **12 s** com 3.167 casos replayed. Em run parcial
  (`--testsuite`, o que `composer test:kit` usa) o TIA não liga
- **Xdebug carregado em `debug,develop,coverage` deixou a suíte paralela 6x mais lenta** na
  máquina de medição: 1.532 s contra 253 s com `XDEBUG_MODE=off`, mesma linha de comando, 20
  processos. Uma amostra de cada lado; a atribuição sobrevive à checagem de órfãos, de coleta
  PCOV e do custo do `--tia`

### Validação antes da tag

Patch e não minor: documentação e badge, sem mudança de comportamento. O `checklist-de-release`
pede os quatro cenários a cada tag mesmo assim, e o cenário 1 foi simulado pela mesma rota da
`v0.41.0`: extração por `git archive` (que aplica o `export-ignore` como o Packagist aplica) +
`composer install` + `kit:install --create-project`.

- **Cenário 1, simulado** (extração de `7f809e4`, mesma árvore do `8a28e23` do merge, e esta
  versão menos a troca de versão): `php artisan test --testsuite=Kit,Tenancy --parallel` →
  **3.075 testes, 2.861 passaram, 12.388 asserções, 214 pulados, 0 falhas** -- idêntico, número a
  número, aos quatro cenários da `v0.41.0`
- **Teto de pulados: 214, sem mudança.** O diff desta versão não toca `tests/`
- **Cobertura no Linux antes do merge**: o job `cobertura` rodou por disparo manual na branch do
  #114 (run `36291984624`, 52 min), para que `main` não recebesse um quarto push vermelho --
  **82,05 %**, 8.207 de 10.003 statements, *"Badge confere e o piso foi respeitado"*
- **Cenários 2, 3 e 4**: rodam sobre a tag publicada, e o registro vem num PR de documentação, como
  a `v0.41.0` fez no #112

### Validação dos quatro cenários — `v0.41.1`

Rodados depois da tag, a partir do Packagist (`create-project` pinado em `v0.41.1`, que já estava
indexado), num diretório descartável, **um cenário por vez e com `--processes=4`** — a máquina de
validação tinha 1,2 GB livres de 31,7 GB, e os quatro em paralelo, ou a suíte nos 20 núcleos, não
cabiam. Os cenários 3 e 4 nasceram da `v0.41.0` e foram atualizados com `kit:update --all`; o 4 com
o commit extra entre a tenancy e o update, como o checklist manda.

| # | Cenário | Diretório | Versão | Tenancy | Saída |
|---|---|---|---|---|---|
| 1 | limpo, sem tenancy | `novo-sem-tenant` | `0.41.1` | — | `3075 testes / 2861 verdes / 12.388 asserções / 214 pulados / 0 falhas` |
| 2 | limpo, com tenancy | `novo-com-tenant` | `0.41.1` | `SIM` | `3075 / 2861 / 12.388 / 214 pulados / 0 falhas` |
| 3 | `kit:update`, sem tenancy | `velho-sem-tenant` | `0.41.1` | — | `3075 / 2861 / 12.388 / 214 pulados / 0 falhas` |
| 4 | `kit:update`, com tenancy | `velho-com-tenant` | `0.41.1` | `SIM` | `3075 / 2861 / 12.388 / 214 pulados / 0 falhas` |

**Os quatro são idênticos entre si, à simulação feita antes da tag e aos quatro da `v0.41.0`** — o
teto de 214 se manteve, como o diff sem `tests/` previa.

**O que chegou a quem já instalou**, conferido nos cenários 3 e 4 depois do `kit:update`: dois
arquivos modificados, `config/kit.php` (a versão) e `wikis/checklist-de-release.md` (o teto de
pulados da `v0.41.0`), nenhum novo, e `migrate --force` respondeu *Nothing to migrate*. O README e
a página de qualidade, que são o conteúdo desta versão, **não** viajam pelo `kit:update` — o README
fica fora de `KitUpdate::CAMINHOS_DO_KIT` e `docs/` é `export-ignore` — e chegam só a quem instala
de novo.

## [0.41.0] - 2026-09-26

### Adicionado

- **Guarda do acoplamento entre `predis/predis` e o `REDIS_CLIENT` do `.env`.** Uma varredura das
  mais de cinquenta dependencias de producao do kit devolve **uma** candidata a "nao usada": o
  `predis/predis`. Todas as outras aparecem por namespace no codigo; esta nao aparece em lugar
  nenhum de `app/`, `database/` ou `resources/`.

  E ela **e** usada -- por configuracao. O `.env.example` e o `.env.docker` trazem
  `REDIS_CLIENT=predis`, e o `config/database.php` le essa chave. Sem o pacote, toda instalacao
  nova que toque Redis morre em `Class "Predis\Client" not found`, e o sintoma aparece longe da
  causa: ninguem removeu nada do codigo.

  E a forma classica de uma limpeza bem-intencionada quebrar um projeto, e este e o unico ponto do
  kit onde ela e possivel -- o unico acoplamento entre `composer.json` e `.env` que nenhuma busca
  de simbolo enxerga.

  A guarda vale nos **dois** sentidos, porque as duas direcoes sao defeito: remover o pacote quebra
  quem instala; trocar o `REDIS_CLIENT` para `phpredis` sem remover o pacote o transforma em peso
  morto que viaja para todo projeto. Verificada com um mutante de cada lado.

  **Resultado da varredura, para registro**: nenhuma dependencia de producao do kit esta sem uso.
  E a resposta medida para a pergunta *"das dependencias declaradas, quais sao de fato usadas?"*.
  O `composer-require-checker`, que resolve simbolo a simbolo pelo autoload, continua no roadmap --
  esta varredura e a aproximacao barata, nao a rigorosa.


### Alterado

- **O PHPStan passou do level 7 para o 8**, com zero erros, sem baseline, sem `@phpstan-ignore` novo e
  sem nenhuma exceção nova no `phpstan.neon` -- o arquivo difere da versão anterior só na linha do
  `level`. O 8 acrescenta ao 7 uma família só: **nulidade**, isto é, chamar método, ler propriedade
  ou passar argumento sobre um valor que o tipo declara poder ser `null`.

  **Atenção para quem estende o kit**: código do seu projeto que passava no 7 pode reprovar no 8, e
  `composer test` roda o PHPStan como gate. O que mais aparece é `auth()->user()->id`,
  `Filament::getCurrentPanel()->…` e `$painel->getLoginUrl()` passado adiante sem tratar o `null`.
  Afrouxar é uma linha no `phpstan.neon`, e a documentação diz o que se troca ao fazer isso.

  Os 48 erros foram classificados antes de corrigidos, e a classe decidiu a correção: **27** eram
  nulo impossível escrito com um tipo largo demais (a mesma expressão, agora com o tipo real);
  **7** eram URL de painel que é `null` em painel sem `->login()`; **13** eram invariante sem
  guarda; **1** era anotação errada do Laravel (`EnsureEmailIsVerified::handle()` declara `null` no
  `@return` e nunca o devolve), contornada por guarda de invariante no middleware do kit depois de o
  stub reprovar na validação do próprio PHPStan.

  `tests/Kit/QualidadeDeCodigoTest.php` trava o nível, os parâmetros de rigor resolvidos
  (`checkNullables`, `reportMaybes`, `checkUnionTypes`), a ausência de baseline, o escopo analisado
  e o inventário fechado das três exceções -- e nenhuma linha que invoca o gate pode rebaixá-lo.

- **`App\Support\Paineis::correnteOuPadrao(): Panel`** -- o corpo de
  `Filament::getCurrentOrDefaultPanel()`, que o Filament anota `?Panel` embora nunca devolva nulo.

### Corrigido

Cinco comportamentos que o level 8 revelou e que nenhum teste pegava -- todos alcançáveis por um
projeto que registre um painel sem `->login()`, que é configuração legítima do Filament:

- **A tela de bloqueio estourava `TypeError`** para o visitante de um painel sem login. Agora o
  manda à raiz do painel, cujo middleware de autenticação decide
- **A volta recusada do login social respondia 500** quando o painel de origem não tinha login.
  Agora cai no login do painel padrão, como a de um painel inexistente
- **"Definir senha por e-mail" congelava a tela com a sessão já encerrada** num painel sem login:
  o `redirect()` recebia `null` e não navegava. Agora vai à raiz do painel
- **O hub de cards estourava `Error: … on null`** fora de um request de painel. Agora falha com
  `LogicException` dizendo o que falta -- e nunca cai no painel padrão, que listaria os cartões do
  painel errado
- **Aceitar um convite cujo papel não existe mais criava a conta sem papel, em silêncio**, e
  consumia o convite: o spatie ignora `assignRole(null)`. A FK `convites.role_id` sem cascade
  impede o estado pelo caminho normal; agora, se ele acontecer, o aceite falha **antes** de criar a
  conta ou consumir o convite, nos três pontos de entrada (cadastro, oferta ao usuário existente e
  cadastro social por convite), com e sem tenancy

E um que não era de nulidade: `DescobreCardsDoPainel` tinha um ternário com os dois ramos idênticos.

- **A documentação afirmava duas coisas falsas sobre o PHPStan.** Dizia que o level 7 cobra "nulo
  não checado" -- é justamente o que o 8 acrescenta -- e contava **duas** exceções no
  `phpstan.neon` (a wiki dizia **uma**) quando já eram três. As duas corrigidas, em pt e en, no
  site e na wiki

### Testes

- **A reconciliação que a wiki `cobertura-de-testes` mandou fazer, e que não tinha sido feita.** O
  `diff` de IDs entre o `04` daquela wiki e os testes voltava com **22 cenários sem teste** e 3 IDs
  de teste fora da especificação -- e a verificação final dela dizia *"IDs sincronizados"*.
  `KitCoberturaTest` renumerado para os IDs da especificação, os cenários que faltavam escritos
  (`tests/Kit/CoberturaDeTestesTest.php` para as guardas sobre docs, composer e CI), e os cinco que
  não rodam na suíte `Kit` -- dependem do driver de cobertura ou levam ~52 min -- **declarados**,
  não esquecidos
- **O mutation score publicado foi remedido.** `KitCobertura` saiu de **89,24 % para 100 %**
  (17 → 0 sobreviventes, 158 mutantes, 31 s, Windows, PHP 8.4.25, PCOV) com a reconciliação acima e
  com os cenários que o quality gate pediu para as saídas antecipadas; os sobreviventes que restam
  (`CustomizadorDaInstalacao.php:470`, equivalentes) são publicados por `arquivo:linha`. A página passou a dizer que o `UNTESTED`
  do `pest-plugin-mutate` **é** o sobrevivente — o mutante com o qual o teste passou
- **85 testes novos**: os nulos alcançáveis (hub, tela de bloqueio, login social, os três pontos
  de entrada do aceite de convite, o widget do assistente para visitante e para autenticado que não
  é dono, "Definir senha por e-mail" em painel sem login), a caracterização da migration de escopo
  do onboarding, e a guarda do gate. Suíte: **2.993 → 3.078** casos

### Validação antes da tag

O `wikis/checklist-de-release.md` pede os quatro cenários a cada tag, e os cenários 1 e 2 nascem de
`composer create-project` **na tag** — que ainda não existe quando esta seção é escrita. A medição
disponível antes dela: `git archive` aplica o `export-ignore` exatamente como o Packagist aplica,
então uma extração + `composer install` + `kit:install --create-project` reproduz o cenário 1.

- **Cenário 1, simulado** (extração de `501b2cb`, a árvore que virou esta versão menos documentação):
  `php artisan test --testsuite=Kit,Tenancy --parallel` → **3.075 testes, 2.861 passaram, 214
  pulados, 0 falhas**
- **Teto de pulados: 193 → 214 (+21)**, decomposto por causa com `--log-junit`, trocando na
  extração os 14 arquivos de teste alterados pela versão da `v0.40.2` (91 pulados) contra a desta
  versão (92), mais os 3 arquivos novos (20):
  - **+20** `tests/Kit/CoberturaDeTestesTest.php`, novo: guardas sobre `docs/`, `composer.json` e
    `.github/workflows/ci.yml`, que não viajam
  - **+2** `tests/Kit/QualidadeDeCodigoTest.php` `[CT-02]`: as duas linhas de CI (a do composer
    **roda** no projeto instalado)
  - **−1** `tests/Kit/SiteDeDocumentacaoTest.php`: o caso que travava a meta de cobertura saiu
    dali para o arquivo novo
- **Cenários 2, 3 e 4**: rodam sobre a tag publicada, e o registro vem num PR de documentação, como
  a `v0.40.2` fez no #108

### Validação dos quatro cenários — `v0.41.0`

Rodados depois da tag, a partir do Packagist (`create-project` pinado em `v0.41.0`), num
diretório descartável. Os cenários 3 e 4 nasceram da `v0.40.2` e foram atualizados com
`kit:update --all`; o 4 com o commit extra entre a tenancy e o update, como o checklist manda.

| # | Cenário | Diretório | Versão | Tenancy | Saída |
|---|---|---|---|---|---|
| 1 | limpo, sem tenancy | `novo-sem-tenant` | `0.41.0` | — | `3075 testes / 2861 verdes / 12.388 asserções / 214 pulados / 0 falhas` |
| 2 | limpo, com tenancy | `novo-com-tenant` | `0.41.0` | `SIM` | `3075 / 2861 / 12.388 / 214 pulados / 0 falhas` |
| 3 | `kit:update`, sem tenancy | `velho-sem-tenant` | `0.41.0` | — | `3075 / 2861 / 12.388 / 214 pulados / 0 falhas` |
| 4 | `kit:update`, com tenancy | `velho-com-tenant` | `0.41.0` | `SIM` | `3075 / 2861 / 12.388 / 214 pulados / 0 falhas` |

**Os quatro são idênticos, e idênticos à simulação feita antes da tag** — o teto de 214 que a seção
anterior justificou por causa se confirmou nas duas rotas de entrega.

**O que chegou a quem já instalou**, conferido no cenário 3 depois do `kit:update`: o
`phpstan.neon` com `level: 8`, `App\Support\Paineis::correnteOuPadrao()` e os três arquivos de
teste novos (`AssistenteChatWidgetTest`, `CoberturaDeTestesTest`, `MigracaoDoEscopoDoOnboardingTest`).

**Dois tropeços do arnês de validação, nenhum do kit**, registrados porque vão acontecer de novo
em Windows: o `git add` falhou com `Filename too long` num diretório de caminho longo (resolve
`git config core.longpaths true` no repositório do cenário), e o `git commit` falhou sem identidade
configurada fora do repositório do projeto (resolve `user.name`/`user.email` locais). Os dois
impedem o `kit:tenancy` e o `kit:update`, que exigem repositório com commit — e o `artisan` sai com
código diferente de zero, então o sinal apareceu. A versão conferida depois de cada cenário foi o
que confirmou a retomada.

## [0.40.2] - 2026-09-26

### Seguranca

- **As 23 referencias de GitHub Action passaram a ser pinadas por SHA** -- eram **13 de 23**.
  Faltavam seis `actions/cache@v4` no `ci.yml` e as quatro acoes inteiras do `pages.yml`.

  Uma tag e **movel**: quem controla o repositorio da action pode reescrever `v4` para outro commit
  a qualquer momento, e todo pipeline que a usa passa a executar codigo novo sem que nada no
  repositorio consumidor mude. Foi assim que o `tj-actions/changed-files` vazou segredo de milhares
  de pipelines em marco de 2025. Um SHA de 40 caracteres nao se reescreve.

  E `tests/Kit/AcoesPinadasPorShaTest.php` fecha a **classe**, nao a ocorrencia: a proxima action
  acrescentada com `@v4` -- que e como toda documentacao escreve o exemplo -- nasce reprovando. O
  segundo caso exige o rotulo da versao ao lado do SHA, senao o diff de um bump do Dependabot fica
  ilegivel e ninguem o audita.

- **O Dependabot passou a esperar antes de abrir PR de versao recem-publicada** (`cooldown`).
  Pacote comprometido costuma ser descoberto e despublicado em horas ou poucos dias, e quem
  atualiza no minuto zero e quem consome a versao maliciosa.

  As janelas sao **escalonadas pelo risco do salto**, e nao uniformes: major 14 dias, minor 7,
  patch 3, default 5. Patch de seguranca nao entra na regra -- o Dependabot ignora o cooldown para
  advisory, que e exatamente o caso em que esperar custa mais do que atualizar.

Os dois vieram do relatorio do **Plumb**, que pontuava **79/100**. Depois do rescan:
**97, "Good"** -- Security **100**, Ecosystem **100**, Maintenance **89**.

Os 3 pontos que faltam vem de um check so, o `lean-dist`, que acusa o `phpstan.neon` dentro do
pacote distribuido. Ele viaja **de proposito**, com a decisao escrita em `.gitattributes:49-50`:
os scripts `lint`, `types:check` e `test` seguem no dist, e sem esses arquivos nenhum deles roda
no projeto instalado. Marca-lo como `export-ignore` para ganhar 3 pontos quebraria
`composer types:check` em todo projeto que nasce do kit.

**Os 3 pontos ficam.** E o ponto em que a metrica e o produto discordam, e quem manda e o produto.

### Corrigido

- **O middleware `RaizDeUrlSemPublic` nao chegava a quem ATUALIZA** -- e o sintoma era silencioso.

  Ele e registrado em `bootstrap/app.php`, e `bootstrap/` **nao viaja** por nenhuma das duas rotas
  de entrega, nem pode: e onde quem instala registra os proprios middlewares e providers.

  Consequencia medida: a classe entrou na **v0.36.1**. Quem instalou entre a v0.16.0 e a v0.36.0 e
  vem rodando `kit:update` **tem a classe** e **nao tem o registro**. A correcao de URL nao
  funcionava nessas instalacoes, e nada quebrava -- o `/public` so continuava aparecendo antes do
  painel.

  A saida e **rede de seguranca, nao realocacao**: `KitServiceProvider::garantirRaizDeUrlSemPublic()`
  chama `pushMiddleware()`, que e idempotente. Instalacao nova -- o metodo e no-op e a posicao
  original fica intacta, o que importa porque a **posicao e requisito**: o middleware precisa rodar
  depois do `TrustProxies`, senao leria host e porta sem os cabecalhos `X-Forwarded-*`. Instalacao
  atualizada sem o registro -- ele entra no fim do stack, que continua sendo depois do
  `TrustProxies`.

  Era o **item 7** do `wikis/roadmap.md`, o unico dos oito classificado como defeito em producao.

  `tests/Kit/RaizDeUrlRegistradaTest.php`, 4 casos. **O quarto nasceu de um mutante sobrevivente**:
  apagar a chamada de dentro do `boot()` nao reprovava, porque o caso que provava a correcao
  invocava o metodo privado por reflexao -- ele provava que o metodo funciona, e nao que alguem o
  chama.


## [0.40.1] - 2026-09-25

### Corrigido

- **A guarda de constraint de dependencia deixou a suite de quem ATUALIZA vermelha.** Achado pelos
  quatro cenarios de instalacao da v0.40.0, e e a razao de eles existirem: os cenarios 1 e 2
  (instalacao limpa) passavam, e os **3 e 4** (`kit:update` a partir da v0.39.1) reprovavam.

  O mecanismo: `ConstraintDeDependenciaTest` nasceu na v0.40.0 e exige teto de major em toda
  dependencia de producao. O `composer.json` esta **deliberadamente fora** do `kit:update`
  (`KitUpdate.php:366`) -- ele avisa que mudou e manda revisar a mao, porque sobrescreve-lo apagaria
  as dependencias do projeto. Resultado: quem atualiza recebe o **teste** novo sem a **correcao**, e
  a suite fica vermelha no dia 1 por `spatie/laravel-backup => *` -- que foi o proprio kit que
  embarcou na v0.39.1 e corrigiu na v0.40.0.

  Guarda que dispara por decisao do kit, na arvore de outra pessoa, e alarme falso. Fora da arvore
  do kit o `composer.json` e **do projeto**, e o kit nao tem o que reprovar ali; dentro dela a
  guarda continua com todo o rigor, que e onde a decisao de constraint e de fato tomada.

  Verificado nas duas direcoes: o cenario 3 fica verde, e trocar o teto por `*` na arvore do kit
  continua reprovando.

> **Se voce atualizou da v0.39.1 ou anterior**, vale bumpar `spatie/laravel-backup` de `*` para
> `^10.3` no seu `composer.json` -- a dependencia sem teto aceita qualquer major futura. O
> `kit:update` ja imprime o `git diff` para comparar o `composer.json` do kit com o seu.

## [0.40.0] - 2026-09-25

### Seguranca

- **O kit nao distribui mais uma credencial utilizavel.** `.env.example` trazia
  `KIT_ADMIN_PASSWORD=password`, e o `config/kit.php` repetia o literal como fallback: toda
  instalacao que nao trocasse a senha nascia com **a mesma credencial**, publicada no repositorio.

  A saida nao foi exigir que alguem defina a senha antes de instalar — isso transformaria a
  instalacao de um comando em duas etapas. O `kit:install` passou a **gerar** uma senha aleatoria
  de 24 caracteres, grava-la no `.env` e imprimi-la **uma vez** ao final. Quem preferir escolher a
  propria escreve `KIT_ADMIN_PASSWORD` antes de instalar, e o instalador respeita.

  A senha so aparece no terminal quando **esta execucao a gerou**. Ate aqui a linha imprimia
  `config('kit.admin.password')` sempre, inclusive a senha que o usuario havia escolhido — que
  ninguem pediu para ver no terminal nem no log de CI.

- **O diagnostico de permissao da pagina 403 deixou de aparecer em staging.** A guarda era
  `! app()->isProduction()`, que deixava o diagnostico ligado em `staging` e em qualquer ambiente
  nomeado de outra forma (`homolog`, `qa`, `demo`) — justamente onde ha dado parecido com o real e
  gente de fora olhando. Virou lista fechada: `local` e `testing`. Ambiente novo nasce fechado.

- **`spatie/laravel-backup` tinha constraint `"*"`**, sem teto de major. Um `composer update` de
  rotina traria uma major nova de terceiro para dentro do kit sem aviso. Fechado em `^10.3`, e uma
  guarda (`tests/Kit/ConstraintDeDependenciaTest.php`) reprova a proxima que nascer aberta.

### Corrigido

- **`--min=0` deixou de ser aceito.** A faixa era `0 <= piso <= 100`, entao `--min=0` passava e o
  comando ainda imprimia *"o piso foi respeitado"*. Piso que nao reprova ninguem nao e piso. E a
  mesma classe do `--min=abc` que a revisao de diff pegou (RD-02), pela porta que ficou aberta ao
  lado. Direcao fixada por falha fechado; a faixa agora e `1..100`.

- **A guarda de seguranca do `KitInstall` afirmava ausencia sobre o fonte cru**, sem filtrar
  comentario — e `.ai/rules/testes.md` lista **tres** ocorrencias anteriores do mesmo padrao nesta
  base. Bastava alguem escrever *"nunca use `system()` aqui"* num docblock para o caso ficar
  vermelho sem haver defeito. Esta era a quarta, e quem a pegou foi o quality gate.

- **`.cmd` e `.bat` ficam com CRLF** (`.gitattributes`). O `* text=auto eol=lf` da primeira linha
  normalizava tudo para LF, e o `cmd` do Windows nao le arquivo em lotes com LF. O sintoma
  apareceria longe da causa: o `pestw.cmd` sairia quebrado no `git checkout` de quem clonasse, e o
  `--mutate` voltaria ao 100% instantaneo e falso.

- **`cobertura.xml` saiu do versionamento.** 773 KB de relatorio gerado, que muda a cada rodada e
  nao tem diff legivel. O que e versionado e so o resumo em `.github/badges/cobertura.json`.

- **`lang/pt_BR.json` nunca chegava a quem atualiza — a TERCEIRA ocorrencia da mesma classe.**
  Sao 33 strings que traduzem telas de plugin de terceiro que so vem em ingles (commit `5511a0a`),
  e a chave nao estava em `KitUpdate::CAMINHOS_DO_KIT`. **Quem instalou antes daquele commit e vem
  rodando `kit:update` continua vendo o /infra em ingles**, apesar de o kit prometer UI traduzida.

  As duas ocorrencias anteriores foram `resources/views/svg` (v0.23.0) e `tests/Browser` (v0.39.1).
  Nas tres, a varredura de completude existia e estava cega — porque o escopo dela e uma terceira
  lista mantida a mao, e `lang` nao estava nela. Corrigido nos dois niveis.

### Adicionado

- **Cobertura de testes medida, com meta, badge e guarda** (`composer test:coverage`, job
  `cobertura` no CI, `.github/badges/cobertura.json`, comando `kit:cobertura`). Primeira medicao
  real do kit:
  **81,61% das linhas de `app/`** — 8.141 de 9.976 statements, em 2.979 testes e 42 min.

  **O numero e um piso, nao um teto**, e a documentacao diz isso com todas as letras porque a
  leitura ingenua leva ao contrario: `app/Console` aparece a **34%** e e, na pratica, o codigo
  mais exercitado do kit — os testes de instalacao rodam `composer create-project` de verdade, em
  **outro processo**, e o PCOV so instrumenta o processo do Pest. A lacuna real e `app/Policies`,
  a **23%**.

  Piso de CI em **78%**. Com 9.976 statements, 1 pp vale ~100 linhas: o piso nao se mexe por
  mudanca pequena, e so cai quando uma funcionalidade inteira entra sem teste — o unico evento que
  ele existe para pegar.

  Dois elos, e o segundo e barato de proposito: o job reprova quando o JSON do badge diverge do
  medido, e o `[CT-49]` reprova quando o percentual dos READMEs e das docs diverge do JSON.

  **O primeiro elo nao roda em pull request**, e isso esta escrito no proprio `[CT-49]`: uma PR
  que derrube a cobertura passa nos dois (README e JSON continuam coerentes entre si) e o defeito
  so aparece em `main`. E o preco declarado de nao gastar 52 min de runner por PR, nao um
  descuido.

  O job **nao roda em pull request**: `--parallel --coverage` nao existe (o Pest imprime o *usage*
  do paratest, e `artisan test --parallel --coverage-clover` roda sem gerar arquivo), entao a
  medicao e serial por construcao. Medido nos dois lados: **25 min na maquina local** (16 nucleos)
  e **52 min no runner** (4 vCPU), contra ~3 min e ~6 min da suite paralela. Roda em `main` e por
  `workflow_dispatch`.

  O job foi **disparado a mao antes do merge**, porque job de CI que nunca rodou e afirmacao, nao
  garantia. Ele passou, e de quebra mostrou que a cobertura **varia com a plataforma**: a mesma
  arvore dava, na medicao de 2026-09-25, **79,89% no Windows e 79,82% no Linux** -- 7 statements
  de codigo que so roda num dos dois. Os dois truncavam para `79%`, entao o badge conferia nos
  dois; se ele guardasse a casa decimal, o CI reprovaria toda medicao feita na outra plataforma.

- **As 16 policies do kit ganharam teste** (`tests/Kit/PoliciesTest.php`, 37 casos, 1.206
  asseracoes). Elas estavam a **23% de cobertura** — exercitadas o tempo todo e **indiretamente**,
  porque o `Gate` curto-circuita antes do metodo: o `master_global` passa pelo `before` do Shield, e
  quem nao tem papel nenhum nem chega ao painel.

  **O oraculo nao e a cobertura, e o defeito que existe nessas classes.** As 16 sao geradas pelo
  Shield e estruturalmente identicas — cada metodo devolve `$authUser->can('Acao:Modelo')`. Num
  arquivo assim o defeito plausivel nao e logica, e a **string**: `ProjetoPolicy::delete()`
  conferindo `Delete:Tenant` depois de um copiar-colar passa em qualquer teste de tela (nega quando
  tem de negar, por acaso) e abre um buraco que so aparece com o papel certo na mao. Nada no kit
  pegava isso.

  A matriz por reflexao pega para **toda** policy e **todo** metodo, sem ninguem precisar lembrar de
  acrescentar caso quando nascer a policy 17 — e um caso companheiro recusa a policy que nasca fora
  do dataset. O `RolePolicy` tem tabela de decisao propria: quatro metodos cruzam a permissao com
  `papelEditavelPor()`, e sem essa conjuncao qualquer papel com `Update:Role` poderia reescrever o
  `master_global` e se promover.

  Tres mutantes rodados a mao, os tres mortos: string de permissao trocada, `&&` virando `||`,
  policy removida do dataset.

  **Cobertura de linha 79,89% -> 81,61%**; de metodo, 62,7% -> 76,9%.

- **O recorte medido ganhou guarda** (`tests/Kit/RecorteDaCoberturaTest.php`). O `phpunit.xml` era
  a **unica** coisa que definia o denominador da cobertura, e nada o afirmava: trocar
  `<directory>app</directory>` por `app/Models`, ou acrescentar um `<exclude>` sobre o diretorio de
  pior cobertura, **sobe o percentual** e passava por todo o CI -- inclusive pelo job `cobertura`,
  que confere o badge contra a medicao e ficaria feliz com as duas mentindo juntas.

  A assercao e de **igualdade de conjuntos**, e nao uma busca por `<exclude>`: procurar exclusao
  deixaria passar o estreitamento por **inclusao**, que e o mesmo defeito com outra sintaxe.
  Verificado com tres mutantes -- inclusao, exclusao e o `<source>` apagado inteiro.

  E a irma da guarda do piso: la o numero, aqui o conjunto sobre o qual ele e calculado.

- **O piso de cobertura deixou de ser um numero solto** (`[CT-51]`). `--min=78` estava escrito **a
  mao** no `composer.json` e no `ci.yml`, e o `78 %` da documentacao era prosa: **baixar o piso para
  70 nos dois lugares nao deixava nada vermelho** — a unica mudanca de uma linha capaz de fazer a
  meta "passar" sem cobrir uma linha de `app/`.

  A ironia e que o docblock de `KitCobertura::pisoPedido()` ja registrava o risco (*"o `--min` esta
  escrito a mao em dois lugares, que e exatamente onde erro de digitacao mora"*). A guarda que
  nasceu dali defendia contra o valor **ilegivel**, e deixou aberta a porta ao lado: o valor
  **trocado**.

  A fonte passa a ser a documentacao, porque e ela que carrega a **justificativa** — RQ-06 pede um
  numero *"escolhido e justificado"*, e numero sem o porque e folclore.

- **O levantamento de niveis de qualidade e o mutation score entraram na documentacao de usuario**
  (`docs/{pt,en}/referencia/qualidade-de-codigo.md`). Eles viviam so na wiki e no roadmap, e a RQ-08
  diz *"tudo fica na documentacao"*. Cada score sai agora com **comando, duracao e plataforma** —
  sem os tres, um score nao e auditavel, e e a regra que o proprio `pestw.cmd` escreve.

- **`kit:cobertura` com teste proprio** (`tests/Kit/KitCoberturaTest.php`, 33 casos). Ele nasceu
  sem teste nenhum -- os seis caminhos de saida foram conferidos a MAO e a conferencia nao foi
  versionada. A medicao seguinte cobrou a conta: **105 statements descobertos**, e a cobertura do
  kit caiu de 79,79% para 78,84% por causa de um arquivo so.

  O detalhe que torna o episodio util: **passava**. O piso de 78% continuava respeitado, e ninguem
  teria notado se o numero nao tivesse sido olhado.

  Mutation score do comando, escopado: **78,48% na primeira redacao dos testes, 89,24% depois de
  as mensagens serem afirmadas**. Os 17 mutantes que sobrevivem sao `RemoveMethodCall` sobre
  impressao de mensagem que nenhum caso afirma -- parada declarada, nao esquecimento.

- **Tres badges de teste no README**, e os dois novos sao **derivados da arvore**: casos de teste
  (blocos `it()`/`test()` em `tests/`) e level do PHPStan (lido do `phpstan.neon`). O `[CT-50]`
  recalcula os dois a cada rodada da suite, entao nao ha numero escrito a mao para envelhecer --
  diferente do badge de cobertura, que depende dos ~25 min de medicao local e por isso vive num JSON
  versionado com conferencia no CI.

  O badge de casos conta **blocos escritos**, nao casos executados: um `it()` com `->with()` de
  cinco linhas vira cinco casos na execucao. E a grandeza que da para derivar sem rodar a suite.

- **Guardas de arquitetura do Pest** (`tests/Kit/ArquiteturaDoCodigoTest.php`), presets `php` e
  `security`. O `pest-plugin-arch` estava no `composer.json` desde sempre com **zero** uso, e os
  dois presets adotados **ja passavam** — ninguem e reprovado por codigo que ja estava la.

  A unica violacao do kit esta declarada com o motivo: o `exec` de `KitInstall::oferecerEstrela()`,
  que abre o repositorio no navegador com uma **constante de classe** como argumento. A guarda foi
  verificada com mutante: um `exec` novo em qualquer outro lugar de `app/` reprova.

  Os outros quatro presets foram medidos e recusados por conflitarem com convencao deliberada do
  kit — `strict` exigiria `final` em 163 de 222 classes, e `AgenteBase` existe para ser estendida.

- **`pestw.cmd`** — lancador poliglota `cmd`/PHP que faz o `pest --mutate` produzir score real no
  Windows. O plugin relanca a suite por `$_SERVER['argv']`, e com `argv[0]` apontando para um
  script `sh` cada mutante saia com codigo 1 em ~30 ms; o plugin conta qualquer saida nao-zero
  como mutante morto, e o resultado era um **100% instantaneo e falso** — que ja enganou um juiz
  cego do quality gate desta esteira.

  O `--no-tia` e obrigatorio junto: com o TIA ligado (o padrao deste projeto), o `PcovRestarter`
  relanca o PHP reconstruindo a linha de comando do zero e **descarta** o `-d pcov.enabled=1`. O
  sintoma manda para o lado errado — o `--mutate` morre dizendo que nao ha cobertura enquanto
  `Coverage::isAvailable()` devolve `true` se testado a mao.

  Evidencia de que agora e real: `CustomizadorDaInstalacao` deu **225 mutantes, 4 nao testados,
  98,22%, 43,95 s**. Score abaixo de 100% com duracao plausivel e a prova.

- **Guarda das duas rotas de entrega** (`tests/Kit/DuasRotasDeEntregaTest.php`). O kit entrega
  arquivo por dois caminhos governados por listas de formas **opostas**: o `.gitattributes` e de
  **exclusao** (viaja tudo menos o marcado) e o `CAMINHOS_DO_KIT` e de **inclusao** (so viaja o
  listado). Duas listas assim divergem sozinhas — basta um diretorio novo nascer.

  A guarda afirma que todo caminho que viaja esta coberto pelo `kit:update` **ou** foi declarado
  em `FORA_DA_ENTREGA_POR_DECISAO`, **com o motivo escrito**. Caminho novo nasce reprovando.

  Ela desce ao segundo nivel quando a cobertura e parcial, e isso nao e detalhe: a primeira
  redacao parava no topo, via `tests` como coberto por `tests/Kit`, e **deixaria passar a propria
  ocorrencia 2 que a motivou** — o mutante sobreviveu a bateria e a correcao veio dai.

  Ela **deriva do `git ls-files`, nao do disco**. A primeira redacao lia o disco e passava aqui
  enquanto reprovava no CI: `public/build` e gerado por `npm run build`, existe na maquina de quem
  desenvolve e nao no job `qualidade`, que nao faz build. O CI estava certo. O que e rastreado e
  igual em toda maquina, e o que e gitignorado nao viaja por **nenhuma** das duas rotas — logo
  nunca pode divergir entre elas, que e a unica coisa que esta guarda existe para medir.

  **Cinco divergencias reais no primeiro uso, todas de material de IA**: `.agents`, `.ai/mcp`,
  `.ai/skills`, `.claude` e `.junie` viajavam no `create-project` e **nao** eram entregues pelo
  `kit:update`. Quem instalava ficava com as skills da versao de instalacao para sempre — e elas
  mudam mais rapido que o codigo (a `feature-wiki` ja esta na 3.5.0). As cinco entraram em
  `CAMINHOS_DO_KIT`, ao lado do `.ai/rules` que ja estava la pelo mesmo argumento.

  O debito mais caro que ela tornou visivel: `bootstrap/app.php` registra o middleware
  `RaizDeUrlSemPublic` do kit (v0.36.1) e **nao e entregue pelo update**, porque o arquivo tambem
  e do esqueleto. Quem instalou antes da v0.36.1 tem a classe e nao tem o registro. A saida
  estrutural — o kit registrar o proprio middleware pelo `KitServiceProvider`, que viaja pelas
  duas rotas — esta declarada e ainda nao foi feita.

- **Guarda de constraint de dependencia** (`tests/Kit/ConstraintDeDependenciaTest.php`), com lista
  **fechada** de formas aceitas: operador novo ou grafia inesperada nasce reprovando.


### Alterado

- **O CI passou a rodar a suite em paralelo, com cache de dependencia.** O job `qualidade` rodava
  `php artisan test` **sem `--parallel`**, em serie, num runner de 4 vCPU — tres ficavam parados
  durante 19 minutos.

  **Medido, antes e depois, no mesmo runner**, com mais de uma execucao de cada lado porque o
  runner varia:

  | | Execucoes | Valores | Mediana |
  |---|---|---|---|
  | antes, em serie | 3 | 1.095 · 1.119 · 1.162 s | **1.119 s** |
  | depois, em paralelo | 3 | 269 · 364 · 533 s | **364 s** |

  **~3,1x na mediana, com faixa de 2,1x a 4,3x.** O runner varia bastante mais do lado paralelo,
  e o numero que vale e a mediana, nao o melhor caso. O relogio de parede do CI inteiro acompanhou,
  porque `qualidade` era o caminho critico.

  *(Este numero foi corrigido duas vezes. A primeira redacao dizia 4,3x, de uma execucao so; a
  segunda, 3,0x a 4,3x, de duas. Cada medicao nova alargou a faixa para baixo — que e o
  comportamento esperado de uma amostra pequena, e a razao de a mediana de tres valer mais que o
  melhor de um.)*

  A regra `.ai/rules/testes-browser.md` proibe `--parallel` com navegador, e a proibicao **nao
  alcanca este job**: ele nomeia as suites, e `Browser`/`BrowserTenancy` nao estao entre elas.
  Isto ficou escrito no workflow, porque confundir os dois casos ja produziu o achado QA-11 e a
  reincidencia QA-24.

- **Nenhum dos tres jobs tinha cache.** `composer install --prefer-dist` completo a cada execucao,
  e `npx playwright install --with-deps chromium` no job de telas. Entraram caches para `vendor`,
  `node_modules` e os browsers do Playwright, este ultimo chaveado pelo `package-lock.json` — a
  versao do browser e amarrada a do `@playwright/test`, entao subir o Playwright invalida o cache,
  como deve.

- **`brianium/paratest` passou a ser declarado em `require-dev`.** Ele ja estava em `vendor/`, mas
  como dependencia **transitiva** de `laravel/pao`: o `composer test:kit`, que o time usa todo dia,
  dependia de um pacote que o projeto nao pedia. Um upgrade upstream que o soltasse quebraria o
  paralelismo sem aviso.

### Documentacao

- **O comentario que justificava a separacao dos jobs do CI havia invertido de sinal.** Ele dizia
  que o job de telas *"leva ~2min contra os segundos do job de qualidade"*. Medido: `telas` leva
  **226 s** e `qualidade` levava **1.162 s**. A separacao continua certa, por outro motivo —
  isolar Node e Playwright — mas quem viesse decidir onde otimizar olharia para o lugar errado.


## [0.39.1] - 2026-09-24

### Validacao dos quatro cenarios — `v0.40.2`

Rodados em `STARTER-KIT-EASY/validacao-v0.40.2/`, **em serie**, com a maquina livre. Os cenarios 3
e 4 nasceram da `v0.40.1` e foram atualizados com `kit:update --all`.

| # | Cenario | Diretorio | Versao | Tenancy | Saida |
|---|---|---|---|---|---|
| 1 | limpo, sem tenancy | `novo-sem-tenant` | `0.40.2` | — | `2989 testes / 2796 verdes / 11.944 assercoes / 193 pulados / 0 falhas` |
| 2 | limpo, com tenancy | `novo-com-tenant` | `0.40.2` | `SIM` | `2989 / 2796 / 11.944 / 193 pulados / 0 falhas` |
| 3 | `kit:update`, sem tenancy | `velho-sem-tenant` | `0.40.2` | — | `2989 / 2796 / 11.944 / 193 pulados / 0 falhas` |
| 4 | `kit:update`, com tenancy | `velho-com-tenant` | `0.40.2` | `SIM` | `2989 / 2796 / 11.944 / 193 pulados / 0 falhas` |

**Os quatro sao identicos**, e a identidade e sinal: nao ha divergencia entre instalacao limpa e
projeto atualizado -- que e exatamente o que as duas rotas de entrega podem produzir, e ja
produziram (ver o caso da `v0.38.0` abaixo).

#### A prova de que o item 7 fechou para quem ja instalou

Conferido no cenario 3, apos o `kit:update`: a rede de seguranca
`KitServiceProvider::garantirRaizDeUrlSemPublic()` **chegou**, junto dos dois arquivos de teste
novos. E o que fecha o defeito para quem instalou entre a v0.16.0 e a v0.36.0 -- o registro do
middleware deixa de depender do `bootstrap/app.php`, que nunca viajou.

#### Teto de pulados: 190 -> 193

| Causa | Pulados |
|---|---:|
| `AcoesPinadasPorShaTest` (novo na `v0.40.2`) | 2 |
| `RaizDeUrlRegistradaTest` — `[CT-03]` | 1 |
| **total** | **3** |

`190 + 3 = 193`. Fecha exatamente, e as tres causas sao casos que so valem na arvore do kit: os
workflows e o `.gitattributes` sao `export-ignore`. **Novo teto: 193.**

### Validacao dos quatro cenarios — `v0.40.0` e `v0.40.1`

Rodados em `STARTER-KIT-EASY/validacao-v0.40.0/`. Os cenarios 3 e 4 nasceram da `v0.39.1` e foram
atualizados com `kit:update --all`, primeiro para a `v0.40.0` e depois para a `v0.40.1`.

| # | Cenario | Diretorio | Versao | Tenancy | Saida |
|---|---|---|---|---|---|
| 1 | limpo, sem tenancy | `novo-sem-tenant` | `0.40.0` | — | `2983 testes / 2794 verdes / 11.938 assercoes / 189 pulados / 0 falhas` |
| 2 | limpo, com tenancy | `novo-com-tenant` | `0.40.0` | `SIM` | `2983 / 2794 / 11.938 / 189 pulados / 0 falhas` |
| 3 | `kit:update`, sem tenancy | `velho-sem-tenant` | **`0.40.1`** | — | `2983 / 2793 / 11.935 / 190 pulados / 0 falhas` |
| 4 | `kit:update`, com tenancy | `velho-com-tenant` | **`0.40.1`** | `SIM` | `2983 / 2793 / 11.935 / 190 pulados / 0 falhas` |

**Os cenarios 3 e 4 REPROVARAM na `v0.40.0`**, e foi essa validacao que produziu a `v0.40.1`. A
guarda de constraint viajava e reprovava por uma decisao do proprio kit; o detalhe esta na secao
da `v0.40.1`. Os dois foram re-rodados por inteiro depois da correcao.

**Os cenarios 1 e 2 nao foram re-medidos na `v0.40.1`**, e a limitacao fica declarada em vez de
extrapolada. A `v0.40.1` muda um `skip` num arquivo de teste, os tres marcadores de versao e o
CHANGELOG -- o efeito esperado numa instalacao limpa e `+1 pulado`, mas esperado nao e medido.

#### O teto de pulados: 180 -> 190, justificado por causa

O checklist exige que o aumento seja justificado **por causa** antes da tag, e na `v0.40.0` isso
**nao foi feito** -- a primeira tentativa estimou por `grep naArvoreDoKit` e errou (+11 previsto,
+9 medido), porque a chamada tambem aparece dentro de corpo de caso e dataset de N linhas conta N
pulados. Medido agora com `--log-junit`, no cenario 3:

| Causa | Pulados |
|---|---:|
| `DuasRotasDeEntregaTest` (novo na `v0.40.0`) | 3 |
| `RecorteDaCoberturaTest` (novo) | 2 |
| `ArquiteturaDoCodigoTest` (novo) | 1 |
| `ConstraintDeDependenciaTest` (a sentinela da `v0.40.1`) | 1 |
| `SiteDeDocumentacaoTest` — `[CT-49]`, `[CT-50]`, `[CT-51]` | 3 |
| **total** | **10** |

`180 + 10 = 190`. Fecha exatamente, e todas as causas sao casos que so valem na arvore do kit.
**Novo teto: 190.**

#### Uma falha que nao era defeito, e por que ela esta registrada

O cenario 4 reprovou uma vez em `AdminDaOrganizacaoTest`, num run cuja **duracao foi de
3 h 25 min** -- inanicao de recursos, porque rodou concorrente com a medicao de cobertura e com os
outros cenarios. Isolado, o arquivo passa em 52 s; a suite inteira, com a maquina livre, passa em
182 s.

Fica escrito porque a tentacao de anotar *"1 falha no cenario 4"* e seguir e real, e seria falso.
**Duracao implausivel e sintoma do arnes, nao resultado** -- a mesma regra que o `pestw.cmd` aplica
ao mutation score, pelo outro lado.

### Validacao dos quatro cenarios — `v0.39.1`

Rodados contra a tag `v0.39.1` publicada e indexada, em `STARTER-KIT-EASY/validacao-v0.39.1/`.
Os cenarios 3 e 4 nasceram da `v0.39.0` e foram atualizados com `kit:update --all`.

| # | Cenario | Diretorio | Versao | Tenancy | `tests/Browser` | Saida |
|---|---|---|---|---|---|---|
| 1 | limpo, sem tenancy | `novo-sem-tenant` | `0.39.1` | — | 21 | `2880 testes / 2700 verdes / 10.599 assercoes / 180 pulados / 0 falhas` |
| 2 | limpo, com tenancy | `novo-com-tenant` | `0.39.1` | `SIM` | 21 | `2880 / 2700 / 10.599 / 180 pulados / 0 falhas` |
| 3 | `kit:update`, sem tenancy | `velho-sem-tenant` | `0.39.1` | — | **21** | `2880 / 2700 / 10.599 / 180 pulados / 0 falhas` |
| 4 | `kit:update`, com tenancy | `velho-com-tenant` | `0.39.1` | `SIM` | **21** | `2880 / 2700 / 10.599 / 180 pulados / 0 falhas` |

**A correcao esta confirmada nos dois caminhos de atualizacao.** Na validacao da `v0.39.0`, os
cenarios 3 e 4 tinham **20** arquivos em `tests/Browser` contra os 21 da instalacao limpa, e
**10.603** assercoes contra 10.599 — porque o projeto atualizado rodava uma versao diferente dos
testes. Agora os quatro numeros sao identicos, nos quatro cenarios.

Pulados: **180**, o mesmo teto da `v0.39.0`, sem aumento. `migrate --force` devolveu
`Nothing to migrate` nos cenarios 3 e 4, o que confere — esta correcao nao traz migration.


### Corrigido

- **`tests/Browser` e `tests/BrowserTenancy` nunca chegavam a quem atualiza.** Os dois viajam no
  `composer create-project` pelo `.gitattributes`, mas não estavam em
  `KitUpdate::CAMINHOS_DO_KIT`. Quem instalou numa versão antiga e foi atualizando ficou com os
  testes de tela da versão de origem, **para sempre**.

  **Medido** na validação da `v0.39.0`: instalação limpa com **21** arquivos em `tests/Browser`,
  instalação atualizada com **20**. O que faltava era o `RodapeNaDobraTest.php` da própria
  release — e os outros 20 também nunca tinham sido atualizados.

- **A guarda que deveria ter pego isso olhava para os diretórios errados.** A varredura de
  `tests/Kit/KitUpdateTest.php` percorre `DIRETORIOS_DE_CODIGO`, que cobria `app`, `database/*`,
  `resources/views` e `resources/css/filament` — e **não** `tests`. Um diretório de teste novo
  era invisível para ela.

  É o mesmo defeito que deixou `resources/views/svg` escapar na `v0.23.0`, três linhas acima na
  mesma lista, e o comentário que o documenta estava lá o tempo todo. Corrigido por **classe**:
  `tests` entrou na varredura, com `tests/Unit` e `tests/Feature` fora por `NAO_E_DO_KIT` — são
  o esqueleto do Laravel, e entregá-los sobrescreveria o teste de quem instala.

  Provado por mutação: removendo `tests/Browser` da lista, a guarda fica **vermelha** e nomeia os
  25 arquivos. Antes da correção ela ficava **verde**.

### Documentação

- **O roteiro de release produzia um cenário 4 que não rodava.** Ele dizia apenas *"idem, com
  `kit:tenancy` antes do update"*, e o *"idem"* não carregava o **commit extra** entre os dois: o
  `kit:tenancy` deixa 6 arquivos modificados, e o `kit:update` recusa árvore suja, de propósito.

  Pior, a falha não é óbvia — o `artisan` sai com código **0** e a mensagem de recusa rola para
  fora do `tail`. A tabela de conferência passou a dizer que **a versão é o único sinal
  confiável** de que o update aplicou.

- **Registrado que o `kit:update` nunca apaga arquivo, e que isso é desenho** (`KitUpdate.php:798`
  avisa em vez de apagar). Um arquivo **renomeado** chega pelo nome novo e o nome velho fica no
  projeto atualizado, órfão. A `v0.39.0` renomeou `versao-do-kit.blade.php`, então as duas blades
  convivem em projeto atualizado — e isso **não** é falha do cenário 3 ou 4.

### Validação dos quatro cenários — `v0.39.0`

Rodados contra a tag `v0.39.0` publicada e indexada no Packagist, em
`STARTER-KIT-EASY/validacao-v0.39.0/`. Comando idêntico nos quatro:

```
php artisan test --testsuite=Kit,Tenancy --parallel --compact
```

| # | Cenário | Diretório | Versão | Tenancy | Saída |
|---|---|---|---|---|---|
| 1 | limpo, sem tenancy | `novo-sem-tenant` | `0.39.0` | — | `2880 testes / 2700 verdes / 10.599 asserções / 180 pulados / 0 falhas` |
| 2 | limpo, com tenancy | `novo-com-tenant` | `0.39.0` | `SIM` | `2880 / 2700 / 10.599 / 180 pulados / 0 falhas` |
| 3 | `kit:update`, sem tenancy | `velho-sem-tenant` | `0.39.0` | — | `2880 / 2700 / 10.603 / 180 pulados / 0 falhas` |
| 4 | `kit:update`, com tenancy | `velho-com-tenant` | `0.39.0` | `SIM` | `2880 / 2700 / 10.603 / 180 pulados / 0 falhas` |

Os 3 e 4 nasceram da `v0.38.2` e foram atualizados com `kit:update --all`; `migrate --force`
devolveu `Nothing to migrate` nos dois, o que confere — esta release não traz migration.

#### Os pulados: 172 → **180**, e o aumento é justificado por causa

O teto da validação anterior (`v0.38.1`) era **172**. Os **+8** são correções legítimas —
exatamente a classe que o roteiro avisa que infla a métrica:

| Causa | Casos |
|---|---|
| `[CT-19]` de `ChecklistDeReleaseTest` ganhou `->skip()` — ele afirmava estar na árvore do kit e consultava o `git` | +1 |
| `'o auth.json nao esta rastreado pelo git'` ganhou `->skip()` — passava no projeto instalado **pela razão errada** | +1 |
| `RedeDeDocumentacaoTest` (arquivo inteiro guardado pela sentinela) ganhou `[CT-26]`, `[CT-27]`, `[CT-28]` e 2 casos no `[CT-23]` | +6 |
| **Total** | **+8** |

**Novo teto para a próxima release: 180.**

#### O que a validação achou

Um defeito real, e ele **só aparece nos cenários 3 e 4** — que é a razão de o roteiro exigir os
quatro, e não dois. Está corrigido nesta `v0.39.1`, acima.


## [0.39.0] - 2026-09-24

### Adicionado

- **O rodapé passa a assinar o sistema, e a assinatura é composta em um só lugar.** Em toda tela
  dos três painéis e nas telas de autenticação aparece `© {ano} {Nome da aplicação}`, com o ano
  corrente calculado no render — sem campo novo.

  **A versão continua invisível para quem não entrou.** A guarda deixou de envolver o bloco inteiro
  e passou a envolver **só a versão**: nome e `©` são públicos (já apareciam no topo do painel e no
  título da aba); a versão exata da instalação, não — exibi-la na tela de login é entregar a lista
  de vulnerabilidades aplicáveis a quem ainda não autenticou.

### Alterado

- **Os dois rodapés passaram a ser coerentes.** O recado da tela de login, que era texto livre num
  hook próprio, virou uma **segunda linha abaixo da assinatura**, no mesmo hook `FOOTER`, escopado
  às páginas de login. Registro e recuperação de senha recebem só a assinatura.

  O escopo lista **duas** classes, e não uma: `getRenderHookScopes()` devolve a classe concreta, e
  a página de login unificado **estende** a do painel — escopar só na mãe deixaria `/login` sem
  recado, em silêncio.

- O campo **Versão do sistema** ganhou o prefixo visual `v`. Ele **não é gravado**: quem acrescenta
  o `v` ao exibir continua sendo um só lugar, e é isso que impede o `vv1.2.3` em quem digitar
  `1.2.3` daqui em diante.

  **Quem já tinha `v1.2.3` gravado passa a ver `vv1.2.3`** — no campo e no rodapé. Isso é
  deliberado e está sob teste (`[CT-15]`): o prefixo torna o dado sujo **visível** em vez de
  migrá-lo em silêncio. Para corrigir, apague o `v` do campo e grave.

- `resources/views/filament/versao-do-kit.blade.php` → **`assinatura-do-rodape.blade.php`**. O nome
  antigo já era impreciso — a blade mostra a versão do **sistema**, não a do kit — e mostrar
  também o `©` o tornaria ativamente errado.

### Corrigido

- **O recado da tela de login ficava fora de qualquer landmark.** Numa tela pública, ele era um
  `<div>` filho direto de `<body>`, e o axe o acusava por `region`. Passou a ser `<aside>`
  (landmark `complementary`), que resolve isso **sem** duplicar o `contentinfo` da assinatura —
  as três formas foram medidas com o axe, e não deduzidas.

  Conferido contra o Filament 5.8.1: ele emite `<footer>` apenas **aninhado** e não emite
  `<aside>` em lugar nenhum, então nenhuma das duas tags colide com o framework.

- **Um caso de teste afirmava estar na árvore do kit, sem guarda.** O `[CT-19]` de
  `ChecklistDeReleaseTest` ficava vermelho em toda instalação nova, por duas razões independentes:
  ele afirmava `naArvoreDoKit()` e consultava o `git`, que o `create-project` não entrega.

- **A guarda de arquitetura que deveria ter pego isso olhava para os arquivos errados.** Ela
  reconhecia três formas de depender da árvore do kit, mas só varria arquivos que citam
  documentação. `BlueprintForaDoPacoteTest` invoca `git ls-files`, não tinha guarda e **nunca era
  varrido** — e o caso dele passava no projeto instalado **pela razão errada**: sem `.git`, o
  comando sai com código diferente de zero, que era exatamente o que a asserção esperava.

## [0.38.2] - 2026-09-22

### Corrigido

- **A tela de configurações não recusava o autopreenchimento do navegador.** O campo
  *"Cor primária livre"* oferecia um **e-mail salvo** do Google ao receber foco: o Chrome trata
  qualquer `<input type="text">` sem `autocomplete` como candidato ao seu heurístico, e o rótulo
  do campo não entra na conta.

  **Os 17 campos da tela foram corrigidos, não só o reportado.** O campo do seletor de cor é o
  sintoma cosmético; o pior efeito está nos vizinhos — `mail_password`, `mail_username`, a chave
  secreta do anti-robô e os `client_secret` do login social. Neles o gerenciador do navegador
  oferece a **credencial pessoal de quem administra**, dentro de um formulário que a grava como
  configuração da instalação.

  Nos quatro campos `->password()` o valor é `new-password`, e não `off`: `off` é respeitado pelo
  heurístico de endereço e e-mail, e largamente **ignorado** pelos gerenciadores de senha.

## [0.38.1] - 2026-09-22

### Corrigido

- **`HostLocalTest [CT-12]` quebrava em toda instalação nova.** O caso usa uma página de `docs/`
  como oráculo documental — ele confronta o comando que o código emite com o comando que a página
  ensina. `docs/` está no `export-ignore`: **o teste viaja e o arquivo que ele lê não**. Passava
  despercebido porque todo gate roda na árvore do kit, onde `docs/` existe; só é observável de
  dentro de um projeto instalado.

### Adicionado

- **`wikis/checklist-de-release.md`** — o roteiro dos quatro cenários de validação que passa a ser
  obrigatório a cada tag: duas instalações limpas (com e sem tenancy) e dois `kit:update` no mesmo
  cruzamento. Instalação limpa e `kit:update` são caminhos de entrega **diferentes** — governados
  pelo `.gitattributes` e por `KitUpdate::CAMINHOS_DO_KIT` —, e um arquivo pode viajar por um e
  não pelo outro. Traz teto de pulados com justificativa por aumento, e a seção *"O que já
  quebrou aqui"*.
- **`.github/CONTRIBUTING.md`** — não existia no repositório.
- **`RedeDeDocumentacaoTest [CT-11]`** — guarda estática para a classe do defeito acima, na fatia
  em que ela é decidível: leitura de caminho **literal** exige a sentinela **no próprio caso**. O
  `[CT-10]`, que já existia, cobra a sentinela por **arquivo**, e por isso ficou verde durante
  toda a `v0.38.0`. `[CT-22]` e `[CT-23]` são o controle positivo da guarda nova.

### Alterado

- `KitUpdate::CAMINHOS_DO_KIT` passa a entregar `wikis/checklist-de-release.md`, em ordem
  alfabética com os demais.

## [0.38.0] - 2026-09-22

### Corrigido

- **`kit:install`: linha no `hosts` apontando para outra máquina contava como "já resolve aqui".**
  Quem tinha `10.20.30.40 meuapp.test` no arquivo — o caso de quem aponta o domínio para uma VM,
  para o WSL ou para uma máquina de staging — instalava o kit, tinha a `APP_URL` gravada, **não
  recebia aviso nenhum**, e a instalação fechava imprimindo `/app`, `/admin` e `/infra` de **outra
  máquina**.

  A sonda descartava o endereço da linha e perguntava só se algum nome casava. A guarda de loopback
  existia e não era alcançada: o `||` da sonda curto-circuitava antes dela quando havia linha no
  arquivo. Agora a linha só conta se apontar para loopback — *"já resolve" passou a significar
  "resolve **para aqui**"*, que é o que a documentação do método sempre prometeu.

- **`kit:install` no Linux e no macOS: a instalação terminava anunciando endereços que não
  resolvem.** Fora do Windows o kit não roda `sudo`, então a linha do `hosts` fica pendente de um
  comando manual. O `.env` era reescrito mesmo assim e a etapa **não devolvia aviso** — só um
  `note()`, que quando o banner final aparece já rolou para fora da tela. O resumo fechava com três
  URLs quebradas e nenhuma menção ao comando pendente. Agora o aviso é devolvido e reimpresso no
  banner, como já acontecia no Windows.

- **Multi-tenancy: organização desativada abria o painel.** `getTenants()` filtrava por `ativo` e
  `canAccessTenant()` não — o painel abria para uma organização desligada, com um seletor que **não
  a continha**, e quem entrasse só sairia editando a URL. A assimetria era anterior ao link de
  acesso direto; o link a transformou num atalho de um clique. Agora a rota barra organização
  inativa **para todo mundo, inclusive o `master_global`** (que já não a via no seletor), com motivo
  próprio na trilha — `organizacao_inativa`, e não `sem_vinculo`: as duas negam, e só a segunda se
  resolve reativando a organização.

### Adicionado
- **Layout compacto, em três níveis, na aba Kit das configurações.** *Densidade do layout* aperta
  de uma vez os cartões de estatística, as tabelas, o menu lateral e os botões dos três painéis.

  Medido no **próprio kit** (não na demo limpa), com navegador de verdade lendo estilo computado em
  `/admin/users` a 1600×1000: **compacto** encolhe a linha da tabela de 56,0 px para 46,4 px
  (−17,1%) e a tabela de dez linhas de 612 px para 509,2 px (−16,8%); **denso** chega a 42,9 px
  (−23,4%) e 471,8 px (−22,9%) — praticamente o mesmo ganho do tema compacto **pago** oficial
  (−22,5%), que não pode entrar no kit porque a licença é de projeto único.

  **O menu aperta nos dois eixos.** A altura dos itens cai de 40,0 px para 32,8 px (−18,0%) e
  31,2 px (−22,0%); a largura, de 320 px para 272 px (−15,0%) e 264 px (−17,5%). A largura precisou
  de mecanismo próprio — ela vem de `--sidebar-width`, emitido inline pelo Filament, fora do
  alcance de qualquer cascade layer —, e os valores são o **mínimo medido**: o rótulo mais longo do
  kit fixa o limiar, e abaixo dele o menu ganharia reticências.

  **Nenhuma classe `fi-*` foi escrita.** O Filament 5 deriva todo
  espaçamento de `--spacing`, declarada uma vez só dentro de `@layer theme`; o kit a redeclara
  **fora** de cascade layer, num render hook `STYLES_BEFORE` avaliado por request. Sem tema Vite,
  sem `npm run build`, sem deploy: salvar na tela vale no próximo F5. A alternativa artesanal foi
  medida e **piorou** a altura da tabela em 21,9%, porque o padding da célula não mora em
  `.fi-ta-cell` (que é `@apply p-0`) — está em nove arquivos `columns/*.css` do vendor.

  Nasce **confortável**, e nesse nível o kit **não emite estilo nenhum**: quem nunca mexer continua
  com o HTML que já tinha. São níveis e não um liga-desliga porque apertar `--spacing` distorce
  proporções (ícone 24 → 19,2 → 16,8 px), e a distorção escala com a intensidade.

  Nova chave `KIT_DENSIDADE_DO_LAYOUT` (semente e plano B) e nova propriedade
  `densidade_do_layout` no settings. Ver `wikis/specs/feat/layout-compact/`, ADR-03 a ADR-06.

- **Link de acesso direto ao painel da organização, nas três telas do `/admin`.** A listagem, a
  ficha e a edição de organização passam a mostrar o endereço do painel de negócio daquela
  organização, clicável, abrindo em **nova aba**. Na listagem é uma **coluna** (*Painel*) com o
  endereço visível — o destino é conhecido antes do clique, e não um ícone que não diz para onde
  leva. Antes disso, quem administrava só via o slug e tinha de montar a URL na barra de endereço.

  O endereço sai de `Tenant::urlDoPainel()`, um ponto único que chama o **gerador de URL do
  painel** (`Panel::getUrl($organizacao)`). A string `/app/` não aparece no código da feature, e há
  caso de teste afirmando isso: concatenar à mão quebraria em silêncio se o `path` do painel
  mudasse, se a instalação rodasse sob subdiretório ou se a chave de rota do tenant deixasse de ser
  o slug. Trocar o slug move o link na hora.

  No **cadastro** o link não aparece: enquanto o registro não está gravado não existe endereço para
  apontar. E a entrada do formulário é `TextEntry`, não `TextInput` desabilitado — entrada de
  infolist não entra no `dehydrate`, então ela não participa da gravação.

  **O link navega, não autoriza**, e essa é a decisão central: ele aparece sempre, inclusive para
  quem não consegue entrar. Os dois portões existentes continuam decidindo, e os códigos são
  diferentes — **403** sem papel do painel `/app` (`canAccessPanel()`) e **404** com papel e sem
  vínculo (`canAccessTenant()`, que registra `motivo: sem_vinculo` no canal `tenancy`). O 404 é
  deliberado: 403 confirmaria que a organização existe e permitiria enumerar clientes por varredura
  de slug. Documentado em
  [Multi-tenancy (opt-in)](docs/pt/recursos/multi-tenancy.md) e coberto por 45 casos em
  `tests/Tenancy/LinkDoPainelDaOrganizacaoTest.php` e `tests/Kit/LinkDoPainelSemTenancyTest.php`.

  **Com a multi-tenancy desligada o endereço é `null`, e não um link.** Sem tenancy o painel de
  negócio não tem rota por organização — mas o gerador do Filament **não falha** nesse caso: ele
  devolve `/app/{uuid}`, que é sintaticamente uma URL e responde 404. Medido, não suposto. Por isso
  `urlDoPainel()` pergunta ao painel se ele tem tenancy antes de gerar, e devolve `null` quando não
  tem; as três telas tratam `null` como "sem link". Na prática nada disso é alcançável hoje, porque
  a tela de organizações já se fecha inteira sem tenancy — a guarda existe para quem mover a
  entrada do link para fora dela amanhã.

  **Custo medido**, contra o que o plano afirmava: a listagem paga **33** consultas com uma
  organização e **53** com cinco — os mesmos números antes e depois do diff. A coluna nova custa
  zero; o crescimento por linha é pré-existente e não é desta feature.

- **`wikis/roadmap.md` — o que o kit já olhou e decidiu adiar, com o motivo e a medição.** Cinco
  itens, cada um com a decisão registrada atrás: preferências de aparência por usuário (com a
  hipótese de virar pacote Filament externo), o tema compacto **pago** da Filament, o gatilho que
  aposenta a implementação atual de densidade, a armadilha do `viteTheme()`, e as superfícies que
  `--spacing` não alcança.

  O tema pago fica registrado com números, e **recusado para o kit pela licença, não pelo preço**:
  ela é de projeto único, e um starter kit é distribuído — embarcá-lo obrigaria cada instalação a
  comprar. Para quem tem projeto único, a conta muda, e o documento dá a informação para decidir.

  Ele **viaja com o projeto**, pelos dois caminhos: `composer create-project` (não está no
  `export-ignore`) e `php artisan kit:update` (está em `KitUpdate::CAMINHOS_DO_KIT`). Ligado em
  `README.md`, `README.en.md` e no índice `wikis/README.md`. É o futuro **do kit**, não o do seu
  projeto, e o documento abre dizendo isso — sem essa linha ele se leria como promessa.

- **A documentação agora conta o que o `laravel/pao` faz.** Ele está no kit desde o commit do
  esqueleto, em `require-dev`, e a referência de pacotes o descrevia como *"ferramentas de
  desenvolvimento do Laravel"* — descrição que não diz nada e não prepara ninguém para ver a suíte
  de 2.614 testes responder **uma linha de JSON**.

  A página [Trabalhando com agentes de IA](docs/pt/operacao/agentes-de-ia.md) ganhou a seção com o
  que muda por ferramenta (Pest, PHPUnit, Paratest, PHPStan, Rector, Artisan), como ele detecta o
  agente, e como desligar.

  Três coisas que estavam **só no código do pacote**, ausentes do README dele:
  `PAO_DISABLE=1` e `PAO_FORCE=1` existem; as duas são lidas de **`$_SERVER`**, então uma linha no
  `.env` do Laravel **não** tem efeito; e a detecção é pela **presença** de variáveis de ambiente
  (`AI_AGENT`, `CLAUDECODE`, `CURSOR_AGENT`, `CODEX_*`, …), o que significa que `env -u`, `sudo` sem
  `-E` e `docker run` sem `-e` desligam o `pao` sem avisar.

  E duas correções de afirmação nossa, que só eram falsas **sob agente** e por isso envelheceram sem
  ninguém notar: `--compact` do Pest é **suplantado** (o plugin injeta `--no-output --no-progress`),
  e `pint --format agent` é **redundante** (o Pint tem detecção própria).

- **`laravel/moat` documentado como ferramenta opcional do mantenedor.** Não é pacote PHP nem
  dependência do kit: é uma CLI em **Rust**, via Homebrew, que faz auditoria *read-only* de
  configuração de segurança do GitHub. A documentação diz isso explicitamente, para ninguém tentar
  `composer require` — e registra que Homebrew não é padrão no Windows.

### Alterado
- **`nunomaduro/collision` passa de `^8.6` para `^8.9.3`.** A constraint não descrevia o
  instalável: o `laravel/pao` declara `conflict: "<8.9.3"`, e o resolvedor já subia o piso em
  silêncio para 8.9.5. Nada muda no que é instalado — muda o que o manifesto **afirma**.

- **`php` passa de `^8.3` para `^8.4`.** Conferido por `composer why-not php 8.3.0 --locked`:
  **24 pacotes de produção** no lock exigem ≥ 8.4 (a linha `symfony/*` 8.1 inteira em `>=8.4.1`,
  mais `spatie/laravel-activitylog` e `syriable/filament-activitylog`), e 31 em `require-dev`,
  incluindo o Pest 5. A constraint frouxa não deixava ninguém instalar em 8.3: apenas trocava a
  mensagem de erro por um conflito de dependência transitiva, que manda a pessoa procurar no lugar
  errado.

### Avaliado e adiado
- **`laravel/vet` não entra agora.** Ele mostra o diff do código das dependências antes do
  `composer update` gravar no vendor, e o valor para um kit com ~60 dependências diretas seria alto.
  Mas é **plugin do Composer** que, por desenho declarado, **aborta o build** quando acha pacote não
  confiado — e o kit é distribuído por `composer create-project`. Se o `vet.json` viajasse no dist,
  o `create-project` de terceiro morreria no pós-install contra a lista de confiança do mantenedor,
  e o `kit:install` nunca rodaria.

  O que decidiu o adiamento: **v0.1.2, três releases em três dias**, beta declarado, e o
  `extra.class` do plugin **mudou de namespace** entre a v0.1.0 e a v0.1.1. O custo de esperar é
  zero; o de um `create-project` quebrado é o kit inteiro. Reavaliar na 1.0 — a análise completa,
  com as duas formas de adoção já avaliadas, está em
  `wikis/specs/feat/pacotes-laravel-ia/pacotes-laravel-ia/02-decisoes-arquiteturais.md`.

- **O `kit:install` passou a oferecer o domínio local no fim da instalação.** Ao terminar o
  trabalho pesado — e **antes** de imprimir as URLs de acesso —, ele pergunta se você quer abrir o
  projeto em `http://meu-projeto.test` no lugar de `http://localhost:8000`, sugere o domínio a
  partir do nome que você escolheu na primeira pergunta, escreve a linha no arquivo `hosts` e
  ajusta a `APP_URL` do `.env`.

  A etapa é **opt-in** (`default: false`), **não depende de `--force`** — que apaga o banco, e
  amarrar um DNS local a ele seria pedir para apagar os dados para ganhar um domínio — e some
  sozinha onde não há terminal.

  **No Windows ela executa**, pedindo elevação por UAC com o mesmo comando que a página
  `dominio-local.md` já ensinava; no Linux e no macOS imprime a linha `sudo` pronta e ajusta a
  `APP_URL` do mesmo jeito. O que decide se o cadastro deu certo é **reler o arquivo**: código de
  saída de processo elevado não prova nada, e `ipconfig /flushdns` responde "bem-sucedida" sem
  elevação nenhuma. Não confirmado, a `APP_URL` fica como estava e sai um aviso com o comando
  pronto para colar — nenhuma falha aqui aborta a instalação.

  Também não mexe no `hosts` de quem já tem o domínio resolvendo **para esta máquina**, inclusive
  quando quem resolve é o Laravel Herd ou o Valet, que respondem por `*.test` **sem** linha nenhuma
  no arquivo. "Para esta máquina" é `127.0.0.0/8` ou `::1`, e só: um DNS corporativo com curinga
  responde por qualquer nome, e tomar isso por "já está pronto" deixaria a tela final apontando
  para o servidor de outra pessoa.

  **Domínio que não termina em `.test`, `.localhost`, `.example` ou `.invalid`** — os quatro
  sufixos que a RFC 6761 reserva ao uso local — pede uma confirmação a mais, com o texto dizendo o
  que vai acontecer: apontar um domínio real para `127.0.0.1` derruba o acesso ao site de verdade
  nesta máquina, e a linha fica no `hosts` até alguém removê-la à mão. O padrão dessa pergunta é
  *não*.

  Ver `wikis/specs/feat/kit-install-host-local/`.

## [0.37.1] - 2026-09-21

### Corrigido
- **Todo botão dos três painéis saía sem padding, sem fundo e sem borda arredondada.** O "Login" do
  `/admin/login`, o "Sair" do dashboard — e mais nada no layout mudava.

  A causa é de **ordem de cascade layer**, não de regra faltando. O Filament 5 compila em layers do
  Tailwind 4 na ordem `properties, theme, base, components, utilities`: o preflight do `button`
  (`background-color: transparent`, `border-radius: 0`, `padding: 0`) mora em `base`, e o `.fi-btn`
  mora em `components`, que vem depois e por isso vence.

  Só que a ordem de uma página é fixada pela **primeira declaração de layer do documento**, e o
  `@filamentStyles` emite as folhas dos plugins **antes** da `app.css` do Filament. A folha do
  **`croustibat/filament-jobs-monitor`** está inteira em `@layer components{…}` e é registrada como
  asset global — então era ela quem fixava a ordem da página inteira, jogando `base` para depois de
  `components` e fazendo o reset do `button` derrotar o `.fi-btn`.

  O kit passa a declarar a ordem correta no `STYLES_BEFORE`, que o layout base do Filament emite
  logo antes do `@filamentStyles` e por onde todos os layouts passam. A declaração é vazia: não cria
  regra nenhuma, só decide quem vence — e por isso cobre qualquer plugin futuro que faça o mesmo,
  sem precisar enumerá-los.

  **Por que nenhum gate viu**: todas as folhas respondiam **200**, o console ficava **limpo**, o HTML
  saía byte a byte correto e a suíte ficava **verde**. Não havia oráculo de status, de console ou de
  conteúdo que alcançasse — só estilo computado em navegador real. Medido em **2026-09-21** com
  Playwright no `/admin/login`: bloqueando apenas aquela folha, o botão volta a `padding 12px/8px`,
  fundo `primary-400` e `radius 8px`; bloquear qualquer outra, uma a uma, não muda nada.

  Guarda em `tests/Kit/OrdemDasCascadeLayersTest.php`, com controle positivo do detector: se um dia
  nenhum plugin declarar mais `@layer`, o teste fica **vermelho** pedindo reavaliação, em vez de
  seguir provando que uma correção inócua funciona. Rule em `.ai/rules/css-filament.md`, cujo glob
  passou a alcançar também `app/Providers/**`.

## [0.37.0] - 2026-09-20

### Alterado
- **O site de documentação passou a ser gerado pelo Astro Starlight e publicado por GitHub
  Actions.** Sai o Jekyll embutido do GitHub Pages com o tema `just-the-docs`.

  Não é reverter a decisão da v0.34.0 — é **acionar a cláusula dela**. A ADR-01 daquela wiki
  escolheu o Jekyll sabendo que o build nativo roda em `--safe` e proíbe qualquer plugin de i18n,
  e nomeou a saída: *"fica nomeada como saída se o bilíngue manual se mostrar caro demais na
  prática"*.

  O que a troca entrega, medido: **i18n nativo** com seletor que leva à página equivalente;
  **busca separada por idioma** (Pagefind: `en` 33 páginas, `pt-br` 33, índices distintos), que era
  a limitação declarada e aceita lá; `description` nas 66 páginas, que o Jekyll não tinha em
  nenhuma; e **zero violações `serious`/`critical` de WCAG 2.1 AA**, conferidas com axe nos dois
  temas.

  **As URLs antigas continuam funcionando.** O Jekyll publicava `x.html` e o Starlight publica
  `x/` — 54 redirecionamentos cobrem toda rota de folha, com destino relativo para funcionarem sob
  qualquer base.

  **O conteúdo não saiu de `docs/`**, e isso foi decisão medida: nove arquivos do repositório
  apontam para lá, entre eles o helper `documentacaoDoKit()` que quatro testes de outras features
  consomem. O Astro vai até o conteúdo por um loader `glob`, e não o contrário.

- **Os slugs das páginas em inglês continuam em português.** Traduzi-los quebraria o i18n do
  Starlight, que casa tradução por **caminho idêntico**: medido renomeando uma página, o resultado
  foram duas — a inglesa no slug novo e uma página-fantasma em português sob `/en/`, servida como
  fallback, com o seletor de idioma apontando para ela.

### Corrigido
- **O exemplo do rótulo de versão no rodapé** dizia `kit 0.35.0` com o kit já na 0.36.1, nas duas
  páginas de configurações do site. Exemplo concreto com número errado não é ilustração, é
  afirmação falsa — quem lê conclui que o kit está na versão impressa. Agora é travado por teste.

### Testes
- **A rede de testes do site acompanhou a troca de gerador**, no mesmo commit. Cinco cenários
  tiveram a **afirmação invertida** junto com o mecanismo — `[CT-15]`, `[CT-16]`, `[CT-17]`,
  `[CT-20]` e `[CT-25]` —, cada um com o motivo no próprio docblock. O `[CT-25]` é o mais
  ilustrativo: ele afirmava *"nenhum fluxo de Actions publica o site"* e passou a afirmar
  *"exatamente um publica, e é o `pages.yml`"*. Reescrito, não removido: apagar o caso tiraria da
  rede a única afirmação sobre o mecanismo de publicação, que é justamente o que mudou.

- **Cenários novos**: `[CT-26]`..`[CT-43]`, entre eles os guardas que nasceram de defeito medido —
  o conversor ser reexecutável, a acessibilidade ser conferida antes de publicar, e o conferidor
  de links descontar o prefixo base.

- **O VitePress fica no repositório construindo**, como plano B com gatilhos de troca declarados.
  Alternativa em prosa nunca foi executada, e quem tentar usá-la descobre os problemas sob pressão.

## [0.36.1] - 2026-09-19

### Adicionado
- **Gate de citação de código** (`tests/Kit/CitacoesDeCodigoTest.php`). A rule que manda citar
  `{path}:{símbolo}:{linha}` e conferir **por símbolo, nunca por número** existe desde a v0.35.0 —
  o que não existia era o gate. A conferência era feita à mão e só sobre a wiki da feature
  corrente; `docs/`, o `CHANGELOG.md` e os comentários de `app/` nunca passaram por ela.

  Duas afirmações, porque há duas formas de citar no repositório: citação **com símbolo** tem de
  ter o símbolo naquela linha (~160 delas), e citação **sem símbolo** tem de apontar para uma linha
  que existe (~330). A segunda forma é o antipadrão que a rule desaconselha, e convertê-las é
  migração própria — mas exigir que a linha exista é barato e pega o defeito que importa.

  Ele acusou três de primeira, e o diagnóstico foi melhor do que se esperava: não eram linhas
  deslocadas. O `filament-cards` 1.1.0 moveu o bloco de descrição e o `data-search-text` de
  **arquivo**, e as citações apontavam para a linha 373 de um arquivo com 151 linhas.

  O gate cobre a superfície **viva** e exclui `wikis/specs/**`, que são registros datados — exigir
  frescor eterno de citação neles contradiz a decisão, registrada na v0.36.0, de não reescrever o
  dossiê de uma rodada anterior.

- **Guarda dos números por painel do README.** As cinco linhas da tabela "Nossos números" passam a
  ser conferidas contra o Filament em tempo de execução. Sete linhas já eram travadas e estavam
  todas certas; as cinco sem guarda tinham **três erradas**.

- **Duas capturas de tela novas** (`composer art`): a ficha de usuário e a de organização com o
  cabeçalho rico. A conta alvo nasce sem foto e inativa de propósito — sem foto o slot cai no
  avatar de iniciais, e inativa dá ao badge de situação algo diferente do caminho feliz para
  mostrar.

### Corrigido
- **`/public` aparecia na URL antes do painel, de forma intermitente.** Em hospedagem cujo
  `DocumentRoot` aponta para a raiz do projeto em vez de `public/` — o arranjo comum de hospedagem
  compartilhada, com um `.htaccess` reescrevendo tudo para dentro —, o Laravel deriva a base do
  endereco como `/public` sempre que o endereco pedido tambem traz o prefixo. A partir dai **todas**
  as URLs daquela pagina nascem prefixadas.

  Isso explica a intermitencia, que nao era aleatoria: bastava entrar **uma vez** por um endereco
  com `/public` — um favorito, um link compartilhado — para a navegacao inteira sair prefixada, ate
  o `.htaccess` redirecionar de volta.

  O kit passa a recusar uma base terminada em `/public` e reconstroi a raiz sem o sufixo, uma vez
  por requisicao — **so quando ha evidencia de que `/` roteia para dentro de `public/`**, pelo
  motivo do paragrafo seguinte. Vale para **qualquer painel**, inclusive os que voce criar, porque a correcao e
  na raiz do endereco e nao numa lista de paineis; vale tambem para asset, que sai do mesmo
  gerador. **Em instalacao correta nada muda** — a base e vazia e a verificacao sai na primeira
  linha, sem consulta e sem custo.

  O gatilho e o **sufixo** da base, e nao o `APP_URL`: forcar a raiz a partir do `APP_URL` seria
  mais curto e quebraria instalacao multi-dominio, jogando quem acessa pelo segundo dominio para o
  primeiro.

  **So encurta com evidencia positiva**, e isso nao e detalhe: `DocumentRoot` na raiz SEM
  reescrita e um arranjo que funciona — `https://host/public/app` e o unico endereco que existe
  ali —, e encurtar transformaria todo link em 404. O sinal e uma `RewriteRule` apontando para
  `public/` no `.htaccess` da raiz. Sem sinal, o kit nao age. Em nginx, declare por
  `KIT_URL_REMOVER_SUFIXO_PUBLIC`.

  A correcao e um **middleware global**, e nao o `boot()` de um provider: `boot()` roda antes do
  `TrustProxies` e congelaria host e porta sem os cabecalhos `X-Forwarded-*`.

  **O que ela nao alcanca**: o endereco que vem do proprio pedido — a URL guardada pelo
  `redirect()->guest()` e o `Referer`. Quem cai no login vindo de `/public/app` volta para la.

  **A correcao de raiz continua sendo de infraestrutura** — apontar o `DocumentRoot` para
  `public/`. A documentacao ganhou a secao que explica qual e a configuracao certa.

### Documentacao
- [Configuracao global do Filament](https://gsferro.github.io/filament-starter-kit-easy/pt/recursos/configuracao-global-filament.html)
  ganhou **Onde apontar o `DocumentRoot`**, com a tabela que mostra por que o prefixo aparece e
  some. Em ingles tambem.

- **Sete afirmações falsas na documentação**, todas reconferidas contra o código antes da edição:

  - `USER_MENU_BEFORE` **não** renderiza dentro do dropdown do menu do usuário — o vendor emite o
    hook antes e fora dele. Quem renderiza dentro é o `USER_MENU_PROFILE_BEFORE`.
  - A **Lixeira do `/infra` lista `User` também**, não só `Projeto`. A doc afirmava que `Projeto`
    era "a única model do kit com `SoftDeletes`", e outra página do mesmo site mandava restaurar
    conta excluída por ali — duas páginas se contradizendo.
  - **Ressemear os seeders não é o que liga a tela `ViewUser` à permissão `View:User`.** Na v0.36.0
    nenhum seeder mudou e a permissão já era gerada; faltava a tela. A instrução de ressemear fica,
    porque continua sendo bom hábito ao receber Resource novo — o que mudou foi a causalidade.
  - `AuditsFillables` **não** audita exatamente o `$fillable` desde a v0.35.0: ele soma
    `auditaAlemDoFillable()`. Era justamente a convenção que aquela release desmentiu.
  - A **arte do login** não vem de `public/images/auth/login.svg` — esse diretório não existe.

- **Três números de linha errados no CHANGELOG da v0.35.0**, na frase que descrevia a correção de
  uma citação errada. Eles estavam **meio atualizados** — um já era do Filament 5.8.2, três ainda
  eram da 5.7.6 —, que é literalmente o *"a terceira varredura deixou seis intactas"* descrito pela
  rule de citação. A mesma defasagem vivia na blade `user-menu-header` e nos três PanelProviders.

- **Três linhas de "Nossos números"** estavam erradas: telas navegáveis, páginas próprias e rotas
  `GET`. A defasagem maior não foi a `ViewUser` da v0.36.0, que bate em dois painéis, e sim o
  `DashboardClassico`, registrado nos três.

  *Telas navegáveis* era o pior caso: parada desde 18/08/2026, atravessou um fact-check inteiro sem
  correção **porque não tinha critério declarado** — e o que não é falsificável ninguém confere. O
  critério agora está escrito ao lado da tabela.

- **25 âncoras internas mortas** nos dois READMEs, resto da migração para o site.

### Documentação
- **A tela `ViewUser`, o cabeçalho rico e o avatar de iniciais** ganham entrada no roteiro de
  features e no README — os três foram entregues nas v0.35.0 e v0.36.0 e não apareciam em lugar
  nenhum da documentação de usuário.

  O avatar de iniciais em particular é correção de **privacidade**, não de estética: o provider
  padrão do Filament fazia o navegador de cada pessoa pedir `ui-avatars.com` a cada carga de tela,
  com as iniciais na query string e o `Referer` do painel.

- **O `wikis/pacotes.md` passa a conhecer o `mortalkiller/filament-page-header`.** Esse arquivo
  existe para um agente perguntar *"isto já existe?"* antes de escrever à mão; sem a linha, alguém
  reimplementa cabeçalho.

- **O dashboard dinâmico** ganha seção própria na página de configurações, com o motivo de as duas
  páginas estarem sempre registradas.

### Testes
- **As 28 lacunas de cobertura sem justificativa da v0.36.0 foram fechadas.** Dos 55 cenários
  especificados, 46 têm teste — eram 23. As lacunas estavam declaradas em voz alta no
  `03-progresso.md` como *"sem motivo registrado"*, e não havia motivo: os testes foram escritos
  antes de o documento de casos existir.

  Três cenários **não podiam ser escritos como especificados**, e em todos a divergência virou o
  achado, escrita no docblock do caso: a coluna `origem` é `NOT NULL` (a partição do nulo não
  existe como estado de banco); o kit roda em UTC e não em São Paulo, e mudar o config em tempo de
  execução não desloca a data porque entrada de data resolve o fuso pelo Filament; e rodar o
  `kit:update` de verdade mediria o `git diff`, que é do git.

## [0.36.0] - 2026-09-19

### Adicionado
- **Cabeçalho rico nas telas de registro de usuário e organização.** As telas de View e Edit de
  `User` (nos painéis `/admin` e `/app`) e de `Tenant` (no `/admin`) passam a mostrar avatar,
  nome, badge de situação e metadados com ícone no topo, em vez do título simples do Filament.
  Entra `mortalkiller/filament-page-header` `^2.1.5`, registrado nos painéis `/admin` e `/app`.

  O `/infra` fica **de fora de propósito**: o `register()` do plugin acrescenta um render hook
  `STYLES_AFTER` que emite a folha de estilo do pacote em *toda* página do painel, tenha ela
  cabeçalho ou não, e lá não há tela alvo. Ligar depois é uma linha — a receita está em
  `wikis/receitas.md`.

  A constraint é `^2.1.5` e não `^2.1`: a **v2.1.4 quebra no Filament 5.8.2**. O
  `.fi-header-actions-ctn` do 5.8.2 passou a trazer `sm:self-end`, que conflita com o layout do
  pacote, e a correção é `align-self: auto` na CSS dele. Quem resolvesse a v2.1.4 teria as ações do
  cabeçalho deslocadas, sem erro nenhum.

- **Tela de visualização de usuário (`ViewUser`), nos dois painéis.** `User` tinha `index`,
  `create` e `edit` e não tinha `view` — só `Tenant` tinha. Agora tem, com infolist próprio e a
  permissão `View:User` sendo de fato consultada.

  A permissão **já existia** no banco desde sempre (`view` está em
  `config('filament-shield.policies.methods')`) e **nunca teve consumidor** — era checkbox em
  `/admin/shield/roles` que não decidia nada. Nenhuma mudança de config, policy ou seeder foi
  necessária; o que faltava era a tela. Quem atualiza por `kit:update` precisa ressemear os dois
  seeders, e isso agora está escrito em `docs/pt/comecar/atualizando-o-projeto.md`.

  A ficha do `/admin` mostra as organizações e os papéis da pessoa; a do `/app`, **não** — listar
  as organizações de alguém ali contaria a quem administra a Acme que aquela pessoa também é da
  Globex. O recorte por organização decide *quem* aparece; ele não decide o que a ficha conta sobre
  quem aparece.

- **`ViewAction` nas listagens de usuário**, nos dois painéis. Ela navega em vez de abrir modal
  porque a página `view` agora existe — `Page::getDefaultActionUrl()` só devolve URL quando
  `hasPage('view')`.

- **Receita "Cabeçalho rico num Resource com Relations"** em `wikis/receitas.md`, com o caso real
  do kit (`ViewTenant` + `UsersRelationManager`) e as quatro armadilhas do pacote, todas
  silenciosas.

### Alterado
- **`filament/filament` passa de `^5.6` para `^5.8.1`.** A v0.35.0 registrou que o `^5.6` era
  deliberado, "para não deixar de fora quem ainda está na 5.7". Essa intenção morre aqui, e a
  reversão é declarada: o page-header exige `^5.8.1` e o resolvedor do Composer já forçava esse
  piso de qualquer jeito. Manter `^5.6` declarado seria descrever algo que o Composer não permite
  mais — quem estivesse na 5.7 receberia um conflito de resolução em vez da mensagem do kit.
  Continua caret na série 5: aceita toda a 5.x, recusa a 6.0.

- **`User::rotuloDaSituacao()` e `User::corDaSituacao()`** saem da trait de UI e vão para o model.
  A decisão Pendente/Inativo/Ativo tem agora três consumidores — a coluna da listagem e os
  cabeçalhos dos dois painéis —, e um `match` copiado em três arquivos se desalinha na primeira
  mudança.

- **O registro da rodada 2 de pacotes foi corrigido**, e não reescrito.
  `wikis/pacotes-candidatos.md` dizia "dez indicados, nenhum adotado"; passa a registrar a adoção,
  com **onde no código** o pacote é usado. O dossiê da rodada anterior ganha a nota de reabertura e
  mantém o texto original — ele registra o que se sabia em 18/09, e é isso que o torna útil.

### Corrigido
- **`[CT-34]` de `tests/Kit/PacotesRodada2Test.php` nasceu inerte e nunca detectou nada.** O caso
  existia para impedir que um dos dez pacotes avaliados entrasse nas dependências, e estava escrito
  como `expect($declaradas)->not->toContain($pacote, "mensagem")`. O `toContain()` do Pest é
  **variádico**: a mensagem entrava como segunda agulha, e `not` sobre duas agulhas passa quando ao
  menos uma está ausente — a mensagem nunca está no `composer.json`, logo o caso passava sempre.

  Medido: com `mortalkiller/filament-page-header` já declarado no `require`, os doze casos do
  arquivo ficaram **verdes**. O que expôs o defeito foi esta própria entrega — o caso deveria ter
  ficado vermelho por desenho, e não ficou.

  A ironia está registrada porque ensina: o docblock do `[CT-33]`, três funções acima no mesmo
  arquivo, **documenta exatamente essa armadilha** e explica por que ali se usa `str_contains()`
  embrulhado. A forma agora é `in_array()` embrulhado, com a mensagem no `expect()`.

### Documentação
- **Rule de projeto: citação de vendor se confere por símbolo, nunca por número de linha**
  (`.ai/rules/specs.md`). Mergeada na `main` depois da v0.35.0 e entregue nesta versão.

  Nasceu de três remediações falhas seguidas. O número de linha envelhece por dois caminhos e
  nenhum deles avisa: a própria edição desloca (o Pint e um import novo moveram uma âncora dentro
  da feature que a escreveu), e o `composer update` desloca em bloco — subir o Filament de 5.7.6
  para 5.8.2 moveu **nove** âncoras de uma vez.

  Conferir por lista de números escolhida à mão não é conferência, é amostragem que quem confere
  selecionou: a primeira varredura conferiu 18 pares, todos passaram, e o símbolo errado não estava
  na lista; a segunda corrompeu duas citações produzindo um intervalo invertido; a terceira deixou
  seis intactas. O formato passa a ser `{path}:{símbolo}:{linha}`, conferido mecanicamente.

## [0.35.0] - 2026-09-18

### Adicionado
- **Versão do sistema no rodapé dos painéis.** Campo *Versão do sistema* na aba Identidade de
  `/admin/configuracoes-da-aplicacao`, semeado por `APP_VERSION` no `.env`, exibido no rodapé de
  toda tela dos três painéis.

  São **duas versões diferentes**, e o kit passa a dizer isso por escrito em três lugares:
  `config('app.version')` é a do **seu produto**; `config('kit.version')` é a do **starter kit** que
  originou o projeto — métrica interna que o `kit:update` usa para saber de onde comparar. A do kit
  só aparece se o interruptor *Mostrar também a versão do kit no rodapé* (aba Kit) estiver ligado, e
  ele nasce **desligado**: quem entrega o produto a um cliente final não tem por que anunciar de
  qual kit ele nasceu.

  Campo vazio e interruptor desligado, o rodapé não renderiza nada. **A versão nunca aparece para
  visitante**: o render hook `FOOTER` também é emitido pelo layout das telas de autenticação, e um
  guard por painel fecha isso — versão exata de uma instalação é o mapa de CVEs aplicáveis a ela.

  O kit **não** lê tag nem branch do `git` em tempo de execução: imagem de produção costuma não ter
  `.git`, e ler de lá criaria uma segunda fonte de verdade divergente da tela. Quem implanta grava
  `APP_VERSION` ou atualiza o campo.

- **Aviso antes de sair de formulário com alteração não salva.** O Filament tem
  `->unsavedChangesAlerts()` e nasce com ele **desligado**
  (`vendor/filament/filament/src/Panel/Concerns/HasUnsavedChangesAlerts.php:9`) — o kit nunca ligou,
  e sair de um formulário preenchido perdia tudo em silêncio.

  Agora ligado nos três painéis e governado por *Avisar sobre alterações não salvas*, na aba Kit.
  Vale para **toda** tela de cadastro e edição, inclusive as de plugin de terceiro, porque quem
  decide é o painel e não o resource. Nasce **ligado**: perder o preenchimento em silêncio não é o
  padrão que valia a pena preservar.

  A chave é lida por `Closure`, avaliada no render — a tela governa sem deploy e sem limpar cache.

### Alterado
- **Filament atualizado de v5.7.6 para v5.8.2**, com as nove dependências irmãs junto. A constraint
  do `composer.json` continua `^5.6` e **não sobe**: travar em `^5.8` deixaria de fora quem ainda
  está na 5.7, e o pedido era explicitamente o contrário — não travar.

  O kit **acompanha** a série; ele não **propaga**. `php artisan kit:update` não sobrescreve o
  `composer.json` do seu projeto (`KitUpdate.php:299-306`) — ele avisa. Sobrescrever apagaria as
  dependências que você acrescentou, que é um estrago maior que uma versão atrasada. O que o kit
  garante é que nada impede o seu `composer update`. Ver ADR-08.

### Corrigido
- **O avatar padrão deixou de ser buscado em `ui-avatars.com`.** O provider padrão do Filament é o
  `UiAvatarsProvider` (`Panel/Concerns/HasAvatars.php:10`), que devolve
  `https://ui-avatars.com/api/?name={iniciais}&…` (`AvatarProviders/UiAvatarsProvider.php:29`), e
  **nenhum dos três painéis o sobrescrevia**. Como `User::getFilamentAvatarUrl()` devolve `null`
  sem foto, o navegador de cada pessoa requisitava um domínio de terceiro em **toda tela**, levando
  as iniciais na query string e o `Referer` do painel junto.

  Vazavam três coisas sem que nada no kit dissesse isso: quem (as iniciais), de onde (a URL do
  painel) e quando (o horário de cada carga de tela). Num kit que cifra `client_secret` no settings,
  era incoerente — e não era decisão de ninguém, era o default do framework.

  Entra `App\Support\AvatarDeIniciais`, que desenha as iniciais num SVG embutido (`data:` URI).
  **A aparência não muda**: mesmo fundo `gray[950]` e mesmo texto branco que a URL do vendor
  produzia. Zero requisição de rede, funciona offline, sem disco e sem limpeza de órfão.

- **Desativar uma conta não entrava na trilha de auditoria.**
  `AuditsFillables::getAuditInclude()` devolvia `getFillable()`, e `users.ativo` **nunca** é
  fillable — atribuição em massa com ela destrancaria conta. Quem a escreve é
  `desativar()`/`reativar()`, com `forceFill(...)->save()`: o evento dispara, o auditor observa, e o
  atributo era descartado pelo filtro. `/infra/audits` registrava a troca do nome do usuário e
  **não** o corte do acesso dele.

  A trait ganha o ponto de extensão `auditaAlemDoFillable()`, e o `User` declara
  `['ativo', 'aprovacao_pendente']` — os dois estados de fronteira de acesso do kit. Model que não
  sobrescreve continua auditando exatamente o `$fillable`. A trilha passa a registrar quem
  desativou, quando e o valor anterior.

- **Quatro arquivos justificavam a escolha de render hook com uma afirmação errada sobre o vendor.**
  Os três `PanelProvider` e `resources/views/filament/user-menu-header.blade.php` diziam que
  `PanelsRenderHook::USER_MENU_BEFORE` "renderiza DENTRO do dropdown do usuário". Ele não renderiza:
  é emitido em `vendor/filament/filament/resources/views/components/user-menu.blade.php:43`, **antes
  e fora** do `<x-filament::dropdown>` da linha 45 — quem renderiza dentro é
  `USER_MENU_PROFILE_BEFORE` (`:97`, `:110`, `:133`, `:148`).

  A decisão de usar `GLOBAL_SEARCH_BEFORE` para o gatilho ⌘K continua certa, por outro motivo (a
  posição exata do campo de busca). É o padrão que `.ai/rules/specs.md` nomeia: conclusão certa por
  motivo errado, e por isso invisível.

  *Números corrigidos em 2026-09-19.* Esta entrada saiu com "linha 40" para o dropdown e com
  `:105`, `:128`, `:143` para os três últimos hooks — a numeração do Filament 5.7.6, metade
  atualizada para o 5.8.2 e metade não. A entrada que anunciava o conserto de uma citação de
  vendor errada trazia, ela mesma, citação de vendor errada. A rule que pega isso
  (`{path}:{símbolo}:{linha}`, conferida mecanicamente) nasceu desta remediação e chegou na
  versão seguinte, a v0.36.0 — tarde demais para a sua própria certidão de nascimento.

### Documentação
- **Rodada 2 de avaliação de pacotes: dez indicados, nenhum adotado.** `page-header`, `page-visits`,
  `ban`, `packstub-flow`, `connection-indicator`, `avatar-picker`, `app-version`, `simple-draft`,
  `autosave` e `openapi-docs` foram lidos **no código-fonte**, por cinco sub-agentes em paralelo.
  Quatro ficaram como ADIAR com gatilho de reabertura escrito, seis como RECUSAR com o motivo.

  Sete dos dez repositórios têm menos de 40 dias de vida, nenhum passa de 14 stars, e **os dez
  nomes Composer tirados do slug da URL do diretório estavam errados** — confirmando em 100% dos
  casos o limite nº 1 que `wikis/pacotes-candidatos.md` já registrava.

  O gate que mais reprovou não foi maturidade: foi *"quanto custa fazer nativo?"*. Os três defeitos
  corrigidos acima foram achados **ao ler o código dos pacotes recusados**.

  Dossiê por pacote em
  `wikis/specs/feat/estudo-de-pacotes-rodada-2/estudo-de-pacotes-rodada-2/07-dossies-dos-pacotes.md`;
  resumo e vereditos em `wikis/pacotes-candidatos.md`.
- **Correção em `wikis/pacotes-ranking.md`**: a posição 70 citava `zpmlabs/api-docs`, que **não
  existe**. O nome real é `zpmlabs/filament-api-docs-builder`, licença `proprietary` — **bloqueado**
  por `.ai/rules/general.md`, que proíbe dependência de repositório privado no `composer.json`
  commitado. A entrada passa a apontar o caminho decidido para quando o kit tiver API:
  `dedoc/scramble` + `scalar/laravel`, fora do painel.

## [0.34.2] - 2026-09-18

### Adicionado
- **Contraste do item ativo na navegação no topo.** Painel com `->topNavigation()` pinta o item
  ativo com `primary-600` sobre `gray-50`, e esse par **não alcança o mínimo WCAG AA de 4,5:1**
  para texto pequeno — o rótulo tem 14 px. Medido com as vinte e uma paletas nomeadas do
  Filament: **nove reprovam** nesse degrau, e nenhuma reprova um degrau acima. `Amber` é o
  default quando `KIT_COR_PRIMARIA` está vazio e dá 3,06:1, então a instalação recém-feita cai
  justamente no pior caso.

  O kit passa a aplicar `primary-700` no tema claro e `primary-400` no escuro.

  **Quem usa o menu lateral, que é o padrão, não é afetado**: o Filament só emite
  `.fi-topbar-item` quando a navegação no topo está ligada, então a regra não casa com elemento
  nenhum. Alternar entre os dois modos continua sendo decisão livre.

  A guarda é `tests/Kit/ContrasteDaNavegacaoNoTopoTest.php`: ela lê os dois degraus do próprio
  `kit.css`, recalcula o contraste com as paletas do Filament contra `gray-50` e `gray-900`, e
  confere que a folha do vendor ainda declara as classes que o seletor pressupõe — sem isso a
  regra viraria CSS morto sem nada acusar.

### Corrigido
- **Sobrescrita de cor escrita só para o tema claro vazava para o escuro.** É a armadilha que o
  bloco novo documenta e que vale para qualquer regra desta família: a regra escura do Filament
  é `…:where(.dark, .dark *)`, e **`:where()` contribui ZERO especificidade**. Uma sobrescrita
  com especificidade suficiente para vencer no claro vence nos **dois** temas e pinta a cor clara
  sobre fundo escuro — pior do que o defeito que veio corrigir.

  Toda sobrescrita de cor do kit passa a declarar o par escuro explicitamente, e ele se escreve
  `.dark:root`, com a classe na **própria raiz**. `.dark :root` e `:root .dark` parecem
  equivalentes e são letra morta: `:root` É o `<html>`, não pode ser descendente de nada nem
  conter a classe que o alternador de tema escreve nele próprio.

### Documentação
- [Configuração global do Filament](https://gsferro.github.io/filament-starter-kit-easy/pt/recursos/configuracao-global-filament.html)
  ganhou a seção **Correções de contraste que o kit aplica por você**, com a tabela dos três
  pares corrigidos e o par claro/escuro obrigatório. Em inglês também.

## [0.34.1] - 2026-09-18

### Corrigido
- **O tema escuro do monitor de jobs saía âmbar em painel de qualquer outra cor.** O bloco do
  `kit.css` que devolve as utilitárias `*-primary-*` às variáveis do Filament corrigia
  `.text-primary-400` — uma classe que **nenhum vendor declara**. O que o
  `croustibat/filament-jobs-monitor` emite é `.dark\:text-primary-400`, com o prefixo no NOME da
  classe, e cravada em `rgb(251 191 36)`. São classes diferentes: a correção nunca tocou nada, e o
  bloco logo acima dava a impressão de que o assunto estava resolvido.

  O seletor também estava escrito de duas formas que **nunca casam com DOM nenhum** —
  `.dark :root …` e `:root .dark …`. `:root` **é** o `<html>`: ele não pode ser descendente de
  nada, nem conter a classe que o alternador de tema escreve nele próprio. A forma viva é
  `.dark:root`; aqui nem ela é necessária, porque o `:is(.dark *)` do próprio vendor já condiciona
  ao tema.

  A regra passa a ser `:root .dark\:text-primary-400:is(.dark *)`, que é (0,3,0) contra os (0,2,0)
  do vendor — `:is()` contribui o MAIOR dos argumentos, ao contrário do `:where()`, que contribui
  zero. Vence sem depender de ordem de carga.

### Adicionado
- **`tests/Kit/CorrecaoDeCorPrimariaTest.php` — a guarda que faltava nesta família.** Ela lê as
  folhas do `vendor/` **em runtime**, encontra toda regra que crava cor primária literal e exige
  duas coisas do `kit.css`: que ele declare a **mesma** classe, escapada como o vendor a escreve, e
  que o seletor dele **vença por especificidade**. Tem controle positivo do detector (uma varredura
  quebrada devolveria lista vazia e ficaria verde sobre nada) e um caso que barra a entrada de
  seletor escuro que nunca casa. É ela que fica vermelha num `composer update` que acrescente uma
  utilitária nova, antes de alguém abrir a tela.

## [0.34.0] - 2026-09-15

### Adicionado
- **DTO com `spatie/laravel-data` como padrão do kit.** Dado estruturado que cruza fronteira de
  classe passa a viajar como objeto tipado, em `app/Data/{Contexto}/`, em vez de array com o
  formato escrito no comentário. Três chegaram nesta versão: o veredito do classificador de prompt
  (`VeredictoDoGuardrailData`), o perfil do provedor social (`PerfilSocialData`) e o resultado do
  convite em massa (`ResultadoDoConviteEmMassaData` + `FalhaDoConviteData`) — este último acaba com
  o mesmo formato documentado palavra por palavra em duas classes.

  **Duas garantias de segurança vêm junto.** Credencial (`senha`, `password`, `token`, `secret`,
  `api_key`) não entra em DTO, porque o objeto é serializável em `toArray()`, log e fila; e DTO não
  é propriedade pública de componente Livewire ou página Filament, porque o pacote reconstrói essa
  propriedade a partir do payload do navegador. O veredito do guardrail ganhou cast de booleano
  flexível: `"false"` em texto é *truthy* em PHP e antes liberaria um prompt que deveria ser
  bloqueado.

  **A regra é enforçada, não escrita.** `App\Support\GuardaDoPadraoDeDto` confere herança, `final`,
  `readonly`, o sufixo `Data` reservado, credencial em propriedade e `new` fora da fábrica — e fica
  vermelho no dia em que aparecer a primeira rota de API, Resource ou controller JSON sem Data,
  cláusula que hoje não tem sujeito porque o kit não expõe API. A convenção está em
  `.ai/rules/app.md` e a documentação em
  [DTO com Laravel Data](https://gsferro.github.io/filament-starter-kit-easy/pt/recursos/dto-com-laravel-data.html).

### Alterado
- O ramo "classificador respondeu fora do schema" do guardrail de IA passa a registrar `acao:
  schema` no canal `ai`. Antes ele seguia em silêncio, e falha de contrato com o provider ficava
  indistinguível de falha de infraestrutura na trilha.

## [0.33.0] - 2026-09-15

### Adicionado
- **Dashboard dinâmico nos três painéis** (`mddev31/filament-dynamic-dashboard`).
  Cada painel (`/admin`, `/app`, `/infra`) ganha uma grade GridStack montável pelo
  usuário — arrastar, redimensionar, adicionar e remover widgets — em
  `/{painel}/dashboard-dinamico`. Liga/desliga por `KIT_DASHBOARD_DINAMICO` ou pelo
  toggle da aba Kit em `/admin/configuracoes-da-aplicacao`, com seletor de painéis
  (`KIT_DASHBOARD_DINAMICO_PAINEIS`, vazio = todos); a troca vale no request
  seguinte, sem restart. Desligar nunca apaga dado: os dashboards montados voltam
  ao religar.

  **A raiz do painel não muda.** `/app`, `/admin` e `/infra` continuam sendo do
  dashboard clássico, com a mesma URL e o mesmo nome de rota
  (`filament.{painel}.pages.dashboard`) de sempre — atualizar o kit sem ligar a
  feature não muda nada. Com ela ligada, a raiz devolve para a grade; e quando
  nenhum dashboard é visível para o usuário, o clássico responde no lugar em vez
  de deixar a raiz em 403.

  **Quem monta é quem tem `Manage:Dashboard`** — o `panel_user` vê e não edita, em
  toda a superfície de escrita do pacote (botão, ação "Manage", criação de widget e
  o drag do GridStack). Com tenancy ligada, a grade é da organização: dashboards e
  widgets ficam atrás do escopo do tenant corrente (inclusive contra id vindo do
  cliente), organizações novas nascem com o dashboard padrão semeado e o
  `DashboardPadraoSeeder` faz o backfill de quem liga a feature depois.

  Widgets do projeto entram na grade com a trait
  `App\Filament\Concerns\WidgetDinamico`. Coberto por
  `tests/Kit/DashboardDinamicoTest.php`,
  `tests/Tenancy/DashboardDinamicoTenancyTest.php` e
  `tests/Browser/DashboardDinamicoTest.php` (CT-B01/CT-B02, grade em navegador
  real).
- **Página "Domínio local" na documentação (pt e en).** Como trocar
  `127.0.0.1:8000` por `http://meu-projeto.test` com uma linha no arquivo `hosts`
  e duas chaves no `.env` — nenhum arquivo versionado muda e quem não fizer nada
  continua em `localhost:8000`. Inclui a armadilha medida em máquina real: o
  `Access is denied` ao editar o `hosts` é sempre falta de elevação.

### Alterado
- **Dependências atualizadas** (os sete PRs do Dependabot abertos na janela desta
  release, aplicados num `composer.lock`/`package-lock.json` só): `laravel/framework`
  13.30.1 → **13.32.0**, `larastan/larastan` 3.11.0 → **3.12.1**, `laravel/boost`
  2.7.0 → **2.9.0**, `tapp/filament-maillog` 2.2.3 → **2.2.4**,
  `leandrocfe/filament-apex-charts` 5.1.3 → **5.1.4**, `vite` 8.2.2 → **8.3.0** e
  `playwright` 1.62.1 → **1.63.0**. O bump do Playwright exige `npx playwright install`
  local — a CI já baixa os navegadores por conta própria.

## [0.32.6] - 2026-09-08

### Corrigido
- **A guarda de release sai da suíte e vira job de CI no push da tag.** O caso
  adicionado ao `KitUpdateTest` na v0.32.5 comparava o marcador de `config/kit.php`
  com o topo do CHANGELOG — e falso-falhava nos dois lados: na janela pré-release
  da árvore do kit (a seção do CHANGELOG entra antes do bump, pelo fluxo normal) e
  em clones `--keep-vcs` atualizados (o `kit:update` move o marcador, mas o
  CHANGELOG não é entregue e fica congelado na versão da instalação). Teste de
  suíte não alcança a tag; o workflow `release.yml` roda no push de `v*` e exige
  tag = marcador = seção própria no CHANGELOG.

## [0.32.5] - 2026-09-08

### Corrigido
- **O marcador de versão volta a acompanhar a release.** A v0.32.4 saiu com
  `config/kit.php` ainda em `0.32.3`: toda instalação dela se reportava uma versão
  atrás, e o `kit:update` seguinte re-ofereceria como novidade um diff já aplicado.
  Nenhum arquivo de código faltou na tag — só o marcador.

## [0.32.4] - 2026-09-08

### Corrigido
- **O botão "Voltar ao topo" deixa de sair sem CSS nos painéis** e o kit passa a
  acompanhar o markup do `filament-cards` 1.1.0, com os testes `VoltarAoTopoCssTest`
  e `CardsCssTest` cobrindo as duas folhas.

## [0.32.3] - 2026-09-08

### Corrigido
- **O destino depois do cadastro passa a ser decidido pelo mesmo critério do login.** Quem se
  cadastrava podia cair num **403** logo depois de um cadastro que funcionou. A sequência é banal e
  não envolve nenhuma sessão de administrador: um visitante abre `/admin`, o middleware do painel o
  manda ao login e grava o endereço pretendido na sessão, e só depois ele clica no link do convite
  que recebeu. O cadastro do Filament termina em `redirect()->intended()` sem olhar quem é a conta,
  então entregava a conta nova no painel que ela não acessa. O kit já havia endurecido isso para o
  **login**, em `DestinoAposLogin::urlPara()`, e a assimetria passou batida: agora a resposta de
  cadastro passa pelo mesmo decisor. Vale para os dois pontos de entrada (`/app/register` e
  `/cadastro`), para os dois modos (convite e registro aberto) e com a chave `KIT_LOGIN_UNIFICADO`
  ligada **ou desligada** — o 403 foi medido nas duas configurações, ou seja, é anterior à feature
  de login unificado e não regressão dela. Um endereço pretendido que **é** de painel acessível
  continua sendo honrado. Ver `wikis/specs/fix/destino-apos-cadastro/`.

### Alterado
- **O primeiro acesso de uma conta criada pelo cadastro deixa de ficar sem painel no log de
  acesso.** Como o destino agora passa por `DestinoAposLogin::urlPara()`, o carimbo de painel que
  já existia para o login vale também para o cadastro (com a página única ligada). Os insights de
  "acessos por painel" e o stat de logins do dia param de contar esse acesso como sem painel.

## [0.32.2] - 2026-09-07

### Adicionado
- **O `kit:update` passa a entregar o `.env.example`.** Ele é arquivo de **sugestão**, não
  configuração: o que roda é o `.env`, que nunca entrou nem entra na lista de caminhos do kit. Fora
  da lista, o exemplo congelava na versão da instalação — a v0.31.0 acrescentou
  `KIT_LOGIN_UNIFICADO` e quem atualizou nunca soube que a chave existia. E seis casos de
  `tests/Kit` afirmam o conteúdo dele, num diretório que **é** entregue: a instalação recebia o
  teste da chave nova sem receber a linha que ele exige. Como o `kit:update` não commita nada, a
  linha entra como qualquer outro arquivo modificado, com o menu de aplicar ou pular — quem
  acrescentou chave própria revisa o diff antes de aceitar, como já faz com o `config/kit.php`.
  A asserção que proibia o arquivo (`MysqlNoDockerTest` CT-23) travava duas coisas onde só uma é
  o mecanismo: quem carrega o `COMPOSE_PROJECT_NAME` de uma instalação é o `.env`, que continua
  proibido na lista. CT-15 e CT-22 seguem garantindo que as duas fontes do nome concordam.

### Alterado
- **Três decisões desta rodada viraram rule de projeto** em `.ai/rules/`, para o próximo agente ou
  pessoa não redescobri-las: painel de teste se registra pelo `PanelRegistry` e não pela facade;
  asserção sobre a seção do topo do CHANGELOG expira sozinha; e página de auth servida fora do
  painel resolve o painel da conta antes de qualquer operação do vendor que consulte
  `canAccessPanel()`. As três nasceram de defeito medido, não de preferência.
## [0.32.1] - 2026-09-07

### Corrigido
- **As suítes que leem o README e o site do kit passam a ser puladas fora da árvore do kit.** O
  `kit:update` não entrega esses arquivos: `docs/` é o site do kit e é `export-ignore` (não existe
  no projeto instalado), e o README passa a ser do projeto no `create-project` — a lista
  `KitUpdate::CAMINHOS_DO_KIT` só traz `wikis/README.md`. Como `tests/Kit` **é** entregue, toda
  atualização que mexesse em texto documentado instalava o código novo, instalava o teste novo e
  não instalava nenhum dos dois documentos: a instalação ficava vermelha acusando o projeto por
  documentação que é do kit. Medido numa v0.30.1 → v0.32.0, quatro casos em vermelho. A sentinela é
  `naArvoreDoKit()` (o padrão que a rede de documentação já usava), aplicada **por caso** — os
  casos que leem arquivo entregue (`.env.example`, `CHANGELOG.md`, `wikis/`, `app/`, `config/`)
  continuam rodando em toda instalação, e onde um caso mistura os dois a sentinela fica no meio do
  corpo para não apagar a metade que É entregue.
- **O caso do bit de execução do `deploy_docker_local.sh` também é pulado fora da árvore do kit.**
  Ele afirma `100755` no índice do git, que é propriedade do repositório do kit: numa instalação de
  Windows o `git init` que o `kit:update` pede nasce com `core.filemode=false` e o `git add -A`
  grava `100644` — o caso reprovava sempre, sem defeito nenhum do projeto.
- **A auditoria estática passou a cobrir todas as suítes de documentação.** O CT-10 de
  `tests/Kit/RedeDeDocumentacaoTest.php` exigia a sentinela de dois arquivos escritos à mão;
  agora ele a exige de toda suíte devolvida por `suitesDeDocumentacao()`, que descobre sozinha
  quem lê a documentação. Foi a ausência dessa varredura que deixou dez arquivos nascerem sem
  sentinela.

- **A organização atravessa a volta do cadastro para o login.** Quem chegava em
  `/cadastro?org={slug}` e clicava em "faça login" caía num `/login` sem organização: sem o link
  de volta ao cadastro e sem pista do motivo. Duas metades do mesmo defeito — o `mount()` da tela
  de login do painel redirecionava com `route('login')` puro, e o `loginAction()` do Filament monta
  `getLoginUrl()` sem query nenhuma. Medido na instalação de validação com multi-organização.
- **O `helperText` do toggle "Aceita cadastro público" deixa de escrever a URL à mão.** Ele
  prometia `/app/register?org={slug}` numa instalação onde o endereço público passou a ser
  `/cadastro?org={slug}`; agora sai de `RegistroAberto::urlDoCadastro()`, que conhece a chave.
- **`composer test` deixa de arrastar a suíte de navegador.** O script rodava `php artisan test`
  sem escopo e o `phpunit.xml` não define `defaultTestSuite`: entravam `Browser` e
  `BrowserTenancy`, que exigem `npm run build` e um navegador. Medido nas instalações de
  validação: não terminou em 2h20 numa e em 40 min na outra, sem imprimir uma linha. Agora roda
  `Unit,Feature,Kit,Tenancy`; `composer test:browser` continua separado, como já era o desenho.
## [0.32.0] - 2026-09-07

### Adicionado
- **A escolha de painel do login unificado lista os painéis registrados, não uma lista fixa.** Um
  `PanelProvider` que a aplicação registre depois da instalação aparece sozinho na escolha e na
  boas-vindas, sem editar arquivo do kit. Rótulo e ícone de cada cartão passam a sair da **mesma
  fonte** que alimenta o Panel Switch (`App\Support\Paineis`), com os mesmos fallbacks do pacote —
  o cartão do `/app` deixa de dizer "Painel do negócio" e passa a dizer o nome da aplicação.
- **`/cadastro` e `/esqueci-minha-senha`**, sem prefixo de painel, quando a página única de login
  está ligada. As rotas dos painéis redirecionam para elas preservando a query (o `?token=` de um
  convite antigo continua valendo), e a chave desligada devolve tudo às rotas dos painéis. A
  redefinição de senha (o link do e-mail) e a verificação de e-mail continuam por painel.

### Corrigido
- **O link "Cadastre-se" da tela de login não leva mais a uma recusa em instalação com
  multi-organização.** Ele exige `?org={slug}` de uma organização ativa que aceitou cadastro
  público; sem organização resolvível o link **não aparece**, e quando aparece carrega o `?org=`.
  Antes ele aparecia sempre que o registro estava ligado e apontava para `/app/register` sem a
  organização — toda visita terminava em "Convite inválido ou expirado". Vale também com a página
  única desligada: o defeito é anterior a ela.
- **Título da página e breadcrumb das organizações deixam de aparecer em minúsculas.** O
  `TenantResource` punha o rótulo configurado em `mb_strtolower()` desde que o modo multi-tenant
  nasceu; enquanto o Title Case do Filament esteve ligado, ele recapitalizava por cima. Ao
  desligarmos o Title Case (v0.16, porque `ucwords` capitaliza preposição — "Agentes **De** IA"),
  toda instalação passou a exibir "organizações" no `<h1>`, na aba do navegador e no breadcrumb
  das quatro páginas do recurso, enquanto o menu seguia certo. Agora o rótulo sai **como foi
  configurado** — "Entidades" continua "Entidades", "Unidades de Negócio" continua "Unidades de
  Negócio". A tela de criação passa a se chamar "Criar Organização", igual aos demais cadastros
  do kit.

### Alterado
- **A página de configurações responde em `/admin/configuracoes-da-aplicacao`**, o nome que ela já
  exibia no menu e no título. O endereço antigo (`/admin/configuracoes-do-kit`) responde 301 para o
  novo, então favoritos continuam funcionando.
- **Listagem de organizações: a visão geral abre a tela, a tabela vem em seguida e os três widgets
  de detalhe passam para baixo dela.** Antes os quatro ficavam empilhados acima da tabela, que só
  aparecia depois de rolar. Nada muda no que os widgets mostram. Wiki:
  `wikis/specs/feat/entidades-widgets-ordem-e-titulo/`.

## [0.31.0] - 2026-09-05

### Adicionado
- **Página única de login (`/login`) para os três painéis, opcional e desligada por default.**
  `KIT_LOGIN_UNIFICADO=true` (ou o toggle "Unificar o login em /login" na aba Login das
  configurações, que vale na hora) faz `/admin/login`, `/infra/login` e `/app/login` levarem a
  `/login`. Depois de entrar, quem acessa **um** painel vai direto para ele (ou para a URL que
  tinha pedido); quem acessa **mais de um** escolhe em `/login/painel`, uma tela com os mesmos
  cartões da boas-vindas — só os painéis acessíveis. Quem não acessa nenhum é recusado como hoje.
  O login social segue a mesma regra de destino; 2FA, lock screen, registro por convite e reset de
  senha continuam funcionando (todos chegam ao login do painel, que leva a `/login`). O Panel
  Switch não tem modo página — por isso os cartões (ADR-01). O log de acesso recebe o painel em
  que a pessoa **de fato** entrou (direto, pela URL pretendida ou pelo cartão clicado), e não o
  painel default que dá tema à página única — os widgets de acessos por painel continuam certos.
  **Atenção**: SSO externo (SAML, OIDC corporativo) ainda não é pré-configurado e não passa pela
  regra de destino; ver a página de docs. Wiki: `wikis/specs/feat/login-unificado/`.

### Corrigido
- **`kit:update` passa a entregar `database/settings`.** As migrations de Settings (sete até
  aqui) nunca estiveram em `CAMINHOS_DO_KIT`: quem atualiza recebia a propriedade nova no
  `ConfiguracoesDoKit` e a tela quebrava sem a linha no banco. A varredura do `KitUpdateTest`
  passa a olhar o diretório.

## [0.30.1] - 2026-09-05

### Corrigido
- **`kit:update` lê a lista de caminhos da versão destino — diretório novo chega na primeira
  rodada.** A lista que filtra o diff era só a constante da classe em execução, que é a da
  instalação (a versão antiga). Caminho que entrou na lista depois dela ficava para a segunda
  rodada — três vezes (0.9.1-0.9.3, 0.9.8, 0.23.0), e na terceira o projeto ficou **sem boot**
  entre as rodadas: `IdentidadeDoKit.php` chegou e a view que ele renderiza
  (`resources/views/svg`) não. Agora o comando lê `KitUpdate.php` da tag destino (`git show`),
  extrai a constante e filtra pela **união** das duas listas; o aviso "rode o comando de novo"
  só aparece quando essa leitura falhou. **Alcance**: vale para instalação que já tem esta
  versão; quem atualiza **de** uma versão anterior ainda roda a classe antiga na primeira rodada
  e passa pela segunda uma vez, com o comando que o aviso imprime.
  Wiki: `wikis/specs/fix/kit-update-lista-do-destino/`.

## [0.30.0] - 2026-09-05

### Segurança
- **O `admin_app` não alcança mais quem governa a instalação.** No painel `/app`, quem tem papel de
  instalação — `master_global`, `admin`, `infra`, ou qualquer papel de painel sem tenancy — deixa de
  existir para o administrador da organização: não aparece na lista de usuários, na busca ⌘K nem
  no badge, e a URL direta responde 404. Antes, como o `TenantsSeeder` vincula o `master_global` a
  toda organização, o `admin_app` abria a ficha dele e podia trocar a senha. A edição é negada
  também por resposta de autorização, independente da query, com `warning` no canal
  `autenticacao`. Consequência: quem é `admin_app` numa organização **e** `admin` da instalação
  some da própria listagem no `/app` — administra-se pelo `/admin`. A definição de "papel de
  instalação" é a mesma de `canAccessPanel()` (`roles.painel` ≠ `app`, no contexto global), não uma
  lista de nomes.

### Corrigido
- **A busca ⌘K abria fora da tela — em toda instalação, desde sempre.** O overlay do
  `wezlo/filament-search-spotlight` é uma blade com 66 utilitárias Tailwind, e a CSS que o
  Filament publica não tem nenhuma: o painel abria com `position: fixed` sem `inset-0`, a
  1.800 px do topo, sem fundo e sem `z-index` — para quem olha, "nada acontece". O kit não tem
  tema Tailwind compilado de propósito (os painéis funcionam sem `npm run build`), então a
  solução é a mesma do hub em cartões: `resources/css/filament/spotlight.css`, escrito à mão e
  registrado por `FilamentAsset`. **Quem já instalou**: `php artisan kit:update` traz o arquivo
  e o publicado; nada mais a rodar.
- **`kit:update` não entregava CSS nenhum do kit.** `resources/css/filament` e `public/css/kit`
  não estavam em `CAMINHOS_DO_KIT` — `kit.css` (cores dos plugins) e `cards.css` (hub em
  cartões) nunca chegaram a projeto atualizado. Os dois diretórios entraram, e a varredura de
  `KitUpdateTest` passa a olhar CSS.
- **O teste da busca ⌘K (F-45) ficava verde com o defeito.** `assertVisible` não considera
  posição fora da viewport. Agora ele mede a geometria do overlay aberto (`fixed`, `top 0`,
  `z-index`, fundo, campo na tela) nos dois temas, e uma guarda nova lê a blade do pacote e
  reprova se ela emitir classe que o CSS do kit não declara — é o que acusa um upgrade.
- **`composer test:kit` voltou a rodar em `--parallel`.** Um `use DateTimeInterface;` sem efeito em
  `InsightsDasOrganizacoesTest` (arquivo sem namespace) emitia aviso que o carregador do Pest
  converte em exceção — a suíte `Tenancy` inteira não subia.

## [0.29.0] - 2026-09-04

### Adicionado
- **Login social configurável por painel.** Cada provedor pode ser liberado separadamente em `/admin`, `/app` e `/infra`; o botão, a barreira HTTP e o destino do fluxo respeitam o painel de origem. Lista vazia preserva o comportamento anterior e significa todos os painéis.
- **Insights das organizações.** A listagem recebe visão geral, usuários únicos por organização, acessos por painel e timeline de alterações; a visualização de uma organização recebe números próprios e últimos acessos. O log de autenticação passa a registrar o painel em coluna aditiva e nullable.
- **Stat de logins de hoje.** O widget "Usuários e acesso" ganha a sexta caixa, com histórico dos últimos sete dias dentro do próprio stat.

### Corrigido
- **Organizações sem acesso elegível permanecem visíveis com zero no breakdown.** O quality gate encontrou um `INNER JOIN` e um teste que codificavam a omissão como comportamento esperado; o teste passou a exigir zero e a consulta usa `LEFT JOIN` com agregado condicional.

### Alterado
- **O login social termina no painel de origem.** Entradas iniciadas no `/admin` ou `/infra` não são mais redirecionadas obrigatoriamente ao `/app`; a autorização normal de cada painel continua sendo a barreira final.
## [0.28.0] - 2026-09-04

### Adicionado
- **Badge de contagem em TODO Resource escrito no kit, nos três painéis — e agora é invariante,
  não hábito.** `RoleResource` (Papéis) e `ComposerReleasePackageResource` estavam de fora, e não
  por decisão: nada reprovava a ausência. `tests/Kit/BadgeDeNavegacaoTest.php` passa a varrer
  `getResources()` dos três painéis, filtrar o namespace `App\Filament` e **reprovar com o FQCN**
  de quem devolver badge nulo — medido: comentar o trait num resource deixa o caso vermelho
  nomeando a classe. Resource de pacote de terceiro fica fora do escopo, e há caso de teste
  guardando essa fronteira: sem ele, alguém "conserta" a varredura incluindo `vendor/`, nove
  classes intocáveis ficam vermelhas e a reação provável é desligar o enforço inteiro.
  A contagem continua saindo de `getEloquentQuery()`, nunca de `getModel()::count()` — é isso que
  impede o badge do `/app` de somar uma organização na outra, com caso de teste na suíte
  `Tenancy` provando os dois sentidos (3 na Acme, 1 na Globex) e outro provando que registro
  excluído por soft delete não conta.
  **A armadilha que isso desenterrou não tem teste e é fatal**: `RoleResource` usa
  `PluginEssentials\Concerns\Resource\HasNavigation`, que declara os **três** métodos de badge,
  e dois traits com o mesmo método é erro de **compilação** — a aplicação inteira para de bootar,
  `php artisan about` incluído. A resolução são três `insteadof`, registrada em
  `.ai/rules/filament-resources.md` com a mensagem de erro transcrita, porque nenhuma assertion
  alcança um fatal: o processo morre antes de o Pest carregar.

### Alterado
- **O zero passa a aparecer no badge, em cinza.** Até aqui `BadgeContagemNavegacao` devolvia `null`
  quando a contagem era zero, com o argumento — legítimo — de que "um `0` cinza em todo item só
  polui o menu". O efeito colateral não tinha sido previsto: **badge ausente não distingue "está
  vazio" de "o badge quebrou"**. Alguém olhou "Convites" sem badge, com a tabela em zero, e
  concluiu que a feature não existia. A concessão é a cor: zero em `gray`, contagem maior que zero
  na cor default do Filament. Vale para os **oito** resources que já usavam o trait, nos três
  painéis — numa instalação recém-criada quase todo item passa a exibir `0`.
- **"Configurações do kit" passa a "Configurações da aplicação" em tudo que o usuário lê.** Depois
  de instalado, o kit é a procedência do projeto, não o produto — quem abre `/admin` vê o sistema
  dele. Mudou o título e o rótulo de menu da tela, o cabeçalho da seção no `kit:info`, o item
  "Identidade e e-mail" do resumo de customização e as duas páginas de documentação.
  **Nada de identificador mudou**: as classes, o slug `/admin/configuracoes-do-kit`, a permission
  `View:ConfiguracoesDoKit` e o grupo `kit` da tabela de settings continuam iguais — renomeá-los
  quebraria instalação já existente (permission semeada no banco, links salvos) sem entregar nada
  a quem usa. A aba **Kit** dentro da tela também fica: ali procedência é o assunto correto.

## [0.27.1] - 2026-09-03

### Corrigido
- **O gate `composer filament:check` voltou a passar, e com ele o `composer test`.** A regra
  `deprecated-test-methods` do FilaCheck reprovava dois asserts depreciados em
  `tests/Tenancy/PapeisPorOrganizacaoTest.php` (`assertHasActionErrors()` e
  `assertHasNoActionErrors()`, agora `assertHasFormErrors()` e `assertHasNoFormErrors()`). O
  `composer test` roda o gate **antes** da suíte, então ele saía vermelho sem chegar a executar
  um teste — em qualquer instalação, desde a v0.26.0. Os dois datasets do CT-13 continuam
  provando os dois sentidos da trava de painel no convite em massa. FilaCheck: 17 de 17.

## [0.27.0] - 2026-09-03

### Adicionado
- **`deploy_docker_local.sh`: atualizar a stack Docker na máquina que a hospeda.** Roda no host
  dos containers, não na máquina de desenvolvimento, e faz a sequência inteira numa chamada:
  `git pull`, rebuild da imagem, `--profile app up -d`, migrations (com retry, porque `up -d`
  retorna antes do php-fpm aceitar `exec`), `optimize:clear`, health check em `/up` e sonda TCP do
  Reverb. A saída é duplicada em `storage/logs/deploy_docker_local.log`, sem cores quando não é
  tty. **O rebuild vem depois do pull** porque a imagem do profile `app` é self-contained — o
  código é assado nela, e rebuild antes reassa o código velho, subindo verde sem entregar a
  evolução. E como o rebuild recria `reverb` e `pulse`, que estão no mesmo profile, não há comando
  de restart à parte. `--recreate` acrescenta `--force-recreate`, necessário quando o `.env` mudou:
  o Compose lê o `env_file` na **criação** do container, então um container já existente mantém os
  valores antigos — o script avisa quando o `.env.example` muda no pull. Documentado nos dois
  READMEs, na seção Docker.

## [0.26.0] - 2026-09-02

### Adicionado
- **MySQL ganhou container no `docker-compose.yml`.** O `kit:install` oferece três bancos e um
  deles não tinha container — a própria opção dizia "traga o seu servidor". Agora
  `docker compose up -d mysql redis` sobe o servidor, com healthcheck e volume próprios. É o
  **único banco em profile**, porque a instalação escolhe um banco só: sem profile, toda
  instalação subiria Postgres e MySQL juntos. Nomear os serviços liga o profile do MySQL e
  restringe a subida ao que foi nomeado, então o Postgres do profile padrão não sobe.
- **Os containers passaram a levar o nome do seu projeto.** O prefixo vem de
  `COMPOSE_PROJECT_NAME` no `.env`, que o `kit:install` grava com o nome que você escolheu
  (`minha-app-pgsql-1` em vez de `starter-kit-pgsql`). Sem a chave vale `starter-kit`, como antes.
  Projeto já instalado recebe a chave rodando `php artisan kit:install --custom` — o `kit:update`
  não mexe em `.env`.

### Alterado
- **Os onze `container_name:` saíram do `docker-compose.yml`.** É o que permite o prefixo acima:
  `container_name` fixo ignora o `COMPOSE_PROJECT_NAME`. Sem eles o Compose nomeia
  `<projeto>-<serviço>-<índice>`, então **todo container ganhou o sufixo `-1`**, inclusive em
  quem não customizou nada. Nenhum teste, doc ou código referenciava container por nome; quem
  tiver atalho com `docker logs starter-kit-app` precisa ajustar.
- **O profile `app` deixou de fixar o Postgres.** `DB_CONNECTION` e `DB_HOST` dos cinco serviços
  (`app`, `queue`, `scheduler`, `reverb`, `pulse`) passam por `DOCKER_DB_SERVICE`, cujo default é
  `pgsql` — o comportamento anterior, para quem não define nada. Com `DOCKER_DB_SERVICE=mysql` a
  aplicação containerizada fala com o MySQL. Nessa combinação um Postgres sobe ocioso, e é
  proposital: a alternativa foi medida e faz `--profile app up -d` subir a aplicação **sem banco
  nenhum**, sem erro.
- **A senha do MySQL deixou de nascer vazia no `.env`.** A imagem recusa inicializar sem senha de
  root, e o instalador passou a gravar `secret` — o usuário continua `root`. Quem traz o próprio
  servidor ajusta o `.env`, como já faz com um Postgres externo. **Projeto MySQL já instalado**
  tem `DB_PASSWORD=` vazio: ao subir o container, a imagem recusa e diz o que falta, em vez de
  subir com uma senha que a aplicação não conhece. Preencha `DB_PASSWORD` antes do primeiro
  `docker compose up -d mysql redis`.
- **O MySQL publica a porta do host por `FORWARD_MYSQL_PORT`** (default 3306), e não pelo
  `FORWARD_DB_PORT` do Postgres: no profile `app` com MySQL os dois bancos sobem juntos, e uma
  variável só faria os dois disputarem a mesma porta.

## [0.25.0] - 2026-09-02

### Adicionado
- **A organização escolhe uma cor da paleta do Filament**, como o settings do kit já permitia
  para a instalação. A tela `/admin/organizacoes` ganha o `Select` com a mesma lista de 16 cores
  (`CustomizadorDaInstalacao::CORES`), ao lado da cor livre em hexadecimal que já existia — e com
  a mesma precedência: o hexadecimal vence quando preenchido; hexadecimal inválido cai para a
  paleta; paleta que não existe cai para a cor da aplicação, sem derrubar o painel. A regra é uma
  só, `CorPrimaria::resolver()`, para o kit e para a organização. Coluna nova
  `tenants.cor_primaria_nome` (migration; nasce nula, a feature é inerte até alguém escolher).
- **`php artisan kit:info`** mostra como o projeto foi customizado, num lugar só: as cinco respostas
  da instalação, as 44 configurações do kit com os valores **vigentes** (segredos como
  "definida/vazia", e-mail do administrador mascarado, senha nunca exibida), qual fonte está valendo
  — o banco de `/admin/configuracoes-do-kit` ou o `.env` — e a lista curta de onde os dois discordam,
  que só aparece quando discordam. É **somente leitura**: aponta o comando ou a tela que muda cada
  coisa, e funciona **antes do primeiro `migrate`** (o que depende de banco sai como "indisponível",
  em vez de derrubar o comando).

### Corrigido
- **Conta indisponível não pode mais ser personificada.** `User::canBeImpersonated()` só olhava se
  o alvo era `master_global`, então um administrador entrava, pela lista de usuários do `/admin`,
  **como** uma conta inativa, pendente de aprovação ou excluída — as três que o kit recusa no
  login por senha, no login social e no middleware do painel. A pessoa desativada via o aviso
  "procure o administrador"; o administrador entrava por ela. A régua passou a ser a mesma de
  `canAccessPanel()`. A conta excluída, em particular, estava protegida apenas pelo default de
  `filament-impersonate.allow_soft_deleted` — config do pacote que o kit nunca publicou e que um
  `.env` reabriria.

## [0.24.0] - 2026-09-02

### Adicionado
- **Site de documentação em GitHub Pages**: <https://gsferro.github.io/filament-starter-kit-easy/>.
  A documentação que vivia nos dois READMEs — mais de duas mil linhas cada — virou 44 páginas
  navegáveis, com busca, em cinco grupos (começar, autenticação, recursos, operação, referência) e
  nos dois idiomas. Construído pelo **Jekyll embutido do Pages**, sem workflow de Actions: editar o
  markdown em `docs/` e commitar na `main` publica.
- **`docs/` é `export-ignore`**: o site é material do kit e **não** vai para o projeto que nasce do
  `create-project`, mesmo critério já aplicado a `/wikis/specs` e `/.github`.

### Alterado
- **Os dois READMEs encolheram de ~2.500 para 363 linhas** e passaram a ser a apresentação do
  pacote: identidade, instalação, capturas, os três painéis, requisitos, Docker, solução de
  problemas e licença — mais uma tabela de links para o site. **O README não esvaziou de propósito**:
  é o que o Packagist mostra, e quem descobre o kit por lá nunca vê o site.
- **`php artisan kit:update` passa a listar as versões da v0.23.0 em diante.** O kit passou de
  quarenta tags e o menu listava todas. **Só o menu é cortado**: a resolução da versão de origem
  continua vendo a lista inteira, senão um projeto parado numa versão antiga perderia a referência e
  o diff passaria a acusar as edições do próprio usuário. `--tag` continua aceitando qualquer versão.

### Corrigido
- **`config('kit.version')` voltou a acompanhar a versão publicada.** As v0.23.0 e v0.23.1 saíram
  com `0.22.5` na chave — e `kit:update` usa essa chave como versão de ORIGEM padrão, então um
  projeto nascido da 0.23.x se via um passo atrás do que era. Quem instalou uma dessas pode passar
  `--from=0.23.1` na primeira atualização.
- **Seis divergências entre `README.md` e `README.en.md`**, todas pré-existentes e todas omissões no
  inglês: o provedor anti-robô padrão (já corrigido na 0.23.0), o motivo de uma conta existente não
  consumir convite pelo login social (decisão de segurança), a nota de que as `wikis/specs` do kit
  são `export-ignore`, a convenção de `getTabs()`, o retorno do bloqueio de sessão também por login
  social, e o parágrafo que explica que "provedor padrão" não significa proteção ativa.

## [0.23.1] - 2026-09-01

### Corrigido
- **`kit:update` não entregava a view da arte do login, e o projeto atualizado quebrava.** A v0.23.0
  transformou a arte num Blade (`resources/views/svg/arte-do-login.blade.php`) e entregou o
  `IdentidadeDoKit` que o consome — mas `resources/views/svg` não estava em
  `KitUpdate::CAMINHOS_DO_KIT`. Quem rodou `php artisan kit:update` recebeu
  `View [svg.arte-do-login] not found` no primeiro `composer dev`. **Atualize para esta versão e rode
  `php artisan kit:update` de novo**; se preferir resolver na hora, o arquivo pode ser copiado do
  repositório do kit para `resources/views/svg/arte-do-login.blade.php`.
- **`resources/views/auth` também estava fora da lista** — defeito mais antigo, achado na mesma
  varredura: a tela de conta indisponível (`auth.conta-indisponivel`) nunca chegava a quem atualiza.
- **A varredura que deveria ter impedido isso olhava só `app` e `database/*`.** `resources/views`
  entrou nela (menos `vendor/`, que é publicado por pacote), então diretório de view novo passa a
  reprovar o teste em vez de quebrar na máquina de quem atualiza. Verificado por mutação.

## [0.23.0] - 2026-09-01

### Alterado
- **A arte padrão das telas de autenticação exibe o NOME DA APLICAÇÃO.** Ela trazia duas linhas
  fixas (`starter-kit-easy` e `Laravel 13 · Filament 5 · pronto para uso`), então toda instalação
  nascia com o nome do kit na tela de login mesmo depois de o `kit:install` trocar o `APP_NAME`.
  O SVG deixou de ser arquivo e virou a view `svg.arte-do-login`: `IdentidadeDoKit::arteDoLogin()`
  devolve um data URI com `config('app.name')` dentro, lido a cada render. A segunda linha saiu.
  **Quem enviou a própria arte nas configurações continua com ela** — a precedência não mudou.
- **`public/images/auth/login.svg` foi REMOVIDO**, e com ele `public/images/`. Um projeto que
  tenha substituído esse arquivo à mão perde a customização ao atualizar: o caminho para trocar a
  arte passa a ser o campo `arte_do_login` em `/admin/configuracoes-do-kit`.
- **`IdentidadeDoKit::ARTE_PADRAO` deixou de existir.** Quem a referenciava eram apenas a própria
  classe e dois testes.
- **`art/login.png` passou a ser gerada pelo `kit:arte`.** Era a única captura de tela de
  autenticação fora do comando, e a primeira imagem dos dois READMEs.

### Adicionado
- **Capturas reais do desafio anti-robô nos READMEs**, uma por provedor (Cloudflare Turnstile e
  Google reCAPTCHA v3), lado a lado na seção "Proteção anti-robô". Elas mostram a diferença que
  decide a escolha: o Turnstile pede um clique, o v3 só deixa um emblema no canto. Os cenários
  que as geram leem a chave do site do ambiente (`KIT_ART_TURNSTILE_SITE_KEY`,
  `KIT_ART_RECAPTCHA_V3_SITE_KEY`) e **se pulam sozinhos** quando ela não existe — nenhuma chave
  entra no repositório, e `composer art` continua funcionando para quem clona o kit.

### Corrigido
- **O `README.en.md` anunciava o reCAPTCHA v2 como provedor padrão.** O padrão é o v3
  (`config/kit.php` → `kit.login.anti_robo.provedor`). O `README.md` já estava certo.

## [0.22.5] - 2026-09-01

### Alterado
- **O toggle "Aplicar também em ambiente local" só aparece na tela com `APP_ENV=local`.** Fora
  dali ele era um interruptor sem efeito — quem consulta `kit.login.anti_robo.local` é
  `ConfiguracaoDoLogin::antiRobo()`, e só quando `app()->isLocal()`. Interruptor inerte na tela é
  pior que ausente: quem o vê supõe que mexer nele muda alguma coisa. **O valor gravado não é
  tocado** — quem ligou o toggle numa máquina local e subiu o mesmo banco para produção continua
  com `true` no banco, e continua sem efeito lá.

## [0.22.4] - 2026-09-01

### Alterado
- **Removida toda menção ao nome de uma organização real** nos exemplos: o
  `KIT_LOGIN_RODAPE` dos dois READMEs, a URL de exemplo do provedor OAuth nos requisitos, a
  fixture do teste de Markdown do rodapé e citações em wikis. Substituído por `Acme` e
  `exemplo.test`, o padrão que o resto do kit já usa. Nenhum comportamento muda.
- **As citações literais do `filament/blueprint` nas wikis viraram referência mais paráfrase.**
  O pacote é pago e a licença não permite redistribuir o conteúdo; o repositório é público.
  A norma continua auditável: cada item cita arquivo e seção da fonte, sem reproduzir o texto.

## [0.22.3] - 2026-09-01

### Corrigido
- **`composer test:kit` quebrava em projeto recém-instalado.** O `tests/Pest.php` ligava o Test
  Impact Analysis do Pest 5 incondicionalmente, e o TIA diffa contra um branch — sem `.git` ele
  estoura `MissingDependency: The [Tia mode] feature requires [git]`. Como `composer create-project`
  não cria repositório, toda instalação nova batia nisso na PRIMEIRA vez que rodasse a suíte, e a
  mensagem que chegava era `WorkerCrashedException` do paratest, que não diz o motivo. O TIA agora
  só liga com `.git` presente. Medido nas duas instalações de verificação: sem git, 1512 casos da
  suíte `Kit` passam; com git, o TIA continua ligado como antes.

## [0.22.2] - 2026-09-01

### Corrigido
- **O provedor anti-robô padrão não chegava em instalação nova.** A v0.22.0 trocou o default para
  `recaptcha_v3` em `config/kit.php`, mas o `.env.example` fixava `KIT_ANTI_ROBO_PROVEDOR=recaptcha_v2`
  — e `env()` vence o default do config, então toda instalação nascia com o v2 e a mudança era
  inócua. Achado na instalação de verificação da v0.22.1, com `php artisan config:show`.
  Nada muda em quem já instalou: o `.env` existente manda, e a escolha gravada nas settings vence
  os dois.

## [0.22.1] - 2026-09-01

### Alterado
- **Dependências atualizadas** (Dependabot, PRs #47 a #51), com a suíte `Kit`+`Tenancy` verde
  (1753) sobre elas: `laravel/framework` 13.26.1 → 13.29.0, `tapp/filament-auditing` 4.0.9 → 4.1.1,
  `shuvroroy/filament-spatie-laravel-health` 3.3.1 → 3.3.3, `brimham/filament-backup-monitor`
  0.1.6 → 0.1.7 e, em dev, `laravel/boost` 2.5.5 → 2.7.0. Só `composer.lock` mudou.

## [0.22.0] - 2026-08-31

### Adicionado
- **Proteção anti-robô sobre o pacote `ddr/filament-captcha`**, com **reCAPTCHA v3** como quarto
  provedor (`recaptcha_v3`, invisível, por pontuação) ao lado de reCAPTCHA v2, Turnstile e hCaptcha.
  O kit embrulha o pacote com o que ele não tem: decisão de aparecer vinda das Settings
  (`App\Support\GerenciadorAntiRobo` lê `kit.login.anti_robo.*` por request), **falha fechada**
  e log no canal `autenticacao` (`App\Support\VerificacaoAntiRobo`), reset do widget após cada
  verificação e tema escuro nas 4 views publicadas. `CampoAntiRobo` virou subclasse do `Captcha`
  do pacote — as três telas de auth não mudaram. Wiki `adotar-ddr-filament-captcha`.
- **Pontuação mínima do reCAPTCHA v3** editável: `login_anti_robo_pontuacao_minima` nas Settings
  (campo visível só com o v3), `KIT_ANTI_ROBO_PONTUACAO_MINIMA` no `.env` (default 0,5).
- **Opt-in para ambiente local** (`KIT_ANTI_ROBO_LOCAL` / toggle "Aplicar também em ambiente
  local"): com `APP_ENV=local` o desafio fica desligado por default — chave de produção não aceita
  `localhost` e o campo obrigatório ficaria impreenchível. `app()->isLocal()` decide.

### Alterado
- **O valor do provedor `recaptcha` virou `recaptcha_v2`** (nome do driver no pacote). A migration
  de settings `2026_08_31_100000` converte o valor gravado; rode `php artisan migrate`. No `.env`,
  troque `KIT_ANTI_ROBO_PROVEDOR=recaptcha` por `recaptcha_v2` — o valor antigo é tratado como
  desconhecido (proteção desligada, com aviso no log). As env vars próprias do pacote
  (`CAPTCHA_DRIVER`, `RECAPTCHA_V2_SITEKEY`, ...) são ignoradas de propósito.

### Removido
- `resources/views/filament/forms/components/campo-anti-robo.blade.php` — substituída pelas views
  publicadas em `resources/views/vendor/filament-captcha/drivers/`.

### Corrigido
- **`composer create-project` avisava "Class OrganizacaoComMidia ... does not comply with psr-4
  autoloading standard".** A fixture estava declarada como classe nomeada no fim de
  `tests/Tenancy/MigracaoDeMidiaPrivadaTest.php` — arquivo Pest sem namespace, dentro do mapa
  PSR-4 `Tests\` → `tests/`. Movida para `tests/Tenancy/Fixtures/OrganizacaoComMidia.php` com o
  namespace que o caminho exige. Só aviso, nada quebrava; mas é a primeira linha que quem instala
  o kit lê depois do `Generating optimized autoload files`.

### Segurança
Achados de uma rodada da skill `filament-security-audit` do **Filament Blueprint** sobre `app/`,
`config/`, `routes/` e os três painéis. Wiki `travas-de-escalada-de-papeis`.

- **Auto-promoção a `master_global` pela tela de papéis (Critical, explorável).** O teto de escalada
  casa o administrador da instalação por **nome**, e a mesma tela edita nome e exclui registro: com
  `Update:Role` — que o papel `admin` tem, porque recebe a matriz inteira do painel — bastava
  renomear `master_global` para outra coisa e depois renomear o próprio papel. `RolePolicy` passa a
  guardar o registro (é ela que toda Action do Filament consulta) e o campo `name` recusa o nome
  reservado, com caixa e espaços normalizados — o `unique` é case-insensitive em MySQL e sensível
  em SQLite.
- **Cunhagem de papel de outro painel (High, explorável).** O editor expõe o Select de painel e a
  matriz dos três, e a concessão só barrava pelo nome: um `admin` criava papel `painel = infra` e o
  atribuía a si mesmo. Quem não é `master_global` passa a conceder apenas papel **sem painel**, do
  **painel de negócio** (o `->default()`) ou de painel que ele **próprio acessa**. A trava é na
  escrita, nos dois métodos que os três caminhos de concessão já consumiam — nenhuma tela mudou.
  Fecha também `admin_app` concedendo papel de `/admin`.
- **BulkAction não consultava a policy do registro.** `BulkAction` pergunta só o verbo `*Any` e
  ignora a policy de cada registro selecionado sem `authorizeIndividualRecords()`
  (`Concerns/CanBeAuthorized.php:252-266`): a exclusão em massa apagava o papel do administrador da
  instalação com `RolePolicy::delete()` fechado, e o teste de exclusão individual estava verde.
  Fechado nos dois Resources, com varredura em `tests/Kit/AderenciaAoBlueprintTest.php` que reprova
  `BulkAction::make()` sem a declaração.
- **Convite consumido sem consentimento no login social (Medium, explorável).** O `?token=` entra
  pela rota GET pública do `redirecionar()`, sem CSRF — com SSO silencioso do provedor o convite era
  aceito **sem clique da vítima** (o `state` do Socialite protege o callback, não o início do
  fluxo). E o aceite rodava **antes** da barreira de conta indisponível, então conta desativada ou
  excluída queimava o convite sem entrar. Conta **existente** deixa de consumir convite nesse
  caminho; o aceite fica na tela autenticada **Convites recebidos**, que exige o dono e pede
  confirmação. Conta **nova** por convite não mudou.
- **Link de confirmação de vínculo social reutilizável por 30 minutos (Low).** `ValidateSignature`
  confere assinatura e expiração, nunca unicidade, e `VinculoSocial::vincular()` é `firstOrCreate` —
  o reuso não deixava rastro. Uso único por `Cache::add()` atômico, com TTL igual ao da assinatura.
- **`ImportadorDoKit` consulta a policy do model por linha**, no contexto da organização e com o
  operador da importação (`imports.user_id`): o `Importer` do Filament roda sem policy, e
  `Import:Projeto` abria a Action sem autorizar criar ou alterar cada linha.
- **`->strictAuthorization()` nos três painéis** — falta de policy passa a lançar em vez de liberar.
- **`RestrictsFileUploadsToSchemaComponents` em `DefinirSenhaPorEmail`**, que não tem campo de
  upload — fecha o canal `_startUpload` do Livewire.

### Adicionado
- **Abas de recorte nas listagens de usuários e convites**, nos painéis `/admin` e `/app` — nível
  (a) do estudo `advanced-tables`, entregue com o mecanismo nativo (`getTabs()`), sem pacote e sem
  tabela. Usuários ganham "Todos" e "Pendentes de aprovação", esta com badge contado pela query do
  Resource (no `/app` ele carrega o recorte de organização). Convites ganham "Todos", "Pendentes" e
  "Aceitos". O recorte tem **uma** definição, compartilhada com o filtro que já existia, e um caso
  de teste reprova quem escrever a query de novo dentro do `getTabs()`. `/infra/ai-runs` fica de
  fora de propósito. Wiki `abas-nas-listagens`.
- **Captura de tela da proteção anti-robô** no README (`art/admin-anti-robo.png`), gerada pelo
  `composer art`. É a seção das configurações, e não o widget na tela de login: **todo provedor
  marca a própria chave de teste** — o Google desenha um banner vermelho sobre o widget e a
  Cloudflare uma faixa embaixo, medido nos dois —, e captura de README com aviso de erro ensina a
  coisa errada.

### Alterado
- **O provedor anti-robô padrão passou de `recaptcha_v2` para `recaptcha_v3`** — uma vez ligado, é o
  que não pede clique de quem entra. **Isto não liga nada**: o padrão só diz qual provedor vale se
  alguém habilitar a proteção E gravar as duas chaves; ela continua nascendo desligada, e sem as
  chaves segue desligada mesmo com o toggle ligado. Instalação existente não muda — o valor já
  gravado nas settings vence o default.
- **`wikis/specs/` não vai mais no pacote distribuído.** `git archive` respeitava só `.github`,
  `CHANGELOG.md` e `.styleci.yml`, então quem instalava por `create-project` recebia 250 arquivos
  com as ADRs das features que construíram o próprio kit — e a skill `feature-wiki` manda varrer
  essa pasta antes de escrever a primeira wiki do projeto. É a decisão que `KitUpdate::CAMINHOS_DO_KIT`
  já tomava do outro lado (ele entrega os documentos de topo de `wikis/` um a um e nunca a `specs/`);
  agora os dois lados concordam. `wikis/*.md` continua no dist.

### Corrigido
- **`ofertaPara()` entrega o convite na organização que promete.** Com o painel bootado, o Filament
  carimba o `tenant_id` do registro com a organização corrente e descarta o valor passado
  (`Resources\Resource\Concerns\BelongsToTenant::observeTenancyModelCreation()` faz
  `associate($tenant)` sem checar se a coluna já veio preenchida). O comportamento é **do vendor e
  fail-safe** — dentro do `/app` um payload forjado não cria registro de outra organização —, e o
  modo de falha era vermelho **longe da causa**: "o registro da Globex apareceu na listagem da Acme",
  que se lê como vazamento. `CarimboDeOrganizacaoTest` mede o comportamento direto e a rule de testes
  nomeia a armadilha. Wiki `convite-carimba-organizacao-corrente`.

## [0.21.1] - 2026-08-26
Correções que a validação de instalação (8 instalações reais, terminal + navegador) e o uso real do
`bp:off` expuseram. Nenhuma muda API; todas fecham uma fresta de instalação ou de sincronia.

### Corrigido
- **`kit:install --force` não recriava o SQLite no Windows — e o resumo mentia sobre o login.**
  `File::delete()` tinha o retorno ignorado; no Windows arquivo aberto não se apaga, e o boot do kit
  JÁ abre o SQLite (`ConfiguracoesDoKit::aplicarNaConfig()` lê a tabela de settings no
  `KitServiceProvider`). O `--force` seguia migrando o banco VELHO: o admin antigo sobrevivia e o
  resumo imprimia "Login inicial: {credencial nova}", uma credencial que não existia. No Linux o
  `unlink` funciona com handle aberto, e por isso o CI (Ubuntu) nunca viu. `App\Support\BancoSqlite`
  desconecta a conexão antes de apagar e **falha alto** com a causa quando o arquivo sobrevive — as
  duas formas do problema no Windows tratadas (o `unlink` recusar; o `unlink` "passar" e o
  `file_put_contents` seguinte dar `Permission denied`). Guarda em `tests/Kit/BancoSqliteTest.php`.
- **`composer bp:off` deixava o `composer.lock` defasado.** `composer remove` grava o `content-hash`
  do lock a partir do `composer.json` daquele instante, e o `bp:off` fazia o `remove` ANTES do
  `config --unset repositories.filament` — que edita o json sem tocar o lock. Ordem invertida
  (`unset` → `remove`), e `BlueprintForaDoPacoteTest` ganhou o caso "lock em sincronia com o json"
  via `composer validate`.

### Segurança
- **O e-mail da conta do Filament Blueprint foi redigido** na transcrição do requisito em
  `wikis/specs/feat/auditoria-de-seguranca/.../00-requisito.md`. A chave já estava redigida; o
  e-mail, não — e identificador de conta é metade de uma credencial, num arquivo versionado e
  público. Confirmado no mesmo passo que nada do Blueprint viaja para quem instala o kit: sem o
  pacote, sem `vendor/filament/blueprint`, sem `auth.json`, sem o repositório privado nas 8
  instalações reais.

### Adicionado
- **`wikis/specs/feat/aderencia-ao-blueprint/.../06-matriz-de-instalacoes.md`** — a matriz das 8
  instalações (4 padrão, 4 tenancy), cada uma por um caminho de opt-in diferente, verificada em
  terminal e navegador. Registra a divisão de prova (o navegador prova render/console/cor; gravação
  é camada de aplicação) e por que o submit de formulário não foi pelo Playwright MCP — limitação do
  combo `artisan serve` + MCP, não do kit.

## [0.21.0] - 2026-08-26
Auditoria de aderencia total ao Filament Blueprint — as 23 referencias de planejamento traduzidas
em 43 normas verificaveis, o kit medido contra cada uma, e o que a medicao achou corrigido.

### Segurança
- **Dez policies do kit para modelos de VENDOR nunca eram consultadas.** O Laravel descobre policy
  por convencao so para `App\Models\*`; para `Tapp\FilamentAuditing\Models\Audit` ele procura
  `Tapp\...\Models\Policies\AuditPolicy`, nao acha, e `Gate::getPolicyFor()` devolve `null`. As
  `App\Policies\*Policy` de Audit, MailLog, QueueMonitor, AuthenticationLog, Exception,
  ComposerReleasePackageSnapshot, CommandRecord e AiRun existiam, o Shield gerava as permissoes, a
  checkbox aparecia em `/admin/shield/roles` — e nada decidia. Medido com controle, um teste por
  caso: **oito indices abriam com `ViewAny:X` revogada** (200) enquanto `/admin/users`, modelo do
  kit, fechava (403). Qualquer `infra` via auditoria, e-mails, filas, logins e excecoes com essas
  permissoes desmarcadas; qualquer `admin` via excecoes e onboarding. A barreira real era so
  `canAccessPanel()`. Mais duas do onboarding, registradas pelo proprio pacote com `return true` em
  tudo. Correcao: `App\Support\PoliciesDeVendor`, dez `Gate::policy()` explicitos no boot — e NAO o
  `enforcePolicies()` do Shield, que le `getResources()` memoizado por `once()` e deixaria os outros
  paineis sem registro em silencio.
- **`AiRunResource::canAccess()` sobrescrito so com o gate `ver-ai-tasks`**, sem
  `parent::canAccess()`. `CanAuthorizeResourceAccess::authorizeResourceAccess()` chama
  `canAccess()`, entao a policy nunca era consultada para o indice — o F-01 da v0.20.0 em outra roupa.
- **O resource do Composer Release vinha do vendor com `$shouldSkipAuthorization = true`**, e
  `HasAuthorization::getAuthorizationResponse()` devolve `allow()` antes de olhar a policy. O
  comentario do kit dizia "ali nao havia lacuna". Havia. Agora e subclasse do kit com a flag
  desligada E a pagina propria — a pagina do vendor aponta `$resource` para a classe do vendor, e e
  ela que autoriza.
- **`ProjetoResource` falhava aberto sem organizacao corrente.** Confiava no escopo global de
  `BelongsToTenant`, que por desenho nao aplica `where` nenhum sem tenant. Medido numa instalacao
  real com o demo: sem tenant, 4 de 4 projetos de duas organizacoes; `UserResource` e
  `ConviteResource` do mesmo painel devolviam 0. Em request de painel o middleware sempre identifica
  a organizacao — o alcance era job, comando, busca sem contexto. Agora os tres resources do `/app`
  falam a mesma lingua (`whereRaw('1 = 0')`).
- **`PermissaoDaTela::permite()` passa a falhar FECHADO quando a chave nao resolve.** Era `true`
  declarado. O mapa do Shield e `once()` por processo; qualquer provider que o toque antes do
  `SetUpPanel` congela o mapa no painel errado e toda pagina com o trait abria sem consultar nada.
  Em request real nao acontece (medido via Playwright: 403); fora dele acontecia. Fechar custa zero.

### Adicionado
- **Quatro sweeps de teste que nao existiam** — e a ausencia deles e o que explica os achados:
  Pages e Widgets tinham sweep (100% de cobertura); Resources nao (cinco sem teste negativo, dez
  policies mortas). `PermissoesDeResourcesTest` (47 casos: ancora de populacao, policy registrada
  por modelo, indice abre com permissao, fecha sem), `EscopoFailClosedTest` (todo resource do `/app`
  vazio sem tenant), `PermissaoDaTelaTest`, `AderenciaAoBlueprintTest` (varredura textual pelas
  normas do v5). Mutacao verificada em cada correcao — remover o registro das policies derruba 19.
- **Testes de validacao com dataset, de acoes e de filtros** para o que a auditoria achou sem
  cobertura: `AgenteIaResource` (zero linhas de teste ate aqui), 6 dos 7 filtros de tabela, a acao
  `recusar` nunca executada pela tela, `CreateConvite` e `CreateUser` do `/app` com dataset nomeado.
- **`.ai/rules/policies.md`** (policy de vendor precisa de `Gate::policy()`),
  **`.ai/rules/resources.md`** (resource do `/app` fecha sem organizacao), e a varredura textual em
  `filament.md`. Duas emendas em `filament.md`: Resource entra no enforco "nasce com a permissao
  consultada", e acesso a tela (`canAccess`) e separado de autorizacao de acao
  (`get*AuthorizationResponse`).
- **Secao "Pacote novo com Resource: a policy precisa ser registrada"** nos dois READMEs.
- **Wiki `aderencia-ao-blueprint`** com a norma extraida (43 itens com origem), o comparativo
  norma a norma com evidencia `arquivo:linha`, e a lista de 37 divergencias de documentacao.

### Alterado
- **Aderencia ao Blueprint nos formularios e tabelas**: seis `ignoreRecord: true` removidos (o
  v4+ ignora o registro corrente por default — `CanBeValidated.php:34`); `->integer()` em
  `mail_port` e `paginacao_padrao`; `->sortable()` na coluna de data dos papeis; `assertFormSet`
  (depreciado) trocado por `assertSchemaStateSet`.
- **37 divergencias entre o que os READMEs afirmavam e o que o kit faz**, corrigidas nos dois
  idiomas: 10 chaves `KIT_*` lidas pela config e ausentes da documentacao (`KIT_HUB`, as 4
  `KIT_TABELA_*`, as 4 `KIT_TENANCY*`, `KIT_COR_PRIMARIA_HEX`); flags de `kit:install`, `kit:admin`,
  `kit:tenancy` e `kit:update` nao documentadas; "4 comandos kit" (sao 7), "48 migrations" (54),
  "20 widgets" (24), "quatro abas" na tela de configuracoes (sao seis), "quatro papeis" com tabela
  de cinco; o bloco Windows/sem-TTY inteiro que nao existia em ingles; e o hub de cartoes, uma
  feature completa sem secao. `KIT_ADMIN_NAME` e `KIT_REPOSITORY` entram no `.env.example`.

### Notas de qualidade
- **Duas instalacoes reais do pacote publicado** em `TESTES KIT/` (`padrao` e `tenancy` com demo),
  servidor HTTP e sessao real via Playwright. Os cinco paineis/rotas de saude respondem 200; a
  fronteira de organizacao segura em HTTP (`/app/padrao` para quem nao pertence = 404); revogar
  `View:Pulse` fecha com 403 na sessao viva.
- **Dois falsos achados meus, retirados com a medicao**: "Pulse nao fecha" era o `once()` do Shield
  congelado pela minha propria sonda em processo unico; "`@laravel/multiplex` nao esta no
  package.json" e "`general.md` fora do indice" eram erros do sub-agente de documentacao. E um
  falso PASS: o comparativo dizia "nenhum achado exploravel em request HTTP" — estava errado, porque
  a medicao parou em "falta teste" sem escrever o teste. O teste escrito achou o achado.
- **O `kit:tenancy` recusa sem `.git`** — e o `create-project` nao cria um. E deliberado e
  documentado (o comando imprime o `git init` a fazer), mas fica registrado: e o primeiro tropeço
  de quem liga a tenancy no dia 1.

## [0.20.0] - 2026-08-25
Auditoria de seguranca com o catalogo do Filament Blueprint, e duas travas que a aplicacao
acreditava ter e nao tinha.

### Corrigido
- **A negacao de exclusao de usuario e de convite no `/app` nao negava nada.** Os dois resources
  sobrescreviam `canDelete()` e `canDeleteAny()`, e no Filament v5 esses metodos sao INVOLUCROS que
  leem a resposta (`HasAuthorization.php:154-162`): quem decide a acao chama a resposta direto —
  `Pages/Page.php:313` para a `DeleteAction`, `:329` para a `DeleteBulkAction`. Buscar chamadores de
  `canDelete()` em `vendor/filament/filament/src/` devolve ZERO linhas. O que impedia a exclusao era
  ausencia de SUPERFICIE (nenhuma `DeleteAction` registrada), e o gerador do Filament inclui uma por
  default. A negacao passou para `getDeleteAuthorizationResponse()` e
  `getDeleteAnyAuthorizationResponse()`, com mensagem em vez de 403 mudo — e NAO na policy, que e
  global e proibiria tambem o `/admin`, onde excluir usuario e legitimo.
- **O docblock do `EditUser` INSTRUIA o proximo mantenedor a confiar na trava inexistente**
  ("a trava de verdade e `UserResource::canDelete()`"). Ha varredura em todo o `app/` guardando
  contra a volta da frase.
- **A rota publica `/` expunha o RPC de upload do Livewire a visitante anonimo.** `BoasVindas` e
  servida sem `auth` (o `panel:app` boota o painel, nao autentica) e herda `InteractsWithSchemas`
  pela cadeia ate `BasePage`, o que expoe `_startUpload`/`_finishUpload`. A pagina nao tem campo de
  upload nenhum: o canal existia sem destino legitimo. `RestrictsFileUploadsToSchemaComponents`
  fecha, e `ConvitesRecebidos` recebe o mesmo por defesa em profundidade.

### Adicionado
- **`wikis/specs/feat/auditoria-de-seguranca/travas-de-exclusao-e-upload-anonimo/`** com o relatorio
  no formato que a skill do Blueprint especifica (§1 a §5): os 21 checks com `Finding`/`Pass`/`N/A` e
  o motivo de cada um. B (uploads/RCE) e C (XSS) zerados — os campos de upload do kit ja chegam com
  allow-list explicita e SVG recusado, e o unico `{!! !!}` sobre conteudo de usuario ja passa por
  `html_input: escape`.
- **14 casos de teste em `TravaDeExclusaoTest`, `UploadAnonimoTest` e
  `AuditoriaDeSegurancaTenancyTest`**, com mutacao verificada nas seis correcoes.

### Alterado
- **`composer bp:on` / `bp:off`** ganharam uso real nesta rodada: o Blueprint foi instalado, usado e
  desligado, e a guarda de `BlueprintForaDoPacoteTest` reprovou corretamente enquanto ele esteve
  ligado.

### Notas de qualidade
- **A revisao adversarial dos casos achou tres defeitos nos MEUS oraculos**, e o pior deles era o
  caso que eu havia chamado de "o mais importante do conjunto": ele usava o `master_global`, que
  vence por `Gate::before` e mascararia uma negacao plantada na policy.
- **A mutacao provou o que a revisao previu**: na primeira rodada, TRES dos quatro casos de negacao
  ficaram verdes com a correcao removida — sem ator autenticado com a permissao, a policy nega
  sozinha e o caso passa pelo motivo errado.
- **`Filament::getCurrentPanel()` e o cache de permissao do Spatie vazam entre arquivos de teste.**
  Isso fazia a sensibilidade dos casos depender da ordem de execucao, que e o pior tipo de teste
  verde: honesto isolado, mentiroso em conjunto.

## [0.19.11] - 2026-08-25
O que e do repositorio do kit para de viajar no pacote — e o caso do Blueprint mostrou que
"remover na instalacao" tem um limite duro.

### Adicionado
- **Varredura de dependencias em todo push e PR**, no workflow proprio `seguranca.yml`. Ela
  existe porque a integracao do app do Snyk no GitHub so escaneia quando o MANIFESTO muda:
  tres PRs seguidos voltaram `No manifest changes detected` e passaram verdes sem escanear
  nada. Reprova em high e critical, le o `.snyk` por default, e sem o secret `SNYK_TOKEN`
  AVISA e passa — PR de fork e clone novo nao devem ficar vermelhos por configuracao.
- **`kit:install --create-project` apaga o vinculo com o Snyk** (`.snyk` e `seguranca.yml`).
  O `.snyk` nao e configuracao: e o registro de uma decisao deste repositorio, com URL da
  organizacao, ID do projeto e IDs de PR check. O `ignore` que um dia entre ali silencia
  achado por ID — herdar seria herdar uma excecao de seguranca que ninguem do outro lado
  concedeu.
- **`composer bp:on` / `bp:off`** para o `filament/blueprint`, que e pago e vive em
  repositorio privado. O estado commitado e sempre "desligado", e
  `tests/Kit/BlueprintForaDoPacoteTest.php` reprova se o pacote, o repositorio privado ou o
  lock escaparem. Com o Blueprint ligado local esses casos ficam VERMELHOS de proposito: sao
  o lembrete de rodar `bp:off` antes de commitar.

### Alterado
- **A varredura saiu do `ci.yml` para workflow proprio.** Assim o instalador apaga UM ARQUIVO
  em vez de operar dentro de um YAML que o usuario tambem edita.
- **`.snyk`**: o link de PR check vencido deu lugar ao link do PROJETO, que nao expira, mais a
  distincao que custou uma ida e volta — o ID do projeto NAO vai no bloco `ignore`; la vai o
  ID do ACHADO. E o aviso de preferir `snyk ignore --id=...` a editar o bloco a mao, porque a
  indentacao errada do `- '*':` faz o scan ignorar o arquivo EM SILENCIO.

### Corrigido
- **Nada disso serviria para o Blueprint, e o desenho mudou por causa da medicao.**
  `composer create-project` instala `require-dev` por DEFAULT (o proprio `--help` diz
  "enabled by default") e resolve tudo ANTES do `post-create-project-cmd`. Com o Blueprint no
  `composer.json` ou no `composer.lock` publicados, quem nao tem licenca leva 403 na resolucao
  e o kit fica NAO-INSTALAVEL — o gancho que limparia nunca roda. Arquivo inerte sai no
  gancho; dependencia privada nunca pode estar no estado commitado.
- **Dois defeitos nos meus proprios oraculos, ambos achados por mutacao.** O caso que guarda o
  `composer.json` passava a explicacao como segundo argumento de `toContain(mixed ...$needles)`
  — que e VARIADICO e nao aceita mensagem —, entao a frase virou um needle que nunca existe e o
  `not` passava sempre: caso verde medindo nada, e a mutacao (flag no `setup`) continuou verde.
  E a guarda do Blueprint lia o TEXTO BRUTO do `composer.json` procurando
  `packages.filamentphp.com`, reprovando por causa da URL dentro do proprio script `bp:on`.
- **O flag `--create-project` foi para o script `setup` por engano**, porque
  `kit:install --ansi` aparece duas vezes no `composer.json` e a primeira e a do `setup` — que
  roda em clone do KIT e apagaria o `.snyk` da propria fonte. Ha caso de teste guardando os
  dois scripts.

## [0.19.10] - 2026-08-25
A tela de boas-vindas entra na galeria dos READMEs, e duas rules ganham a emenda que a
rodada anterior tornou necessaria.

### Adicionado
- **`art/boas-vindas.png` na galeria dos dois READMEs**, com thumb clicavel. A captura mostra a
  rota `/` como ela e: os tres cartoes de painel, o que o `kit:install` personalizou, e a config
  do kit — sem nenhum segredo, que e exatamente o que a wiki daquela tela prometeu.
- **A captura `boas-vindas` entrou na allowlist de `KitArte`**, entao ela e publicada e nao
  apenas gerada. Arquivo nao declarado continua sendo reportado e nunca publicado.

### Corrigido
- **A captura `admin-papeis-import-export` voltou a passar.** Ela estourava
  `Timeout 45000ms exceeded` tentando clicar na aba do painel `/app`:
  `[role="tab"]:has-text("Painel /app")` nao tem seletor estavel, e `text=` e ambiguo com o
  select "Acesso ao painel" — ambiguidade que o comentario do proprio teste ja documentava.
  Agora ela mira o papel `admin`, cujas 126 permissoes vivem na aba que abre sozinha: nenhum
  clique em aba, e a imagem mostra caixas MARCADAS em vez de uma secao `/admin` vazia.

### Alterado
- **`.ai/rules/settings.md`**: "chave lida no boot nao pode virar Settings" ganhou a metade que
  faltava — ela PODE, com um decisor por request na frente, e o padrao tem tres partes
  (estender o middleware existente, aplicar SEMPRE e decidir dentro, provar por `route:list`).
  A referencia e `ExigirEmailVerificado`, da v0.19.8.
- **`.ai/rules/pages.md`**: o par de casos de teste para campo de segredo virou TRIO. O terceiro
  — gravar e ler de volta do banco — e o que faltava, e a falta dele deixou passar um
  `client_secret` que nunca gravava: a closure era `fn (?string $estado)`, e o Filament resolve
  parametro de closure por NOME. Os dois primeiros casos passavam por construcao.
- **Tres contradicoes de documentacao no proprio codigo**, todas criadas pela v0.19.8 e nenhuma
  detectada por teste: um comentario datava a mudanca na "v0.20", versao que nunca existiu (e
  v0.19.8), e outros dois diziam "ao contrario de `registro_verificar_email`, estas chaves PODEM
  ser editadas" — falso desde que ela mesma passou a ser editavel. O contraste real e outro:
  estas nunca precisaram de decisor.

## [0.19.9] - 2026-08-25
Login social com mais provedores — e a extracao da abstracao que a entrega do Google
deliberadamente NAO fez.
### Adicionado
- **Tres provedores de login social novos: GitHub, LinkedIn e X.** Cada um com o seu
  interruptor, todos DESLIGADOS por default, cada um ligado individualmente. Ligar um nao liga
  os outros, e desligar um nao derruba os outros. Os campos de credencial de cada provedor vivem
  numa secao propria da aba "Login" em `/admin/configuracoes-do-kit`, e **aparecem quando o
  interruptor daquele provedor e ligado**.
- **`App\Support\ProvedorSocial`, um enum — a abstracao que o ADR-10 da wiki do Google mandou
  esperar.** Aquele ADR recusou toda abstracao com um provedor so e escreveu o criterio de
  reabertura: "enum de um caso e abstracao sem segundo caso. Quando o GitHub (ou outro) entrar, a
  decisao de extrair se toma com DOIS casos na mao — feita com um, ela adivinha a forma."
  Com quatro na mao, a forma que eles revelam **nao** e a que se adivinharia com um. O redirect,
  o botao e o predicado de disponibilidade sao IDENTICOS em todos — nao precisavam de abstracao
  nenhuma. O que varia, e radicalmente, e **como cada provedor prova que o e-mail esta
  verificado**. Uma interface desenhada em cima do Google teria abstraido os tres primeiros e
  deixado de fora o unico que precisava.
  Dai um enum com `emailVerificado()` e sem `redirect()`. E uma regra que elimina toda tabela de
  mapeamento: o `value` de cada caso e ao mesmo tempo o nome do driver do Socialite, o segmento
  da URL, a chave em `config/services.php` e a chave em `config/kit.php`.
- **A conferencia de e-mail verificado, provedor por provedor**, com `file:line` do vendor no
  ADR-03 da wiki:
  | Provedor | Como o kit prova |
  |---|---|
  | Google | `email_verified` no payload bruto |
  | LinkedIn | `email_verified` do userinfo OpenID — dai o driver `linkedin-openid`, e nao o `linkedin` legado, que nao informa verificacao nenhuma |
  | X | o X so devolve `confirmed_email`, entao a PRESENCA do e-mail e a prova |
  | GitHub | o Socialite sobrescreve o e-mail com a entrada `primary` + `verified`, ou com nada — a presenca e a prova |
  O GitHub parecia o caso que precisava de trabalho, e nao precisava — a primeira versao desta
  entrega escreveu ~85 linhas para refazer a consulta a `/user/emails`, sobre uma leitura ERRADA
  do vendor. A linha 48 do `GithubProvider` e uma atribuicao INCONDICIONAL: o e-mail e
  sobrescrito com a entrada `primary && verified` ou com `null`, tanto no catch quanto quando
  nada casa. Entao e-mail preenchido JA significa verificado, e nulo cai na barreira de
  `email_ausente`. A chamada foi removida: o kit nao chama API de provedor nenhuma.
  O que a garantia do GitHub depende e do escopo `user:email` — default do driver, e a chave
  `scopes` da config SOMA em vez de substituir. Essa invariante e enforcada por CASO DE TESTE, e
  nao por codigo em execucao: um `in_array` em `getApprovedScopes()` no runtime dependeria de o
  GitHub sempre devolver `scope` na resposta do token, e se essa suposicao estivesse errada o
  login do GitHub morreria inteiro. Invariante de configuracao se guarda com teste, nao com
  indisponibilidade.

  | GitHub | o kit **refaz** a consulta a `/user/emails` e exige `primary` + `verified` |
  O GitHub e o caso que precisou de trabalho: o Socialite consulta `/user/emails`, escolhe a
  entrada `primary && verified` e **descarta a evidencia**, guardando so a string do endereco. E
  se aquela consulta falhar, ele engole o erro e deixa no lugar o e-mail do PERFIL PUBLICO. Ou
  seja, "e-mail nao vazio" nao e prova de verificacao: e prova de que ou verificou, ou falhou — e
  de fora os dois casos sao identicos. Uma requisicao HTTP a mais por login iguala a garantia
  dele a dos outros. API do GitHub fora = login recusado, com o motivo no log.
- **Uma unica rota para os quatro**, `/auth/{provedor}/{redirect,callback}`, decisao que o
  ADR-10 havia recusado pelo custo de validar o parametro contra uma lista branca. Com
  **implicit enum binding** o parametro se valida sozinho: segmento fora do enum responde **404**
  sem nem chegar ao controller, e a lista branca e o proprio enum. As URIs literais nao mudaram —
  `/auth/google/callback` continua igual, e nenhuma URI cadastrada em console de provedor precisa
  ser tocada.
### Corrigido
- **O `client_secret` do Google estava cifrado so na IDA.** Defeito anterior a esta entrega,
  achado ao seguir a instrucao "imite o campo do Google" — imitar literalmente teria replicado o
  problema em tres segredos novos.
  A migration original semeava com `addEncrypted`, mas `ConfiguracoesDoKit::encrypted()` nao
  listava a chave. E e essa lista, via `SettingsConfig::isEncrypted()`, que decide nas DUAS
  direcoes: `SettingsMapper::fetchProperties()` decifra na leitura e `save()` cifra na gravacao.
  Com o nome fora da lista, os dois se omitiam, e o resultado tinha duas caras:
  1. instalacao nova com o segredo no `.env` — gravado cifrado, **lido como ciphertext**,
     `filled()` verdadeiro, botao no ar, e o OAuth falhando no Google com credencial invalida;
  2. depois de um salvamento pela tela — regravado em **texto claro**, contrariando por escrito o
     `helperText` do campo, o comentario da migration e a Project Rule de `app/Filament/Admin/Pages/**`.
  Ninguem viu porque `Crypto::encrypt(null)` devolve `null`, e o segredo e `null` em toda
  instalacao de desenvolvimento e em toda a suite de testes: **o defeito so existe quando ha
  valor**. Os dois casos que cobriam o campo verificavam o HTML e a sobrevivencia do valor —
  nenhum verificava que o gravado era criptograma.
  **E ha um terceiro sintoma, achado na revisao adversarial dos casos de teste, que e o pior dos
  tres**: `AuditarConfiguracoesDoKit` decide se mascara um valor com
  `in_array($propriedade, ConfiguracoesDoKit::encrypted(), true)`. Entao desde a v0.19.2 toda
  gravacao do segredo do Google pela tela escreveu o valor **em claro** nas colunas
  `old_values`/`new_values` da tabela `audits` — e a tela de auditoria exibe essas colunas para
  leitura. Uma lista, tres consumidores; nenhum dos tres foi escrito pensando nos outros.
  Uma migration mascara o que ja esta gravado, preservando a linha da trilha (apaga-la destruiria
  a auditoria para consertar um vazamento) e **avisando no log** que o `GOOGLE_CLIENT_SECRET`
  precisa ser **ROTACIONADO** — mascarar a trilha nao desfaz o fato de o valor ter estado
  legivel. Os dois READMEs tem o aviso e o passo que so o operador pode dar.
  `encrypted()` passa a listar os quatro segredos, e a migration de settings desta entrega
  **normaliza** o valor do Google que ja estava gravado: tenta decifrar, e se estourar `DecryptException` era

  `encrypted()` passa a listar os quatro segredos, e a migration desta entrega **normaliza** o
  valor do Google que ja estava gravado: tenta decifrar, e se estourar `DecryptException` era
  texto claro e e cifrado agora. Sem essa normalizacao, o conserto da lista faria o
  `catch (Throwable)` do provider engolir a leitura do GRUPO INTEIRO — a instalacao voltaria ao
  `.env` em silencio, perdendo TODAS as configuracoes da tela.
- **A senha de SMTP e o `client_secret` do Google eram impossiveis de gravar pela tela.**
  Pre-existente: v0.19.0 para a senha, v0.19.2 para o segredo. A closure de `->dehydrated()` era
  `fn (?string $estado)`, e o Filament resolve dependencia de closure por NOME do parametro
  (`schemas/src/Components/Component.php:87-98`); nome desconhecido com tipo escalar nao resolve
  para nada (`support/src/Concerns/EvaluatesClosures.php:143-160`). A closure recebia `null`,
  `filled(null)` era `false` SEMPRE, e a chave nunca chegava ao save. Corrigido renomeando o
  parametro para `$state`.
  O que deixou isso passar merece registro, porque e sobre a FORMA do par de testes que a rule
  `.ai/rules/pages.md` pede: "o segredo nao aparece no HTML" e "o segredo sobrevive a um save que
  nao o tocou" **afirmam os dois o que NAO acontece**, e um `dehydrated` sempre-falso satisfaz os
  dois. Dois casos de ausencia nao fazem um par. Faltava o terceiro — campo PREENCHIDO grava — e
  ele entrou agora, para a senha de SMTP e para os quatro provedores.
- **A conta criada por login social nascia sem `email_verified_at`.** O callback so cria conta
  depois de o provedor PROVAR que o endereco esta verificado; deixar a coluna nula prende a pessoa
  numa tela de "verifique seu e-mail" no instante seguinte a um OAuth bem-sucedido — a mesma prova
  duas vezes, a segunda por e-mail. `Convite::aceitar()` ja gravava a coluna pelo mesmo argumento,
  e o `config/kit.php` promete por escrito que quem vem de convite nunca e afetado. Login social
  tem prova igual ou melhor.

### Fora desta entrega, com ADR
- **Facebook** — nao expoe nenhum sinal de e-mail verificado. O `verified` que o provider pede e
  de nivel de CONTA, legado, e ausente na Graph v23.0 que ele usa; o caminho OIDC/Limited Login
  devolve claims sem `email_verified`. Aceita-lo faria o nivel de garantia do login depender de
  QUAL BOTAO a pessoa clicou — e com o registro do kit fechado, o caminho principal e justamente
  o casamento com conta existente, que e o lado perigoso do e-mail nao verificado. ADR-05.
- **Discord** — nao e driver do Socialite. A documentacao oficial suporta Facebook, X, LinkedIn,
  Google, GitHub, GitLab, Bitbucket e Slack; o resto vem do catalogo comunitario. Entraria com
  uma dependencia nova mais um listener de evento. ADR-04.
  As duas ausencias estao documentadas nos dois READMEs com **o que faltaria** para incluir cada
  uma. Ausencia sem explicacao escrita e indistinguivel de esquecimento.
### Documentacao
- Os dois READMEs ganham, por provedor: onde criar o app OAuth, qual URI de redirecionamento
  cadastrar, o que pedir no console (o produto OpenID no LinkedIn, os escopos no X) e o que
  acontece quando o provedor nao devolve e-mail verificado. Mais o roteiro do proximo provedor —
  quatro passos, e **nenhum arquivo de logica muda**.
- `.env.example` com as chaves dos tres provedores novos, vazias, cada bloco dizendo onde criar o
  app e como a verificacao e conferida ali.
- Wiki completa em `wikis/specs/feat/mais-provedores-sociais/mais-provedores-sociais/`: nove
  ADRs, os casos derivados do requisito por agente independente da implementacao, e a tabela das
  **oito premissas do plano que o `vendor/` contradisse** antes de virar codigo — duas delas
  mudando o escopo da entrega.

## [0.19.8] - 2026-08-25
### Adicionado
- **A exigencia de e-mail validado no `/app` voltou a ser editavel na tela**, em
  `/admin/configuracoes-do-kit` -> aba Registro, e agora com efeito no **request seguinte** em vez
  de no proximo deploy. Paga a divida declarada na 0.19.1 (Blocker QA-01 da wiki
  `registro-e-aprovacao`), onde o toggle foi removido porque gravava sem fazer efeito.
  O motivo de antes era real e nao era ordem de boot apenas: o Filament fixa o middleware de
  e-mail verificado no **array da rota** no momento do registro
  (`vendor/filament/filament/src/Pages/Concerns/HasRoutes.php:91`), e array de rota registrada nao
  e reavaliado por request — nem Closure em `isRequired` resolvia, porque quem avalia e o registro
  da rota.
  O conserto nao combate o array fixo: muda **o que esta fixado nele**. O painel aplica a
  exigencia SEMPRE e declara a classe do kit em `emailVerifiedMiddlewareName()`, entao a rota passa
  a guardar um *decisor* em vez de uma *decisao*. `App\Http\Middleware\ExigirEmailVerificado`
  herda o `EnsureEmailIsVerified` do Laravel — que ja trata quem nao implementa `MustVerifyEmail`,
  o 403 para quem espera JSON e a URL pretendida — e acrescenta uma guarda de duas linhas.
  `KIT_REGISTRO_VERIFICAR_EMAIL` continua existindo como semeador e plano B, como as outras 24
  propriedades do Settings.
### Alterado
- **A tela de confirmacao de e-mail do `/app` passa a existir SEMPRE.** E consequencia
  obrigatoria, nao efeito colateral: middleware que decide por request pode redirecionar em
  qualquer request, e destino que so existe com a opcao ligada no boot daria
  `RouteNotFoundException` — um 500 em vez de tela. Quem decide se alguem e levado ate ela e o
  middleware. Nao ha laco de redirecionamento: a rota do prompt nasce de um `Route::get()` direto
  no `routes/web.php` do Filament, nao de `Page::registerRoutes()`, e por isso nao recebe o
  middleware que redireciona para ela.
- **O toggle da exigencia NAO se esconde com o cadastro aberto desligado**, ao contrario do
  vizinho "cadastro nasce pendente". A diferenca e medida: aprovacao de cadastro so significa algo
  com porta aberta, mas a exigencia de e-mail alcanca **todo** usuario do `/app` — venha ele de
  cadastro aberto, de convite ou da tela de usuarios. Esconder o campo produziria o defeito
  espelhado: exigencia ligada e invisivel, sem como desliga-la pela tela.
- **`registro_verificar_email` entrou no `mapaDeConfiguracao()`**, e a assercao de teste que
  guardava a AUSENCIA dela virou positiva. Idem o caso que afirmava que o painel so exigia
  verificacao com a opcao ligada: as duas eram guardioes da divida, e a inversao delas e o
  conserto. O comportamento (quem e barrado, quando) ganhou arquivo proprio em
  `tests/Kit/VerificacaoDeEmailTest.php`.
- **A tela de confirmacao passou a existir no `/app` e continua NAO existindo em `/admin` e
  `/infra`.** O caso que afirmava "em nenhum painel" era o terceiro guardiao da divida e o unico
  que so a suite completa pegou -- o nome do arquivo nao tem relacao com a feature, entao nenhuma
  rodada filtrada o alcancava. O `app` saiu do dataset e ganhou um caso espelhado; `admin` e
  `infra` continuam nele, onde a assercao GANHOU importancia: `MustVerifyEmail` no `User` e
  contrato global, e e ela que impede os dois de passarem a exigir e-mail validado.

- **`/admin` e `/infra` nao mudam**, e agora ha caso de teste provando as duas metades: nenhuma
  rota daqueles paineis carrega o middleware, e com a exigencia LIGADA quem nao validou o e-mail
  entra neles. `App\Models\User implements MustVerifyEmail` e contrato global — o que protege os
  dois e aqueles paineis nao pedirem verificacao.
- **Quem vem de convite continua entrando sem barreira e sem receber e-mail de validacao.**
  `Convite::aceitar()` grava `email_verified_at` de proposito, porque o token ja prova posse do
  endereco. Nada naquele caminho foi tocado.
- **Migration de settings NOVA** (`..._add_registro_verificar_email_to_kit_settings.php`), e nao
  uma linha na que ja rodou: instalacao de terceiro que so roda `migrate` ficaria sem a
  propriedade, e `aplicarNaConfig()` estouraria `MissingSettings` no boot de todo request. O caso
  de teste que refazia "a migration de settings" passou a percorrer **todas** as migrations da
  pasta, em vez de fixar um nome de arquivo.

## [0.19.7] - 2026-08-25
Release de seguranca. Sete das dez telas que o painel `/infra` recebe de PACOTES de terceiro
passam a exigir a permissao especifica delas — a divida declarada na 0.19.4 e nas anteriores
desde a 0.18.10. As tres que sobram ficam declaradas, com o motivo e o `file:line`.
### Corrigido
- **A permissao das telas de pacote do `/infra` existia no banco e no checkbox e nao decidia
  nada.** A repro do requisito era exata: revogar `View:LogsExplorer` do papel `infra` e abrir
  `/infra/logs` respondia **200**. Agora responde 403, e o item sai do menu.
  Fechadas as sete: `HealthCheckResults`, `BackupRunsPage`, `LogsExplorer`,
  `DependencyGraphPage`, `RecycleBin`, `MyProfilePage` e o widget
  `ComposerReleaseOverviewWidget`.
  **A objecao que bloqueava tinha uma metade certa e uma metade incompleta.** ADR-05 da wiki
  `permissoes-de-telas-e-acoes` recusou por dois argumentos: subclassear classe de plugin dispara
  o `LogicException` que `.ai/rules/providers-filament.md` documenta, e a subclasse mudaria a
  chave da permissao (`View:LogsExplorerDoKit`), quebrando o checkbox que ja existe. O primeiro
  segue verdadeiro. O segundo vale **so se a subclasse tiver outro nome**: a chave sai de
  `FilamentShield::getDefaultPermissionKeys()` e o subject vem do `class_basename`, nao do
  namespace. Subclasse chamada `BackupRunsPage` produz `View:BackupRunsPage`.
  E o que ADR-05 nao avaliou: **quatro dos pacotes publicam um callback de autorizacao**, e a Page
  deles decide so por ele. Nenhum registro de plugin precisou mudar nesses quatro.
  | Tela | Barreira antes | Como fechou |
  |---|---|---|
  | `HealthCheckResults` | nenhuma (`isAuthorized()` default `true`) | `FilamentSpatieLaravelHealthPlugin::authorize()` |
  | `RecycleBin` | nenhuma (`isAuthorized()` default `true`) | `RevivePlugin::authorize()` |
  | `LogsExplorer` | `ver-logs` | `canAccessUsing()`, em `&&` com o gate |
  | `DependencyGraphPage` | `auth()->check()` | `canAccessUsing()` |
  | `BackupRunsPage` | nenhuma (sem `canAccess()`) | subclasse do kit; o plugin sai do painel |
  | `MyProfilePage` | nenhuma (sem `canAccess()`) | subclasse do kit, via `->customMyProfilePage()` nos tres paineis |
  | `ComposerReleaseOverviewWidget` | `auth()->check()` | subclasse do kit; `->widget(enabled: false)` no plugin |
  **Os quatro gates que a divida contava como barreira nao discriminavam papel.** `ver-logs`,
  `command-center:access`, `viewPulse` e `ver-ai-tasks` sao definidos como
  `temPapelDoPainel('infra')` (`app/Providers/KitServiceProvider.php:171-174`) — sao equivalentes
  a `canAccessPanel()` neste painel, nao a permissao de tela. O `ver-logs` ficou, em `&&`, porque
  as duas perguntas sao diferentes: uma e o painel, a outra e a tela.
  **Nenhuma chave de permissao nasceu nem morreu**, e isso foi medido no banco antes e depois:
  `admin` 126, `infra` 140, `admin_app` 47, `panel_user` 17, tabela `permissions` com 269 linhas —
  identicos. Nao houve mudanca em `PapeisSeeder`, porque as dez permissoes ja estavam na matriz do
  painel.
- **O widget de releases do Composer podia derrubar o dashboard inteiro.** O `canView()` do pacote
  era `auth()->check()` e nao conferia a tabela `composer_release_package_snapshots`. Numa
  instalacao que ainda nao rodou as migrations do pacote, o `/infra` ficava em branco. O guarda
  entrou em `fonteDeDadosDisponivel()` — e nao em `canView()`, que desligaria a permissao em
  silencio.
### Adicionado
- **`App\Support\PermissaoDaTela`** — o predicado "o usuario corrente tem a permissao desta Page?",
  para tela que vem de pacote e nao aceita `use`. Ele PERGUNTA ao Shield qual e a chave em vez de
  montar `'View:'.class_basename()`: a string montada dependeria de quatro chaves de
  `config/filament-shield.php` que dessincronizam em silencio, e o sintoma seria a tela abrir para
  todos com o diff parecendo correto.
  Nao virou metodo de `App\Support\Paineis` de proposito: `Paineis::mapa()` troca o painel corrente
  e descarta a instancia do Shield a cada volta, e este predicado roda em laco de render.
### Sabido
- **`Commands`, `History` e `RunView`, da Central de comandos, seguem sem permissao por tela** — e
  agora isso esta declarado em codigo, no comentario do plugin, com `file:line`. O pacote tem TRES
  Pages e UM ponto de decisao: as tres chamam o mesmo
  `CommandCenterPlugin::forCurrentPanel()?->canAccess()`, e `canAccess()` invoca o callback com o
  usuario e nada que identifique qual delas perguntou
  (`CommandCenterPlugin.php:81-85,129-142`). A lista de Pages e fixa no `register()` dele (`:176`),
  entao subclassear exigiria nao registrar o plugin — que tambem registra o resource, o cluster e
  os rotulos.
  A barreira das tres continua sendo `config('command-center.enabled')` +
  `command-center:access`, que e papel de painel. `tests/Kit/PermissoesDeTelasTest.php` tem o caso
  que assere a lacuna, e ele fica **vermelho** no dia em que o pacote publicar o setter por Page —
  o sinal e revisar a decisao, nao consertar o teste.
- **O caso que assere a lacuna foi INVERTIDO, nao apagado.** O CT-24 da 0.18.10 afirmava
  `assertSuccessful()` com `View:LogsExplorer` revogada, e o docblock dele dizia por escrito que
  ficaria vermelho no dia em que alguem fechasse a lacuna. Ficou. O oraculo e o mesmo com o sinal
  trocado, e a segunda assercao — a permissao continua existindo na tabela — nao mudou: e ela que
  mantem vermelha a "correcao" errada de por a classe em `pages.exclude` para o checkbox parar de
  mentir.
- **`RunView` nao tem caso proprio**: a rota dela exige um registro de execucao, e forjar um so'
  para provar que uma tela **nao** esta protegida seria arranjo caro para um oraculo que as outras
  duas linhas ja sustentam. Fica como lacuna declarada, nao como cobertura.
- **A anotacao de `BreezyCore::customMyProfilePage()` e insatisfazivel** e ganhou excecao
  documentada no `phpstan.neon`: ela pede
  `class-string<Concerns\Plugin\Pages\MyProfilePage>`, e o prefixo `Pages\` e resolvido relativo ao
  namespace do trait — a classe pedida nao existe. O `use` no topo do arquivo do pacote mostra qual
  era a intencao.

- **O link "Meu perfil" do menu do usuario continua visivel para quem perdeu a permissao.** O item
  e' registrado pelo `BreezyCore` (`BreezyCore.php:110-120`) e nao tem `->visible()`; quem nao tem
  `View:MyProfilePage` ve o link e leva 403 no clique. A barreira existe e funciona -- o que sobra
  e' vazamento de affordance. Sobrescrever exigiria replicar rotulo, URL e avatar em
  `userMenuItems()` nos tres providers. A promessa de F-62 nos READMEs e' sobre o item da BARRA
  LATERAL, e `MyProfilePage::shouldRegisterNavigation()` e' `false` -- ela nunca teve um.

- **A metade "e no checkbox" da divida nao esta testada**, e para Page de `/infra` o checkbox nao
  aparece em `/admin/shield/roles`: as abas de Paginas e Widgets do Shield sao scoped ao painel
  corrente (`EditRole.php:126-131`). Isso e' anterior a esta entrega e e' a mesma lacuna que a
  secao "Sabido" da 0.19.4 nomeia. Fechar exigiria alargar o alcance do formulario -- e a 0.19.4
  registra que, nesse dia, a conta de `oferecidas` em
  `EditRole::permissoesQueOFormularioOferece()` tem de crescer junto.

- **Mutation testing nao rodou**: sem PCOV no ambiente, `--mutate` e inviavel aqui
  (`.ai/rules/testes-browser.md` registra um run abortado apos 35 min com Xdebug). O gate de
  mutantes desta entrega e o PREVISTO no `04`, nao o medido.

## [0.19.6] - 2026-08-25

Teto de tamanho e restricao de formato em todos os cinco campos de upload do kit, com a chave em
`config/kit.php` para quem instala mudar sem tocar em codigo.

### Adicionado

- **Teto de upload configuravel**, valendo para os cinco campos do kit — logo, favicon, arte do
  login e os anexos de Projeto — e para o upload TEMPORARIO do Livewire, alinhados.

  A unidade e **KILOBYTE**, e isso e deliberado: e o que os consumidores recebem (`->maxSize()` do
  Filament e o `max:` do Livewire sao os dois em KB), entao traduzir de MB no meio do caminho so
  criaria um lugar a mais para errar. O valor passa por `NumeroDoEnv`, senao chave vazia daria
  `->maxSize(0)`.

- **SVG e recusado**; os outros formatos de imagem entram, e `.ico` tambem — ver abaixo.

### Corrigido

- **A tela abria e quebrava no ENVIO** (era Blocker). `CanBeValidated::getValidationRules()` faz
  `$rule = $this->evaluate($rule)`
  (`vendor/filament/forms/src/Components/Concerns/CanBeValidated.php:872`), entao regra entregue
  crua a `->rule()` era avaliada como closure do Filament em vez de repassada ao validador:
  *"An attempt was made to evaluate a closure for [SpatieMediaLibraryFileUpload], but [$atributo]
  was unresolvable."*

  Quem pegou foi o par de casos que **envia** de verdade. Nenhum caso de "a tela abre" pegaria — e
  e a regra *uma tela aberta nao e uma tela que grava*, de `.ai/rules/testes.md`, aplicada ao anexo.

- **`.ico` era recusado, e o kit embarca um `.ico`.** Um `.ico` real tem
  `getMimeType() === 'image/vnd.microsoft.icon'`, e a regra `image` do Laravel tem nove extensoes —
  `ico` nao e uma delas. A ADR aceitava a perda com a frase *"favicon moderno e PNG, e e o que o
  kit ja usa"*, escrita a partir do que se esperava encontrar. **O kit serve
  `public/favicon.ico`**: desta vez a conclusao tambem estava errada, nao so o motivo. O achado nao
  saiu de caso de teste — saiu de um `ls public/`.

- **A mensagem de erro do campo era inalcancavel** quando os dois tetos coincidiam: o Livewire
  recusa antes de o formulario existir, e o resultado era `erros=[]` com `gravado=NULL` — no
  navegador, 422 no XHR com erro generico; num teste, indistinguivel de aceito e ignorado. Agora ha
  **1 MB de folga** entre os tetos: pouco acima e recusado pelo CAMPO, com mensagem em portugues;
  muito acima e cortado pelo Livewire. Os dois lados tem caso.

### Sabido

- **`public/favicon.ico` do repositorio tem 0 byte.** Existe, e referenciado, e esta vazio —
  indistinguivel de ausente para o navegador. E pre-existente e fora do diff desta entrega, entao
  nao foi tocado. Agora ha caminho para substituir: a tela de configuracoes passou a aceitar `.ico`.

- O teto do PHP (`upload_max_filesize`, `post_max_size`) **nao** e governado por esta config, e um
  teto de tela acima do teto do servidor produz erro obscuro em vez de mensagem. Os dois READMEs
  dizem o que mudar junto para quem quiser um teto muito maior.

## [0.19.5] - 2026-08-25

As oito atualizacoes de dependencia de agosto, numa passada.

### Alterado

| Pacote | De | Para |
|---|---|---|
| `laravel/framework` | 13.25.0 | **13.26.1** |
| `spatie/laravel-backup` | 10.3.1 | 10.3.2 |
| `livewire/blaze` | 1.0.15 | **1.0.18** |
| `laravel/boost` | 2.5.3 | 2.5.5 |
| `fomvasss/laravel-ai-tasks` | 3.21.3 | 3.24.2 |
| `vite` | 8.2.1 | 8.2.2 |
| `concurrently` | 10.0.4 | 10.0.5 |
| `@laravel/multiplex` | 0.4.2 | 0.4.3 |

Fecha os 8 PRs do dependabot (#13 a #20) numa branch so. Oito merges em cadeia custariam 7
rebases do `composer.lock` e 8 rodadas de CI para o mesmo resultado.

O `livewire/blaze` foi para **1.0.18**, uma a mais que o PR pedia, porque e a que a restricao
resolve hoje.

O unico item com risco real e o `laravel/framework` subindo de MINOR debaixo de todo o kit.
Suite completa depois do upgrade: **1024 passando**, 2691 assercoes, PHPStan 0, `composer audit`
sem advisory — e o numero foi tirado DEPOIS do rebase sobre a 0.19.4, exercitando a combinacao
deps novas + o hotfix da tela de papeis, que nenhuma das duas branches tinha testado sozinha.

### Sabido

- **O PR check do Snyk PASSOU neste PR** ("2 security tests have passed"), e ele muda o manifest
  — ou seja, escaneou de verdade, ao contrario dos PRs sem mudanca de lock, em que ele reporta
  "No manifest changes detected".

  Isso e informacao nova sobre a pendencia aberta na 0.19.2, onde o mesmo check reprovou: a
  suspeita de que o achado fosse **pre-existente no projeto** fica mais fraca, porque um scan
  completo agora passa. Continua sem o ID que so o painel mostra, e o `.snyk` na raiz segue com
  o aviso de que nao silencia nada enquanto nao tiver. Quem for fechar aquele item tem este dado
  a mais: o achado provavelmente vive nas dependencias que o `laravel/socialite` trouxe, e nao
  no resto do projeto.

## [0.19.4] - 2026-08-24

Release de correcao urgente. **Se voce esta em 0.18.11, 0.19.0, 0.19.1, 0.19.2 ou 0.19.3,
atualize antes de editar papel pela tela** — e confira os papeis que voce editou desde a
0.18.11.

### Corrigido

- **Salvar um papel de OUTRO painel na tela de papeis apagava as permissoes dele.** Abrir
  `/admin/shield/roles/{papel}/edit` e clicar em Salvar **sem tocar em nada** bastava. Medido no
  banco: `infra` de **140 para 15**, `panel_user` de **17 para 3**, `admin_app` de **47 para
  31**. Sem erro, sem aviso, e quem salvou acha que nao mudou nada.

  Sobrevivia so o que calhava de estar numa secao da aba aberta: `Convite` e `User` escapavam
  porque tambem aparecem no /admin; `Projeto`, que so existe no /app, sumia inteiro.

  **Duas causas, e a mais obvia nao era a principal.** A primeira e que
  `HasShieldFormComponents::setPermissionStateForRecordPermissions()` so hidrata o CheckboxList
  `if ($component->isVisible() ...)`
  (`vendor/bezhansalleh/filament-shield/src/Traits/HasShieldFormComponents.php:81`) — com o
  collapse por painel do vendor todas as secoes estavam visiveis, e com o tab vertical da
  0.18.11 so a aba ativa esta. Corrigir isso levou o `infra` de 15 para 113: melhor, ainda
  errado.

  A principal: `getResourcePermissionOptions()` monta as opcoes com `FilamentShield`, que e
  **scoped ao painel corrente**. Esta tela vive no /admin, entao para todo resource de /app e
  /infra ele devolvia `[]` — o CheckboxList nascia SEM OPCAO NENHUMA, o state ficava vazio, e o
  `syncPermissions()` apagava.

  A correcao tem duas partes: as opcoes passam a vir de `App\Support\Paineis`, que varre os
  tres paineis; e o save deixa de usar `sync` puro e segue uma **regra de conjunto** —
  `final = (atuais - oferecidas) ∪ marcadas`. O que o formulario nao pode mostrar e preservado;
  o que ele mostrou e foi desmarcado sai. A segunda parte e a que fecha a classe inteira: as
  abas de **Paginas e Widgets** continuam scoped ao painel corrente, e a primeira correcao nao
  as alcancava.

### Sabido

- **Como isso passou na 0.18.11**: toda a cobertura daquela tela media MARCAR permissao — o
  checkbox que destranca a tela, o `select_all`, a contagem por grupo. Nenhum caso media a
  IDENTIDADE: abrir, nao tocar em nada, salvar, e receber de volta o que estava la. Esse caso
  existe agora, com os quatro papeis do kit no dataset.

  E o que expos foi a inspecao visual da tela em navegador: um papel com 47 permissoes no banco
  exibia `0/56` na aba dele, e nenhuma assercao olhava para esse numero.

- **O caso de remocao nao pode ser arranjado por Livewire**, e o motivo esta escrito no teste:
  `fillForm()` refaz o preenchimento, que passa por `mutateFormDataBeforeFill()` e re-semeia do
  banco, desfazendo a desmarcacao; `set('data', ...)` nao vence porque as chaves sao FQCN com
  barras invertidas e o caminho do Livewire e por pontos. As marcadas chegavam ao save ainda
  contendo a permissao — o teste reprovava com o codigo CORRETO. Por isso a regra saiu para
  `EditRole::permissoesFinais()`, metodo puro provado com 5 cenarios.

  O par importou duas vezes: o caso de remocao pegou que a primeira tentativa de correcao tinha
  virado **somente-adicao** — preservava tudo, e revogar acesso deixaria de funcionar. Sem ele
  eu teria trocado um defeito por outro, mais silencioso.

## [0.19.3] - 2026-08-24

O rescaldo da rodada: o que a inspecao visual da tela de papeis pegou, cinco licoes viradas
Project Rule, e a documentacao alinhada com a tela.

### Corrigido

- **O caminho da classe aparecia cru sob cada secao de permissao** na tela de papeis:
  `App\Models\Convite`, `Wallacemartinss\FilamentOnboarding\Models\OnboardingCondition` e assim
  por diante, em cerca de vinte secoes. Numa tela cujo trabalho e escolher checkbox, isso e
  ruido tecnico — ocupa altura, repete o titulo e nao ajuda quem decide quem pode o que.
  `shield_resource.show_model_path` passa a `false`.

- **A barra lateral do /admin exibia "Filament Shield"** — nome do PACOTE, ao lado de
  "Administracao" e "IA", que sao nomes do negocio. Papeis e assunto de Administracao. Trocado
  pela API do plugin (`->navigationGroup()`), e nao publicando a traducao do vendor: publicar
  criaria um arquivo que `vendor:publish --force` sobrescreve. E nao por sobrescrita de metodo,
  que e a armadilha registrada na rule de `app/Filament/**`.

  Os dois foram achados na inspeção da tela em navegador real — a clausula do pedido que ficou
  marcada como NAO atendida na 0.18.11, porque o Playwright e instancia unica e estava proibido
  aos cinco agentes da rodada. Feita agora, serializada. Ela tambem fechou as duas lacunas de
  oraculo que o quality gate daquela wiki deixou abertas: orientacao do tab vertical e
  slide-over vs modal central, que sao sobre o que a tela PARECE e nenhuma assercao barata
  alcanca.

- **O CHANGELOG e a release da 0.18.11 diziam que a tela virava "Perfis".** Ela virou
  **Papeis** — o pedido deixava a escolha entre os dois termos e a implementacao escolheu
  Papeis. Documentacao que discorda da tela e pior que documentacao ausente.

- **O README mandava o leitor a um lugar que nao existe**: sete ocorrencias de "`/admin` →
  Funcoes", que e o nome do vendor trocado na 0.18.11. Quem segue nao acha o item de menu e
  conclui que o kit esta errado.

- **A pagina de boas-vindas na rota `/` nao estava documentada em lugar nenhum.** Entrou na
  0.18.10, a wiki dela mergeou antes das outras e o requisito dela nao pedia README — passou
  batido. Ganhou secao propria nos dois idiomas e duas linhas no roteiro de features (F-65,
  F-66), incluindo o que ela deliberadamente NAO mostra por ser rota anonima, e por que o
  `panel:app` da rota nao e decoracao.

- **Contagens do README, medidas com critério explicito**: project rules 7 → **13**, features
  especificadas 15 → **28**, arquivos de teste 51 → **94**. Duas delas ja estavam velhas antes
  desta rodada.

### Adicionado

- **Cinco Project Rules** (`.ai/rules/`), colhidas dos 12 candidatos que as wikis propuseram e
  nao gravaram — a skill nao grava rule sem aprovacao. Cinco, e nao doze: rule demais e imposto
  de contexto em todo arquivo que casa o glob.

  | Glob | Licao |
  |---|---|
  | `app/Filament/**` | Page, Widget e Action nascem com a permissao consultada; `->visible()` bloqueia igual a `->authorize()` |
  | `app/Settings/**` | Chave lida no BOOT nao pode virar Settings; lida por request pode |
  | `app/**` | Papel se atribui dentro de `ContextoDePapeis`, nunca com `assignRole()` cru |
  | `config/**` | Interruptor de superficie publica falha FECHADO, e a chave tem uma dona so |
  | `app/Filament/Admin/Pages/**` | Segredo em formulario: esconder na tela nao e esconder no HTML |

  Recusado o candidato de somar arquivo em `KitUpdate::CAMINHOS_DO_KIT`: ja existe enforco
  automatico, o `KitUpdateTest` varre a arvore e reprova com a mensagem certa. Maquina vence
  prosa.

- Rastro de processo de agente entra no `.gitignore` — requisitos capturados, script de setup de
  worktree e snapshots do Playwright MCP. A copia que vale de cada requisito e o
  `00-requisito.md` da wiki.

## [0.19.2] - 2026-08-24

Entrar com Google, atras de um interruptor desligado por default. Fecha a rodada de cinco
entregas que comecou na 0.18.10.

### Adicionado

- **Login com Google via `laravel/socialite`** (a unica dependencia nova da rodada). O botao
  entra abaixo do formulario, com o icone da marca em SVG inline — Heroicons nao tem logo de
  marca e nenhum pacote de icone foi acrescentado por isso.

  **O interruptor governa a ROTA, nao so o botao**: desligado, `/auth/google/*` responde 404.
  Esconder o botao nao e barreira, porque a URL e publica. E o botao so aparece com o
  interruptor ligado E as tres credenciais preenchidas — `client_secret` vazio, nao ausente,
  e o caso testado, porque e o que sobra de quem preencheu o `.env` pela metade.

  **Ele AUTENTICA quem ja tem conta; nao cria conta.** O `updateOrCreate` que a propria
  documentacao do Socialite sugere contornaria o convite obrigatorio do kit — e isso e furo de
  autorizacao, nao conveniencia. Criar conta exige o registro aberto ligado (0.19.1), e o
  default dele e `false`.

  `verified_email` falso do provedor **recusa**, e a leitura usa `filter_var` sobre os dois
  aliases, porque a string `"false"` num cast de bool e `true` — o bug classico dessa
  integracao, coberto em 6 particoes.

- **Login social e o rodape da tela de login editaveis em `/admin/configuracoes-do-kit`**, aba
  "Login". Isso foi possivel porque as chaves sao lidas POR REQUEST — o `abort_unless()` do
  controller e a closure do render hook. A 0.19.1 tentou o mesmo com a verificacao de e-mail e
  nao pode, porque aquela e lida no boot do painel: **ler por request e o que separa uma chave
  editavel de um toggle que mente.**

  O `client_secret` recebe o mesmo tratamento da senha de SMTP: cifrado no banco, zerado antes
  de o formulario ser preenchido e so gravado quando preenchido de novo.

- **Rodape na tela de login dos tres paineis**, vindo do Settings. E TEXTO e sai escapado: a
  tela de login e publica e nao autenticada, e HTML cru ali seria XSS armazenado com o pior
  alcance possivel.

### Corrigido

- **A chave que o login social lia nao existia — e dois casos de teste provavam que
  funcionava.** Esta feature foi escrita antes da 0.19.1 e leu `kit.registro.aberto`; a
  feature de registro nasceu com `kit.registro.habilitado`. O metodo lia chave **inexistente**
  e devolvia `false` para sempre.

  O sintoma seria mudo: ligar o registro aberto na tela liberaria o cadastro pelo formulario e
  **nao** pelo login social, sem erro nenhum — e do lado que nao tem tela para conferir. Agora
  ha uma dona so para a pergunta: `RegistroAberto::habilitado()`.

  O que faz este achado valer registro e o **teste**: `config()->set()` aceita qualquer chave,
  entao os dois casos que exercitavam a criacao de conta setavam a chave imaginaria e ficavam
  VERDES, enquanto a producao recusava. Teste verde sobre configuracao que nunca existiu.

- **`app/Http/Controllers` nao estava em `KitUpdate::CAMINHOS_DO_KIT`.** Quem JA instalou
  receberia, no `kit:update`, a config, a rota e o botao — e nao o controller que e o destino
  da rota. Foi o `KitUpdateTest` que pegou, o mesmo teste que pegou `app/Settings` na 0.19.0.

### Sabido

- **O PR check do Snyk reprovou esta entrega, e o merge foi feito com ele vermelho, por decisao
  explicita.** Os outros tres jobs do CI passaram. As cinco dependencias que o socialite trouxe
  foram conferidas uma a uma e nenhuma tem advisory aplicavel a versao instalada; `composer
  audit` local devolve zero.

  Fica uma suspeita aberta e ela importa: nas PRs anteriores o Snyk reportava "No manifest
  changes detected" e **nao escaneava**. Esta foi a primeira em muito tempo a mexer no
  `composer.lock`, ou seja a primeira em que ele rodou — o achado pode ser **pre-existente no
  projeto**, e nao do socialite. O `.snyk` na raiz registra a decisao, o que foi apurado e o
  que fazer com o ID em maos.

- Os outros provedores (GitHub, Facebook, LinkedIn, X, Discord) ficaram fora: o pedido diz
  "depois", e a decisao de extrair a abstracao se toma com DOIS casos na mao.

## [0.19.1] - 2026-08-24

O painel `/app` passa a aceitar cadastro sem convite — desligado por default —, com aprovacao
manual opcional e verificacao de e-mail.

### Adicionado
- **Registro aberto no painel `/app`, desligado por default** (`KIT_REGISTRO=false`). Ate aqui o
  `/app/register` respondia **so** a quem trazia token de convite valido; agora a mesma tela
  atende as duas portas, e o garfo e por **ausencia** do parametro `token`. Token invalido,
  expirado ou usado **continua recusando** mesmo com o registro ligado — se caisse no modo
  aberto, `?token=qualquer-coisa` seria uma segunda entrada para a porta publica, e justamente a
  que nao passa pelo limite de tentativas da recusa nem pela mensagem generica que nao revela
  qual dos tres motivos ocorreu.
  Quem entra por essa porta recebe **um unico** papel — `panel_user`, o perfil basico do painel
  de negocio — e leva **403** em `/admin` e `/infra`. A atribuicao acontece num lugar so e vale
  tambem para quem chamar o registro de fora da tela (job, comando, seeder), porque barreira que
  so existe na tela nao e barreira.
- **Aprovacao manual de cadastro** (`KIT_REGISTRO_APROVACAO_MANUAL=false`). Com a chave ligada o
  cadastro nasce **pendente**: sem papel nenhum, com a sessao encerrada na hora e uma mensagem
  dizendo que a conta aguarda liberacao — em vez de um 403 depois de um cadastro que funcionou. A
  guarda e a **primeira** instrucao de `User::canAccessPanel()`, antes do atalho do
  `master_global`, porque "pendente" tem de significar painel nenhum sem excecao.
  A liberacao vive na tela de usuarios que **ja existe**, nos dois paineis: coluna de situacao,
  filtro *"somente pendentes"* e acao **Aprovar** — nenhuma tela nova, logo nenhuma permissao
  nova e nenhum risco de esquecer a lista de subtracao do `PapeisSeeder`. A acao exige permissao
  de editar usuario e e idempotente.
  Nao ha dependencia nova: nem o Filament 5 nem os pacotes ja instalados
  (`filament-sentinel`, `filament-onboarding`, `filament-breezy`) oferecem moderacao de cadastro
  — o primeiro e pagina de erro, o segundo e checklist **depois** do login, o terceiro e perfil e
  2FA.
- **Validacao de e-mail opcional no `/app`** (`KIT_REGISTRO_VERIFICAR_EMAIL=false`). Liga a tela
  de confirmacao que o kit ja trazia vestida com a rota desligada, e o middleware que a exige.
  `App\Models\User` passa a implementar `MustVerifyEmail` — era o passo que faltava para a tela
  nao responder 500.
  **Quem vem de convite nunca e afetado**, e o motivo e o que tornou esta opcao implementavel:
  `Convite::aceitar()` grava `email_verified_at` de proposito (o token ja provou posse do
  endereco), e o Filament so envia o pedido de confirmacao para quem ainda nao validou. A
  condicao ja estava no dado, sem precisar de flag nem de sobrescrever metodo do vendor.
- **Cadastro por organizacao**, com multi-tenancy ligada: campo *"Aceita cadastro publico"* em
  cada organizacao, com default **nao**. As duas condicoes valem juntas — ligar a chave global
  nao abre cadastro em nenhuma organizacao existente sem alguem decidir. O endereco carrega o
  slug (`/app/register?org=acme`), e as quatro formas de errar o parametro (ausente, slug
  desconhecido, organizacao inativa, cadastro desligado nela) devolvem **a mesma** recusa.
  Nao se confunde com criar organizacao: registrar-se **numa** organizacao nao e cria-la.
### Corrigido
- **O campo *Papeis* impedia editar cadastro pendente.** Ele e `->required()` nos dois
  `UserResource`, e cadastro pendente **nao tem papel por desenho**. Abrir a edicao de um
  pendente e trocar so o nome devolvia *"E obrigatoria a indicacao de um valor para o campo
  papeis"*, e a unica saida era atribuir um papel a mao — o que **da acesso sem passar pela
  aprovacao** e deixa o registro incoerente. Agora o campo deixa de ser exigido nesse caso; na
  pagina de **criacao** segue obrigatorio.
- **Uma afirmacao falsa no comentario do `AppPanelProvider`.** Ele dizia que "NENHUM usuario
  semeado tem `email_verified_at`", e era isso que sustentava a decisao de nao ligar a
  verificacao de e-mail. **Cinco** dos sete caminhos que criam usuario no kit gravam a coluna:
  `UsuarioAdminSeeder`, `UserFactory`, `DemoTenancySeeder`, `Convite::aceitar()` e `kit:admin`.
  O comentario foi corrigido, com a lista e com a consequencia real de ligar a opcao — o
  middleware vale para **todo** usuario do `/app`, nao so para os recem-cadastrados.
### Notas
- As tres opcoes sao lidas por **um ponto unico**, `App\Support\RegistroAberto`, com teste
  varrendo `app/` para garantir que ninguem mais as le. E o ponto de ligacao para a pagina de
  Settings: trocar `config()` pelo Settings e reescrever o corpo de tres metodos num arquivo so.
- Documentado por extenso no `README.md` e no `README.en.md`, inclusive a tabela do que ligar
  cada chave faz refletir e o comando de reparo para quem ligar a validacao de e-mail numa base
  que ja tem gente dentro.

### Corrigido

- **Aprovar cadastro pelo `/admin` gravava o papel no contexto GLOBAL, e a pessoa entrava sem ver
  nada.** `User::aprovar()` chamava `assignRole()` cru, e quem aprova esta no `/admin`, cujo
  contexto e o global: o papel ia para `model_has_roles.team_id = 0` com a organizacao em `id = 1`.
  Dentro do `/app` o `wherePivot` do spatie filtra pelo team do request, a relacao volta vazia, e
  `GET /app/{slug}` responde **200** com painel vazio.

  E o estado era sem saida pela propria tela: a acao tem `visible = aprovacao_pendente` e a
  pendencia e baixada antes, entao a mesma tela nao conserta o que acabou de fazer. Agora o papel
  vai no contexto de cada organizacao do usuario, pelo `ContextoDePapeis` que o convite ja usava —
  `aprovar()` era o unico caminho novo que nao passava por ele.

- **O toggle "Exigir e-mail validado" gravava e nao fazia efeito.** A chave e lida no BOOT pelo
  `AppPanelProvider`, e o painel e montado antes do alinhamento da config; pior, o middleware de
  e-mail verificado e fixado no array da rota no momento do registro
  (`vendor/filament/filament/src/Pages/Concerns/HasRoutes.php:91`), nao por request — nem Closure
  resolveria. A chave saiu da tela de Settings e continua no `.env`
  (`KIT_REGISTRO_VERIFICAR_EMAIL`), com a tela dizendo onde ela mora. Toggle que grava sem efeito
  ate o proximo deploy e pior que campo ausente.

- **`RegistroAberto::registrar()` aceitava organizacao que nunca optou pelo registro.** A guarda
  existia no caminho da TELA (`organizacao()` filtra `ativo` e `registro_habilitado`), e este
  metodo existe justamente para o chamador que nao passou pela tela — job, comando, seeder —, que
  entrega um `Tenant` construido. `RegistroAberto` tinha 100% de mutation score em 44 mutantes e
  convivia com isso: checagem que nao existe nao gera mutante.

  Os tres foram achados por um quality gate rodado por agente INDEPENDENTE, que reprovou a
  entrega, e os tres tem caso de teste verificado por mutacao manual.

## [0.19.0] - 2026-08-24

O que era pergunta do `kit:install` gravada no `.env` passa a ser editavel em
`/admin/configuracoes-do-kit`. Minor porque a superficie e nova, nao porque quebra algo: o
`.env` continua funcionando como plano B.

### Adicionado

- **Pagina de configuracoes do kit em `/admin`**, com 19 propriedades em quatro abas: identidade
  (nome, cor da paleta, cor livre em hex, logo, favicon, arte do login), e-mail (transporte, host,
  porta, criptografia, usuario, senha, remetente), tabelas (paginacao, listrado, persistir filtros,
  colunas redimensionaveis) e kit (hub de navegacao, rotulos da organizacao).

  A infra do `spatie/laravel-settings` e do plugin do Filament **ja estava instalada e sem uso** —
  `config/settings.php` vazio, migration presente, `app/Settings/` inexistente. Esta entrega liga o
  que estava la, e fecha o TODO de `ConfiguraFilamentGlobal` e dos dois READMEs.

  Decisoes que governam o comportamento: **o banco vence em tempo de execucao e o `.env` semeia**,
  auditado em quatro cenarios (tabela ausente, grupo vazio, banco quebrado, `kit:install --force`) —
  em nenhum a aplicacao sobe sem nome, sem cor ou sem remetente. `brandName`, `favicon` e
  `brandLogo` recebem **Closure** e nao escalar, senao o valor congela no boot e a troca pela tela
  so aparece depois de limpar cache. A trilha de auditoria sai de um **listener de
  `SavingSettings`**, porque um Settings do spatie nao e Eloquent Model e a trait do kit nao se
  aplica. Uma permissao so, `View:ConfiguracoesDoKit`, entregue ao papel `admin` pela matriz que ja
  existia — nenhuma lista precisou ser editada.

### Corrigido

- **A senha de SMTP vazava no HTML da tela.** `->password()` e `->revealable()` mexem no `type` do
  input, ou seja na TELA; o valor continuava em `$this->data`, que e propriedade PUBLICA da Page do
  plugin, e o Livewire serializa isso inteiro no `wire:snapshot`. Medido: `GET
  /admin/configuracoes-do-kit` devolvia a senha em claro no corpo da resposta, com 200 e sem clique
  em "revelar". Banco (cifrado) e trilha (mascarada) estavam corretos — vazava so no navegador.

  A barreira agora e em dois pontos, nenhum visual: a chave e zerada antes de o formulario ser
  preenchido, e so chega ao save quando preenchida — entao a senha sobrevive a um salvamento que nao
  a tocou. Achado pelo quality gate independente da propria wiki, que reprovou a entrega.

- **Valor legitimo do `.env` fora da lista da tela travava TODA a gravacao** — nem o nome da
  aplicacao gravava. `Select` acrescenta um `Rule::in()` das proprias opcoes sozinho, e a tela
  oferece 3 dos 9 transportes de `config/mail.php` e 16 das 26 cores de `Color`. Quem instalou com
  `MAIL_MAILER=ses` abria a tela e nao conseguia mudar nada. Agora o valor configurado entra como
  opcao, marcado; normalizar para o default foi recusado porque rebaixaria em silencio o transporte
  de producao de alguem.

- **`app/Settings` e `app/Listeners` nao estavam em `KitUpdate::CAMINHOS_DO_KIT`.** Quem JA
  instalou receberia no `kit:update` a pagina e a migration, e nao a classe que a pagina edita nem o
  listener da auditoria. Foi o `KitUpdateTest` que pegou.

### Sabido

- Upload de favicon e logo sem `maxSize()` e aceitando SVG com `<script>`. Os arquivos sao servidos
  publicamente, entao e XSS armazenado; quem sobe e o `admin`, que ja tem acesso total, e por isso o
  risco real e baixo. Fica declarado em vez de corrigido junto: a entrega ja carregava um Blocker.

- Remetente esvaziavel (`Mailer::$from` vira null), stack trace no log a cada request no estado
  `MissingSettings` (~120 KB/dia medidos) e um ramo do listener sem teste. Todos no
  `06-relatorio-qa.md`.

## [0.18.11] - 2026-08-24

A tela de papeis ganha nome, rotulo legivel em toda exibicao, contagem de usuarios,
slide-over de quem tem o perfil, uuid na URL, tab vertical por painel e o Guard como selecao.

### Alterado

- **`/admin/shield/roles` deixa de se chamar "Funcoes" e passa a "Papeis"** — o requisito
  deixava a escolha entre os dois termos, e a implementacao escolheu "Papeis" — label, navegacao e
  breadcrumb, **inclusive o segmento do registro**, que mostrava a chave crua (`panel_user`).

- **O rotulo legivel passa a valer em TODA exibicao de papel**, nao so na listagem. A varredura do
  plano tinha uma lista fechada de cinco pontos, e ela estava incompleta: a confirmacao de aceite de
  convite em `app/Filament/App/Pages/ConvitesRecebidos.php` imprimia `panel_user` na mesma tela cuja
  coluna, tres linhas acima, ja mostrava "Painel App". Escapou porque o `grep` do plano procurava
  `roles.name`/`papel.name` e o acesso real e `$record->papel?->getAttribute('name')`. E uma
  TERCEIRA familia de renderizacao (texto de modal), depois de coluna de tabela e opcao de Select, e
  o oraculo do caso e `getModalDescription()` do action resolvido — o Filament nao imprime conteudo
  de modal no HTML do componente pai.

- **A URL de alteracao do papel usa `uuid`, nao `id`.** Migration em `roles` + a trait `TemUuid`,
  fechando a regra do kit de nunca usar `id` em URL. `Role` era a unica excecao: os outros 6 models
  com Resource ja tinham a trait.

- **O campo "Guard" deixa de ser texto livre** e vira selecao lida das chaves de
  `config('auth.guards')`.

- **No tab "Recursos", os paineis viram tab vertical** em vez de um collapse por painel.

### Adicionado

- **Coluna com a quantidade de usuarios de cada papel**, e um **slide-over de leitura** listando
  quem tem aquele perfil.

  A action expoe nome e e-mail de terceiros, e Action do Filament **nao** consulta policy sozinha —
  o default de `CanBeAuthorized` e `null`, isto e, liberada. Entao ela declara `->authorize('view')`
  (resolve contra o record, ou seja `View:Role`) e registra em `Log::channel('autenticacao')` quem
  consultou a lista de quem.

  O log vive em `->afterFormFilled()` e **nao** em `->action()`: com `->modalSubmitAction(false)` nao
  existe botao que dispare `callMountedAction`, entao um log em `->action()` seria codigo morto —
  verde no teste e inexistente na tela, que e a pior forma de trilha de auditoria.

- **Cada grupo da tela de permissoes exibe quantas permissoes daquele grupo o papel ja tem.**

- **O cenario que faltava da v0.18.10**: marcar o checkbox em `/admin/shield/roles` e ver a tela
  passar de 403 para 200. Ele nao pudera ser escrito na entrega anterior porque colidiria com esta
  reescrita.

### Sabido

- **A inspecao da tela pelo MCP do Playwright nao foi feita** (era uma clausula do pedido). O
  Playwright MCP e instancia unica e foi proibido aos agentes desta rodada para nao colidirem entre
  si. Nao esta marcada como atendida por substituto: as duas lacunas de oraculo que sobraram —
  orientacao do tab vertical e slide-over vs modal central — sao sobre o que a tela PARECE, e
  nenhuma assercao barata as alcanca.

- **Mutation testing nao rodou**: sem PCOV no ambiente, `--tia` e `--mutate` sao inviaveis aqui
  (`.ai/rules/testes-browser.md` registra um run abortado apos 35 min com Xdebug). O gate de
  mutantes desta entrega e o PREVISTO no `04`, nao o medido.

## [0.18.10] - 2026-08-24

Release de seguranca. Toda tela, widget e action ESCRITA NO KIT passa a exigir a permissao
especifica dela — antes as permissoes existiam no checkbox e nao decidiam nada. Inclui tambem
tres entregas que entraram na main antes desta tag.

### Corrigido

- **Nenhuma classe do app usava `HasPageShield` nem `HasWidgetShield`.** A config tem
  `tabs.pages` e `tabs.widgets` ligadas, entao o `shield:generate` criava `View:{Page}` e
  `View:{Widget}`, elas apareciam como checkbox na tela de papeis — e **nada as consultava**. Os
  defaults do framework sao permissivos por design: `CanAuthorizeAccess.php:17-23` retorna `true`
  ("Security: Custom pages default to allowing access for all authenticated panel users") e
  `Widget.php:34-37` idem.

  Na pratica: quem abria `/infra` via servidores, filas, slow queries, excecoes, trilha de
  auditoria e IP/user-agent de acessos. Quem abria `/admin` via contagem de usuarios por papel e a
  lista de nomes e e-mails dos ultimos cadastrados. A unica barreira era o `canAccessPanel()`.

  Agora **5 Pages** e **23 Widgets** do kit consultam a permissao, e as Actions customizadas e de
  RelationManager exigem autorizacao — o default de `CanBeAuthorized` e `null`, que e liberado.
  Nasceram **6 permissoes de Action**, recortadas por painel na matriz do `PapeisSeeder`.

  Os 18 `canView()` que so faziam `rescue(fn () => Schema::hasTable(...), false)` continuam
  verificando a tabela: aquilo e protecao contra migration ausente, nao autorizacao. O que mudou e
  que agora tambem consultam a permissao.

- **Valor vazio no `.env` volta a cair no valor de fabrica.** O segundo argumento do `env()` so
  vale para chave AUSENTE; com a chave presente e vazia (`KIT_ALGUMA_COISA=`) ele devolve string
  vazia, e o default nunca entra. O `NumeroDoEnv` ja resolvia isso para inteiro — as sete chaves de
  TEXTO ficaram sem dono, e tres doiam: `KIT_TENANCY_SLUG` vazio quebra o prefixo de rota da
  multi-organizacao, e `KIT_ADMIN_EMAIL`/`KIT_ADMIN_PASSWORD` vazios criavam o administrador da
  instalacao sem credencial de entrada. Correcao: `?:` no lugar da virgula, com uma varredura em
  teste que impede a oitava chave de nascer com o defeito.

- **2FA, register e confirmacao de e-mail vestidos pelo auth designer.** Quem entrava pelo login
  split caia, na segunda etapa, numa tela de 2FA sem midia, sem marca e sem alternador de tema — o
  Breezy entrega a pagina como `SimplePage`, que fixa o proprio `$layout`. A subclasse
  `TelaDoisFatores` redeclara `$layout` (sem isso a atribuicao da trait veste TODA pagina simples
  do processo, que e a armadilha registrada em `.ai/rules/auth.md`) e entra na rota pelo parametro
  `action:` de `enableTwoFactorAuthentication()`. O register ganhou a midia no lado espelhado do
  login.

### Adicionado

- **Pagina de boas-vindas do kit na rota `/`**, no lugar da welcome padrao do Laravel: um cartao
  por painel e uma infolist com o que o `kit:install` personalizou. Publica e anonima, como a
  pagina que substitui — e sem segredo nenhum: e-mail, nome e senha do admin, host e usuario de
  banco, URL do repositorio e config de e-mail ficaram deliberadamente fora, com caso de teste
  assertando a ausencia por sentinela plantada. A rota carrega `panel:app` porque
  `@filamentStyles` sozinho nao traz a folha do Filament e ignora `KIT_COR_PRIMARIA`.

- **`php artisan kit:admin`** — o caminho deliberado para trocar e-mail e senha do administrador
  da instalacao, com confirmacao, sem ecoar a senha e recusando e-mail que ja pertence a outra
  conta.

### Sabido

- **10 Pages e 1 Widget vindos de PACOTES no `/infra`** tem a permissao no banco e no checkbox, e
  ela nao decide nada: revogar `View:LogsExplorer` do papel `infra` e abrir `/infra/logs` ainda
  responde 200. Cobri-las exige subclassear classe de plugin, com o `LogicException` que
  `.ai/rules/providers-filament.md` documenta. Quatro das dez ja tem barreira propria por gate
  (`ver-logs`, `command-center:access`, `viewPulse`). A lacuna foi declarada ANTES de implementar e
  tem caso de teste que a assere — ele fica vermelho no dia em que alguem a fechar.

  Ou seja: o kit entrega "toda tela DO KIT nasce com permissao", nao "toda tela do painel".

## [0.18.9] - 2026-08-23

Release de correcao. O seeder do administrador para de duplicar, e a troca de credencial ganha comando proprio.

### Corrigido

- **`UsuarioAdminSeeder` criava um SEGUNDO administrador da instalacao.** Ele fazia
  `firstOrCreate(['email' => config('kit.admin.email')], …)`: trocar `KIT_ADMIN_EMAIL` no `.env` e
  semear de novo criava outro `master_global`, com o primeiro vivo e a senha antiga. Dois
  administradores de acesso total, sem erro nenhum — e o esquecido e o perigoso, porque ninguem
  troca a senha de uma conta que nao sabe que existe. Agora a busca e pelo **papel**: existe
  administrador? nao faz nada. Nao existe? cria.

  O seeder **nao sincroniza** credencial, e isso e deliberado: ele roda em todo `db:seed`, e
  atualizar senha ali reverteria em silencio a troca feita pela tela de perfil.

### Adicionado

- **`php artisan kit:admin`** — o caminho deliberado para trocar e-mail e senha do administrador
  da instalacao. E a unica coisa no kit que reescreve credencial de acesso total pela linha de
  comando, entao: pede confirmacao, nunca ecoa a senha (`password()` do Prompts), recusa e-mail
  que ja pertence a outra conta em vez de estourar na constraint, **para** quando ha mais de um
  `master_global` (escolher o primeiro seria trocar a credencial de alguem por sorteio de
  ordenacao) e sem terminal nem flag nao altera nada. O log vai para o channel `autenticacao`
  com e-mail mascarado e sem mencao a senha.
- **`App\Support\AdministradorDaInstalacao`** — a consulta de duas etapas que o seeder e o
  comando compartilham: `whereHas` pelo nome do papel (barato) e `isMasterGlobal()` do model para
  conferir o CONTEXTO, porque com `permission.teams` ligado um papel de mesmo nome dentro de uma
  organizacao nao e administrador da instalacao.

## [0.18.6] - 2026-08-23

Release de correcao. Dois defeitos de fronteira de configuracao — um deles apagava dado — e os dois ultimos gates de
QA da fila.

### Corrigido

- **Prazo de retencao vazio ou zero apagava a trilha de excecoes inteira.**
  `modelPruneInterval()` recebe uma DATA, e `Exception::prunable()` faz
  `whereDate('created_at', '<=', $intervalo)`, que compara so a data:
  `KIT_RETENCAO_EXCECOES_DIAS=` dava `subDays(0)` = hoje, e o corte de hoje casa com a tabela
  inteira. Negativo era pior — punha o corte no futuro. E o `config/kit.php` promete por escrito
  que zero ou negativo **desliga** a poda: as tres podas de `routes/console.php` honram, esta era
  a quarta e fazia o oposto. **Se o seu `.env` tem essa chave vazia ou em 0 e o agendador roda,
  a trilha ja foi apagada.**
- **Valor vazio no `.env` desligava features em silencio, em cinco chaves.** O segundo argumento
  do `env()` so vale para chave AUSENTE; com valor vazio, `(int) ''` da 0 e o default nunca
  entra. O pior caso: `KIT_CONVITE_LIMITE_LOTE=` dava limite 0 e o convite em massa recusava
  **todo** lote, com a modal culpando a entrada da pessoa. A v0.18.4 corrigiu uma chave e nao
  varreu as outras — esta e a varredura.

### Adicionado

- **`App\Support\NumeroDoEnv`** com duas regras nomeadas: `positivo()` recusa o zero,
  `diasOuDesligado()` o respeita. A distincao e o ponto — unificar obriga a escolher um
  significado para o zero, e as retencoes precisam do oposto do que um limite de lote precisa.
- **Gate de QA em `convite-em-massa` e `lembretes-de-convite`**, os dois ultimos da fila. Os dois
  fecharam com cobertura **completa** (16/16 e 11/11 CT). Os defeitos acima nao vieram dos casos
  de teste: vieram de investigar como uma das features le a config.

### Alterado

- `admin_organizacao` -> `admin_app` em seis pontos de `convite-em-massa` — 43 no total somando
  as wikis desta auditoria.

## [0.18.5] - 2026-08-23

Release de correcao. Throttle na recusa anonima do convite, e o gate de QA da wiki que faltava —
o ultimo item da fila da auditoria aberta na 0.18.3.

### Corrigido

- **A recusa anonima do convite parava de escrever uma linha de log por request.** Um `curl` em
  laco com token inventado gravava um `warning` no channel `autenticacao` por tentativa — driver
  `daily`, 14 dias, e e o arquivo que o Logs Explorer do `/infra` abre. Agora `rateLimit()` de
  cinco por dez minutos por IP, com a trait que ja estava na classe pai.
  O throttle protege o **log**, nao a resposta: quem tem token valido nao pode ser barrado pelo
  vizinho de NAT, e um 429 numa tela de aceite trocaria uma mensagem clara por uma tela de erro.
  Forca bruta de token segue descartada — `Str::random(64)` sobre 62 caracteres, com resposta
  identica para os tres motivos de recusa.

### Adicionado

- **Gate de QA em `convite-para-usuario-existente`** — o primeiro desta auditoria que fecha
  **sem defeito de codigo**: 16 dos 16 CT tem teste, a lacuna do CT-03 ja estava declarada, e a
  barreira da feature (asserecao de e-mail no model, nao na query da tela) tem teste que a chama
  direto. Quatro hipoteses foram testadas e rejeitadas, e estao registradas.

### Alterado

- **`admin_organizacao` -> `admin_app`** em quatro pontos da wiki `convite-para-usuario-existente`;
  o papel foi renomeado por migration e nenhuma wiki soube.
- **O CT-15 de `convite-de-usuario` foi invertido** para dizer o que o codigo faz: e-mail ja
  cadastrado e **convidado**, nao recusado. A wiki `convite-para-usuario-existente` havia previsto
  esta inversao por escrito e o laco nunca foi fechado.

## [0.18.8] - 2026-08-23

Release de correcao. Um caminho nao destrutivo para refazer a customizacao, e a correcao de uma recomendacao
perigosa que a 0.18.7 escreveu no README.

### Corrigido

- **O README recomendava `kit:install --force` sem dizer que ele APAGA o banco.** A 0.18.7
  documentou o caminho do Windows como "instale normalmente e rode a configuracao depois, que da
  no mesmo" — verdade no minuto seguinte a instalacao, destrutivo depois: o `--force` apaga o
  SQLite antes de perguntar (`KitInstall.php`). Quem lesse aquela linha uma semana depois perdia
  o banco. Agora o README diz a ordem ("rode logo depois de instalar, com o banco so com dados de
  seed") e oferece a alternativa nao destrutiva.
- **O aviso do instalador** tambem apontava para o `--force` sem ressalva. Passa a dizer que ele
  recria o banco — "inocuo neste instante, destrutivo depois" — e a oferecer o `--custom`.

### Adicionado

- **`php artisan kit:install --custom`**: refaz **nome e cor** sem tocar em banco, seeder nem
  asset. Sai antes de `prepararBancoSqlite()`, entao nao passa perto do `File::delete()`.

  O recorte e conservador de proposito, e o comando imprime o motivo de cada corte: **banco**
  exige recriar (trocar SQLite por PostgreSQL depois do `migrate` e outra instalacao);
  **multi-organizacao** idem (as tabelas de permissao so nascem com a coluna de contexto antes do
  `migrate`); e **credenciais do administrador** passam pelo `UsuarioAdminSeeder`, que faz
  `firstOrCreate` por e-mail — mudar o endereco criaria um SEGUNDO `master_global` com o primeiro
  vivo. Um comando que promete "refazer as perguntas" e entrega dois administradores e pior que
  nao existir.

## [0.18.7] - 2026-08-23

Release de correcao. Fecha o ledger de divida tecnica — 11 de 11 — e encerra o item de TTY do instalador.

### Corrigido

- **DT-06 — a suite de navegador nascia vermelha na primeira execucao.** Compilar as ~590 views
  custa dezenas de segundos, e o primeiro cenario que renderiza um painel pagava a conta DENTRO
  do timeout de 45 s do Playwright. A conta passa a ser paga num `$this->get()` pelo kernel,
  fora do cronometro — a receita que `.ai/rules/testes-browser.md` ja prescrevia.
- **O falso achado de contraste do CT-B09 tinha outra causa, e a 0.18.4 errou o diagnostico.**
  Nao era cache frio: era a emulacao de `prefers-color-scheme` do cenario anterior alcancando o
  seguinte, o que produz paleta escura sobre fundo claro. O caso passa a **declarar** o tema com
  `->inLightMode()`. Ver a retificacao na secao da 0.18.4.

### Adicionado

- **Smoke HTTP das telas do `/app`** (DT-04), dataset de 8 rotas em `tests/Tenancy` — e nao em
  `tests/Kit`, onde sem tenancy a resposta seria 403 e provaria permissao em vez de "a tela
  abre". Na primeira execucao ele documentou que `/projetos` exige `kit.demo`.
- **README**: bloco explicando que **no Windows as perguntas do instalador nao aparecem** — o
  Composer nunca liga TTY ali — e que `php artisan kit:install --force` faz o mesmo depois.

### Alterado

- **DT-05 recusada, com medicao**: em ~20 episodios de teste desta auditoria, nenhuma falha veio
  de seletor fragil. `data-testid` fica disponivel sob demanda, como o `data-voltar-ao-topo` que
  o kit ja usa, em vez de espalhado por todas as telas antes de existir um teste que precise.
- **Item de TTY do instalador encerrado por decisao do usuario**, com o resultado medido nos dois
  shells do Windows: as perguntas nao aparecem em nenhum, e a causa esta no `vendor/` do Composer.
  Instalar e rodar `kit:install --force` depois e o caminho aceito por ora.

## [0.18.4] - 2026-08-23

Release de correcao. Os testes que faltavam nas wikis auditadas, uma divida fechada sem codigo e
um convite que nascia morto.

> **RETIFICACAO (0.18.7).** O trabalho desta release incluiu um `waitForEvent('networkidle')` no
> CT-B09, justificado — no PR #5, na mensagem do commit `456d97e` e no docblock do proprio caso —
> como conserto de um falso achado de contraste atribuido a **cache frio** ("varre antes de a
> folha de estilo assentar"). **O diagnostico estava errado.**
>
> A causa e emulacao de tema vazando entre cenarios: o caso anterior chama `->inDarkMode()` e a
> emulacao de `prefers-color-scheme` alcanca o seguinte, entao o Filament emite os tokens de
> texto do tema escuro sobre fundo claro. O experimento que derruba: em cache frio, rodar so
> aquele cenario passa; rodar o arquivo inteiro falha.
>
> O conserto de verdade e o caso DECLARAR o tema (`->inLightMode()`), na 0.18.7. O `networkidle`
> nao fez mal e ficou, mas nao era o que faltava. Esta entrada e as notas desta release **nao**
> afirmaram a causa errada — quem a afirmou foi o PR e o commit, e a retificacao esta la tambem.

### Corrigido

- **Prazo vazio no `.env` deixava o convite nascer morto.** `KIT_CONVITE_VALIDADE_DIAS=` (chave
  presente, valor vazio) devolvia string vazia, e o segundo argumento do `env()` nao alcanca esse
  caso — so vale para chave ausente. `(int) ''` da 0, `addDays(0)` grava `expira_em` igual ao
  instante do envio, e o `valido()` rejeita no primeiro clique: o e-mail sai, o log registra
  sucesso, e quem recebe ve "convite expirado". Agora
  `max(1, (int) (env(...) ?: 7))` no `config/kit.php`: vazio, `0` e ausente caem em 7; negativo e
  texto caem em 1. Guarda com dataset dos seis casos.

### Adicionado

- **CT-11, CT-14 e CT-15 de `perfil-e-acesso-ao-painel` ganham teste.** O CT-11 e o que a wiki
  chama de *"a falha silenciosa mais provavel de todo este plano"*: sem `painel` nas listas de
  exclusao, o `afterCreate` do Shield cria uma permission **chamada `app`** e nada falha. As duas
  metades (`CreateRole` e `EditRole`) sao separadas de proposito — as listas sao duas, e corrigir
  uma e esquecer a outra e o cenario realista.
- **`KIT_CONVITE_VALIDADE_DIAS` ganha teste**, com dataset de 3 e 30 dias — valores diferentes do
  default, porque com 7 o mutante do literal passaria.

Os quatro casos foram **vistos falhando** contra mutantes cirurgicos antes de serem aceitos.

### Alterado

- **DT-08 fechada sem conserto**, porque a correcao de duas linhas que ela prescrevia e no-op: o
  `FilamentView` embrulha o registro em `Facade::resolved()`, que instala um `afterResolving`
  persistente — toda instancia nova de `ViewManager` recebe de volta todos os hooks. O que a
  divida chamava de vazamento e o mecanismo deliberado do "Voltar ao topo", e a guarda contra
  regressao ja existia. Com esta, sao **cinco** prescricoes de divida que estavam erradas.
- **O `04-casos-de-teste.md` de `perfil-e-acesso` nomeava dois arquivos que nunca existiram**
  (`PerfilEAcessoTest.php` e `PerfilEAcessoTenancyTest.php`); 30 ocorrencias corrigidas para os
  arquivos reais.

## [0.18.3] - 2026-08-22

Release de correcao. Gate de QA em tres wikis, tres dividas tecnicas pagas e uma correcao de
matriz de permissao — a unica que muda comportamento, e so no modo multi-organizacao.

### Corrigido

- **`admin_app` deixa de receber as permissions de `Exception`** no painel `app`, `DeleteAny`
  inclusive. O `ExceptionResource` esta naquele painel so por obrigacao tecnica (o plugin precisa
  estar nos tres ou o pacote estoura em todo request), e `registerNavigation(false)` esconde o menu
  sem fechar o acesso. Agora o seeder tem **duas** listas: `permissoesForaDoApp()` sai do
  `admin_app` e do `panel_user`, `permissoesDeAdministracaoDoApp()` so do `panel_user`.
  Nao era vazamento de stack trace — com a tenancy ligada a tela estourava 500 —, mas a permission
  existir num papel de cliente ja era defeito.
- **DT-01** — o botao *Clear Cache* do `/infra` ganha nome acessivel (`aria-label`), por copia da
  blade do vendor com uma linha de `:label`. O remedio antes prescrito (JS copiando o tooltip)
  faria a acessibilidade depender de JavaScript e nenhum teste de servidor poderia prova-la.
- **DT-02** — contraste do indicador de ambiente sai de 4,2:1 para 5,4:1 no tema claro, por uma
  linha de CSS. Medido: **tres das quatro** cores que o plugin escolhe reprovam no degrau 600
  (Orange 3,39:1), e todas passam no 700.
- **Um CT-B testava uma pagina 404 e passava.** `/infra/queue-monitors/pending` so existe quando
  `queue.default` e `database` (`QueueJob::isSupported()`), e o `phpunit.xml` fixa `sync`. O
  cenario visitava o 404, onde `assertNoJavaScriptErrors()` passa. As "52 telas" do kit sao 51.

### Alterado

- **DT-07** — o inventario de telas dos CT-B virou `telasDoKit()` em `tests/Pest.php`, com
  `InventarioDeTelasTest` reconciliando nos dois sentidos: tela registrada fora do inventario, e
  rota do inventario que o roteador nao resolve. Foi essa guarda que achou o CT-B do 404.
  A derivacao automatica foi implementada e **recusada**: perde as rotas de
  `two-factor-authentication` (nem Page nem Resource) e ignora as exclusoes deliberadas.
- **CT-B09** sai do `->todo()` e passa a medir acessibilidade um painel por cenario.
- **A contagem da matriz do painel `app`** estava parada em 38 em tres lugares; sao **59** (56 de
  Resource, 3 de Page). O texto agora manda recontar em vez de confiar no numero.
- **DT-09 estava quase paga e o ledger nao sabia**: `5511a0a` traduziu as telas de `/infra` em
  2026-08-15. Resta um titulo de plugin sem ponto de extensao.
- **DT-08 saiu de "investigacao" para causa endereçada**: o render hook nunca foi do painel
  `/infra` — escopo vazio no `ViewManager` significa TODO escopo. O vazamento real e no processo de
  teste, porque `fronteiraDeRequest()` esquece o `ViewManager`.

### Adicionado

- **Gate de QA** em `perfil-e-acesso-ao-painel`, `admin-da-organizacao` e `convite-de-usuario`,
  escolhidas por triagem de risco entre as 18 wikis sem relatorio. Cinco wikis ficaram
  **dispensadas** do gate, com o motivo escrito.
- **`00-requisito.md` da wiki de multi-tenancy**, reconstruido e declarado como reconstrucao: 19
  clausulas graduadas por forca de evidencia e **9 lacunas declaradas** em vez de preenchidas.

## [0.18.2] - 2026-08-22

Release de correcao. Revisao das wikis, uma divida tecnica paga e uma recusa revertida. A unica
mudanca de comportamento e a do log em teste — quem ja esta na v0.18.1 nao precisa fazer nada em
producao.

### Corrigido

- **A suite deixa de escrever no `storage/logs` real** (DT-10). Os canais `ai`, `tenancy` e
  `autenticacao` passam a ler o driver de `LOG_KIT_DRIVER`, e o `phpunit.xml` fixa `monolog` nele —
  com `handler` sempre presente, o `NullHandler`. Em producao nada muda: sem a variavel, driver
  `daily`. Medido antes: 4.463 linhas e 1,1 MB num dia em `autenticacao-*.log`, produzidas so pelas
  rodadas de teste.
  - `LOG_CHANNEL=null` **nao** resolvia (troca so o canal default, e as 60 chamadas do kit sao
    `Log::channel()` nomeado) e `LOG_KIT_DRIVER=null` **piorava em silencio** — nao existe
    `createNullDriver` no `LogManager`, o `resolve()` lanca, o `get()` cai no emergency logger e o
    log ia para `storage/logs/laravel.log`. Guarda em `tests/Kit/QualidadeDeCodigoTest.php`.

### Adicionado

- **Project rule do `CardItem`** (`.ai/rules/filament.md`, glob `app/Filament/**`): cartao de hub
  sai sempre de `DescobreCardsDoPainel`. `CardItem` nao verifica autorizacao — escrito a mao, o
  cartao aparece para todo mundo e so devolve 403 no clique.

### Alterado

- **A recusa do TIA foi revertida** em `wikis/qualidade-de-codigo.md`. A medicao que a sustentava
  estava errada — dizia que o ambiente nao tinha driver de cobertura, e media com Xdebug na mesma
  frase. Com PCOV instalado: `pest --tia --fresh` roda completo em **24m59s** (antes: abortado apos
  35 min) e a rodada seguinte custa **6,4 s**. Continua valendo que `--testsuite`/`--group`/
  `--filter` desligam o TIA, e que PCOV e por maquina, nao por commit.
- **21 wikis de `specs/` revisadas.** Caixas que diziam pendencia sobre obra ja entregue foram
  fechadas com a evidencia (11 `git commit`, os CT-B de quatro features, o relatorio de QA da
  regressao) e o `03-progresso.md` do `v1-enriquecimento-kit` deixou de afirmar que o merge nao
  havia sido feito.

## [0.18.1] - 2026-08-22

Release de ferramenta e de medição. **Nada muda no comportamento do kit** — quem já está na
v0.18.0 não precisa fazer nada.

### Adicionado

- **`pestphp/pest-plugin-phpstan`** (dev), incluído no `phpstan.neon`. Ele tipa `expect()`, o
  `$this` das closures de teste e o higher-order testing. Vale mesmo com `tests` fora dos `paths`,
  e custa zero enquanto está fora.

### Alterado

- **`wikis/qualidade-de-codigo.md`** ganha duas seções: por que `tests` **não** está nos `paths` do
  PHPStan, com o custo medido, e o que foi medido e **recusado** — para ninguém refazer a medição
  daqui a três meses.

### Medido

O número que decide a inclusão de `tests` no PHPStan:

| Configuração | Erros |
|---|---|
| `tests` nos paths, **com** o plugin | **117**, em 26 dos 62 arquivos |
| `tests` nos paths, **sem** o plugin | **566** |

O plugin não adiciona ruído — ele **remove 449 falsos positivos**. Os 117 que sobram não são
defeito: são level 7 vendo código de teste pela primeira vez, e três padrões respondem por 33 deles
(`artisan()` devolve `PendingCommand|int`, spy do Mockery em `LoggerInterface`, fake de Mail em
`TransportInterface`). `tests/Kit/ConviteTest.php` sozinho tem 35.

**As regras próprias do plugin acusaram zero** — nenhuma expectation impossível, nenhuma descrição
de teste duplicada, nenhum `covers()` com classe inexistente. O ganho de incluir `tests` é
prevenção, não um lote de defeito esperando; e `types:check` é gate dentro do `composer test`.

### Recusado, com número

- **TIA (`--tia`) não dá agilidade neste projeto.** Três motivos independentes: é inerte em comando
  filtrado (`--testsuite` está em `PARTIAL_SELECTION_FLAGS` do Pest); exige PCOV ou Xdebug, e o
  ambiente não tem nenhum dos dois; e sem filtro arrasta o Playwright já na coleta.
- **Não existe teste lento para consertar.** `tests/Kit`: 398 testes, 665,8s em série, top-10 =
  **6,6%**, máximo de 6,98s numa distribuição chata. E o topo do `tests/Tenancy` é **artefato de
  medição** — o caso de 33,30s custa **5,8s** rodado sozinho, porque o `--profile` atribui a
  compilação de componente Livewire a quem renderizou painel primeiro.
- **Ajustar `--processes` não ganha nada.** 10 processos → 277s; 20 (o default, igual aos núcleos)
  → **227s**. Menos worker é mais lento.
- **Sharding no CI não paga.** Os jobs reais são 3,4 / 2,2 / 0,8 min e rodam em paralelo. `--shard`
  funciona (verificado: `--shard=1/4` do Kit roda 8 de 31 arquivos), mas pede
  `tests/.pest/shards.json` commitado e aviso a cada teste novo até regerar.

### Armadilhas registradas

- **O Pest troca de printer quando `AI_AGENT` está no ambiente**, e a saída vira
  `{"tool":"pest",...}` — engolindo a tabela de `--profile`, `--coverage` e `--type-coverage`.
  Redirecionar para arquivo **não** contorna: o printer é escolhido no processo do Pest. Para ver
  saída humana: `(unset AI_AGENT CLAUDECODE; vendor/bin/pest --profile ...)`.
- **`--profile` não agrega em `--parallel`** — a tabela simplesmente não sai. Perfil exige série.

## [0.18.0] - 2026-08-21

### Alterado

- **O hub em cards deixa de ser padrão em `/admin` e `/app`.** Nova chave `kit.hub`
  (`KIT_HUB`), **desligada por default**: os dois painéis nascem sem a página de grade de cartões,
  e `KIT_HUB=true` no `.env` devolve as duas — sem editar código e sem ressemear o Shield, porque
  o `FilamentCardsPlugin` continua registrado nos três painéis e a permissão continua na matriz.

  O motivo é cardinalidade: grade de cartões paga o próprio espaço quando há **muitos** caminhos.
  O `/admin` tem oito destinos, e o `/app` de um projeto de verdade nasce vazio — ali a grade é a
  barra lateral com um clique a mais.

  **O `/infra` não mudou e não depende da chave.** São dezesseis destinos em quatro grupos, metade
  com rótulo de plugin de terceiro sem tradução ("audits", "Exception", "Manage commands",
  "Run history"): é o único painel do kit onde a grade ganha da árvore no default. A assimetria é
  deliberada e tem caso de teste que fica vermelho se alguém "corrigir" a inconsistência.

  Para quem já instalou o kit e vai rodar `kit:update`: se você usava os hubs de `/admin` ou
  `/app`, acrescente `KIT_HUB=true` ao `.env`. O pacote `harvirsidhu/filament-cards` continua
  instalado nos dois casos.

### Adicionado

- **Descrição em cada cartão do hub de infraestrutura.** Os dezesseis destinos passam a exibir uma
  frase dizendo para que o link serve, e a frase entra no texto pesquisável do cartão — a busca da
  página passa a encontrar por assunto ("fila", "restaurar", "e-mail") e não só pelo rótulo.

  Vem de um mapa por FQCN em `HubDeInfraestrutura::descricoesDosDestinos()`, porque treze dos
  dezesseis destinos são vendor e não há onde declarar a frase na classe. Plugin novo no painel
  entra sem frase e a suíte acusa, apontando a classe que falta.

### Corrigido

- **A captura `art/admin-papeis-import-export.png` estava publicada com a barra lateral do painel
  errado** — navegação do `/app` sob o cabeçalho do `/admin` — desde a v0.17.0. Cenário de navegador
  precisa visitar o painel em que o processo foi deixado: o servidor do `pest-plugin-browser` roda
  in-process, e atravessar painel dentro do mesmo processo faz a tela renderizar com a barra lateral
  do painel anterior. O `beforeEach` da suíte de arte arranjava o `/app` para todos os cenários, e o
  de papéis visita o `/admin`.

  Nenhum teste ficou vermelho por isso: os cenários afirmam sobre o conteúdo da tela, e ninguém
  afirma sobre a barra lateral. Foi encontrado ao **abrir a imagem**.

- **`kit:arte` publicava todo PNG que encontrasse** em `tests/Browser/Screenshots` — inclusive os
  screenshots que o Pest grava sozinho quando um cenário de navegador falha. Agora publica de uma
  lista declarada (`KitArte::IMAGENS`), e o que não está declarado é **reportado**, nunca publicado
  e nunca silenciado.

- **`composer art` rodava duas invocações do `artisan test`**, e o plugin limpa o diretório de
  screenshots no início de cada run — a segunda apagava o que a primeira escrevera, e quatro imagens
  ficavam silenciosamente sem atualizar. Passou a ser uma invocação com os dois caminhos.

### Armadilhas registradas

- **Em Page do Filament, `canAccess()` sozinho basta** para tirar da URL, do menu e da busca ⌘K —
  `Page::registerNavigationItems()` já retorna cedo. Em **Resource** são dois métodos. Copiar o par
  do Resource para uma Page acrescenta código que não muda nada
  (`.ai/rules/filament.md`).
- **Cenário de navegador visita o painel em que o processo foi deixado.** Atravessar painel dentro
  do mesmo processo renderiza a barra lateral do painel anterior, sem nenhum teste vermelho
  (`.ai/rules/testes-browser.md`).
- **Captura nova exige a linha em `KitArte::IMAGENS`**, e o `composer art` roda os arquivos de
  captura numa única invocação do `artisan test` (`.ai/rules/testes-browser.md`).
- **Utilitária Tailwind que blade de vendor emite precisa existir no CSS do kit.** Ausência produz
  HTML correto sem estilo nenhum, com todo teste verde (`.ai/rules/css-filament.md`).

## [0.17.0] - 2026-08-18

Seis pacotes novos, todos Filament v5 e gratuitos, escolhidos numa varredura dos **547** plugins do
diretório oficial. O método, os 112 finalistas ranqueados e os 435 descartados com motivo estão em
[`wikis/pacotes-ranking.md`](wikis/pacotes-ranking.md) e
[`wikis/pacotes-candidatos.md`](wikis/pacotes-candidatos.md).

### Adicionado

- **Camada de mídia** — `filament/spatie-laravel-media-library-plugin`. Até aqui upload era
  `FileUpload` gravando caminho em coluna, sem coleções, conversões nem uma tabela que soubesse o
  que é anexo de quê. `App\Models\Projeto`, a model de demonstração, ganhou a coleção `anexos` e a
  conversão `miniatura`, e o `ProjetoResource` mostra o padrão no form e na tabela.

  Escolhido em vez do `awcodes/filament-curator` pelo critério de **multi-organização**: a tabela
  `media` do Spatie é polimórfica, então o anexo pertence ao registro e herda o escopo de
  `BelongsToTenant` — sem coluna de tenant, sem configuração para esquecer ligada. O Curator tem
  suporte a tenancy, mas com biblioteca compartilhada e escopo **desligado por padrão**.

- **Lixeira** — `promethys/revive`, no `/infra`, grupo "Sistema". Restaura registros apagados com
  `SoftDeletes`. `App\Models\Projeto` ganhou a trait junto: nenhuma model do kit usava soft delete
  antes desta versão, e a tela nasceria vazia.

  A lista de models é **explícita** (`models()`), e não `modelsNamespace()`: a varredura automática
  alcançaria `User`, `Role` e `Tenant`, cuja restauração tem consequência de autorização.

- **Exceções agrupadas** — `bezhansalleh/filament-exceptions`, no `/infra`, grupo "Observabilidade".
  O painel via saúde, desempenho, arquivo de log e filas; faltava "qual exception está estourando, e
  quantas vezes".

- **Trilha de e-mail** — `tapp/filament-maillog`, no `/infra`, grupo "Trilhas". O `ConviteDeAcesso` é
  a única porta de entrada de usuário e não deixava rastro: "o convite não chegou" era impossível de
  responder.

- **Seletor de idioma** — `bezhansalleh/filament-language-switch`, nos três painéis e nas telas de
  login. **Dirigido por dado, sem flag**: `config('kit.idiomas')` com um item só — que é como o kit
  nasce — esconde o botão.

  Está declarado no config e na wiki que a tradução cobre a camada do Filament e dos pacotes, **não**
  os rótulos do kit, que são strings pt-BR no código (há dez `__()` em todo o app).
  Internacionalizar o kit continua sendo trabalho declarado e não feito.

- **Lint de Filament no CI** — `laraveldaily/filacheck` (dev), como `composer filament:check`, dentro
  do `composer test`. Achou **7 problemas preexistentes** no primeiro run, todos corrigidos abaixo.

- **`config/kit.php` → `retencao`** (`KIT_RETENCAO_EXCECOES_DIAS`, `KIT_RETENCAO_EMAILS_DIAS`, ambos
  14 dias) e **`idiomas`**. A retenção é aplicada por dois mecanismos diferentes em
  `routes/console.php`, porque os pacotes diferem: `model:prune` para as exceções, que declaram
  `prunable()`, e exclusão direta para o `MailLog`, que **não** implementa `Prunable` — passá-lo ao
  `model:prune` seria um agendamento verde que nunca apaga nada.

### Corrigido

- **Seis métodos de teste depreciados** (`assertHasNoActionErrors`, `assertHasActionErrors`) e um
  **`ImageColumn::size()`** no `TenantsTable`, todos apontados pelo FilaCheck no primeiro run.

### Segurança

- **`ExceptionResource` entrou na lista de subtração do `panel_user`** no `PapeisSeeder`. O plugin de
  exceções precisou ser registrado nos **três** painéis (ver abaixo), o que fez o resource existir na
  matriz do `/app`. Sem a subtração, todo usuário comum herdaria `ViewAny:Exception` — e a rota
  existe naquele painel — ganhando leitura de stack trace da instalação inteira, com parâmetro de
  request dentro. Verificado: 12 permissions de `Exception` no banco, 0 no `panel_user`. Fixado por
  `tests/Kit/PacotesTierSTest.php`.

- **Retenção obrigatória nas duas trilhas novas.** O stack trace pode conter parâmetro de request; o
  corpo do e-mail é gravado, e o convite carrega o link de aceite. As duas telas vivem só no
  `/infra`, onde entrar já exige `master_global` ou `infra`.

- **`MEDIA_DISK` documentado como superfície aberta.** Com o default `public` o caminho é
  `/storage/{id}/{arquivo}`, ID sequencial, alcançável sem sessão — a multi-organização do Filament
  não chega ao sistema de arquivos. Serve para avatar e logo; para documento, disco privado e rota
  autorizada. O campo de anexos do `ProjetoResource` já usa `->visibility('private')`.

### Armadilhas registradas

- **Plugin que resolve o painel corrente precisa estar nos TRÊS painéis.** Registrar o
  `filament-exceptions` só no `/infra` derrubou **todo comando artisan** — `migrate` e `inspire`
  inclusive — com `LogicException: Plugin [filament-exceptions] is not registered for panel [app]`. O
  `ExceptionResource` chama `FilamentExceptionsPlugin::get()` nos métodos estáticos de navegação, e o
  `filament-shield` percorre `Filament::getPanels()` no boot sem fixar o painel corrente: a resolução
  cai no default. Mesma armadilha já documentada do `Lockscreen`. Virou rule em
  `.ai/rules/providers-filament.md`.

- **`modelPruneInterval()` recebe DATA DE CORTE, não quantidade de dias.** `Exception::prunable()`
  faz `whereDate('created_at', '<=', $intervalo)`; passar `14` compararia com o ano 14 e nunca
  podaria nada. E precisa de `Carbon` mutável, porque o kit usa `Date::use(CarbonImmutable::class)`.

- **`nonQueued()` antes de `width()`/`height()`** em `registerMediaConversions()`: os dois últimos
  devolvem o `ImageDriver`, não a `Conversion`. Virou rule em `.ai/rules/models.md`.

### Notas de adoção

Dois nomes de pacote do ranking estavam errados — vinham do slug da URL do diretório, que não expõe o
nome Composer. Corrigidos na wiki: `filament-exception-viewer` → **`bezhansalleh/filament-exceptions`**
(e a série para Filament 5 é a **4.x**, não a 5.x), e `filament-mail-log` →
**`tapp/filament-maillog`**.

Suíte: **408 casos**, 1135 asserções (era 388). PHPStan 0 erros. FilaCheck 17 regras.

## [0.16.9] - 2026-08-17

### Corrigido

- **`create-project` da v0.16.8 nascia sem `phpunit.xml`, `pint.json` e `phpstan.neon`.** O
  `export-ignore` dos três tirava do pacote distribuído justamente os arquivos que os scripts
  `test`, `lint` e `types:check` do `composer.json` — que seguem no dist — precisam para rodar.
  Os três voltaram ao pacote, e o `.gitattributes` agora explica por que não podem sair: eles
  estão em `KitUpdate::CAMINHOS_DO_KIT`, e `tests/Kit/KitUpdateTest.php` falha se o
  `export-ignore` voltar.

- **Todo login na suíte de testes custava ~7s numa chamada de rede a `repo.packagist.org`.** O
  `filament-composer-release-notifier` enfileira o `SyncComposerReleaseSnapshotsJob` no evento de
  `Login`; com `QUEUE_CONNECTION=sync`, o job rodava dentro do teste. Media 9,776s no listener,
  contra 0,014s do listener do log de autenticação. Pesava em todo caso que autentica de verdade
  — formulário de login, aceite de convite, destravar sessão — e no CI a latência estourava a
  espera do `assertPathIs('/app')`, derrubando o login pela tela de `tests/Browser/PerfisTest.php`.
  O `phpunit.xml` agora desliga o notifier na suíte (`FILAMENT_COMPOSER_RELEASE_NOTIFIER_ENABLED`),
  o que afeta só o listener: o resource de releases do painel `/infra` segue registrado.
  `tests/Kit/BloqueioDeSessaoTest.php`, caso do destravamento: 14,0s → 3,4s.

### Alterado

- **Timeout do `pest-plugin-browser`: 20s → 45s** (`tests/Pest.php`), como folga para a primeira
  tela de cada arquivo, que ainda paga a compilação das views.

## [0.16.8] - 2026-08-17

### Segurança

- **Ações do CI presas por SHA** em vez de tag móvel (`actions/checkout`, `shivammathur/setup-php`,
  `actions/setup-node`), e o repositório ganhou `SECURITY.md` e `dependabot.yml`. Apontamentos do
  Plumb.

## [0.16.7] - 2026-08-17

### Corrigido

- **Título dos READMEs duplicado na página do plugin no site do Filament.** Removeu-se o
  cabeçalho `# starter-kit-easy` dos arquivos `README.md` e `README.en.md`, mantendo a imagem
  com a classe `filament-hidden` já ajustada na versão anterior.

## [0.16.6] - 2026-08-17

### Corrigido

- **Imagens duplicadas na página do plugin no site do Filament.** As logos do `README.md` e
  `README.en.md` passaram a usar a classe `filament-hidden`, ocultando a imagem no site da Filament
  enquanto a mantêm no repositório.

## [0.16.5] - 2026-08-16

### Alterado

- **`composer test:kit` roda em paralelo por padrão: 12m26s → 3m36s** nesta suíte (20 núcleos),
  com os mesmos 355 casos e 1047 asserções. Cada worker tem o próprio banco porque o `phpunit.xml`
  usa SQLite `:memory:`, que é por processo.

  A troca de `--group=kit` por `--testsuite=Kit,Tenancy` resolve um segundo problema junto: o
  `pest-plugin-browser` sobe o Playwright já na **coleta**, ao parsear qualquer arquivo com
  `visit()`, **antes** de qualquer filtro de grupo ser consultado — e num projeto recém-instalado,
  sem os browsers baixados, `--group=kit` morre em `PlaywrightNotInstalledException` sem rodar um
  único teste. As duas seleções cobrem o mesmo conjunto: o `tests/Pest.php` marca as duas pastas
  com o grupo `kit`.

  E um terceiro, silencioso: `composer test:kit --parallel` é **engolido** pelo Composer — só
  `composer test:kit -- --parallel` encaminha o argumento. Com o paralelo virando padrão, ninguém
  precisa saber disso.

- **Novo `composer test:kit:serial`.** Paralelo embaralha a ordem e usa processos separados; se uma
  falha aparecer só nele, é sinal de teste que depende de ordem ou de estado compartilhado — e a
  diferença entre os dois comandos **é** o diagnóstico.

  `composer test` e `composer test:browser` seguem como estavam: browser em paralelo multiplica
  processos de navegador e vira timeout.

## [0.16.4] - 2026-08-16

### Alterado

- **⚠️ O papel `admin_organizacao` passou a se chamar `admin_app`.** É quebra para quem já
  instalou e escreveu código com esse nome — `hasRole('admin_organizacao')`, `@role`, `@can`,
  policies, seeders próprios. Uma migration renomeia o papel **no banco**
  (`rename_admin_organizacao_role`), porque papel é dado e mudar só o seeder não alcançaria quem
  já está rodando; o **seu** código ela não alcança. Procure pelo nome antigo antes de atualizar.

  A migration é condicional: num projeto single-tenant, que nunca semeou esse papel, ela não cria
  nada — papel a mais é papel que alguém atribui sem querer.

- **Os papéis do kit têm nome de gente na interface.** `master_global` → **Administrador Geral**,
  `admin_app` → **Administrador App**, `panel_user` → **Painel App**. Antes o Title Case derivava
  da chave e produzia "Master Global" e "Panel User" — inglês, e sem dizer o que o papel faz.
  As chaves não mudam (fora a do item acima), e um papel criado por você em `/admin` continua
  derivando da própria chave.

### Corrigido

- **A suíte do kit quebrava em projeto personalizado.** Um projeto que escolheu a cor Violet e
  chamou a organização de "Universidade" via **cinco casos falharem** — a URL do cadastro vira
  `/admin/universidades`, o `/admin` nasce violeta em vez do âmbar padrão, e o plural sugerido
  deixa de ser "Organizações". Nenhum era regressão.

  E é isso que tornava o estrago grave: o `composer test:kit` existe para dizer se a **fundação**
  continua íntegra depois de um `kit:update`, e um vermelho por diferença de configuração não
  deixa ninguém distinguir uma coisa da outra.

  O `phpunit.xml` passa a fixar `KIT_COR_PRIMARIA`, `KIT_DEMO` e os rótulos de tenancy, pelo mesmo
  motivo por que já fixava banco, fila e e-mail: a suíte roda contra a configuração do kit, não
  contra a do projeto.

## [0.16.3] - 2026-08-16

### Corrigido

- **Quem já tinha conta era convidado para outra organização e não achava onde aceitar.** A tela de
  aceite manda essa pessoa entrar e promete, com todas as letras, que "o convite aparece no menu do
  seu usuário" — e o menu contava zero. Beco sem saída: autentica e não tem o que fazer.

  A causa não estava no convite. O `Panel::boot()` do Filament registra um escopo global **no
  model** de todo resource escopado por tenant (`Panel.php:85-90`). Como existe um
  `ConviteResource` no painel `/app`, **toda** query de `Convite` dentro de um request de
  `/app/{organização}` nascia filtrada pela organização corrente — inclusive a que conta as ofertas
  recebidas. A oferta pertence à organização de **destino**, que não é a corrente.

  `Convite::pendentesPara()` passa a ignorar esse escopo — só ele, e não `withoutGlobalScopes()`,
  para não derrubar de carona um escopo futuro que seja legítimo ali. A pergunta é, por definição,
  entre organizações: "o que endereçaram a esta pessoa, em qualquer lugar".

- **Dois botões idênticos de criar na mesma tela.** Convites, Usuários e Projetos do painel de
  negócio registravam `CreateAction` no cabeçalho da **página** e no `headerActions()` da
  **tabela**. Ficou só o da página, que é a convenção das outras sete listagens do kit.

- **Rótulos em minúscula.** O kit desliga o title-case automático do Filament (ele produzia
  "Agentes De IA", que é regra do inglês), então o rótulo vale exatamente como escrito — e os
  painéis divergiram: `/admin` dizia "Convite" e `/app` dizia "convite". Padronizados `Convite`,
  `Usuário`, `Projeto` e `Execução de IA`.

### Alterado

- **Papéis são exibidos em Title Case.** `master_global` virava rótulo de tela em sete lugares, e
  identificador não é rótulo. A **chave não muda** — ela é o que vai em `assignRole()`, nos seeders
  e nas policies; muda só a exibição, por `App\Support\Papeis::rotulo()`, inclusive nos selects em
  que o papel é escolhido.

- **O campo que dá acesso ao painel diz isso.** `roles.painel` é a coluna que `User::canAccessPanel()`
  lê, e ela aparecia como "app" — parecia categoria. Agora o campo se chama **"Acesso ao painel"** e
  o valor lê "Acesso ao painel /app". Papel sem painel lê **"Não abre painel"**, em vez de um traço
  que o leitor tinha de interpretar: nulo não é coringa, e a tela passa a dizer isso.

- **O botão "fixar colunas" saiu de todas as tabelas.** O gerenciador de colunas fica no mesmo
  cabeçalho e já resolve organizar a tabela; dois botões para o mesmo objetivo é escolha a mais na
  cara de quem só quer ver a listagem. Para trazer de volta, é uma linha em
  `ConfiguraFilamentGlobal::aplicaMacrosDeColuna()`.

## [0.16.2] - 2026-08-16

### Adicionado

- **A recuperação de senha ganhou o layout do Auth Designer, espelhado.** As telas de
  `/{painel}/password-reset` não passavam pelo plugin — caíam no layout padrão do Filament, sem
  arte e sem alternador de tema. Agora usam a mesma arte do login com o eixo invertido:
  **arte à direita, formulário à esquerda**. É o sinal de que se saiu do login, sem trocar cor,
  texto ou marca. Vale para os três painéis.

### Corrigido

- **O resource de exemplo aparecia em todo projeto.** `Projetos` é a demonstração do isolamento
  entre organizações, criada por `kit:tenancy --demo` — mas não tinha guarda nenhuma e ocupava o
  menu do `/app` de qualquer instalação, com ou sem multi-organização. O painel de negócio nasce
  **vazio** de propósito: ninguém sabe o que o seu projeto vai construir.

  Agora ele exige as duas condições: multi-organização ligada **e** demo. A segunda não existia —
  o `--demo` só rodava o seeder —, então nasceu a chave `KIT_DEMO` / `config('kit.demo')`, que o
  próprio comando escreve. Sem ela a demo nasceria invisível: dados no banco e menu vazio.

  A guarda é `canAccess()` **e** `shouldRegisterNavigation()`. Só o segundo tiraria o item do menu
  deixando a rota de pé e a busca ⌘K oferecendo "Criar projeto" — affordance para uma tela que não
  deveria existir ali.

  > Num projeto que já rodou `kit:tenancy --demo`, acrescente `KIT_DEMO=true` ao `.env` para
  > continuar vendo a tela de Projetos.

- **O plural sugerido para o rótulo da organização usava a regra do inglês.** Quem apertasse Enter
  nas duas perguntas da instalação via **"Organizaçãos"** oferecido. Quando o rótulo não é
  alterado, a sugestão passa a vir de `config('kit.tenancy.label_plural')` — só um rótulo novo cai
  no palpite `+s`, que acerta as palavras que alguém de fato escolhe aqui (Empresa, Escola, Loja).

## [0.16.1] - 2026-08-16

### Corrigido

- **As perguntas da instalação nunca apareciam.** A 0.16.0 saiu com a feature inteira se pulando
  sozinha, em todo `create-project`, sem erro nenhum.

  O gate era "o `.env` já existia antes desta execução?". Só que o `composer.json` traz, desde o
  skeleton do Laravel, um `post-root-package-install` que copia `.env.example` para `.env` — e ele
  roda **antes** do `post-create-project-cmd` que chama o `kit:install`. A resposta era sempre
  sim.

  O sinal passou a ser a `APP_KEY` vazia, que é o que significa "este projeto nunca foi
  instalado". A decisão virou `CustomizadorDaInstalacao::devePerguntar()`, pura, com tabela-verdade
  testada — e um teste estrutural proíbe voltar a decidir por existência de arquivo, porque esse é
  o tipo de defeito que nenhuma suíte pega: a sequência que o expõe é a do Composer, não a do Pest.

- **Instalação sem terminal agora se explica.** O Composer só repassa o terminal ao script quando
  ele mesmo consegue (`ProcessExecutor::executeTty`), e em várias combinações de sistema e console
  isso não acontece — o `artisan` roda com a entrada fechada e todo prompt é pulado. Continuar
  pulando é o certo; ficar calado não era. Quando o projeto é novo e não há terminal, a instalação
  termina avisando o que aconteceu e qual comando refaz a instalação **com** as perguntas
  (`php artisan kit:install --force`).

## [0.16.0] - 2026-08-16

### Adicionado

- **O `create-project` agora pergunta.** Cinco perguntas antes de tocar no banco,
  no mesmo lugar em que o `laravel new` faz as dele: nome do projeto, banco de
  dados, credenciais do administrador, cor primária dos painéis e modo
  multi-organização. As respostas são aplicadas pela própria instalação — `.env`,
  `config/permission.php` e `config/filament-shield.php` — e a config já carregada
  é alinhada, para que o `migrate` e os seeders **da mesma execução** usem o que
  foi escolhido.

  Todas têm resposta padrão: **Enter em tudo instala exatamente como antes**. A
  primeira pergunta é "personalizar agora?", que pula todas de uma vez, e
  `--no-custom` faz o mesmo pela linha de comando. Sem terminal (CI, Docker,
  `--no-interaction`) nada é perguntado — o Composer só repassa o TTY ao script
  quando ele mesmo é interativo (`EventDispatcher::executeTty`).

  Ao final: resumo do que mudou, os sete itens da lista "Personalize seu projeto"
  que continuam sendo editados à mão (cada um com o arquivo), a oferta de rodar
  `composer test:kit` e o convite para dar uma estrela ao kit — desligável com
  `--no-support`.

- **Escolha de banco na instalação: SQLite, PostgreSQL ou MySQL.** O padrão segue
  SQLite. PostgreSQL é o **recomendado** e a razão é funcional: é o único com
  `pgvector`, de que dependem as funções de IA local com busca semântica. Se o
  serviço escolhido não estiver de pé, o instalador avisa, **pula migrations e
  seeders** e imprime o comando para refazer — em vez de derramar duas falhas de
  PDO em cascata.

- **`KIT_COR_PRIMARIA`.** A cor primária dos três painéis passou a ser
  configuração, e não edição de `PanelProvider`. Nome de uma cor da paleta do
  Filament; vazio mantém o padrão. Nome inválido volta ao padrão em vez de
  derrubar toda página com `Undefined constant`. A cor de uma **organização**
  continua vencendo esta dentro de `/app/{slug}` — o `Panel::boot()` registra as
  cores do painel antes dos `bootCallbacks`, e quem registra por último vence.

- **Multi-organização ligada na instalação não recria o banco.** Os três passos
  não destrutivos do `kit:tenancy` — a flag no `.env`, `permission.teams` +
  `tenant_model` do Shield, e o alinhamento da config em memória — saíram para
  `App\Support\AtivadorDeTenancy` e rodam **antes do primeiro migrate**. O
  `kit:tenancy` segue existindo, e segue destrutivo, para quem decide depois.

## [0.14.3] - 2026-08-15

### Corrigido

- **A marca de versão do kit ficou defasada três releases seguidas.**
  `config('kit.version')` apontava para `0.13.1` enquanto as tags já eram
  `v0.14.0`, `v0.14.1` e `v0.14.2`.

  Não é cosmético: é dessa chave que o `kit:update` parte para comparar
  (`KitUpdate.php:383`). Com ela atrasada, quem instalasse uma 0.14.x e rodasse
  a atualização veria como "novidade" o que já tinha — e teria de revisar
  arquivo a arquivo um diff que não era dele.

  O comando **grava a chave sozinho** ao final de cada atualização, que é o
  fluxo normal; o que faltava era o passo equivalente no **release**, onde a
  tag é criada à mão. Fica registrado aqui como parte da checklist: subir a
  versão em `config/kit.php` **antes** de taggear.

## [0.14.2] - 2026-08-15

### Corrigido

- **O CI não rodava um único teste desde a 0.13.0.** O job `qualidade` morria em
  `PlaywrightNotInstalledException` — e Pint, PHPStan e as 230 asserções que
  vinham depois nunca eram exercidos. `--exclude-group=browser` filtra na
  **execução**, mas o `pest-plugin-browser` sobe o Playwright já na **coleta**,
  ao parsear qualquer arquivo com `visit()`
  (`UsesBrowserTestCaseMethodFilter.php:57-60`): o grupo nunca chegava a ser
  consultado.

  Trocado por seleção de suíte — `--testsuite=Unit,Feature,Kit,Tenancy` —, que
  tira `tests/Browser` e `tests/BrowserTenancy` da coleta. As telas seguem
  cobertas no job `telas`, que tem Node e os browsers.

- **Title case no menu, que é regra do inglês.** `getNavigationLabel()` cai em
  `getTitleCasePluralModelLabel()` e aplica `Str::ucwords()` a **toda** palavra,
  preposição inclusive: "Agentes De IA", "Logs De Autenticação", "Pacotes Do
  Composer". Desligado por `Resource::titleCaseModelLabel(false)` no
  `ConfiguraFilamentGlobal` — chave estática, então vale também para os
  Resources de plugin de terceiro, que é justamente onde o kit não tem como
  declarar label.

- **Cinco telas do `/infra` ainda saíam em inglês.** O kit promete UI 100% em
  pt-BR, inclusive nos plugins que só trazem inglês. Traduzidos
  `filament-logs-explorer` e `filament-dependency-graph` (o pacote tinha
  `lang/`, o kit não tinha publicado), completado o
  `filament-jobs-monitor` (faltavam 84 das 116 chaves, caindo no fallback `en`)
  e o `resized-column`, e publicadas as views do `filament-command-center`, que
  tem o texto no Blade.

## [0.14.1] - 2026-08-15

### Adicionado

- **Caveman e Ponytail versionados para os agentes sem plugin.** A `feature-wiki`
  depende **por nome** de `/ponytail-review` (auditoria obrigatória do plano),
  `ponytail` (execução) e `caveman` (comunicação). No Claude Code os dois chegam
  como plugin; nos outros agentes não existe sistema de plugin, e a skill
  invocava um comando que não estava lá. Agora as três vão versionadas em
  `.agents/`, `.ai/` e `.junie/` — cópias MIT, com o `LICENSE` original junto.

  `.claude/skills/` fica **de fora de propósito**: o plugin já está habilitado em
  `.claude/settings.json`, e a cópia criaria duas `ponytail` ativas ao mesmo
  tempo. Fora do Claude Code a invocação perde o namespace: `/ponytail-review`,
  não `/ponytail:ponytail-review`.

  `boost:update` não apaga essas pastas — ele só remove skill que já rastreou e
  saiu do `boost.json`, e nenhuma das três está listada lá.

- **`README`: o ciclo de uma feature com agente.** As sete etapas, cada uma com o
  arquivo que produz e por que ele existe — do requisito imutável (00) ao
  relatório de QA (06) e à regra durável em `.ai/rules`. Mais o que isso muda na
  prática: contexto vira arquivo em vez de histórico de chat, e correção vira
  regra em vez de lembrança.

## [0.14.0] - 2026-08-14

O kit passa a levar junto **como a feature é feita**, não só o que ela usa: as
skills que orquestram wiki, QA e regra durável, e o roteiro que lista o que já
existe antes de alguém reimplementar.

### Adicionado

- **Skill `feature-wiki`.** Toda feature nova começa por `wikis/specs/{branch}`
  com cinco arquivos obrigatórios: requisito bruto **imutável** (00), plano de
  ação, decisões arquiteturais, tracking e casos de teste — mais o roteiro de
  navegador (05) quando a feature tem tela. O requisito nunca é reescrito para
  caber na implementação: é ele que julga a entrega no fim.

- **Skill `feature-quality-gate`.** A estação de QA depois de os testes
  passarem. Confronta requisito × plano × app rodando e monta a **matriz de
  rastreabilidade** — a cláusula que nunca virou passo, teste nem código aparece
  como linha vazia, que é a omissão que nenhuma suíte verde denuncia. Só lê e
  reporta em `06-relatorio-qa.md`; não corrige nada.

- **Skill `requirement-to-rule`.** Decisão que vale além da feature atual vira
  Project Rule em `.ai/rules` pela tool `record-rule`, com quatro gates
  (durável, escopável por path, não-inferível, não-redundante) e aprovação
  explícita. Mantém o `index.md` atualizado — **regra fora do índice não é
  descoberta pelos agentes**.

- **Roteiro de features no `README`.** As 56 features (F-01…F-56) com onde fica,
  quem alcança, como conferir e o que já é testado sozinho — 🟢 suíte, 🔵
  navegador real, ⚪ sem teste. A última coluna é honesta: cinco features
  dependem de worker, cron, SMTP, Docker ou API key, e a tabela final diz o que
  acontece sem cada um.

### Alterado

- **Skill `pest-testing` atualizada para Pest 5**: Tia (`--parallel --tia`)
  rerroda só o que a mudança afetou e reproduz o resto do cache, sharding
  balanceado por tempo de execução, e as oito novas expectations de validação
  (`toBeEmail()`, `toBeUlid()`, `toBeIpAddress()`, …).

As skills são instaladas nos quatro diretórios que os agentes leem —
`.agents/`, `.ai/`, `.claude/` e `.junie/` — para valerem qualquer que seja a
ferramenta de quem clonar o kit.

## [0.13.1] - 2026-08-14

Identidade visual por organização, e dois defeitos de cor que ela revelou.

### Adicionado

- **Cor e logo por organização.** No `/admin` → Organizações, cada uma escolhe a
  cor primária e envia a logo. Ao abrir `/app/{organizacao}`, o painel inteiro
  veste a cor dela — botões, links, ícones, badges — e a **tela de bloqueio**
  mostra a logo do cliente no lugar da imagem base. Sem nada preenchido, a
  feature é **inerte**: o painel usa o default do Filament.

  Uma coluna de cor, não onze: `Color::generatePalette()` deriva as 11
  tonalidades de um hex, e o Filament escolhe a legível por contraste em runtime.

- **Página `view` no cadastro de organizações**, com o `ViewAction` na listagem.
  Era a única lacuna real do CRUD — create e edit já eram telas cheias.

### Corrigido

- **A cor da organização não chegava a toda a tela.** O CSS do
  `croustibat/filament-jobs-monitor` é registrado como asset **global**, e dentro
  dele as utilitárias vêm com a paleta âmbar **literal**
  (`.text-primary-600 { color: rgb(217 119 6) }`). Quem usa essas classes ficava
  âmbar mesmo com `--primary-600` dizendo outra coisa — na prática, o alternador
  de painel, que aparece em toda tela, ficava âmbar dentro de um painel verde.

  A correção vive em `resources/css/filament/kit.css`, registrado por
  `FilamentAsset::register()`. **Escrever a regra em `resources/css/app.css` não
  funcionaria**: o painel Filament não carrega o Vite da aplicação.

- **`AcoesDeCriacao` resolvia a URL sem fixar o painel.** Como o registry do
  Spotlight é singleton de container, num processo que atende dois painéis as
  ações do primeiro sobrevivem e tentam uma rota que só existe lá — `Route
  [...] not defined`, 500 numa tela sem relação com o resource citado. **Sob
  worker persistente (Octane) isso era defeito de produção.**

### Segurança

- **O upload da logo aceitava SVG.** `FileUpload::image()` gera a regra
  `mimetypes:image/*`, e `image/svg+xml` casa com ela — ao contrário da regra
  `image` do Laravel, que recusa. Com disk público, um SVG com `<script>` é
  servido pelo próprio origin da aplicação: abrir a URL executa o script com
  acesso ao cookie de sessão. Exige quem já administra organizações, então é
  escalada de insider, não porta anônima. Trocado por `acceptedFileTypes()`
  explícito.
- **A cor primária entrava sem validação.** `ColorPicker::hex()` não valida — só
  troca o formato do picker. Strings arbitrárias eram persistidas, e
  `generatePalette()` degradava para uma paleta **acromática**: o painel do
  cliente ficava cinza, sem erro em lugar nenhum.

## [0.13.0] - 2026-08-14

O kit ganha a camada de teste que não tinha: **navegador real, com JavaScript
executando, sobre as 52 telas dos três painéis**. Até aqui a cobertura de tela era
HTTP (`$this->get()`), que prova que o servidor devolveu 200 e nada além disso — e
um painel Filament é Livewire + Alpine, então o HTML pode vir íntegro com status
200 e a tela estar inutilizável porque um `x-on:click` estourou, porque um asset
do Vite não subiu ou porque um componente de plugin registrou erro no console.
Nenhuma dessas três falhas move o status HTTP.

A rodada também virou uma auditoria: **11 dívidas técnicas identificadas, uma
paga**, e duas Project Rules novas para o que foi aprendido não se perder. Wiki
completa em `wikis/specs/feature/wiki-regressao-telas/regressao-de-telas/`.

### Adicionado

- **Suíte de testes de browser** (`tests/Browser`, grupo `browser`), com 11
  cenários cobrindo **100% das 52 telas alcançáveis por URL fixa** — das 74 rotas
  GET dos painéis, 13 exigem `{record}`, 3 são endpoint JSON de passkey e 6 exigem
  estado ou token. Rode com `composer test:browser`, que embute o `npm run build`
  de que a suíte depende.

  O painel `/app` ganha aqui a **primeira cobertura de tela que já teve**: o
  smoke HTTP cobria 15 rotas de `/infra` e 3 de `/admin`, e o painel de negócio —
  o único que o consumidor do kit usa todo dia — tinha só o `GET /app` genérico.

  Fica **fora** do `composer test:kit` de propósito: aquele é o comando de
  resposta rápida depois de um `kit:update`, e browser em série custa ordens de
  magnitude mais que HTTP.

- **Validação de perfis pela tela.** Cada papel entra no painel dele e vê uma
  página de 403 **legível** no painel negado — o teste HTTP afirmava
  `assertForbidden()`, que passa igual se o usuário barrado receber tela branca.

- **Validação de dark mode.** `->inDarkMode()` nos três dashboards, e o alternador
  de tema exercitado por clique. Com uma ressalva honesta, que está na wiki:
  `assertSee()` **passa** com texto branco em fundo branco, então o teste prova
  que a tela abre sob `prefers-color-scheme: dark`, não que está legível. A
  legibilidade foi conferida por inspeção visual de 9 telas nos dois temas —
  nenhum texto ilegível, ícone sumido ou logo com fundo cravado.

- **Job de CI `telas`**, com Node, browsers do Playwright e build do Vite.
  Separado do job de qualidade, que passa a rodar `--exclude-group=browser`:
  registrar a testsuite nova fazia `php artisan test` incluí-la, e o CI quebraria
  em toda tela com `ViteException`.

- **Duas Project Rules** em `.ai/rules/`: `testes.md` (glob `tests/**`) e
  `testes-browser.md` (glob `tests/Browser/**`). A segunda registra os quatro
  fatos sobre o `pest-plugin-browser` que a doc oficial não diz e que custaram uma
  sonda inteira — entre eles que **o plugin sobe o próprio servidor in-process**,
  então `:memory:`, `RefreshDatabase` e `$this->actingAs()` continuam valendo
  dentro do navegador, e nenhum Herd ou `artisan serve` é necessário.

- **`tests/Kit/HelpersDeTesteTest.php`** — guarda automática contra helper de
  teste usado de outro arquivo. Usa `token_get_all()` e não regex, porque menção
  em docblock é comum nesta suíte e guarda com falso positivo ensina o time a
  ignorá-la.

### Corrigido

- **Helper de teste declarado dentro de arquivo de teste** (era a dívida
  bloqueante). Em PHP função é global no processo: quando o Pest carrega **todos**
  os arquivos, um helper declarado em `AlgumTest.php` vaza para o vizinho e tudo
  passa — o acoplamento fica invisível. Ele só aparece em execução **parcial**, que
  é o que fazem `--parallel`, `--tia` e `pest tests/Kit/AlgumTest.php`.

  Eram **7 erros** `Call to undefined function` em `--parallel`, e o `--tia` do
  Pest 5 — a feature que motivou o upgrade — era inutilizável. `usuarioCom()`,
  `noPainelDa()` e `pivotDePapeis()` foram para `tests/Pest.php`, e **dois clones
  desapareceram**: existiam só para escapar da colisão de redeclaração, cada um
  idêntico ao original, trocando um erro que estoura por duas funções iguais que
  ninguém percebe.

  Medido: `pest --parallel --group=kit` de 206/213 com 7 erros para **214/214** em
  196 s, contra 818 s em série — **4,2× mais rápido**.

- **`tests/Unit/ExampleTest.php` convertido para Pest.** Era o scaffolding
  class-based do Laravel, e o `--tia` **aborta a execução inteira** ao encontrar
  uma classe PHPUnit. Um arquivo esquecido desligava o Test Impact Analysis para o
  projeto todo.

### Alterado

- **Pest 4.7 → 5.1** e **PHPUnit 12.5 → 13.3** (requisito duro do Pest 5), mais
  `pestphp/pest-plugin-browser` 5.0 e `playwright`. São dependências de
  desenvolvimento: nada muda em runtime para quem usa o kit.
- `pest()->tia()->defaultBranch('main')->locally()` em `tests/Pest.php` — o default
  do TIA é `master`, e o `locally()` liga o TIA no desenvolvimento e o desliga em
  CI, como a doc do Pest recomenda.

### Conhecido

Dez dívidas seguem abertas, com custo estimado e caminho de correção em
`06-divida-tecnica.md`. As que mais importam:

- **Sem PCOV**, o `--tia` é impraticável: com Xdebug, em série não termina
  (abortado após 35 min), e `--parallel` derruba 4 dos 11 cenários de browser
  porque multiplica processos de navegador. O contorno são dois comandos.
- **Botão *Clear Cache* sem texto acessível** (a11y *critical*) no `/infra`, e
  **contraste 4.25:1** no indicador de ambiente (a11y *serious*, só no tema claro).
  Ambos em `vendor/`.
- **Render hook de plugin vaza entre painéis** no mesmo processo PHP: `/admin`
  isolado tem 0 botões de *Clear Cache* e 9 depois de visitar `/infra`. Impacto em
  produção hoje é nulo (sem Octane), mas os testes de browser validam um DOM
  contaminado.
- **Nenhum `data-testid`** nas telas, então os seletores são `id` de framework,
  texto visível e `aria-label`.

## [0.12.0] - 2026-08-14

O convite deixa de ser só uma porta para gente nova. Três features nasceram de
ler o código-fonte de dois pacotes que resolvem o mesmo problema —
[`jeffersongoncalves/teamkitv4`](https://github.com/jeffersongoncalves/teamkitv4)
(via `jeffersongoncalves/filament-teams`) e
[`offload-project/laravel-invite-only`](https://github.com/offload-project/laravel-invite-only).
**Nenhum dos dois é instalado**; o que se copiou foram ideias, e três decisões
saíram dos defeitos deles. Cada feature tem a wiki dela em `wikis/specs/main/`.

### Adicionado

- **Convite para quem já tem conta.** Convidar um endereço que já é usuário
  deixa de ser erro e passa a ser **oferta de acesso**: a pessoa entra com a
  senha que já tem, confirma, e é vinculada com o papel do convite. Ou **recusa**,
  e a recusa fica registrada — "ela disse não" é diferente de "o convite
  desapareceu".

  Era uma parede no caso mais comum de SaaS multi-tenant: a consultora que
  atende dois clientes, a funcionária em duas unidades. Antes, só o
  `master_global` resolvia, por `/admin` → Organizações → *Vincular usuário*; o
  `admin_organizacao`, a persona criada justamente para dar autonomia à
  organização, **não conseguia**.

  Duas vias, uma tabela, decididas **no aceite** e não na criação (entre criar e
  clicar passam dias, e a pessoa pode ter criado conta por outro caminho). Na via
  de conta nova o token é **suficiente**; na de oferta é **necessário mas não
  suficiente** — exige também que o e-mail do autenticado seja o do convite.

  Junto vem a **caixa de entrada de convites**, no menu do usuário do `/app` com
  a contagem das ofertas pendentes. Ela não substitui o link: vive sob
  `/app/{tenant}`, então não alcança quem tem zero organizações nem quem só tem
  papel de `/admin` ou `/infra`. Ganha o lugar dela por outro motivo — é o único
  lugar onde a **recusa** existe.

- **Convite em massa.** Colar vários endereços, um papel e uma organização para o
  lote, e o resultado por endereço: quantos foram e quais falharam, com o motivo
  de cada um. O lote **não aborta** por causa de um endereço torto.

- **Lembretes de convite pendente.** `kit:convites-lembrar`, agendado às 08:00,
  reenvia em D+3 e D+5. Idempotente e com catch-up: cron parado por dias não
  produz rajada, e cada convite recebe no máximo um lembrete por execução.

  O lembrete leva um **segundo token, também hasheado** (`token_lembrete`), e o
  link original **não é tocado**. Foi a saída do beco: o token em claro existiu
  só no momento do envio, e as alternativas eram rotacionar (um lembrete não
  entregue revogaria o convite) ou guardar uma cópia reversível no banco (que
  contradiria uma promessa já publicada aqui). Ver ADR-01 da wiki.

- **`email_verified_at` no aceite de conta nova**: o token prova posse do
  endereço, então pedir verificação depois é pedir a mesma prova duas vezes.
  Inócuo hoje; no dia em que alguém ligar `->emailVerification()`, sem isso todo
  usuário nascido de convite é barrado na porta.

### Corrigido

- **A subtração do `panel_user` não cobria Page nem Widget.**
  `Paineis::permissoes('app')` sai de `getEntitiesPermissions()`, que mistura
  Resources, Pages, Widgets e permissions custom — mas a subtração só varria
  Resources. Medido: 38 permissões no painel `app`, 36 alcançáveis, 2 não.

  Inofensivas hoje, mas o mecanismo estava aberto: a próxima Page de
  **administração** registrada no `/app` cairia na matriz do usuário comum — todo
  mundo virando administrador da própria organização, sem migration, sem 403 e sem
  log. E não era hipótese: quando o buraco foi encontrado a medição era 37/36/1;
  duas semanas depois já era 38/36/2, porque a feature de convite registrou
  `ConvitesRecebidos` como Page naquele painel. A "próxima Page" chegou, e
  continuou inofensiva por sorte.

  A matriz de nenhum papel mudou — verificado por dump antes/depois. O que mudou
  é o alcance da subtração.

- **`kit:update` não entregava `.ai/rules` nem as wikis.** Projeto novo recebia
  os dois; projeto que atualizava, nenhum dos dois. Para um kit cujo diferencial
  anunciado é "a documentação que o agente de IA lê antes de codar", isso
  significava entregar o **código** de uma feature e não a armadilha que ela
  documenta. `wikis/specs/` continua fora de propósito: é o histórico de
  planejamento do kit, e não do projeto de quem instalou.

- **O form de convite do `/app` recusava quem já tem conta.** Regra própria, além
  da do `/admin`, com comentário que já não valia. Efeito: a feature nascia
  desligada exatamente para a persona que a motivou. Achado por um caso de teste,
  não por leitura.

- **`save()` não gravava a limpeza do token de lembrete.** `save()` escreve só o
  que está sujo: numa instância carregada antes de um lembrete, o `forceFill` que
  zera `token_lembrete` igualava o valor ao `original` e **não entrava no UPDATE**
  — o link de lembrete sobrevivia a um reenvio que promete matá-lo, sem erro.
  Corrigido com `refresh()` na primeira linha de `enviar()`.

### Notas

- **Três decisões vindas dos defeitos dos pacotes analisados**, todas em
  [convenções](wikis/convencoes.md#armadilhas-já-resolvidas):

  - **Asserção de identidade vive no model, não na query da tela.** O
    `filament-teams` tem `TeamInvitation::accept(Authenticatable $user)` que faz
    `attach()` + `delete()` sem comparar e-mail nenhum — a única barreira é o
    `where('email', …)` da página. Enquanto a página for o único chamador funciona;
    o primeiro job, comando ou rota de API passa por cima sem nada acusar.
  - **Consumo por `update` condicional.** O `invite-only` faz check-then-act sem
    transação nem lock, então clique duplo dispara dois eventos de aceite e duplica
    o grant de papel. Onde não existe `unique` que salve, o
    `UPDATE … WHERE aceito_em IS NULL` é o que garante uso único.
  - **Não reprovar o formulário inteiro por causa de um item do lote.** O
    `inviteMany()` do `invite-only` só captura `InvalidArgumentException`, e o
    `unique` do schema dele derruba o lote inteiro num endereço com convite
    recusado.

- **O agrupamento do `orWhere` em `Convite::valido()`** é a armadilha mais cara
  desta versão, e o procedimento de "ver o teste falhar antes de implementar"
  mostrou que ela é pior do que parecia: `AND` liga mais forte que `OR`, então sem
  o closure o **token original** também perde os três filtros de estado — um
  convite já aceito volta a ser aceitável pelo link antigo, sem erro e sem log.

- **`config/` continua fora do `kit:update`.** As chaves novas
  (`kit.convites.limite_do_lote`, `kit.convites.lembretes_dias`) não chegam a
  projeto instalado; os defaults do código cobrem a ausência.

## [0.11.0] - 2026-08-13

Três features que se completam: o painel passa a ser dado do papel, o cadastro
de quem vem de fora passa por convite, e a organização ganha um administrador
próprio dentro do `/app`. Cada uma tem a wiki dela em `wikis/specs/main/`.

### Alterado — quebra deliberada

- **`/app` deixou de ser aberto a qualquer usuário autenticado.** Acesso a painel
  agora vem do papel, pela coluna nova `roles.painel`, e `User::canAccessPanel()`
  lê essa coluna no lugar da lista de nomes que estava escrita dentro do model.
  Usuário sem papel autentica e leva 403 nos três painéis — dar acesso virou um
  ato explícito.

  **Nulo não é coringa**: papel sem painel não abre painel algum. Quem entra em
  todos é o `master_global`, pelo `Gate::before`, como sempre foi.

  Painel **sem** tenancy (`/admin`, `/infra`) exige o papel atribuído no contexto
  global; painel **com** tenancy (`/app`) aceita o papel em qualquer organização,
  e quem barra a organização errada continua sendo `canAccessTenant()`, com 404 e
  não 403. É a propriedade que impede alguém promovido a `admin` dentro de uma
  organização de administrar a instalação inteira.

  **Ao atualizar**, rode os dois seeders e revise seus usuários:

  ```bash
  php artisan migrate
  php artisan db:seed --class=Database\\Seeders\\ShieldPermissionsSeeder
  php artisan db:seed --class=Database\\Seeders\\PapeisSeeder
  ```

- **`User::temPapelGlobal()` foi removido.** Quem o chamava troca por
  `temPapelDoPainel()` ou `isMasterGlobal()`. O método trocava o
  `PermissionRegistrar` do container e descarregava a relação duas vezes para
  responder uma pergunta de leitura; a relação nova `papeisEmQualquerContexto()`
  responde com um `exists()`.

- **`panel_user` deixou de receber a matriz inteira do painel `app`.** Com as
  telas de administração da organização registradas nesse painel, dar tudo ao
  perfil básico promoveria todo usuário comum a administrador — sem migration e
  sem erro nenhum. A subtração é por FQCN de Resource.

### Adicionado

- **Convite por e-mail.** `/admin` → **Convites**: e-mail, papel e (com tenancy) a
  organização. O link leva a `/app/register?token=…`, que é a página de registro
  nativa do Filament com uma guarda no `mount()` — sem token válido ela recusa,
  então o registro nunca vira cadastro aberto. Quem clica escolhe **só nome e
  senha**; o resto vem do convite, imposto pelo servidor.

  O token é a credencial: `Str::random(64)` gravado como `hash('sha256', …)`,
  válido **uma vez** (`aceito_em`) e por um **prazo**
  (`kit.convites.validade_em_dias`, 7 dias). Em claro ele existe no e-mail e em
  lugar nenhum mais — nunca é logado nem entra na trilha de auditoria. Token
  inexistente, expirado e já aceito dão a **mesma** resposta: distinguir
  confirmaria que o convite existiu.

  No aceite o papel é atribuído no contexto certo — global se o papel for de
  `/admin` ou `/infra`, a organização do convite se for de `/app`.

  O e-mail sai por Notification enfileirável: **sem worker no ar o convite não
  chega** (`QUEUE_CONNECTION=database`).

- **Administrador da organização** (`admin_organizacao`, só com a tenancy ligada).
  Ele administra a **própria** organização dentro do `/app` — cria usuários,
  convida por e-mail, vê só quem pertence à organização corrente — e **não entra
  no `/admin`**. Seis barreiras contra escalada de privilégio, cada uma com teste
  próprio: papéis oferecidos e gravados restritos ao painel `app`, atribuição
  sempre no contexto da organização, sem criar ou editar papéis, sem alcançar
  usuário de fora (nem trocando o id na URL), sem promover ninguém a
  `admin`/`infra`/`master_global`, e convite nascendo com a organização dele
  carimbada à força.

- **A tela de papéis agrupa as permissões por painel.** O `RoleResource` do Shield
  foi publicado no projeto (`app/Filament/Admin/Resources/Roles/`) porque o pacote
  não oferece hook para isso, e ganhou o campo **Painel**. As edições em relação
  ao vendor são mínimas de propósito — duas Pages e um método —, para o diff de um
  upgrade continuar legível.

- **`App\Support\Paineis`**: o mapa painel × Resource × permission, colhido na
  mesma fonte que o `shield:generate` usa. É ele que faz o `PapeisSeeder` recortar
  a matriz por painel em vez de adivinhar por substring — o casamento antigo
  (`str_contains($p, 'User')`) colocaria um `UserPreferenceResource` futuro no
  papel `admin` sem ninguém decidir.

- **`App\Models\Role`**, para a coluna `painel` ter tipo. `config/permission.php`
  passa a apontar `models.role` para ele.

- Regras novas em `.ai/rules/filament.md`, que é o que os cinco agentes de IA leem
  antes de escrever código: Resource ou RelationManager novo exige gerar as
  permissões; papel novo precisa declarar o painel; Resource de model sem relação
  de posse com o tenant precisa de `$isScopedToTenant = false` e de um
  `getEloquentQuery()` que falhe fechado.

### Corrigido

- **As permissões de `/app` e `/infra` nunca existiram no banco.** O
  `ShieldPermissionsSeeder` rodava `shield:generate --all --panel=admin` e mais
  nada, e o comando só enxerga o painel corrente. Agora ele varre os três: 79
  permissions viraram 186, e sete policies novas apareceram. Telas que estavam sem
  policy — logo, abertas — passam a exigir permissão.

- **A suíte de testes do kit nunca teve uma permission no banco.** O `$this->seed()`
  do Laravel passa por `PendingCommand`, que liga um mock de `OutputStyle` no
  container; comando chamado de dentro do seeder resolve esse mock e é engolido.
  O `shield:generate` terminava com exit 0, imprimia "79 permissions generated" e
  gravava **zero** linhas. Nada acusava porque os testes autenticavam como
  `master_global`, que vence pelo `Gate::before` justamente sem precisar de
  permission. `Tests\TestCase::seed()` passa a usar `Artisan::call` — medido: 0
  contra 186.

- **Rodar a suíte deixava a árvore de trabalho suja.** O `shield:generate` reescreve
  as policies com o estilo dele, e o seeder roda em todo `beforeEach`: o
  `composer test` seguinte falhava no `lint:check` e o `kit:update` recusava a
  árvore. O seeder passa a usar `--ignore-existing-policies`, o que também o torna
  idempotente de verdade — quem editou uma policy à mão não a perde ao gerar as
  permissões de um Resource novo.

- `kit:update` passa a cobrir `app/Support`, `app/Notifications`,
  `app/Models/Role.php` e `app/Models/Convite.php`. O teste que varre a árvore
  pegou os dois primeiros sozinho.

### Notas

- **`config/` continua fora do `kit:update`, de propósito**, então
  `permission.models.role` apontando para `App\Models\Role` **não chega** a quem já
  instalou — e não precisa: sem a troca, `painel` volta a ser atributo dinâmico e
  tudo funciona igual. É por isso que o `UserResource` tipa o papel pela classe do
  spatie e não pela do kit; com o type hint concreto, um projeto atualizado teria
  `TypeError` na tela de usuários.

- Seis armadilhas novas na tabela de
  [convenções](wikis/convencoes.md#armadilhas-já-resolvidas), todas encontradas
  executando e nenhuma visível na leitura do vendor. As três que mais custaram:

  - **A facade `FilamentShield` cacheia a instância resolvida**, e o
    `forgetInstance()` do container não a alcança — é preciso
    `Facade::clearResolvedInstance()` junto. Sem isso os três painéis devolvem o
    mapa do primeiro, e os três papéis nascem com a mesma matriz. Parecia sucesso.
  - **`->when()` numa relação Eloquent entrega o `Builder`**, não a relação:
    `wherePivot()` dentro do closure não é aplicado, sem erro nenhum.
  - **O Filament injeta parâmetro de closure por NOME, não por tipo** — o parâmetro
    tem de se chamar `$record`, e o erro só aparece ao renderizar o campo.

## [0.10.0] - 2026-08-13

### Adicionado

- **A tela de bloqueio de sessão agora usa o layout do login.** O
  `marjose123/filament-lockscreen` entrega a tela como `SimplePage` do Filament,
  então ela ignorava o `caresome/filament-auth-designer`: quem bloqueava a sessão
  caía numa caixa cinza no meio da tela, sem a arte, sem a marca e sem o
  alternador de tema. Agora é a mesma barreira do login, nos três painéis.

  Quem faz isso é `App\Filament\Pages\Auth\TelaBloqueio`, colocada no lugar da
  classe do pacote por um bind em `AppServiceProvider` — a rota do pacote resolve
  `LockerScreen::class` pelo container.

- **Tradução pt-BR do lockscreen** em `lang/vendor/filament-lockscreen/pt_BR/` —
  o pacote só traz inglês, e "Lock Screen"/"Sign In" apareciam na tela.

### Corrigido

- **`GET /{painel}/screen/lock` com a sessão destravada dava 500.** O `mount()` do
  pacote chama `redirect()` **sem `return`**; num processo onde o Livewire já
  instalou o Redirector dele, esse objeto chega onde o Laravel espera um código
  HTTP e o request morre em `ErrorException: Object of class
  Livewire\...\Redirector could not be converted to int`. É a mesma falha já
  registrada para o Command Center, e aqui doía mais: a URL fica em favorito e
  histórico do usuário. A `TelaBloqueio` sai por `HttpResponseException`.

- **"Bloquear sessão" estava no fim do menu do usuário**, depois do alternador de
  tema e colado em "Sair". O item que o pacote registra nasce sem `sort`, e a view
  do menu agrupa por `getSort() < 0`. Agora vem com `sort(-1)`, logo abaixo de
  "Meu perfil" — registrado em `bootUsing()`, porque plugin boota antes dos
  callbacks de boot e quem registra por último vence.

### Notas

- Armadilha nova na tabela de [convenções](wikis/convencoes.md#armadilhas-já-resolvidas)
  e em `.ai/rules/auth.md`: **a `TelaBloqueio` redeclara `protected static string
  $layout`**, e isso não é redundância com a trait `HasAuthDesignerLayout`. A trait
  faz `static::$layout = ...`; sem storage próprio na subclasse a atribuição cai no
  estático herdado de `Filament\Pages\Page` e o layout de login passa a vestir
  **toda** página Filament do processo (a de 2FA do Breezy morre em
  `getAuthDesignerConfig does not exist`). `tests/Kit/BloqueioDeSessaoTest.php`
  cobre em par: a tela nova com `fi-auth-layout`, e o `/admin` sem ele depois dela.

## [0.9.9] - 2026-08-13

### Corrigido

- **O `kit:update` precisa de DUAS rodadas quando ele próprio muda — e não dizia
  isso.** A lista de caminhos que filtra o diff é uma constante da própria classe
  `KitUpdate`, e o PHP já carregou a versão antiga em memória. Então a rodada que
  traz um `KitUpdate.php` novo ainda filtra pela lista VELHA: arquivo coberto só
  pela lista nova não entra. Verificado na prática — a correção da tela de
  usuários da 0.9.7 só apareceu na segunda rodada.

  O aviso de "atualizou a si próprio" agora manda rodar de novo com o mesmo
  `--from`, e diz como saber que terminou ("Nada a atualizar").

### Notas

- Recuperando um projeto que ficou para trás nos buracos de 0.9.1–0.9.7:

  ```bash
  php artisan optimize:clear
  php artisan kit:update --from=v0.8.0            # traz a lista de caminhos nova
  git add -A && git commit -m "kit:update, rodada 1"
  php artisan kit:update --from=v0.8.0 --no-branch # traz o que só a lista nova cobre
  composer test:kit
  ```

## [0.9.8] - 2026-08-13

### Corrigido

- **Metade do Filament do kit nunca chegava a quem instalou.** A correção da tela
  de usuários publicada na 0.9.7 não alcançou projeto nenhum: o
  `app/Filament/Admin/Resources/Users` não estava em
  `KitUpdate::CAMINHOS_DO_KIT`. Junto com ele estavam de fora
  `app/Filament/Admin/Resources/AgentesIa`, `app/Filament/Infra/Resources/AiRuns`,
  `app/Livewire/AssistenteChatWidget.php`, `app/Models/AgenteIa.php` e as
  policies de `User`, `Role` e `AgenteIa`.

  A causa é a granularidade: a lista tinha uma linha por subpasta do Filament
  (`Admin/Widgets`, `Admin/Resources/Tenants`, `Infra/Pages`…), e o que não
  ganhou linha própria simplesmente não existia para o `kit:update`. Agora entra
  `app/Filament` inteiro, mais `app/Livewire`, `app/Policies` e
  `database/factories`.

- **O teste que devia ter pegado isso era uma lista à mão.** O
  `tests/Kit/KitUpdateTest.php` cobrava 22 arquivos escolhidos a dedo — e
  `UserResource.php` não era um deles. Ele passa a **varrer a árvore**: todo
  arquivo sob `app/`, `database/factories`, `database/migrations` e
  `database/seeders` precisa estar coberto, com uma allowlist explícita para o
  que não é do kit. A varredura roda só no repositório do kit (detectado pelo
  `.github`, que é `export-ignore`), porque em projeto instalado o model e o
  resource do usuário moram nesses mesmos diretórios.

### Notas

- **Quem já atualizou até a 0.9.7 precisa comparar a partir da 0.8.0 uma vez.**
  O `kit:update` compara duas tags: indo de 0.9.7 para 0.9.8 o diff traz apenas o
  que mudou entre elas, e os arquivos que estavam fora da lista **não voltam**.
  Para recuperar tudo o que os buracos de 0.9.1–0.9.7 engoliram:

  ```bash
  php artisan kit:update --from=v0.8.0
  ```

  É também o que traz o `app/Models/Tenant.php` com `HasName` (correção da 0.9.3),
  sem o qual `/app/{tenant}` responde 500 —
  `FilamentManager::getTenantName(): Return value must be of type string, null returned`.

- `config/` segue fora da lista de propósito: é o que cada projeto calibra, e
  sobrescrever apagaria ajuste seu. A exceção é `config/kit.php`, a marca de
  nascença.

## [0.9.7] - 2026-08-13

### Corrigido

- **Salvar papéis do usuário em `/admin/users/{id}/edit` dava 500 com a tenancy
  ligada.** `NOT NULL constraint failed: model_has_roles.team_id`, na gravação —
  abrir a tela funcionava.

  O `Select::make('roles')->relationship('roles', 'name')` salva com
  `$relationship->sync()`, que escreve na pivot apenas as colunas da chave. Com
  multi-tenancy a `model_has_roles.team_id` é NOT NULL e ninguém a preenchia: o
  `wherePivot` que o spatie põe em `roles()` filtra **leitura**, não alimenta
  escrita. Quem carimba o `team_id` do contexto corrente é o
  `assignRole()`/`syncRoles()` — a API que o kit passou a usar, via
  `->saveRelationshipsUsing()`.

  Vale também para single-tenant, onde o sintoma era silencioso: o `sync()` cru
  não invalida o cache de papéis do spatie, então uma permissão recém-tirada
  continuava valendo até o cache expirar.

- Dois testes novos, em par, porque abrir a tela não cobre gravar (o
  `GET /admin/users` seguia verde com o salvamento quebrado): um em `tests/Kit`
  para o modo single-tenant e um em `tests/Tenancy` conferindo o `team_id` da
  pivot.

### Notas

- A armadilha ficou registrada em `.ai/rules/filament.md`: campo que grava
  `roles` ou `permissions` nunca usa o sync da relação.

## [0.9.6] - 2026-08-13

### Corrigido

- **`composer test:kit` estourava `model_has_roles.team_id` em projeto com a
  tenancy ligada.** Vinte e quatro testes de `tests/Kit` morriam com
  `NOT NULL constraint failed: model_has_roles.team_id` na primeira atribuição de
  papel. A suíte `tests/Tenancy` passava inteira, o que tornava o sintoma
  confuso: o modo multi-tenant funcionava, o single-tenant não.

  O modo de tenancy vive em três chaves que precisam concordar, e elas não vêm do
  mesmo lugar. `kit.tenancy.enabled` é env (`KIT_TENANCY`); `permission.teams` e
  `filament-shield.tenant_model` são arquivos que o `kit:tenancy` reescreve em
  **disco**. O `Tests\TestCase` alinhava só a primeira — então num projeto com a
  tenancy ligada as suítes single-tenant migravam o schema COM as colunas de team
  (`permission.teams` ainda `true`) e atribuíam papel SEM contexto de team
  (`kit.tenancy.enabled` já `false`, e é essa flag que o
  `KitServiceProvider::configureTenancy()` usa para fixar o contexto global).

  Agora `usaTenancy()` decide as três, em `Tests\TestCase::createApplication()` —
  antes das migrations, com o `PermissionRegistrar` descartado para renascer
  sabendo do modo. O `Tests\TenancyTestCase` ficou só com a declaração do modo: o
  mecanismo deixou de estar duplicado nos dois arquivos.

- `tests/Kit/PaineisTest.php`: o teste `roda em modo single-tenant` passa a cobrar
  as três chaves, não só a primeira. É o que faz a dessincronia falhar dizendo o
  nome, em vez de virar um 404 ou um `NOT NULL` sem pista.

## [0.9.5] - 2026-08-13

### Corrigido

Os dois erros abaixo só apareciam em **projeto instalado** — no repositório do
kit a suíte passava inteira. É a pior categoria de bug para um starter kit: o
primeiro `composer test:kit` de quem instala falha, e nada no kit reproduz.

- **`.github` na lista de caminhos do `kit:update`.** O `.gitattributes` marca
  `/.github export-ignore`, então a pasta não vai no pacote distribuído — o CI é
  do kit, não do projeto que nasce dele. Mas ela estava em
  `KitUpdate::CAMINHOS_DO_KIT`, e daí duas consequências: o teste "só lista
  caminhos que existem de fato" falhava em toda instalação, e o `kit:update`
  (que lê o repositório git, onde a pasta existe) ofereceria o CI do kit ao
  projeto — justamente o que o `export-ignore` decidiu evitar.

  `tests/Kit/KitUpdateTest.php` passa a ler o `.gitattributes` e a cobrar que
  nenhum caminho `export-ignore` volte para a lista.

- **`GET /app` respondia 404 na suíte do kit quando a config estava cacheada.**
  Não era rota nem painel: `tests/Kit` pressupõe o modo single-tenant, e o
  `Tests\TestCase` garantia isso escrevendo `KIT_TENANCY=false` no ambiente antes
  do bootstrap. Com um `bootstrap/cache/config.php` no lugar, o `env()` nem é
  consultado — a tenancy voltava a ligar, o `->tenant()` reescrevia o painel para
  `/app/{tenant}` e o dashboard sumia. A tela de login seguia de pé, o que
  escondia a causa.

  O `Tests\TestCase` agora aponta `APP_CONFIG_CACHE` e `APP_ROUTES_CACHE` para
  arquivos inexistentes: nos testes o Laravel boota da fonte, sem apagar o cache
  do projeto. Ambos os caches congelam decisões de um ambiente e nunca deveriam
  valer numa suíte que alterna modos do kit.

  `tests/Kit/PaineisTest.php` ganhou o teste `roda em modo single-tenant`, para a
  premissa quebrar com nome em vez de virar um 404 sem pista.

## [0.9.4] - 2026-08-13

### Corrigido

- **O `kit:update` não entregava a multi-tenancy.** Ele compara duas versões do
  kit restrito a uma lista fechada de caminhos, e essa lista não foi atualizada
  quando a feature nasceu: das versões 0.9.1 a 0.9.3, um projeto já instalado só
  recebia `config/kit.php` — a marca de versão, sem nenhum dos arquivos. A
  feature existia no repositório e era invisível na prática.

  Entraram na lista: `app/Console/Commands` (que só cobria dois comandos),
  `app/Http/Middleware`, `app/Policies/TenantPolicy.php`, os resources de
  tenants e da demo, `app/Models/User.php`, `Tenant.php` e `Projeto.php`,
  `database/migrations`, `database/seeders`, `database/factories/TenantFactory.php`
  e as suítes `tests/Tenancy`, `tests/TestCase.php` e `tests/TenancyTestCase.php`.

- `tests/Kit/KitUpdateTest.php` passa a cobrar a lista: 22 arquivos da fundação
  precisam estar cobertos, e todo caminho listado precisa existir. É o que faz a
  lista envelhecer com barulho em vez de em silêncio.

### Notas

- Diretório na lista é seguro mesmo com arquivos seus dentro: a comparação é
  kit-versão-A × kit-versão-B, então um arquivo que só existe no seu projeto
  nunca entra no diff. `app/Models` continua arquivo a arquivo, onde a colisão
  de nome com um model seu é plausível.
- Quem atualizou para 0.9.1–0.9.3 e recebeu só o `config/kit.php` precisa
  comparar a partir da última versão anterior à tenancy — que é a **0.8.0**,
  não uma 0.9.0 (essa nunca existiu como tag; a série foi de 0.8.0 para 0.9.1):

  ```bash
  php artisan kit:update --from=v0.8.0
  ```

## [0.9.3] - 2026-08-13

### Corrigido

- **Trocar para o painel `/app` estourava `TypeError` com tenancy ligada.**
  O `FilamentManager::getTenantName()` é tipado como `string` e cai em
  `$tenant->getAttributeValue('name')` quando o model não implementa `HasName`
  — a coluna do kit é `nome`, então o retorno era `null`. `App\Models\Tenant`
  passa a implementar `Filament\Models\Contracts\HasName`.

  A lição fica documentada em `wikis/arquitetura.md`: toda coluna em pt-BR que
  o Filament espera em inglês precisa de um contrato, e esse tipo de erro só
  aparece ao renderizar a página — nenhum teste de model chega lá.

- Testes de **requisição HTTP real** ao painel de negócio (`/app/{slug}`), que
  é o que teria pego o erro acima. Um deles trava também a propriedade de
  segurança de responder **404, e não 403**, num tenant não vinculado: 403
  confirmaria a existência do tenant e permitiria enumerar os clientes da
  instalação por varredura de slug.

### Alterado

- Os testes passam a ligar a tenancy pelo **ambiente**, antes do bootstrap: o
  `AppPanelProvider` lê a flag durante o boot para registrar as rotas com
  `/{tenant}`, e config ajustada depois chegava tarde (as rotas nasciam sem o
  segmento e o painel dava 404).
- `wikis/receitas.md` corrigido: acesso a tenant não vinculado é 404, não 403.

## [0.9.2] - 2026-08-13

### Corrigido

- **`kit:tenancy` criava as tabelas de permissão sem a coluna de tenant.** O
  comando rodava `config:clear` e em seguida `migrate:fresh` no MESMO processo —
  mas `config:clear` apaga o arquivo de cache, não recarrega a config já em
  memória. A migration do spatie lia `permission.teams` ainda como `false` e
  criava as tabelas sem `team_id`. O banco ficava de pé, o comando terminava com
  sucesso, e o erro só aparecia no primeiro login:
  `SQLSTATE[HY000]: no such column: model_has_roles.team_id`.

  Agora o comando alinha a config em memória e descarta o singleton
  `PermissionRegistrar` antes de migrar, e **confere o schema ao final** — se a
  coluna não existir, falha alto em vez de entregar uma instalação quebrada.

- Dois testes novos travam a invariante: a existência das colunas de team e a
  atribuição de papel no contexto global (o caminho dos seeders).

### Alterado

- `App\Policies\TenantPolicy` passa a ser a saída canônica do `shield:generate`
  (assinaturas com o model, conjunto completo de métodos).

## [0.9.1] - 2026-08-13

### Adicionado

- **Multi-tenancy opt-in.** `php artisan kit:tenancy` liga o modo multi-tenant;
  sem ele o kit continua single-tenant e nada muda. Com o modo ligado, o painel
  `/app` vira `/app/{tenant}` e o usuário só enxerga os tenants aos quais está
  vinculado; o `/admin` ganha o cadastro de tenants e o vínculo de usuários; o
  `/infra` segue global, porque saúde, filas e logs são da instalação e não de
  um cliente.
- **Vocabulário separado do rótulo.** O código usa o padrão da API do Filament
  (`Tenant`, `tenants`, `tenant_id`, `getTenants()`), e o que o usuário lê vem de
  `config('kit.tenancy')` — `label`, `label_plural` e `slug`, que nascem como
  "Organização"/"organizacoes" e cada projeto troca pelo termo do seu negócio
  sem tocar em código.
- **`App\Traits\BelongsToTenant`** para as models de negócio: relação `tenant()`,
  escopo global e preenchimento automático de `tenant_id`. O escopo existe porque
  o Filament só recorta o que passa por um Resource — job, comando, listener e
  API ficariam de fora.
- **Papéis por tenant** (`permission.teams`): definição do papel global
  (`roles.team_id` nulo) e atribuição por tenant. Como `model_has_roles.team_id`
  é NOT NULL e o spatie não tem atribuição global, o kit usa o sentinela
  `Tenant::CONTEXTO_GLOBAL` para os papéis que governam `/admin` e `/infra`.
- **Cenário de demonstração** com `--demo`: dois tenants, três usuários e um
  resource no `/app` para ver o isolamento funcionando. Descartável — o comando
  imprime quais arquivos apagar.
- Ledger de IA e budget passam a gravar o tenant real (`ai_runs.tenant_id`).
- Suíte `tests/Tenancy/` (14 casos), no mesmo grupo `kit`.

### Alterado

- `composer test:kit` passa a rodar `--group=kit`, cobrindo as duas suítes.

## [0.8.0] - 2026-08-13

### Adicionado

- **`wikis/` — a documentação que o agente de IA lê antes de codar.** Sete
  documentos com o que o código não conta sozinho: arquitetura (os três
  painéis, a "cola", o ciclo do request, os três níveis de autorização),
  convenções e armadilhas já resolvidas, a camada de IA (agente como dado,
  fail-closed, ledger), receitas passo a passo, o mapa de agentes e skills e a
  lista de "quem é dono de qual tela" — para não reimplementar vendor.
  `wikis/README.md` é o ponto de entrada; `wikis/specs/{branch}/{feature}/`
  continua sendo onde a skill `feature-wiki` grava cada feature.
- **Skills e plugins de IA no kit.** `feature-wiki` (de
  `gsferro/laravel-ai-skills`) instalada via Boost e sincronizada para os cinco
  agentes; no Claude Code, os plugins Ponytail e Caveman habilitados em
  `.claude/settings.json`. As três cobrem camadas distintas — comunicação,
  planejamento e execução — e a fronteira entre elas está documentada.
- **README em inglês** (`README.en.md`), com troca de idioma no topo dos dois
  arquivos, e banner próprio (`art/banner-en.png`).
- **Seção "Pacotes instalados"** nos dois READMEs: 46 dependências, 11 de
  desenvolvimento e 6 de front-end, agrupadas por função no kit, com nota sobre
  os motores que rodam por baixo dos plugins.
- **Thumbnail 16:9** (`art/thumbnail.png`) para a página do plugin no
  filamentphp.com.
- Badge do Filament nos READMEs.

### Alterado

- Imagens dos READMEs passam a apontar para `raw.githubusercontent.com`, para
  renderizarem também no Packagist e em qualquer lugar fora do GitHub.

## [0.7.2] - 2026-08-12

### Adicionado

- `kit:update` recria pastas de teste declaradas no `phpunit.xml` que não
  existem em disco, com um `.gitkeep`. É a outra metade do bug da 0.7.1: quem
  já tinha o projeto criado não recebia a correção, porque `tests/Feature` é
  pasta do usuário e não entra nos caminhos do kit — e sem a pasta o PHPUnit
  aborta com exit 2.

## [0.7.1] - 2026-08-12

### Corrigido

- **`composer test` abortava com `Test directory "tests/Feature" not found`**
  em projeto novo. Ao mover os testes do kit para `tests/Kit`, a pasta
  `tests/Feature` ficou vazia — e git não versiona diretório vazio, então ela
  não existia no pacote distribuído e o PHPUnit parava com exit 2.
  Agora o kit entrega um `tests/Feature/ExemploTest.php` que serve de ponto de
  partida e mantém a pasta no repositório.

## [0.7.0] - 2026-08-12

### Corrigido

- **A busca ⌘K não aparecia na topbar.** O gatilho estava no render hook
  `USER_MENU_BEFORE`, que no Filament 5.7 renderiza DENTRO do dropdown do
  usuário. Agora usa `GLOBAL_SEARCH_BEFORE`, emitido pela topbar
  incondicionalmente — é o lugar exato do campo nativo.
- O gatilho passa a reusar a **marcação nativa** do campo de busca do Filament
  (lupa, sufixo com o atalho, mesmo visual), em vez de um botão próprio. O
  overlay abre em `setTimeout`: sem isso o próprio clique é visto como
  "clique fora" e fecha o painel recém-aberto.
- Ações "Criar X" na busca: a categoria de ações do pacote não estava
  registrada, então nada aparecia.

### Adicionado

- `App\Filament\Spotlight\AcoesDeCriacao`: sugestões "Criar X" com três
  guards (`canAccess`, `canCreate`, `shouldRegisterNavigation`). O discovery do
  pacote fica desligado — ele não checa permissão e derruba a tela de login
  com 500 ao resolver URLs sem contexto.
- Traduções pt-BR da busca (`lang/vendor/filament-search-spotlight`) e do painel
  de colunas fixas: o placeholder da topbar era a primeira coisa em inglês num
  painel inteiro em português.
- README reescrito: seção da busca ⌘K, badges de contagem (incluindo por que
  resources de terceiros não podem ter), armadilhas já resolvidas e capturas
  atualizadas.

## [0.6.1] - 2026-08-12

### Alterado

- Mensagem de "nada a atualizar" reescrita: diz que o projeto está na versão
  mais atual quando é o caso, e distingue o cenário de comparar com uma versão
  antiga (onde dizer "atualizado" seria mentira).

## [0.6.0] - 2026-08-12

### Corrigido

- **`composer test` falhava num projeto recém-instalado**: o `shield:generate`
  escreve as policies com o estilo dele, e o Pint reprovava três arquivos logo
  na primeira execução. O `kit:install` passa a formatar o código gerado.
- **`phpunit.xml` entra nos caminhos do `kit:update`** — sem ele a testsuite
  `Kit` nunca chegava a quem já tinha o projeto criado, e `composer test:kit`
  não existia.

### Adicionado

- `kit:update` relata o que mudou no `composer.json` do kit (pacotes e scripts)
  sem nunca aplicá-lo: sobrescrever esse arquivo apagaria as dependências do
  projeto. Foi assim que o script `test:kit` deixou de chegar em quem atualizou.

## [0.5.1] - 2026-08-12

### Alterado

- `kit:update` avisa quando atualiza a si próprio: o PHP já carregou a classe
  antiga em memória, então o comportamento (e as mensagens) da versão nova só
  valem na execução seguinte. Sem o aviso, parecia que a melhoria não tinha
  funcionado.
- README documenta que `config/kit.php` sempre aparece como modificado e que
  aplicá-lo substitui o arquivo inteiro, incluindo suas customizações.

## [0.5.0] - 2026-08-12

### Adicionado

- Testes do kit isolados em `tests/Kit` (testsuite `Kit` e grupo `kit`), com o
  atalho `composer test:kit`. Depois de um `kit:update` dá para verificar só a
  fundação, sem esperar a suíte do seu negócio. `tests/Feature` e `tests/Unit`
  ficam livres para os seus testes.

### Alterado

- `kit:update` grava a versão aplicada em `config/kit.php` automaticamente —
  antes ele pedia a edição manual, e esquecer isso estragava o diff da próxima
  atualização. Só a linha da versão é reescrita.
- `kit:update` passa a trazer também `tests/Kit`, para que a suíte da fundação
  acompanhe a atualização.

## [0.4.0] - 2026-08-12

### Adicionado

- `kit:update` aplica em lote: opções `--only-new` (só arquivos que ainda não
  existem no projeto — não sobrescreve nada) e `--all` (tudo, com uma
  confirmação para o conjunto). Durante a revisão arquivo a arquivo também é
  possível mudar para lote a qualquer momento, sem recomeçar.
- Com `--only-new`/`--all` o comando passa a ser scriptável: a aprovação veio
  na linha de comando, então ele roda sem terminal interativo.

## [0.3.1] - 2026-08-12

### Corrigido

- `kit:update --dry-run` não exige mais árvore de trabalho limpa: um relatório
  não altera nada, e cobrar isso atrapalhava justamente quem quer olhar antes
  de mexer. A exigência continua valendo para aplicar mudanças.
- O erro de árvore suja agora **lista os arquivos** que impedem a execução e
  lembra da opção `--dry-run` — antes só dizia que havia pendências.

## [0.3.0] - 2026-08-12

### Adicionado

- Comando `php artisan kit:update`: compara o projeto com uma versão nova do kit,
  mostra o que mudou e aplica só o que for aprovado, arquivo a arquivo. Vincula o
  repositório do kit de forma temporária e somente-leitura (tags em namespace
  `kit-*`), sugere um branch de trabalho e desfaz o vínculo ao sair.
- `config/kit.php` passa a registrar a versão do kit que originou o projeto,
  usada pelo `kit:update` como ponto de partida da comparação.
- README: seção completa sobre atualizar um projeto existente (comando e passo
  a passo manual).

## [0.2.0] - 2026-08-12

### Adicionado

- Documentação visual: banner, GIF da instalação e capturas dos três painéis em `art/`.
- Badges de downloads e de status dos testes no README.
- Dashboards preenchidos nos painéis admin e infra (StatPlus + widgets de funil,
  meta, breakdown, timeline e composição) sobre os dados que os painéis já têm.
- Badge de contagem animado no menu (`App\Filament\Concerns\BadgeContagemNavegacao`).
- Colunas redimensionáveis, reordenáveis e fixáveis como padrão de toda tabela,
  documentadas em "Configuração global do Filament".

### Corrigido

- **Spotlight (⌘K) não abria em nenhum painel**: faltavam as categorias e um
  gatilho visível — a busca nativa do Filament tinha sido desligada sem
  substituto. As categorias do kit checam `canAccess()`, então a busca não
  oferece tela que resultaria em 403.
- **Conflito de JavaScript entre pacotes**: os bundles do Pulse (dotswan) e do
  resized-column declaram constantes no escopo global; o segundo a carregar
  morria inteiro com `SyntaxError: Identifier '$e' has already been declared`,
  derrubando os gráficos do Pulse sem nenhum erro visível na tela. Agora os dois
  são carregados como ES module.
- **Grupos de navegação do painel infra** misturavam inglês e português
  (`Settings`, `System`, `Logins`): agora são Observabilidade, IA, Trilhas e Sistema.
- **Página 403 do Sentinel**: traduzida para pt-BR, expõe o diagnóstico de
  permissão apenas fora de produção, identifica a conta pelo e-mail em vez do id
  e o botão "Voltar" retorna à página anterior em vez da raiz.
- Demais páginas de erro (404, 419, 500, 503) traduzidas.
- Ações de filtro NÃO são mais customizadas globalmente: num `configureUsing()`
  elas atingiam tabelas sem filtro e derrubavam 8 telas do painel infra com
  `LogicException: Action ... must have a unique name`.
- Painel de colunas fixas (resized-column) traduzido para pt-BR.

## [0.1.0] - 2026-08-12

### Adicionado

- Skeleton Laravel 13 + Filament 5 instalável via `composer create-project gsferro/starter-kit-easy`.
- Comando `kit:install`: cria `.env`, gera `APP_KEY`, prepara o banco SQLite, migra,
  semeia papéis/permissões/usuário, publica assets e faz o build do front-end.
  Roda sozinho no `post-create-project-cmd` e é idempotente.
- Três painéis: `/app` (negócio, vazio de propósito), `/admin` (usuários, Shield,
  agentes de IA, onboarding) e `/infra` (health, backups, filas, logs, auditoria,
  caches, Command Center, Pulse, custos de IA).
- Fundação: traits `TemUuid` e `AuditsFillables`, `Gate::before` para `master_global`,
  `CarbonImmutable`, `prohibitDestructiveCommands` em produção, `Password::defaults()`,
  configuração global do Filament (tabelas, toggles, Panel Switch).
- Núcleo de IA com `laravel/ai`: catálogo de agentes no banco, guardrails encadeados,
  ledger `ai_runs` e chat com streaming. Inferência local por padrão (llama.cpp).
- Docker com profiles opt-in: `pgsql`+`redis` na base, `ai`, `mail`, `app`, `realtime`.
- Qualidade: Pest, Pint (setas alinhadas), PHPStan level 6, CI com job que prova o
  `create-project` ponta a ponta.
- Traduções pt-BR (laravel-lang) e UI dos painéis em português.
