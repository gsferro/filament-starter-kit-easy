---
paths:
  - 'app/**'
---

# App

## Papel se atribui dentro de ContextoDePapeis, nunca com assignRole cru
Com `permission.teams` ligado, `assignRole()` grava em `model_has_roles.team_id` o contexto **corrente do request** — e a relação `roles` do spatie é filtrada pelo team do request na leitura. Atribuir no contexto errado produz o pior sintoma possível: a pessoa autentica, o painel responde **200**, e ela não vê nada.

Foi Blocker na v0.19.1. `User::aprovar()` chamava `assignRole()` cru, e quem aprova está no /admin, cujo contexto é o global: o papel ia para `team_id = 0` com a organização em `id = 1`. E o estado era sem saída pela própria tela — a ação tem `visible = aprovacao_pendente` e a pendência é baixada antes, então a mesma tela não conserta o que acabou de fazer.

Use `App\Support\ContextoDePapeis::em($contexto, $usuario, $callback)`. Ele fixa o team, limpa o cache da relação nas duas pontas e restaura no `finally`.

O contexto certo: papel de painel COM tenancy (`app`) vai no `team_id` da organização — um por organização, se houver várias. Papel de painel SEM tenancy (`admin`, `infra`) vai em `Tenant::CONTEXTO_GLOBAL`, porque ser admin dentro de uma organização não é credencial para administrar a instalação. Ver `Convite::contextoDoPapel()` para o precedente.

E dentro do callback use `assignRole()`, NUNCA `sync()` na relação: o sync escreve só as colunas da chave e estoura `NOT NULL constraint failed: model_has_roles.team_id`.

Sinal de alerta na revisão: um `assignRole()` ou `syncRoles()` que não esteja dentro de um `ContextoDePapeis::em()`. Nesta rodada, `aprovar()` era o único caminho novo que escapava — o convite, o cadastro pelo registro aberto e o gerenciador de usuários da organização já passavam por lá.

## DTO no kit é spatie/laravel-data, em app/Data
Todo DTO estende `Spatie\LaravelData\Data`, mora em `app/Data/{Contexto}/`, é `final` e tem só propriedades `readonly` promovidas. O sufixo `Data` é RESERVADO para DTO: nenhum model, serviço ou enum pode terminar nele (num projeto irmão um Eloquent `*Data` convivia com os DTO e quebrou toda varredura).

A criação passa por FÁBRICA NOMEADA estática que chama `self::from()` — `new MeuData(...)` não roda os casts do pacote, e o defeito é silencioso. Mapeamento de payload externo é explícito, campo a campo; sem `#[MapInputName]`, porque o casing automático erra nas chaves irregulares dos provedores e falha em silêncio.

Credencial (`senha`, `password`, `token`, `secret`, `api_key`) NUNCA vira propriedade de Data: o objeto é serializável em `toArray()`, log e fila. Data também não é propriedade pública de componente Livewire/Filament — o `LivewireDataSynth` do pacote o reconstrói a partir do payload do navegador.

Coleção de sub-Data é array tipado (`list<XData>`); `DataCollection` só com a necessidade escrita no docblock. Consumo e resposta de API exigem Data.

Enforçado por `App\Support\GuardaDoPadraoDeDto` + `tests/Kit/DtoComLaravelDataTest.php` — o guarda expõe as raízes padrão como dado e o kit publicado passa verde nele. Ver `wikis/specs/feat/laravel-data-como-padrao-de-dto/`.

## Painel corrente por Paineis::correnteOuPadrao(), URL de painel nula por Paineis::url()
`Filament::getCurrentOrDefaultPanel()` é anotado `?Panel` e nunca é nulo; use `App\Support\Paineis::correnteOuPadrao(): Panel`. Com o PHPStan no level 8 (gate do `composer test`), a chamada direta reprova, e o atalho `?->` esconde que o nulo é impossível. Exceção: hub de cards e tudo que NÃO pode cair no painel padrão lê `Filament::getCurrentPanel()` e falha com `LogicException` quando é nulo (`DescobreCardsDoPainel::painelCorrente()`), senão o hub do /admin lista os cartões do /app.

`Panel::getUrl()` é nulo com tenant por domínio e `Panel::getLoginUrl()` é nulo em painel sem `->login()`: nunca passe isso a `redirect()`/`RedirectResponse` (congela a tela ou estoura `TypeError`). Use `Paineis::url($painel)` ou `$painel->getLoginUrl() ?? url($painel->getPath())` — a raiz do painel cai no `route('login')` pelo `redirectGuestsTo` padrão. Origem: `wikis/specs/feat/phpstan-nivel-8/` (ADR-02).

Painel por id é `Paineis::doId($id): Panel`, nunca `Filament::getPanel($id)->…`: desde o Filament 5.12 a fachada anota `?Panel` (o registry sempre devolveu `null` para id que não existe), e o helper falha com `LogicException` nomeando o id. Busca que tolera painel removido (id que sobrou em log) usa `Filament::getPanel($id, isStrict: false)?->…` e trata o nulo.

## URL pública de arquivo do disco é `asset('storage/'.$caminho)`, nunca `Storage::url()`
`Storage::disk('public')->url($caminho)` devolve a string **congelada** `APP_URL . '/storage'` de `config/filesystems.php`. `asset()` segue o host do request corrente. Os dois divergem sempre que o host efetivo não é o `APP_URL` — proxy, staging, HTTPS terminado fora, o servidor de teste do `pest-plugin-browser` (`127.0.0.1:porta`) — e aí a `<img>` quebra enquanto o resto da página carrega. Em console os dois são idênticos: **nenhum teste de feature/HTTP discrimina o bug**; só browser test ou um request com `Host` divergente o pega.

Já é a terceira vez que o mesmo defeito aparece no repo, sempre corrigido upstream na hora: `Tenant::urlDaLogo()` (e agora `urlDaLogoEscura()`), e `IdentidadeDoKit::doDisco()` — este último descoberto pelo CT-B01 de `feat/logo-dark-mode`, cuja `<img>` saía quebrada no screenshot.

Sinal de alerta na revisão: `Storage::url()`/`Storage::disk('public')->url()` gerando URL consumida por `<img>`, `href` ou CSS em código renderizado. Origem: `wikis/specs/feat/logo-dark-mode/` (RD-01, M4).
