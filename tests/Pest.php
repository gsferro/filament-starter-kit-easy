<?php

use App\Console\Commands\KitUpdate;
use App\Filament\Admin\Pages\HubDeAdministracao;
use App\Filament\Admin\Resources\Users\UserResource;
use App\Filament\Admin\Schemas\EditorDeAparenciaDasTelas;
use App\Filament\Admin\Widgets\ProgressoOnboarding;
use App\Filament\App\Resources\Projetos\ProjetoResource;
use App\Filament\Pages\Auth\RegistroPorConvite;
use App\Filament\Pages\Auth\TelaBloqueio;
use App\Filament\Pages\DashboardClassico;
use App\Livewire\ChecklistDoOnboarding;
use App\Livewire\PreferenciasDeAparencia;
use App\Models\Convite;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use App\Providers\KitServiceProvider;
use App\Settings\ConfiguracoesDoKit;
use App\Support\AgentesDeIa;
use App\Support\CustomizadorDaInstalacao;
use App\Support\ProvedorSocial;
use App\Support\TutorialGuiado;
use Database\Seeders\PapeisSeeder;
use Database\Seeders\ShieldPermissionsSeeder;
use Filament\Facades\Filament;
use Filament\FilamentManager;
use Filament\Forms\Components\Select;
use Filament\Notifications\NotificationMailbox;
use Filament\Panel;
use Filament\PanelRegistry;
use Filament\Resources\Resource;
use Filament\Support\Assets\AssetManager;
use Filament\Support\Colors\Color;
use Filament\Support\Colors\ColorManager;
use Filament\Support\Facades\FilamentColor;
use Filament\Support\View\ViewManager;
use HoceineEl\QuickActionDock\Livewire\QuickActionDock;
use HoceineEl\QuickActionDock\Support\DockContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Laravel\Ai\Models\Conversation;
use Laravel\Socialite\Two\User as UsuarioDoProvedor;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use lockscreen\FilamentLockscreen\Support\LockState;
use PHPUnit\Framework\AssertionFailedError;
use Psr\Log\LoggerInterface;
use Sehsah\FilamentRememberTable\Models\TableView;
use Spatie\LaravelSettings\Models\SettingsProperty;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\Kit\fixtures\ComponenteDeRascunhoDeTeste;
use Tests\TenancyTestCase;
use Tests\TestCase;
use Wallacemartinss\FilamentOnboarding\Enums\CompletionMode;
use Wallacemartinss\FilamentOnboarding\Facades\Onboarding;
use Wallacemartinss\FilamentOnboarding\Models\OnboardingFlow;
use Wallacemartinss\FilamentOnboarding\Models\OnboardingStep;
use Wezlo\FilamentSearchSpotlight\Actions\SpotlightActionRegistry;

/*
|--------------------------------------------------------------------------
| Testes do SEU projeto
|--------------------------------------------------------------------------
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Testes do KIT
|--------------------------------------------------------------------------
| Ficam isolados em tests/Kit para você conseguir rodar só eles — é o que
| você quer depois de um `kit:update`, para saber se a atualização quebrou
| a fundação sem esperar a suíte inteira do seu negócio:
|
|   composer test:kit
|   php artisan test --testsuite=Kit
|   php artisan test --group=kit
|
| Eles cobrem o que o kit promete: acesso aos três painéis, telas de infra
| e admin de pé, invariantes da fundação (uuid, gates, auditoria) e o
| contrato da camada de IA.
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->group('kit')
    ->in('Kit');

/*
|--------------------------------------------------------------------------
| Testes do KIT — multi-tenancy
|--------------------------------------------------------------------------
| Suíte separada por uma razão de bootstrap, não de organização: a migration
| de permissões do spatie lê `config('permission.teams')` em tempo de execução
| para decidir se cria as colunas de team. Ligar a flag num beforeEach seria
| tarde — o RefreshDatabase já teria migrado sem elas.
|
| O Tests\TenancyTestCase fixa a config em createApplication(), que roda antes
| das migrations; e o Pest não permite dois TestCases na mesma pasta, daí o
| diretório próprio.
|
| Mesmo grupo `kit`, então continua entrando em:
|
|   composer test:kit
|   php artisan test --group=kit
*/

pest()->extend(TenancyTestCase::class)
    ->use(RefreshDatabase::class)
    ->group('kit')
    ->in('Tenancy');

/*
|--------------------------------------------------------------------------
| Testes do KIT — telas em browser real
|--------------------------------------------------------------------------
| Navegador de verdade, com JavaScript executando, sobre as telas dos três
| painéis. O que isto pega e o smoke HTTP de tests/Kit não pega: um painel
| Filament é Livewire + Alpine, então o corpo do HTML pode vir íntegro e a
| tela estar inutilizável porque um x-on:click estourou, porque um asset do
| Vite não subiu ou porque um componente registrou erro no console. Nenhuma
| dessas três falhas move o status HTTP de 200.
|
| Grupo `browser`, e NÃO `kit`, de propósito: o `composer test:kit` é o
| comando de resposta rápida depois de um kit:update, e browser em série
| custa ordens de magnitude mais que HTTP. Rode esta suíte com:
|
|   composer test:browser
|   php artisan test --testsuite=Browser
|   php artisan test --group=browser
|
| `npm run build` é pré-requisito DURO: sem o manifest do Vite toda tela
| responde ViteException e todo cenário falha por um motivo que não é o
| dele. O script test:browser já embute o build.
|
| O plugin sobe servidor HTTP próprio in-process (amphp), em porta
| aleatória — nada de Herd, `artisan serve` ou Sail. E porque é o MESMO
| processo, o `:memory:` do phpunit.xml, o RefreshDatabase e o
| `$this->actingAs()` continuam valendo dentro do navegador.
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->group('browser')
    ->in('Browser');

/*
|--------------------------------------------------------------------------
| Test Impact Analysis (Pest 5)
|--------------------------------------------------------------------------
| Roda só os testes afetados pelo diff e replica o resto do cache — inclusive as
| linhas cobertas, então um run replayado reporta a mesma cobertura de um completo.
| Exige driver de cobertura (Xdebug ou PCOV) instalado.
|
| `defaultBranch('main')` porque o TIA precisa saber contra o que diffar, e o
| default dele é `master`. A alternativa seria `git remote set-head origin --auto`,
| uma vez por clone — esta linha vale para todo mundo de uma vez.
|
| `locally()` liga o TIA sem flag no desenvolvimento e o desliga sozinho em CI,
| que é o que a doc do Pest recomenda: o pipeline deve rodar a suíte completa.
|
| Só funciona porque nenhum helper de teste é usado de outro arquivo — o TIA carrega
| um SUBCONJUNTO dos arquivos, e helper cruzado estoura `Call to undefined function`.
| A guarda disso é tests/Kit/HelpersDeTesteTest.php.
|
| **Só com repositório git.** O TIA diffa contra um branch, então sem `.git` ele estoura
| `MissingDependency: The [Tia mode] feature requires [git]` — e o worker do paratest
| morre com `WorkerCrashedException`, não com uma mensagem que explique o motivo. Isso
| acontece em TODA instalação por `composer create-project`, que não cria repositório:
| quem instalava o kit e rodava `composer test:kit` batia nisso antes de ver um teste.
| Medido na instalação de verificação da v0.22.2.
*/

if (is_dir(__DIR__.'/../.git')) {
    pest()->tia()->defaultBranch('main')->locally();
}

/*
|--------------------------------------------------------------------------
| Testes do KIT — telas em browser real, com multi-tenancy
|--------------------------------------------------------------------------
| Pasta separada de tests/Browser pela MESMA razão que separa tests/Tenancy de
| tests/Kit: o Tests\TenancyTestCase fixa `permission.teams` em
| createApplication(), antes das migrations, e o Pest não permite dois TestCases
| na mesma pasta.
|
| Aqui vivem os CT-B que precisam de /app/{tenant} — identidade visual por
| organização, por exemplo. Mesmo grupo `browser`, então continua fora do
| `composer test:kit` e dentro do `--testsuite=Browser`.
*/

pest()->extend(TenancyTestCase::class)
    ->use(RefreshDatabase::class)
    ->group('browser')
    ->in('BrowserTenancy');

/*
| O plugin reexecuta cada assertion até este teto — é assim que ele espera por
| conteúdo assíncrono, sem nenhum `wait()` de segundos fixos no teste. Teto, e
| não espera: cenário verde não gasta esse tempo.
|
| O default de 5 s não alcança o primeiro boot de um painel Filament em teste
| (sem opcache, com o Livewire compilando na primeira visita): o login pela tela
| redirecionava DEPOIS do teto e falhava dizendo que ainda estava em
| `/app/login`.
|
| ATENÇÃO ao rodar UM arquivo isolado com as views frias
| (`php artisan view:clear && pest tests/BrowserTenancy/AlgumTest.php`): o
| primeiro cenário do arquivo paga a compilação inteira dos componentes Livewire
| sozinho — medido, ~25 s só nisso — e falha por tempo, não por comportamento.
| Subir o teto NÃO resolve: reproduzido igual com 40 s e 60 s.
|
| A suíte completa (`--testsuite=Browser`) não sofre disso, e é o que o CI roda:
| os arquivos anteriores aquecem a compilação antes de o BrowserTenancy começar.
| Medido com as views frias: 23 cenários, 21 verdes, 129 asserções.
|
| Se precisar rodar um arquivo isolado depois de um `view:clear`, rode a suíte
| uma vez antes — ou aceite que o primeiro cenário vai falhar por tempo.
*/
pest()->browser()->timeout(45_000);

/*
|--------------------------------------------------------------------------
| Helpers compartilhados
|--------------------------------------------------------------------------
| Aqui, e não dentro de um arquivo de teste, porque em Pest as funções são
| globais no processo: helper declarado em dois arquivos é fatal error de
| redeclaração, e helper declarado num arquivo só desaparece quando você roda
| o OUTRO arquivo isolado (`php artisan test tests/Tenancy/Algum...Test.php`).
|
| Só entra aqui o que mais de uma suíte usa. Helper de um arquivo continua no
| arquivo.
*/

/**
 * O inventário de telas alcançáveis por URL fixa nos três painéis.
 *
 * Aqui, e não dentro de `tests/Browser/TelasDoKitTest.php`, porque DOIS arquivos o usam: o
 * smoke em navegador visita a lista, e `tests/Kit/InventarioDeTelasTest.php` a reconcilia
 * contra o que os painéis realmente registram. Era essa reconciliação que faltava (DT-07):
 * tela nova não entrava sozinha e a suíte seguia verde, dando a impressão de cobertura
 * completa.
 *
 * A lista continua escrita à mão de propósito. Derivar de `getPages()` + `getResources()`
 * cobre quase tudo, mas **perde** as telas que não são Page nem Resource do painel — as três
 * `two-factor-authentication`, que o Breezy registra como rota — e não sabe das exclusões
 * deliberadas. Ver a resolução de DT-07 em
 * `wikis/specs/feature/wiki-regressao-telas/regressao-de-telas/06-divida-tecnica.md`.
 *
 * @return array<string, list<string>>
 */
function telasDoKit(): array
{
    return [
        // O painel /app é o único dos três que não tinha nenhuma cobertura de tela: o
        // PaginasInfraTest cobria 15 rotas de /infra e 3 de /admin, e o painel de negócio
        // tinha só o `GET /app` genérico do PaineisTest.
        'app' => [
            '/app',
            '/app/meu-perfil',
            '/app/two-factor-authentication',
            '/app/convites',
            '/app/convites/create',
            '/app/convites-recebidos',
            // O tutorial guiado nasce desligado: o `TelasDoKitTest` o liga (`ligarTutorialGuiado()`).
            '/app/onboarding',
            '/app/users',
            '/app/users/create',
            /*
             * `/app/projetos` saiu daqui: o resource de exemplo só existe com a demo
             * ligada (`config('kit.demo')` + tenancy), e esta suíte roda single-tenant.
             *
             * ⚠️ As rotas `/app/convites` e `/app/users` acima estão na MESMA situação —
             * `UserResource` e `ConviteResource` do painel de negócio se escondem sem
             * tenancy, então aqui elas respondem 403. Elas continuam na lista porque
             * `assertNoJavaScriptErrors()` passa numa página de 403 (ela não tem erro de
             * JS nenhum), o que significa que estas três linhas nunca provaram nada
             * sobre as telas. Mover para `tests/BrowserTenancy` é o conserto; fica
             * registrado em vez de removido em silêncio.
             */
        ],
        'admin' => [
            '/admin',
            '/admin/meu-perfil',
            '/admin/two-factor-authentication',
            '/admin/users',
            '/admin/users/create',
            // Shield e onboarding são Resources de plugin, e incompatibilidade de versão de
            // plugin aparece na primeira visita, não no boot.
            '/admin/shield/roles',
            '/admin/shield/roles/create',
            '/admin/convites',
            '/admin/convites/create',
            '/admin/organizacoes',
            '/admin/organizacoes/create',
            /*
             * A tela de configurações da instalação. Entra aqui porque é Page do
             * painel, e o `InventarioDeTelasTest` reprova enquanto ela não estiver
             * listada — o que também lhe dá o smoke de navegador de graça, no lote
             * de `TelasDoKitTest`.
             */
            '/admin/configuracoes-da-aplicacao',
            '/admin/agentes-ia',
            '/admin/agentes-ia/create',
            '/admin/onboarding-flows',
            '/admin/onboarding-flows/create',
            '/admin/onboarding-conditions',
            '/admin/onboarding-conditions/create',
            '/admin/onboarding',
        ],
        // No /infra quase toda tela vem de um pacote de terceiro.
        'infra' => [
            '/infra',
            '/infra/meu-perfil',
            '/infra/onboarding',
            '/infra/two-factor-authentication',
            '/infra/health-check-results',
            '/infra/backup-runs',
            '/infra/queue-monitors',
            '/infra/queue-monitors/failures',
            /*
             * `/infra/queue-monitors/pending` saiu daqui, e não por escolha de escopo: a
             * rota NÃO EXISTE nesta suíte. O `getPages()` do resource só registra a página
             * de pendentes quando `config('queue.default') === 'database'`
             * (`vendor/croustibat/filament-jobs-monitor/src/Models/QueueJob.php:59-64`,
             * chamado em `.../Resources/QueueMonitorResource.php:386`), e o `phpunit.xml`
             * fixa `QUEUE_CONNECTION=sync`.
             *
             * A linha ficou aqui desde a rodada original visitando a página de 404 — e
             * `assertNoJavaScriptErrors()` passa num 404. Foi o primeiro achado da guarda
             * de DT-07, e é exatamente o defeito que ela existe para pegar.
             */
            '/infra/audits',
            '/infra/authentication-logs',
            '/infra/logs',
            '/infra/dependency-graph',
            '/infra/composer-release-packages',
            '/infra/execucoes-ia',
            // Roda com PULSE_ENABLED=false (phpunit.xml): a tela precisa abrir mesmo assim,
            // porque Pulse desligado não é Pulse quebrado.
            '/infra/pulse',
            '/infra/command-center/commands',
            '/infra/command-center/history',
            '/infra/command-center/definitions',
            '/infra/command-center/definitions/create',
            /*
             * As três telas da 0.17.0.
             *
             * A de exceções é a que mais precisa estar aqui, e não pelo motivo óbvio: o
             * plugin dela resolve o painel CORRENTE, e um registro errado não quebra esta
             * tela — quebra a aplicação inteira, em todo request e em todo comando artisan.
             * Um smoke em navegador é justamente o que pega isso de um jeito que nenhum
             * `$this->get()` isolado pegaria.
             *
             * A Lixeira e a trilha de e-mail abrem VAZIAS numa instalação nova, e é assim
             * mesmo: o que se prova aqui é que a tela renderiza sem erro de JS, não que há
             * dado nela.
             */
            '/infra/exceptions',
            '/infra/mail-logs',
            '/infra/recycle-bin',
        ],
    ];
}

/**
 * Grava uma configuração do kit direto na tabela, SEM passar por `Settings::save()`.
 *
 * Duas razões, e as duas mudam resultado: `save()` dispara `SavingSettings`, o que criaria
 * trilha de auditoria já no ARRANJO e estragaria a contagem absoluta de CT-34; e o container
 * guarda a instância de settings como singleton, então sem o `forgetInstance` o objeto
 * devolvido depois seria o de antes da escrita.
 *
 * Aqui, e não dentro de um arquivo de teste, porque QUATRO usam:
 * `ConfiguracoesDoKitTest`, `ConfiguracoesDoKitTelaTest`, `DefaultsDeTabelaTest` e
 * `IdentidadeDoKitTest`.
 */
function gravarConfiguracao(string $propriedade, mixed $valor): void
{
    SettingsProperty::query()
        ->where('group', ConfiguracoesDoKit::group())
        ->where('name', $propriedade)
        ->update(['payload' => json_encode($valor)]);

    app()->forgetInstance(ConfiguracoesDoKit::class);
}

/**
 * Chama o alinhamento da config como o boot chamaria.
 *
 * Com `RefreshDatabase` o `KitServiceProvider::boot()` roda ANTES das migrations — a tabela
 * `settings` ainda não existe, o alinhamento é no-op, e é justamente isso que mantém os
 * valores forçados no `phpunit.xml` valendo para a suíte inteira. Quem quer exercitar o
 * alinhamento o chama.
 *
 * `Closure::call()` no provider porque o método é protegido de propósito: ele não é API, é
 * um passo do boot. Quem prova que o boot o chama de verdade é CT-37, por varredura.
 */
function alinharConfiguracoesDoKit(): void
{
    $provider = new KitServiceProvider(app());

    (fn () => $this->configureSettingsDoKit())->call($provider);
}

/**
 * A chave aninhada de um campo da tela de configurações, para os helpers do Filament
 * que buscam por chave (as abas adiadas ganharam chave própria).
 */
function chaveDoCampo(Testable $componente, string $campo): string
{
    $achado = $componente->instance()->form->getComponent(fn ($c) => method_exists($c, 'getName') && $c->getName() === $campo, withHidden: true);
    expect($achado)->not->toBeNull("o campo {$campo} não existe no formulário");

    return Str::after($achado->getKey(), 'form.');
}

/**
 * Carrega o conteúdo adiado de uma aba da tela de configurações (o que o navegador faz ao selecioná-la).
 */
function carregarAba(Testable $componente, string $aba): Testable
{
    return $componente->call('loadLazySchema', "form.configuracoes.{$aba}");
}

/**
 * As notificações do Filament ainda não entregues ao navegador, sem consumi-las.
 *
 * Desde o Filament 5.10 elas não moram mais na sessão (`filament.notifications` /
 * `filament.claimed_notifications`): `Notification::send()` empilha em
 * `Filament\Notifications\NotificationMailbox` (pendentes no objeto, publicadas no cache sob
 * `filament:notifications:{escopo da sessão}`), e o `assertNotified()` faz `flush()` + `pull()`,
 * que ESVAZIA a caixa. Este helper lê as duas pontas por fora, para o caso poder afirmar sobre o
 * texto do aviso e ainda chamar `assertNotified()` depois. Usado pelos testes do dock (Kit e Tenancy).
 *
 * Desde o 5.12 cada entrada vem embrulhada em `{notification, batch}`, com a notificação
 * serializada; o `decodeEntries()` da própria caixa desembrulha, e a entrada publicada antes
 * desse formato (a notificação crua) passa como está.
 *
 * @return list<array<string, mixed>>
 */
function avisosDoFilament(): array
{
    $caixa = app(NotificationMailbox::class);

    $pendentes  = (fn (): array => $this->pendingNotifications)->call($caixa);
    $publicadas = Cache::store(config('filament.cache_store'))
        ->get('filament:notifications:'.session()->get('filament.notifications.mailbox', ''), []);

    $entradas = array_map(
        static fn (array $entrada): array => array_key_exists('notification', $entrada) ? $entrada : ['notification' => $entrada],
        array_values(array_filter([...(array) $publicadas, ...$pendentes], 'is_array')),
    );

    return (fn (array $entradas): array => $this->decodeEntries($entradas))->call($caixa, $entradas);
}

/** Descarta toda notificação pendente ou publicada — o `session()->forget()` de antes do 5.10. */
function limparAvisosDoFilament(): void
{
    $caixa = app(NotificationMailbox::class);
    $caixa->flush();
    $caixa->pull();
}

/** Espia só o channel `configuracoes`; os outros continuam reais. */
function espiarConfiguracoes(): LoggerInterface
{
    $canal = Mockery::spy(LoggerInterface::class);

    Log::partialMock()->shouldReceive('channel')->with('configuracoes')->andReturn($canal);

    return $canal;
}

function tenant(string $nome, string $slug, bool $ativo = true): Tenant
{
    return Tenant::create(['nome' => $nome, 'slug' => $slug, 'ativo' => $ativo]);
}

function usuario(string $email = 'user@example.com'): User
{
    return User::create(['name' => 'Usuário', 'email' => $email, 'password' => 'password']);
}

/**
 * Usuário com e-mail único e papel OPCIONAL — o `null` é o ponto dela.
 *
 * A diferença para `usuarioDoKit()`, que é a vizinha mais parecida: aqui o papel pode ser
 * nulo, porque "quem não tem papel nenhum não entra em painel nenhum" é um caso que precisa
 * de persona própria; e o e-mail é gerado, porque vários casos criam mais de um usuário no
 * mesmo teste.
 */
function usuarioCom(?string $papel): User
{
    $user = User::create([
        'name'     => 'Teste',
        'email'    => fake()->unique()->safeEmail(),
        'password' => 'password',
    ]);

    if ($papel !== null) {
        $user->assignRole($papel);
    }

    return $user;
}

/**
 * O que o middleware do painel faria num request real.
 *
 * Teste de componente Livewire não passa por ele, e as duas chaves são indispensáveis: sem
 * `setTenant` todo caso cairia no ramo fail-closed de `getEloquentQuery()`; sem
 * `setPermissionsTeamId` o `syncRoles()` gravaria em `Tenant::CONTEXTO_GLOBAL`.
 */
function noPainelDa(Tenant $tenant): void
{
    Filament::setCurrentPanel('app');
    Filament::setTenant($tenant, isQuiet: true);
    app(PermissionRegistrar::class)->setPermissionsTeamId($tenant->getKey());
}

/**
 * Define E BOOTA o painel — o que um request real faz e um teste de componente não.
 *
 * `Filament::setCurrentPanel()` só troca a propriedade `$currentPanel`
 * (FilamentManager.php:885-892). Quem chama `Panel::boot()` é `Filament::bootCurrentPanel()`, e o
 * único chamador dele em todo o Filament é o middleware `SetUpPanel` — que teste de componente
 * Livewire não atravessa.
 *
 * Faz diferença sempre que a tela depende de algo registrado no `boot()` de um plugin. O caso
 * concreto: os macros `ImageColumn::simpleLightbox()` do solution-forest/filament-simplelightbox.
 * Sem o boot, a tela morre com `BadMethodCallException` no ARRANJO do teste, sem defeito nenhum
 * no código.
 *
 * Aqui, e não dentro de um arquivo de teste, porque mais de um arquivo usa.
 */
function noPainelBootado(string $painel): void
{
    Filament::setCurrentPanel($painel);
    Filament::bootCurrentPanel();
}

/**
 * O `.env` do diretório temporário do caso — nunca o do projeto.
 *
 * Os casos que exercitam escrita de `.env` (`CustomizadorDaInstalacaoTest`,
 * `HostLocalTest`) copiam o `.env.example` para um diretório temporário e injetam esse
 * diretório na classe sob teste. Apontar para `base_path()` faria a suíte destruir o
 * ambiente de quem a roda.
 *
 * Aqui, e não dentro de um arquivo de teste, porque mais de um arquivo usa — em PHP função é
 * global no processo, e helper que vaza de um arquivo para o vizinho só estoura em
 * `--parallel`, `--tia` ou ao rodar um arquivo sozinho. Ver `.ai/rules/testes.md`.
 */
function envDoTeste(): string
{
    return File::get(test()->base.'/.env');
}

/** O valor efetivo da chave, já com as aspas e os escapes resolvidos pelo dotenv. */
function valorNoEnv(string $chave): ?string
{
    $lidos = Dotenv\Dotenv::parse(envDoTeste());

    return $lidos[$chave] ?? null;
}

/** Nome da pivot de papéis, que muda com `config('permission.table_names')`. */
function pivotDePapeis(): string
{
    return (string) config('permission.table_names.model_has_roles', 'model_has_roles');
}

/**
 * Usuário com papel atribuído no contexto corrente — a persona de quem OPERA a tela.
 *
 * Sem organização explícita, ao contrário de `usuarioComPapel()`: serve às suítes
 * single-tenant, onde não existe contexto para escolher.
 */
function usuarioDoKit(string $papel, string $email = 'user@example.com'): User
{
    $user = usuario($email);

    $user->assignRole($papel);

    return $user;
}

/**
 * A chave da pagina unica de login (`kit.login.unificado`), ligada ou desligada.
 *
 * Vive aqui, e nao no arquivo de teste, porque dois arquivos a usam: `tests/Kit/LoginUnificadoTest.php`
 * e `tests/Tenancy/LoginUnificadoTenancyTest.php`. Helper cruzado declarado num deles some quando o
 * Pest carrega um subconjunto (`--parallel`, `--tia`, um arquivo so). Ver `.ai/rules/testes.md`.
 */
function ligarLoginUnificado(bool $ligado = true): void
{
    config()->set('kit.login.unificado', $ligado);
}

/**
 * Liga o dashboard dinâmico para o caso corrente — flag e, opcionalmente, a
 * lista de painéis (`[]` = todos, a tradução de `App\Support\DashboardDinamico`).
 *
 * Aqui e não num arquivo de teste porque DOIS arquivos a usam
 * (`tests/Kit/DashboardDinamicoTest.php` e
 * `tests/Tenancy/DashboardDinamicoTenancyTest.php`) — `.ai/rules/testes.md`.
 *
 * @param  list<string>  $paineis
 */
function ligarDashboardDinamico(bool $ligado = true, array $paineis = []): void
{
    config()->set('kit.dashboard_dinamico.habilitado', $ligado);
    config()->set('kit.dashboard_dinamico.paineis', $paineis);
}

/**
 * Liga o dock de atalhos nos painéis dados (`[]` = nenhum painel: o dock nasce desligado em todos).
 *
 * Aqui e não num arquivo de teste porque as suítes Kit e Tenancy do dock a usam
 * (`tests/Kit/DockDeAtalhosTest.php` e `tests/Tenancy/DockDeAtalhosTenancyTest.php`) — `.ai/rules/testes.md`.
 *
 * @param  list<string>  $paineis
 */
function ligarDock(array $paineis = ['admin', 'app', 'infra']): void
{
    config()->set('kit.dock.paineis', $paineis);
}

/**
 * Liga o uso dos agentes de IA e escolhe os painéis do chat do Assistente (`[]` = nenhum
 * painel, como no dock). A suíte mede o kit de fábrica — desligado (`phpunit.xml` fixa
 * `KIT_AGENTES_IA=false`) —, então quem abre o catálogo `/admin/agentes-ia` ou espera o chat
 * numa tela liga aqui, no arranjo.
 *
 * Aqui e não num arquivo de teste porque o lote T0 da feature `agentes-ia-no-settings` o usa
 * em treze arquivos (catálogo, chat, pilha de botões e os testes da própria feature) — `.ai/rules/testes.md`.
 *
 * @param  list<string>  $paineis
 */
function ligarAgentesDeIa(bool $ligado = true, array $paineis = []): void
{
    config()->set('kit.agentes_ia.habilitado', $ligado);
    config()->set('kit.agentes_ia.paineis', $paineis);
}

/**
 * Liga (ou desliga) o tutorial guiado. A suíte mede o kit de fábrica — desligado (`phpunit.xml`
 * fixa `KIT_ONBOARDING=false`) —, então quem abre a autoria do onboarding, a página "Primeiros
 * passos" ou espera o checklist numa tela liga aqui, no arranjo.
 *
 * Aqui e não num arquivo de teste porque o `TelasDoKitTest` e os testes da feature
 * `onboarding-guiado` (suítes Kit e Tenancy) o usam — `.ai/rules/testes.md`.
 */
function ligarTutorialGuiado(bool $ligado = true): void
{
    config()->set('kit.onboarding.habilitado', $ligado);
}

/**
 * Concede `Usar:Dock` aos papéis, criando a permissão se a semeadura ainda não a criou.
 *
 * O `findOrCreate` mantém o arranjo independente da semeadura: quem prova a semeadura são
 * CT-37, CT-41 e CT-42, e os demais casos só precisam de "papel com a permissão".
 */
function concederDock(string ...$papeis): void
{
    Permission::findOrCreate('Usar:Dock', 'web');

    foreach ($papeis as $papel) {
        papelDoKit($papel)->givePermissionTo('Usar:Dock');
    }

    app(PermissionRegistrar::class)->forgetCachedPermissions();
}

/** Grava a visão de partida sem depender das actions nem da permissão da tela. */
function visaoGravada(User $dono, string $pagina, array $estado, array $atributos = []): TableView
{
    return TableView::query()->create([
        'tenant_id'  => null,
        'name'       => 'Visão de teste',
        'is_default' => false,
        'is_public'  => false,
        'sort_order' => 0,
        ...$atributos,
        'user_type' => $dono->getMorphClass(),
        'user_id'   => $dono->getKey(),
        'table_key' => $pagina,
        'state'     => $estado + ['v' => 1],
    ]);
}

/** Mantém a chave esperada independente do cálculo da implementação. */
function chaveDaTabela(string $pagina): string
{
    return $pagina;
}

/** Configura as visões do caso sem depender dos defaults da instalação. */
function ligarVisoesDeTabela(bool $visoes = true, bool $compartilhadas = false): void
{
    config([
        'kit.tabelas.visoes_salvas'         => $visoes,
        'remember-table.allow_public_views' => $compartilhadas,
    ]);
}

/** Fixa modo e tamanho do bloco para distinguir o carregamento dos defaults. */
function ligarCarregamento(string $modo, int $linhas = 7): void
{
    config([
        'kit.tabelas.carregamento' => $modo,
        'kit.tabelas.paginacao'    => $linhas,
    ]);
}

/** Concede acesso às visões sem depender da semeadura da permissão. */
function concederVisoesDeTabela(string ...$papeis): void
{
    Permission::findOrCreate('Usar:VisoesDeTabela', 'web');

    foreach ($papeis as $papel) {
        papelDoKit($papel)->givePermissionTo('Usar:VisoesDeTabela');
    }

    app(PermissionRegistrar::class)->forgetCachedPermissions();
}

/**
 * Centraliza a leitura das dependências para os casos de mais de uma rodada.
 *
 * @return array<string, mixed>
 */
function composerDoKit(): array
{
    return json_decode((string) file_get_contents(base_path('composer.json')), true, flags: JSON_THROW_ON_ERROR);
}

/** A chave de favorito do dock: `{painel}|{FQCN do destino}|{id da organização ou vazio}`. */
function chaveDeAtalho(string $painel, string $destino, int|string|null $organizacao = null): string
{
    return "{$painel}|{$destino}|{$organizacao}";
}

/**
 * Grava os favoritos direto na coluna, sem passar pelas actions do dock (o favorito não tem
 * máquina de estados: o `04` autoriza a partida por gravação direta). Pelo query builder, e não
 * pelo model, para não depender do cast nem do `$fillable`.
 *
 * @param  list<string>  $chaves
 */
function gravarAtalhos(User $usuario, array $chaves): void
{
    DB::table('users')->where('id', $usuario->getKey())->update(['dock_atalhos' => json_encode($chaves)]);
}

/**
 * Os favoritos gravados do usuário, lidos da coluna.
 *
 * @return list<string>
 */
function atalhosGravados(User $usuario): array
{
    $bruto = DB::table('users')->where('id', $usuario->getKey())->value('dock_atalhos');

    return $bruto === null ? [] : array_values((array) json_decode((string) $bruto, associative: true));
}

/**
 * O componente do dock montado como se a página corrente fosse `$pagina` (por padrão a dashboard
 * clássica, que existe nos três painéis).
 *
 * Teste de componente não atravessa o request: quem informa a página ao dock é o `DockContext`.
 */
function dockNaPagina(string $painel, ?Tenant $organizacao = null, string $pagina = DashboardClassico::class): Testable
{
    $url = $pagina::getUrl(panel: $painel, tenant: $organizacao);

    DockContext::current()->set(
        $pagina::getRouteName(Filament::getPanel($painel)),
        $organizacao === null ? [] : ['tenant' => $organizacao->slug],
        (string) parse_url($url, PHP_URL_PATH),
    );

    return Livewire::test(QuickActionDock::class);
}

/**
 * Uma organizacao com as tres condicoes que o registro aberto avalia: existe, `ativo` e
 * `registro_habilitado` (`App\Support\RegistroAberto::organizacao()`).
 *
 * Usada por `tests/Tenancy/RegistroAbertoTenancyTest.php` e por
 * `tests/Tenancy/LoginUnificadoTenancyTest.php` — por isso mora aqui (`.ai/rules/testes.md`).
 */
function organizacaoComRegistro(string $slug = 'acme', bool $ativo = true, bool $registro = true): Tenant
{
    return Tenant::factory()->create([
        'slug'                => $slug,
        'ativo'               => $ativo,
        'registro_habilitado' => $registro,
    ]);
}

/**
 * Um painel registrado em tempo de teste, como a aplicacao registraria um `PanelProvider` novo
 * depois da instalacao. `FilamentManager::registerPanel()` e publico e o registro morre com o
 * container do teste.
 */
function painelRegistradoEmTeste(string $id): Panel
{
    $painel = Panel::make()->id($id)->path($id);

    // Pelo `PanelRegistry`, e nao por `Filament::registerPanel()`: medido, a chamada pela facade
    // nao aparece em `Filament::getPanels()` dentro do teste, enquanto o registry (singleton, o
    // mesmo objeto antes e depois) registra. A facade continua sendo o caminho de producao.
    app(PanelRegistry::class)->register($painel);

    return $painel;
}

/**
 * O HTML depois do fechamento do <title>.
 *
 * O nome da aplicacao aparece no titulo de toda pagina do Filament: afirmar um rotulo de cartao
 * com `assertSee` cru passaria medindo o <title>. Este recorte poe a asserção no corpo.
 */
function corpoDepoisDoTitulo(string $html): string
{
    $fim = stripos($html, '</title>');

    return $fim === false ? $html : substr($html, $fim + 8);
}

/**
 * Relê o `config/kit.php` com uma variável de ambiente forçada.
 *
 * O `require` direto no arquivo, e não `config()`, porque a config do processo de teste já foi
 * resolvida no boot: mexer em `putenv()` depois não a reavalia. É a mesma manobra que o kit já
 * usou para exercitar coerção de env, e ela funciona porque o arquivo é uma expressão pura —
 * devolve array e não depende de estado do container além do helper `env()`.
 */
function kitConfigCom(string $chave, ?string $valor): array
{
    $anterior = $_ENV[$chave] ?? null;

    if ($valor === null) {
        unset($_ENV[$chave], $_SERVER[$chave]);
        putenv($chave);
    } else {
        $_ENV[$chave]    = $valor;
        $_SERVER[$chave] = $valor;
        putenv("{$chave}={$valor}");
    }

    try {
        return require base_path('config/kit.php');
    } finally {
        if ($anterior === null) {
            unset($_ENV[$chave], $_SERVER[$chave]);
            putenv($chave);
        } else {
            $_ENV[$chave]    = $anterior;
            $_SERVER[$chave] = $anterior;
            putenv("{$chave}={$anterior}");
        }
    }
}

/**
 * Liga um provedor de login social para o caso corrente, com as três chaves preenchidas.
 *
 * Aqui e não num arquivo de teste porque TRÊS arquivos usam
 * (`tests/Kit/LoginSocialProvedoresTest.php`, `tests/Kit/SegredosDoSettingsTest.php` e
 * `tests/Tenancy/LoginSocialProvedoresTenancyTest.php`) — `.ai/rules/testes.md`. Em PHP a
 * função é global no processo, então declarar num arquivo e usar noutro fica VERDE quando o
 * Pest carrega todos e estoura `Call to undefined function` sob `--parallel`, `--tia` e arquivo
 * isolado, que são os três comandos mais usados.
 *
 * `$credenciais` sobrescreve chaves de `services.{provedor}` — passar `client_secret => ''` é o
 * caso do `.env` preenchido pela metade, que é o que o par de CT-01 exige por provedor.
 *
 * @param  array<string, mixed>  $credenciais
 */
function ligarProvedor(ProvedorSocial $provedor, array $credenciais = []): void
{
    config()->set("kit.login.{$provedor->value}.habilitado", true);

    config()->set('services.'.$provedor->value, array_merge([
        'client_id'     => 'id-de-teste',
        'client_secret' => 'segredo-de-teste',
        'redirect'      => "/auth/{$provedor->value}/callback",
    ], $credenciais));
}

/**
 * O usuário do provedor com o campo de verificação SÓ no bruto — como o driver real entrega.
 *
 * Existe porque **o bruto muda de provedor para provedor**, e é justamente essa diferença que a
 * barreira de e-mail verificado atravessa (ADR-03 da wiki `mais-provedores-sociais`):
 *
 * | Provedor | O que o helper monta no bruto |
 * |---|---|
 * | `google` | `email_verified => true` (o alias `verified_email` é do provider) |
 * | `linkedin-openid` | `email_verified => true` |
 * | `x` | só `email` — a PRESENÇA é a prova, o X não tem campo de verificação |
 * | `github` | nada de verificação; quem prova é o `Http::fake()` de `/user/emails` |
 *
 * ## Por que NÃO basta `Two\User::fake()` com o campo dentro
 *
 * `fake()` faz `setRaw($atributos)` **e** `map($atributos)`
 * (`vendor/laravel/socialite/src/Two/User.php:58`). Ou seja, ele popula o **bruto** e o
 * **atributo** — e aí uma implementação que leia `$doProvedor->email_verified` em vez de
 * `getRaw()` fica **verde em todo cenário**, e em produção recusa **todo** login de Google:
 * `AbstractUser::map()` só atribui a propriedade quando `property_exists` (`:138-149`), e o
 * `GoogleProvider` real não a mapeia. O duplo esconderia exatamente o defeito que a barreira
 * existe para impedir.
 *
 * Daí a ordem aqui: `fake()` recebe só os campos que o provedor real MAPEIA, e o `setRaw()`
 * depois substitui o bruto pelo que o provedor real ENTREGA. Um sobrescreve o outro
 * (`AbstractUser::setRaw()` devolve `$this`), e o campo de verificação nunca vira atributo.
 *
 * `token = 'fake-token'` continua vindo do `fake()` — é esse token que o `Http::assertSent()` do
 * caso do GitHub confere.
 *
 * @param  array<string, mixed>  $bruto  acrescenta/sobrescreve o payload bruto
 * @param  array<string, mixed>  $mapeados  acrescenta/sobrescreve o que o provedor mapeia
 */
function usuarioSocialFalso(ProvedorSocial $provedor, array $bruto = [], array $mapeados = []): UsuarioDoProvedor
{
    $mapeados = array_merge([
        'id'    => "{$provedor->value}-123",
        'name'  => 'Quem Já Tem',
        'email' => 'ja.tem@example.com',
    ], $mapeados);

    $verificacao = match ($provedor) {
        ProvedorSocial::Google, ProvedorSocial::LinkedIn => ['email_verified' => true],

        // O X não tem campo de verificação e o GitHub não expõe nenhum no bruto — de propósito,
        // e é o que os casos daquelas duas regras exercitam.
        ProvedorSocial::X, ProvedorSocial::Github => [],
    };

    return UsuarioDoProvedor::fake($mapeados)
        ->setRaw(array_merge($mapeados, $verificacao, $bruto));
}

/**
 * O valor gravado de uma propriedade do settings, lido DIRETO da tabela.
 *
 * Veio de `tests/Kit/ConfiguracoesDoKitTelaTest.php`, onde era declarada localmente, quando
 * ganhou o segundo consumidor (`tests/Kit/SegredosDoSettingsTest.php`, que precisa provar que o
 * `payload` de cada `client_secret` é criptograma e não texto claro). Mover foi obrigatório, não
 * escolha: a alternativa era um clone com outro nome, que `.ai/rules/testes.md` proíbe por nome
 * — "troca um erro que estoura por duas funções idênticas que ninguém percebe".
 *
 * Lê o `payload` cru justamente para NÃO passar pelo decifrador do spatie: quem pergunta se o
 * valor está cifrado não pode perguntar para quem decifra.
 */
function configuracaoGravada(string $propriedade): mixed
{
    return json_decode((string) SettingsProperty::query()
        ->where('group', ConfiguracoesDoKit::group())
        ->where('name', $propriedade)
        ->value('payload'), associative: true);
}

/** Espia só o channel `autenticacao`; os outros continuam reais. */
function espiarAutenticacao(): LoggerInterface
{
    $canal = Mockery::spy(LoggerInterface::class);

    Log::partialMock()->shouldReceive('channel')->with('autenticacao')->andReturn($canal);

    return $canal;
}

/**
 * Usuário com papel atribuído num contexto explícito.
 *
 * Com `permission.teams` ligado, `model_has_roles.team_id` guarda o contexto e
 * `assignRole()` carimba o que estiver fixado no PermissionRegistrar. Papel do painel
 * /app pertence a uma organização; papel de /admin e /infra pertence ao contexto global.
 */
function usuarioComPapel(string $papel, ?Tenant $tenant = null, string $email = 'user@example.com'): User
{
    return papelNaOrganizacao(usuario($email), $papel, $tenant);
}

/**
 * Duas organizações com identidade visual diferente, e uma pessoa que opera as duas — e que
 * também administra a instalação.
 *
 * O papel `admin` no contexto global não é enfeite: é ele que torna o vazamento de identidade
 * visual OBSERVÁVEL no mesmo cenário. Sem ele o `/admin` responderia 403, e o caso mediria o
 * barramento em vez da cor.
 *
 * Usada pelos casos de identidade visual das suítes `Tenancy` e `BrowserTenancy`.
 *
 * @return array{acme: Tenant, globex: Tenant, usuario: User}
 */
function duasOrganizacoes(): array
{
    $acme   = Tenant::factory()->comIdentidadeVisual('#7c3aed')->create(['nome' => 'Acme', 'slug' => 'acme']);
    $globex = Tenant::factory()->comIdentidadeVisual('#059669')->create(['nome' => 'Globex', 'slug' => 'globex']);

    $usuario = usuarioComPapel('panel_user', $acme);

    papelNaOrganizacao($usuario, 'panel_user', $globex);
    papelNaOrganizacao($usuario, 'admin');

    $usuario->tenants()->attach([$acme->id, $globex->id]);

    return compact('acme', 'globex', 'usuario');
}

/**
 * A fronteira entre dois requests — que o teste não tem de graça, e o request de verdade tem.
 *
 * Em produção cada request nasce com container próprio (e o Octane, que reaproveita o processo,
 * descarta os `scoped` e as facades entre um e outro). No teste — tanto no HTTP quanto no
 * navegador, porque o servidor do pest-plugin-browser roda IN-PROCESS — o mesmo container
 * atravessa todas as visitas. Dois bindings guardam estado de painel e mentem sobre o request
 * seguinte:
 *
 * - `ColorManager` cacheia a paleta em `$cachedColors` (`ColorManager.php:70-78`) e nunca a
 *   invalida: sem isto, a cor da PRIMEIRA organização visitada é devolvida para todas as outras.
 *   São DUAS caches, e limpar só uma não adianta — o container guarda a instância, e a Facade
 *   guarda outra referência em `Facade::$resolvedInstance`, fora do alcance de `forgetInstance()`.
 * - `SpotlightActionRegistry` é singleton (`FilamentSearchSpotlightServiceProvider.php:25`) e
 *   acumula as ações "Criar X" de todo painel visitado. No painel seguinte, o ⌘K resolve
 *   `getUrl('create')` de um resource que não existe ali e o request morre em 500
 *   (`Route [filament.app.resources.agentes-ia.create] not defined`). É o que impede qualquer
 *   cenário de atravessar dois painéis sem esta fronteira.
 * - Os render hooks do painel: desde o Filament 5.12 `FilamentView::registerRenderHook()` passa
 *   por `Facade::resolved()`, que pendura um `afterResolving` no container
 *   (`vendor/filament/support/src/Facades/FilamentView.php:registerRenderHook:30`). Esquecer o
 *   `FilamentManager` faz o painel bootar de novo no request seguinte e pendurar o segundo; o
 *   request de verdade nasce sem nenhum. Sem tirar os do boot anterior, cada hook de painel sai
 *   duplicado. Os hooks registrados fora de painel (providers) ficam.
 */
function fronteiraDeRequest(): void
{
    esquecerHooksDePainel();

    app()->forgetInstance(ColorManager::class);
    Facade::clearResolvedInstance(ColorManager::class);

    app()->forgetInstance(AssetManager::class);
    Facade::clearResolvedInstance(AssetManager::class);

    app()->forgetInstance(FilamentManager::class);
    app()->forgetInstance('filament');
    Facade::clearResolvedInstance('filament');

    app()->forgetInstance(SpotlightActionRegistry::class);
}

/**
 * Tira do container os `afterResolving` do `ViewManager` que o boot dos painéis pendurou, e a
 * instância que já os recebeu. Ver `fronteiraDeRequest()`.
 *
 * O hook de painel é reconhecido pela closure: a mesma que o painel guarda em `$renderHooks`
 * viaja, dois níveis abaixo, nas variáveis da closure que `Facade::resolved()` registra.
 */
function esquecerHooksDePainel(): void
{
    $doPainel = [];

    foreach (Filament::getPanels() as $painel) {
        foreach ((fn (): array => $this->renderHooks)->call($painel) as $hooks) {
            foreach ($hooks as $hook) {
                $doPainel[spl_object_id($hook['hook'])] = true;
            }
        }
    }

    $ehDePainel = static function (Closure $callback) use ($doPainel): bool {
        $interna = (new ReflectionFunction($callback))->getStaticVariables()['callback'] ?? null;
        $hook    = $interna instanceof Closure ? ((new ReflectionFunction($interna))->getStaticVariables()['hook'] ?? null) : null;

        return $hook instanceof Closure && isset($doPainel[spl_object_id($hook)]);
    };

    (function () use ($ehDePainel): void {
        $this->afterResolvingCallbacks[ViewManager::class] = array_values(array_filter(
            $this->afterResolvingCallbacks[ViewManager::class] ?? [],
            static fn (Closure $callback): bool => ! $ehDePainel($callback),
        ));
    })->call(app());

    app()->forgetInstance(ViewManager::class);
    Facade::clearResolvedInstance(ViewManager::class);
}

/**
 * Atribui papel a um usuário que JÁ existe, dentro do contexto de uma organização.
 *
 * É a diferença entre a persona funcionar e ela entrar num painel vazio: papel gravado em
 * `Tenant::CONTEXTO_GLOBAL` fica invisível dentro do /app, porque o `wherePivot` do spatie
 * filtra pelo team do request. Ver ADR-10 da wiki admin-da-organizacao.
 *
 * `null` no tenant = contexto global, que é onde vivem `admin`, `infra` e `master_global`.
 */
function papelNaOrganizacao(User $user, string $papel, ?Tenant $tenant = null): User
{
    $registrar = app(PermissionRegistrar::class);
    $anterior  = $registrar->getPermissionsTeamId();

    try {
        $registrar->setPermissionsTeamId($tenant?->getKey() ?? Tenant::CONTEXTO_GLOBAL);
        $user->unsetRelation('roles');
        $user->assignRole($papel);
    } finally {
        $registrar->setPermissionsTeamId($anterior);
        $user->unsetRelation('roles');
    }

    return $user;
}

/**
 * Revoga uma ou mais permissões do papel — a persona discriminante de toda checagem de permissão.
 *
 * O par que uma feature de autorização precisa é "quem tem entra, quem não tem toma 403", e o
 * segundo lado dele **não** pode ser um papel criado à mão sem permissão nenhuma: um papel assim
 * perde também o `canAccessPanel()`, e o 403 passa a vir da porta do painel em vez da tela. O
 * cenário ficaria verde com a feature inteira removida.
 *
 * Revogar do papel REAL é o único arranjo em que a única variável é a permissão.
 *
 * `master_global` não serve para nada disto: ele vence toda permissão pelo `Gate::before`
 * (`App\Providers\KitServiceProvider`). Ele é a linha de CONTROLE, nunca a de prova.
 *
 * Aqui, e não dentro de um arquivo de teste, porque mais de um arquivo usa
 * (`.ai/rules/testes.md` §"Helper de teste usado por mais de um arquivo").
 */
function semAPermissao(string $papel, string ...$permissoes): Role
{
    $role = papelDoKit($papel);

    foreach ($permissoes as $permissao) {
        $role->revokePermissionTo($permissao);
    }

    app(PermissionRegistrar::class)->forgetCachedPermissions();

    return $role;
}

/**
 * Fixa o painel corrente E descarta a instância memoizada do Shield.
 *
 * Necessário em QUALQUER caso que percorra mais de um painel no mesmo processo, e a razão é a mesma
 * que `App\Support\Paineis` documenta: `FilamentShield` é registrado como `scoped` e memoiza com
 * `once()`, que é por INSTÂNCIA. Trocar o painel corrente não invalida nada — e a **facade** ainda
 * guarda o objeto em `Facade::$resolvedInstance`, então nem o `forgetInstance()` do container basta.
 *
 * Sem os dois descartes, `FilamentShield::getPages()`/`getWidgets()` devolve o conjunto do PRIMEIRO
 * painel em todas as voltas. E a consequência é pior que um resultado errado: as traits
 * `HasPageShield`/`HasWidgetShield` **falham abertas** quando não acham a classe na lista — caem em
 * `parent::canAccess()`/`parent::canView()`, que é `true`. O caso mediria "a tela abre" e concluiria
 * que a permissão não está sendo consultada, quando o que aconteceu foi o arranjo consultar o painel
 * errado.
 *
 * Em request real isso não acontece: um request é um painel só, e o middleware `SetUpPanel` fixa o
 * painel antes de qualquer Page ou Widget ser tocado.
 */
function noPainelDoShield(string $painel): void
{
    app()->forgetInstance('filament-shield');
    Facade::clearResolvedInstance('filament-shield');

    Filament::setCurrentPanel($painel);
}

/**
 * O papel semeado, para asserção direta sobre a matriz de permissões.
 *
 * `Role::findByName()` e não `Role::where('name', …)->first()`: o segundo devolve `null` em silêncio
 * quando o papel não existe naquela suíte, e a asserção seguinte falha com "call to a member
 * function on null" — que esconde a causa real, que é suíte errada. `findByName()` lança
 * `RoleDoesNotExist` com o nome do papel, e é `.ai/rules/testes.md` §"Nem todo papel do kit existe
 * em toda suíte" que diz o que fazer com essa mensagem.
 */
function papelDoKit(string $nome): Role
{
    /** @var Role $role */
    $role = Role::findByName($nome, config('auth.defaults.guard', 'web'));

    return $role;
}

/**
 * Apaga o papel direto no banco, pulando o model — para simular "o papel do convite sumiu".
 *
 * `$papel->delete()` não serve: desde a wiki `excluir-papel-com-convites`, `Role::delete()`
 * recusa papel com convite pendente e devolve `false` antes do banco. Com
 * `PRAGMA defer_foreign_keys = ON` antes, a chave estrangeira não barra o `DELETE`.
 */
function apagarPapelPelaQuery(string $nome): void
{
    Role::query()->whereKey(Role::findByName($nome)->getKey())->delete();
}

/**
 * Convite pendente para um e-mail, SEM enviar — quem envia é quem precisa do token em claro.
 *
 * `role_id` explícito sempre: o default da `ConviteFactory` é
 * `Config::roleModel()::query()->value('id')` — o PRIMEIRO papel da tabela, que é o
 * `master_global`. Um convite criado sem esta linha concede o papel guarda-chuva.
 *
 * `$tenant` nulo serve às suítes single-tenant, onde não há organização a que vincular.
 *
 * Aqui, e não dentro de um arquivo de teste, porque QUATRO arquivos usam. Antes eram dois
 * near-clones locais — `convitePara()` em `tests/Kit/ConviteUsuarioExistenteTest.php` e
 * `ofertaPara()` em `tests/Tenancy/...`, este um superconjunto daquele. `.ai/rules/testes.md` é
 * explícita: clone com outro nome troca um erro que estoura por duas funções idênticas que
 * ninguém percebe.
 *
 * ## A organização pedida é GARANTIDA, e não só passada
 *
 * Com o painel do Resource bootado, o Filament carimba o `tenant_id` do registro com a
 * organização CORRENTE e descarta o que veio no atributo:
 * `Resources\Resource\Concerns\BelongsToTenant::observeTenancyModelCreation()`
 * (`vendor/filament/filament/src/.../BelongsToTenant.php:158-185`) registra um `creating` que
 * faz `$relationship->associate($tenant)` sem verificar se a coluna já estava preenchida.
 *
 * Medido: sem o painel `app` bootado o valor passado é respeitado e não há listener nenhum; com
 * o painel bootado e a Acme corrente, um convite pedido para a Globex nasce na Acme.
 *
 * **Isso é do vendor e é fail-safe — não "conserte" a trava.** Em produção ela impede que um
 * payload forjado crie registro de outra organização de dentro do /app, e o /admin não é afetado
 * (`getCurrentPanel() !== $panel` desliga o hook). Ver ADR-01 da wiki
 * `wikis/specs/fix/convite-carimba-organizacao-corrente/`.
 *
 * A correção abaixo é CONDICIONAL de propósito: ela só age quando o gravado divergiu do pedido.
 * Incondicional, ela mascararia o dia em que o Filament passasse a respeitar a coluna — e o caso
 * que mede o carimbo diretamente (`CarimboDeOrganizacaoTest`) ficaria verde por engano.
 *
 * @param  array<string, mixed>  $atributos
 */
function ofertaPara(string $email, ?Tenant $tenant = null, string $papel = 'panel_user', array $atributos = []): Convite
{
    $convite = Convite::factory()->create([
        'email'     => $email,
        'role_id'   => Role::findByName($papel)->getKey(),
        'tenant_id' => $tenant?->getKey(),
        ...$atributos,
    ]);

    $pedido = $atributos['tenant_id'] ?? $tenant?->getKey();

    if ($pedido !== null && (int) $convite->tenant_id !== (int) $pedido) {
        DB::table($convite->getTable())->where('id', $convite->getKey())->update(['tenant_id' => $pedido]);
        $convite->refresh();
    }

    return $convite;
}

/**
 * Toda a documentação de um idioma: o README mais as páginas do site.
 *
 * Existe por causa da migração para o GitHub Pages: as afirmações de
 * comportamento que os READMEs faziam mudaram de arquivo, e as asserções que as
 * vigiavam precisavam mudar de alvo NO MESMO COMMIT — senão elas continuariam
 * verdes sem proteger nada, que é o modo silencioso de perder uma garantia.
 *
 * O oráculo continua sendo "a documentação deste idioma afirma X", que é o que
 * as cláusulas de requisito pedem; o que deixou de importar é EM QUE ARQUIVO ela
 * afirma. Reorganizar o site não deve reprovar teste de conteúdo.
 *
 * `docs/` é `export-ignore`: num projeto instalado ele não existe, e aí só o
 * README é lido — que continua trazendo o essencial.
 */
function documentacaoDoKit(string $idioma): string
{
    $readme = $idioma === 'en' ? 'README.en.md' : 'README.md';
    $partes = [(string) file_get_contents(base_path($readme))];

    $raiz = base_path("docs/{$idioma}");

    if (is_dir($raiz)) {
        $arquivos = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($raiz));

        foreach ($arquivos as $arquivo) {
            if ($arquivo->isFile() && $arquivo->getExtension() === 'md') {
                $partes[] = (string) file_get_contents($arquivo->getPathname());
            }
        }
    }

    return implode('
', $partes);
}

/*
|--------------------------------------------------------------------------
| Site de documentação (docs/) — helpers compartilhados
|--------------------------------------------------------------------------
| `docs/` é `export-ignore`: existe na árvore do kit e não no projeto instalado.
| A sentinela é `.github`, pelo mesmo motivo de `tests/Kit/KitUpdateTest.php` —
| e NÃO `is_dir('docs')`, que seria auto-anulante: se a migração não acontecer,
| tudo é ignorado e a suíte fica verde com zero entrega (CT-10 da wiki
| `site-de-documentacao` inspeciona os arquivos de teste para impedir isso).
*/

/** Estamos na árvore do kit (e não num projeto nascido do `create-project`)? */
function naArvoreDoKit(): bool
{
    return is_dir(base_path('.github'));
}

/**
 * As páginas do site de um idioma, indexadas pelo caminho relativo a `docs/{idioma}/`
 * (sempre com `/`, mesmo no Windows), em ordem alfabética.
 *
 * Fora da árvore do kit `docs/` não existe (`.gitattributes: /docs export-ignore`) — devolve
 * `[]` em vez de deixar o `RecursiveDirectoryIterator` lançar `UnexpectedValueException` (RD-02:
 * o docblock de `blocosMermaidDaArvore()` já prometia isto, e não era verdade até este `is_dir`).
 *
 * @return array<string, string>
 */
function paginasDoSite(string $idioma): array
{
    $raiz = base_path("docs/{$idioma}");

    if (! is_dir($raiz)) {
        return [];
    }

    $paginas = [];

    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($raiz, FilesystemIterator::SKIP_DOTS)) as $arquivo) {
        if ($arquivo->isFile() && $arquivo->getExtension() === 'md') {
            $relativo           = str_replace('\\', '/', substr($arquivo->getPathname(), strlen($raiz) + 1));
            $paginas[$relativo] = (string) file_get_contents($arquivo->getPathname());
        }
    }

    ksort($paginas);

    return $paginas;
}

/**
 * Todo bloco Mermaid dentro de um texto Markdown: o conteúdo cercado, a linha da cerca de
 * abertura, o ID de catálogo (o marcador `%% DG-xx` dentro do bloco, ou `null` se ausente) e se a
 * cerca está dentro de um comentário HTML (`<!-- … -->`).
 *
 * Aqui, e não dentro de um arquivo de teste, porque DOIS arquivos o usam —
 * `tests/Kit/DiagramasDaArquiteturaTest.php` e `tests/Tenancy/DiagramasDaArquiteturaTenancyTest.php`
 * —, o Setup Global do `04` da wiki `diagramas-da-arquitetura` declara o extrator como
 * compartilhado (`.ai/rules/testes.md`).
 *
 * ## Duas cercas, não uma (ciclo 2, A2-21 — R1)
 *
 * O CommonMark aceita a cerca de crase (` ``` `, 3 ou mais) e a de til (`~~~`, 3 ou mais) com a
 * mesma info string, e as duas RENDERIZAM no GitHub e no site. Um extrator que só reconhece três
 * crases perde o bloco de til ou de quatro crases em silêncio: o diagrama aparece na tela e
 * ninguém o confere (`[CT-103]`, linhas de til e de quatro crases). A info string precisa ser
 * exatamente "mermaid" (mais espaço em volta): um bloco ```php que MENCIONA a palavra "mermaid" no
 * corpo não é um bloco Mermaid — a cerca de abertura dele não casa.
 *
 * ## Comentário HTML esconde o bloco do leitor, não do extrator ingênuo (ciclo 2, A2-21 — R1)
 *
 * `<!-- ```mermaid … ``` -->` é um bloco que o GitHub NÃO mostra e que um extrator de cercas cru
 * conta do mesmo jeito — o achado que `dentroDeComentarioHtml` fixa. Este extrator só LEVANTA a
 * marca; quem decide "recusa, nomeando o comentário e a linha" é a guarda que a consome.
 *
 * ## Toda cerca de código é rastreada, não só a de Mermaid e o comentário HTML (CR-7)
 *
 * Sem isto, um `<!--` de EXEMPLO dentro de um bloco ` ```html `/` ```blade ` (ensinando como
 * esconder um diagrama) liga "dentro de comentário" até achar um `-->` qualquer — inclusive o
 * do PRÓPRIO fechamento da cerca de exemplo —, e um bloco visível de verdade que vier depois no
 * arquivo é lido como escondido. E um ` ```mermaid ` aninhado dentro de uma cerca de quatro
 * crases (um bloco Markdown de EXEMPLO, mostrando a sintaxe) é lido como diagrama real. A
 * correção: toda cerca de código de qualquer linguagem — info string diferente de `mermaid` —
 * é pulada inteira, do jeito que apareceu, até o fechamento da MESMA marca e do MESMO tamanho (ou
 * maior); só fora dela `<!--`/`-->` e ` ```mermaid ` contam.
 *
 * ## A info string pode ter META depois da linguagem (RD2-18)
 *
 * O CommonMark aceita texto depois da linguagem na info string da cerca de ABERTURA (` ```html
 * title="x" `, ` ```mermaid title="Exemplo" `) — só a linguagem (a primeira palavra) importa.
 * Exigir a linha INTEIRA em branco depois dela (como CR-7 fazia) faz a cerca alheia com meta não
 * casar nem como "mermaid" nem como "outra linguagem a pular": ela vira texto comum, o `<!--` de
 * exemplo dentro dela vaza (CR-7 de novo, por outra porta) e um ` ```mermaid ` de verdade que vier
 * depois some (`bloco escondido em cerca alheia lida como texto`). A cerca de FECHAMENTO continua
 * exigindo a linha inteira em branco (o CommonMark não aceita meta ali).
 *
 * ## Resíduo de RD2-18: crase que fecha na MESMA linha é span embutido, não cerca
 *
 * O CommonMark proíbe crase na info string de uma cerca de CRASE — é assim que ele distingue
 * ` ```texto``` ` (um span de código embutido, com a MESMA linha fechando) de uma cerca de
 * abertura de verdade. Sem checar isto, uma linha de PROSA que começa com esse span (ex. "```código
 * inline``` explica o resto da frença") casava como abertura de cerca "alheia" (o `\S*` da info
 * string não vê a segunda crase) e, sem fechamento genuíno depois, engolia o resto do arquivo —
 * inclusive um ` ```mermaid ` de verdade mais adiante. A cerca de TIL não tem essa restrição (o
 * CommonMark permite crase na info string dela), então o guard vale só para o marcador `` ` ``.
 *
 * @return list<array{bloco: string, linha: int, idCatalogo: ?string, dentroDeComentarioHtml: bool}>
 */
function blocosMermaidDe(string $markdown): array
{
    $linhas             = explode("\n", $markdown);
    $total              = count($linhas);
    $blocos             = [];
    $dentroDeComentario = false;

    for ($i = 0; $i < $total; $i++) {
        $linha = $linhas[$i];

        // Resíduo de RD2-18: se o marcador é CRASE e o resto da linha (depois do primeiro run de
        // crases) contém OUTRA crase, esta linha é um span de código embutido que fecha na própria
        // linha — nunca abertura de cerca (CommonMark: a info string de cerca de crase não pode
        // conter crase). O til não tem essa restrição.
        preg_match('#^\s*(`{3,}|~{3,})#', $linha, $marcadorDaLinha);
        $ehSpanEmbutido = ($marcadorDaLinha[1] ?? '') !== ''
            && $marcadorDaLinha[1][0] === '`'
            && str_contains(substr($linha, strlen($marcadorDaLinha[0])), '`');

        // Delimitador `#`, e não `~`: a própria alternativa da cerca de til usa o caractere `~`,
        // e um delimitador `~` cru quebra ali com "Unknown modifier" — o `~` da cerca fecha o
        // regex antes da hora.
        //
        // Sem `\s*$` no fim (RD2-18): a info string pode ter META depois da linguagem
        // (` ```html title="x" `) — só a PRIMEIRA palavra (a linguagem) decide se a cerca é
        // "mermaid" ou "outra, a pular"; exigir linha em branco depois dela perdia a cerca com
        // meta por inteiro (nem mermaid, nem "outra" — texto comum, e o `<!--` de exemplo vazava).
        if (! $ehSpanEmbutido
            && preg_match('#^\s*(`{3,}|~{3,})\s*(\S*)#', $linha, $cercaQualquer) === 1
            && $cercaQualquer[2] !== 'mermaid'
        ) {
            $marcadorAlheio = $cercaQualquer[1][0];
            $tamanhoAlheio  = strlen($cercaQualquer[1]);
            $fechouAlheio   = false;

            for ($j = $i + 1; $j < $total; $j++) {
                if (preg_match('#^\s*'.preg_quote($marcadorAlheio, '#').'{'.$tamanhoAlheio.',}\s*$#', $linhas[$j]) === 1) {
                    $i            = $j;
                    $fechouAlheio = true;
                    break;
                }
            }

            // Sem fechamento: o resto do arquivo é literal (dentro da cerca aberta).
            if (! $fechouAlheio) {
                $i = $total;
            }

            continue;
        }

        if (str_contains($linha, '<!--') && ! str_contains($linha, '-->')) {
            $dentroDeComentario = true;
        }

        // Idem (RD2-18): `mermaid` pode vir seguido de meta (` ```mermaid title="x" `) — o que
        // fecha a linha aqui é a cerca de FECHAMENTO, abaixo, que continua exigindo linha em
        // branco (o CommonMark não aceita meta ali). E, pelo mesmo resíduo acima, um span
        // embutido cuja info string comece por "mermaid" (` ```mermaid``` `) não abre cerca.
        if ($ehSpanEmbutido || preg_match('#^\s*(`{3,}|~{3,})\s*mermaid(?:\s|$)#', $linha, $cerca) !== 1) {
            if (str_contains($linha, '-->')) {
                $dentroDeComentario = false;
            }

            continue;
        }

        $marcador        = $cerca[1][0];
        $tamanho         = strlen($cerca[1]);
        $linhaDeAbertura = $i + 1;
        $escondido       = $dentroDeComentario;

        $conteudo = [];
        $fechou   = false;

        for ($j = $i + 1; $j < $total; $j++) {
            if (preg_match('#^\s*'.preg_quote($marcador, '#').'{'.$tamanho.',}\s*$#', $linhas[$j]) === 1) {
                $fechou = true;
                $i      = $j;
                break;
            }

            $conteudo[] = $linhas[$j];
        }

        // Cerca sem fechamento: não é um bloco válido, e a varredura segue da linha seguinte.
        if (! $fechou) {
            continue;
        }

        $texto = implode("\n", $conteudo);

        preg_match('~%%\s*(DG-\d+)~', $texto, $id);

        $blocos[] = [
            'bloco'                  => $texto,
            'linha'                  => $linhaDeAbertura,
            'idCatalogo'             => $id[1] ?? null,
            'dentroDeComentarioHtml' => $escondido,
        ];
    }

    return $blocos;
}

/**
 * Todos os blocos Mermaid da árvore do kit, num idioma: o README do idioma mais cada página real
 * de `docs/{idioma}/`, cada bloco marcado com o arquivo de origem e o idioma — o inventário que a
 * guarda do catálogo (R1, `[CT-01]`/`[CT-02]`) confere.
 *
 * Reusa `paginasDoSite()`, e não repete a varredura de diretório: fora da árvore do kit (`docs/`
 * é `export-ignore`) ela devolve `[]` e este array só traz o README.
 *
 * @return list<array{bloco: string, linha: int, idCatalogo: ?string, dentroDeComentarioHtml: bool, arquivo: string, idioma: string}>
 */
function blocosMermaidDaArvore(string $idioma): array
{
    $readme = $idioma === 'en' ? 'README.en.md' : 'README.md';

    $paginas = [$readme => (string) file_get_contents(base_path($readme))];

    foreach (paginasDoSite($idioma) as $relativo => $conteudo) {
        $paginas["docs/{$idioma}/{$relativo}"] = $conteudo;
    }

    $blocos = [];

    foreach ($paginas as $arquivo => $conteudo) {
        foreach (blocosMermaidDe($conteudo) as $bloco) {
            $blocos[] = [...$bloco, 'arquivo' => $arquivo, 'idioma' => $idioma];
        }
    }

    return $blocos;
}

/**
 * Localiza, na árvore REAL, o bloco de um DG do catálogo (fora de comentário HTML); `null` se
 * ausente.
 *
 * Aqui, e não em `tests/Kit/DiagramasDaArquiteturaTest.php` (nem clonado com outro nome em
 * `tests/Tenancy/DiagramasDaArquiteturaTenancyTest.php`, que tinha `blocoDoCatalogo()` idêntico
 * byte a byte), porque os DOIS arquivos o usam — `.ai/rules/testes.md` (RD-11).
 *
 * @return ?array{bloco: string, linha: int, idCatalogo: ?string, dentroDeComentarioHtml: bool, arquivo: string, idioma: string}
 */
function blocoDoCatalogoNaArvore(string $id, string $idioma): ?array
{
    foreach (blocosMermaidDaArvore($idioma) as $bloco) {
        if ($bloco['idCatalogo'] === $id && ! $bloco['dentroDeComentarioHtml']) {
            return $bloco;
        }
    }

    return null;
}

/*
|--------------------------------------------------------------------------
| RQ-34 — extrator de arestas normalizado (flowchart, erDiagram, sequenceDiagram, stateDiagram)
|--------------------------------------------------------------------------
|
| Aqui, e não em tests/Kit/DiagramasDaArquiteturaTest.php, porque toda guarda de ARESTA do bloco
| REAL usa (CT-10, CT-11, CT-73, CT-83, CT-63, CT-94) — a mesma razão de blocoDoCatalogoNaArvore
| acima (.ai/rules/testes.md, RD-11): um helper usado por mais de um propósito no MESMO arquivo
| ainda pode morar em tests/Pest.php quando o achado que o motivou (RQ-34) o declara compartilhado.
|
| RD2-10/RD2-11: as guardas antigas comparavam string crua com UMA forma de seta (`\s*-->\s*`, ou
| a string literal `reverb --> painel_admin`) — uma aresta desenhada com `--->`, `-.->`, `==>` etc.
| (mesmo grafo, sintaxe Mermaid válida) passava sem ser vista. RD2-12: a mesma cegueira valia para
| `erDiagram` (regex fixa por cardinalidade e por CAIXA — `USER`/`ROLE` maiúsculo nunca casava com
| o `users`/`roles` reais, minúsculos).
*/

/**
 * As formas de seta de `flowchart`/`stateDiagram-v2` reconhecidas (RD2-10/RD2-11, RD3-05): normal
 * (2 ou mais traços, com ou sem ponta — inclusive `---` sem seta e `----->` com qualquer número de
 * traços), pontilhada (1 ou mais pontos, com ou sem o traço/ponta em cada lado — inclusive
 * `-...->`), grossa (2 ou mais iguais) e as pontas circulo/X/bidirecional (`<`, `o`, `x`) em
 * qualquer combinação nas duas pontas.
 *
 * Espelha, char a char, o lexer real do Mermaid 11.17.2 (`mermaid/dist/chunks/mermaid.core/
 * chunk-SHT3W25Y.mjs`, as regras de LINK/START_LINK): `[xo<]?--+[-xo>]`, `[xo<]?==+[=xo>]` e
 * `[xo<]?-?\.+-[xo>]?` — não uma aproximação com quantificador fixo. A forma antiga (`-{2,4}>`,
 * `-\.{1,2}->`, `={2,3}>`, `--o`, `--x`) perdia `----->`/`<-->`/`---` (normal com 5+ traços, sem
 * ponta ou com `<` na origem) e `-...->` (3+ pontos) — sintaxe válida que o `mermaid.parse` aceita
 * e que o extrator "normalizado" (RQ-34) precisa reconhecer para não confundir uma aresta redesenhada
 * com uma aresta ausente.
 */
const SETA_DE_FLUXO = '(?:[xo<]?-{2,}[-xo>]|[xo<]?={2,}[=xo>]|[xo<]?-?\.+-[xo>]?)';

/** O rótulo do MEIO da aresta, entre dois traços (`A -- "rótulo" --> B` ou `A -- rótulo --> B`),
 * como alternativa ao rótulo depois da seta (`-->|"rótulo"|`) — RD3-05: `existeArestaDeFluxo()` só
 * reconhecia a forma com pipe; a forma com travessão (a que o Mermaid gera para rótulo sem aspas)
 * passava sem ser vista. Compartilhado com `arestasDeFluxo()`, que já a usava. */
const ROTULO_TRACO_DE_FLUXO = '--\s+"?([^"\n-]+?)"?\s*';

/** O desenho de um nó (a forma logo depois do ID: `["..."]`, `{"..."}`, `(["..."])`, etc.), quando
 * houver — usado para PULAR o desenho ao procurar a próxima aresta na mesma linha. */
const FORMA_DE_NO_DE_FLUXO = '(?:\(\([^\)\n]*\)\)|\{\{[^}\n]*\}\}|\(\[[^\]\n]*\]\)|\[\([^\)\n]*\)\]|\[[^\]\n]*\]|\{[^}\n]*\}|\([^\)\n]*\))?';

/**
 * Existe uma aresta DIRETA $de -> $para num bloco `flowchart`/`stateDiagram-v2`, em QUALQUER forma
 * de seta (RD2-10/RD2-11), com ou sem rótulo (`-->|"rótulo"|` ou sem rótulo) — inclusive um elo de
 * uma cadeia `A --> B --> C` (a busca é por SUBSTRING "de(forma)? seta para", não por linha
 * inteira, e "B --> C" é substring de "A --> B --> C"). Ignora o que vier depois do ID de destino
 * (o desenho do PRÓPRIO nó, ex. `nega_403["Nega — 403"]`) — só o ID conta como identidade da
 * aresta, nunca o rótulo humano (a mesma regra de RD-03).
 *
 * RD3-05: o rótulo aceita as DUAS formas do Mermaid — depois da seta (`-->|"rótulo"|`) OU entre
 * dois traços ANTES da seta completa (`-- "rótulo" -->`, a forma de `A -- ws --> B`) —, não só a
 * primeira.
 */
function existeArestaDeFluxo(string $bloco, string $de, string $para): bool
{
    foreach (arestasDeFluxo($bloco) as $aresta) {
        if ($aresta['de'] === $de && $aresta['para'] === $para) {
            return true;
        }
    }

    return false;
}

/**
 * O rótulo do PRÓPRIO nó $id num bloco `flowchart`/`stateDiagram-v2` (o texto do desenho, entre
 * aspas ou não: `id{"texto"}`, `id["texto"]`, `id(["texto"])`, `id("texto")`) — `null` se o nó
 * nunca é desenhado com forma neste bloco (só citado como origem/destino de aresta).
 *
 * @return array<string, string>
 */
function rotulosDeNoDeFluxo(string $bloco): array
{
    $rotulos = [];

    preg_match_all(
        '/\b([A-Za-z0-9_]+)(?:\(\[\s*"?([^"\]\)]*?)"?\s*\]\)|\[\(\s*"?([^"\]\)]*?)"?\s*\)\]|\[\s*"?([^"\]]*?)"?\s*\]|\{\s*"?([^"}]*?)"?\s*\}|\(\s*"?([^")]*?)"?\s*\))/',
        $bloco,
        $m,
        PREG_SET_ORDER,
    );

    foreach ($m as $grupo) {
        $id = $grupo[1];

        if (array_key_exists($id, $rotulos)) {
            continue;
        }

        foreach (array_slice($grupo, 2) as $possivel) {
            if ($possivel !== '') {
                $rotulos[$id] = trim($possivel);

                break;
            }
        }
    }

    return $rotulos;
}

/**
 * Todas as arestas de um bloco `flowchart`, NA ORDEM em que aparecem, com o rótulo quando houver
 * (`-->|"rótulo"|` ou `-- rótulo -->`), e com o SENTIDO que o Mermaid desenha (R65, CT-140):
 *
 *  - uma cadeia `A --> B --> C` vira dois elos (A → B, B → C), nunca A → C;
 *  - o `&` expande o produto: `A & D --> B & C` são quatro arestas;
 *  - a seta com `<` na origem (`<-->`, `<==>`, `<-.->`) é bidirecional: as duas direções;
 *  - a seta dentro do rótulo de um nó (`a["A --> c"]`) ou de uma aresta (`-->|"x --> c"|`) é
 *    texto, e não aresta;
 *  - a linha que começa com `%%` é comentário — o Mermaid a tira do texto antes do lexer
 *    (`site/node_modules/mermaid/dist/mermaid.core.mjs:cleanupComments:967`).
 *
 * Ignora também as linhas de metadado (`accTitle`/`accDescr`/`classDef`/`class`/`style`/
 * `subgraph`/`end`). Quando os dois IDs são conhecidos, `existeArestaDeFluxo()` é só esta função
 * com um `foreach`.
 *
 * @return list<array{de: string, para: string, rotulo: ?string}>
 */
function arestasDeFluxo(string $bloco): array
{
    $ligacao  = '/^(?:'.SETA_DE_FLUXO.'\s*\|\s*"?([^"|]*)"?\s*\||'.ROTULO_TRACO_DE_FLUXO.SETA_DE_FLUXO.'|'.SETA_DE_FLUXO.')/';
    $lerGrupo = static function (string $resto): ?array {
        $ids = [];

        while (preg_match('/^\s*([A-Za-z0-9_]+)\s*'.FORMA_DE_NO_DE_FLUXO.'\s*/', $resto, $m) === 1) {
            $ids[] = $m[1];
            $resto = substr($resto, strlen($m[0]));

            if (preg_match('/^&\s*/', $resto, $amp) !== 1) {
                break;
            }

            $resto = substr($resto, strlen($amp[0]));
        }

        return $ids === [] ? null : [$ids, $resto];
    };

    $arestas = [];

    foreach (explode("\n", $bloco) as $linha) {
        $linha = trim($linha);

        if ($linha === ''
            || preg_match('/^(%%|(?:flowchart|graph|stateDiagram|erDiagram|sequenceDiagram|accTitle|accDescr|classDef|class|style|state|note|linkStyle|subgraph)\b|end$)/i', $linha) === 1
            || preg_match('/'.SETA_DE_FLUXO.'/', $linha) !== 1
        ) {
            continue;
        }

        $grupo = $lerGrupo($linha);

        while ($grupo !== null) {
            [$origens, $resto] = $grupo;

            if (preg_match($ligacao, $resto, $mLigacao) !== 1) {
                break;
            }

            $rotulo         = trim(($mLigacao[1] ?? '') !== '' ? $mLigacao[1] : ($mLigacao[2] ?? ''));
            $bidirecional   = str_starts_with($mLigacao[0], '<');
            $grupoDoDestino = $lerGrupo(substr($resto, strlen($mLigacao[0])));

            if ($grupoDoDestino === null) {
                break;
            }

            foreach ($origens as $origem) {
                foreach ($grupoDoDestino[0] as $destino) {
                    $arestas[] = ['de' => $origem, 'para' => $destino, 'rotulo' => $rotulo !== '' ? $rotulo : null];

                    if ($bidirecional) {
                        $arestas[] = ['de' => $destino, 'para' => $origem, 'rotulo' => $rotulo !== '' ? $rotulo : null];
                    }
                }
            }

            $grupo = $grupoDoDestino;
        }
    }

    return $arestas;
}

/**
 * A relação `erDiagram` entre duas entidades, em qualquer ordem de declaração — as duas
 * cardinalidades (`||` exatamente um, `|o` zero ou um, `}o`/`o{` zero ou muitos, `}|`/`|{` um ou
 * muitos), o rótulo e se a linha veio invertida ($b antes de $a). `null` se não houver relação
 * DIRETA entre as duas (RD2-12: a conta e o papel do kit se ligam por `model_has_roles`, então
 * `relacaoDeEr($bloco, 'users', 'roles')` é `null` no bloco correto).
 *
 * RD3-05: a linha de conexão aceita `--` (identificadora) OU `..` (não identificadora) entre as
 * duas cardinalidades — o Mermaid distingue as duas (a segunda desenha tracejado), e exigir só `--`
 * perdia toda relação opcional desenhada com o traço certo.
 *
 * @return ?array{cardDe: string, cardPara: string, rotulo: ?string, invertida: bool}
 */
function relacaoDeEr(string $bloco, string $a, string $b): ?array
{
    foreach (relacoesDeEr($bloco) as $r) {
        if ($r['a'] === $a && $r['b'] === $b) {
            return ['cardDe' => $r['cardDe'], 'cardPara' => $r['cardPara'], 'rotulo' => $r['rotulo'], 'invertida' => false];
        }

        if ($r['a'] === $b && $r['b'] === $a) {
            return ['cardDe' => $r['cardPara'], 'cardPara' => $r['cardDe'], 'rotulo' => $r['rotulo'], 'invertida' => true];
        }
    }

    return null;
}

/** A cardinalidade de um lado de uma relação `erDiagram` (RD3-05, R57): exatamente um, zero ou um, zero ou muitos, um ou muitos. */
const CARDINALIDADE_DE_ER = '(?:\|\||\|o|o\||o\{|\{o|\}o|o\}|\|\{|\{\||\}\||\|\})';

/**
 * TODAS as relações `erDiagram` de um bloco, na ordem em que aparecem, cada uma com as duas
 * entidades NA ORDEM DA LINHA (`$a` antes de `$b`) — usado quando os dois IDs não são conhecidos de
 * antemão (R2/CT-03, sobre os blocos publicados); quando já se sabe os dois lados,
 * `relacaoDeEr()` é mais simples.
 *
 * @return list<array{a: string, b: string, cardDe: string, cardPara: string, rotulo: ?string}>
 */
function relacoesDeEr(string $bloco): array
{
    $relacoes = [];

    foreach (explode("\n", $bloco) as $linha) {
        $linha = trim($linha);

        if (preg_match('/^([A-Za-z0-9_]+)\s*('.CARDINALIDADE_DE_ER.')(?:--|\.\.)('.CARDINALIDADE_DE_ER.')\s*([A-Za-z0-9_]+)\s*(?::\s*"?([^"\n]*)"?)?\s*$/', $linha, $m) === 1) {
            $relacoes[] = ['a' => $m[1], 'b' => $m[4], 'cardDe' => $m[2], 'cardPara' => $m[3], 'rotulo' => isset($m[5]) ? trim($m[5]) : null];
        }
    }

    return $relacoes;
}

/**
 * As formas de seta de `sequenceDiagram` reconhecidas (R57, RD3-05/QA-05): sólida sem ponta
 * (`->`), tracejada sem ponta (`-->`), sólida com ponta (`->>`), tracejada com ponta (`-->>`),
 * assíncrona sólida (`-)`) e tracejada (`--)`), com X sólida (`-x`) e tracejada (`--x`), e as duas
 * bidirecionais (`<<->>`, `<<-->>`), mais as meias-setas que o lexer aceita (R57, CT-142: `-|\`,
 * `-|/`, `-\\`, `-//` e as tracejadas `--|\`, `--|/`, `--\\`, `--//`) — espelha o lexer de sequência
 * do Mermaid 11.17.2
 * (`site/node_modules/mermaid/dist/chunks/mermaid.core/sequenceDiagram-WJ2MYXX4.mjs:rules`). A
 * ordem das alternativas importa: a forma de DOIS caracteres de ponta (`>>`) vem antes da de UM
 * (`>`), senão `-->>` seria lida como `-->` e sobraria um `>` solto; o mesmo vale para bidirecional
 * antes da forma simples.
 */
const SETA_DE_SEQUENCIA = '(?:<<-{1,2}>>|-{1,2}>>|-{1,2}x|-{1,2}\)|-{1,2}\|(?:\\\\|\/)|-{1,2}(?:\\\\{2}|\/{2})|-{1,2}>)';

/**
 * As mensagens de um bloco `sequenceDiagram`, NA ORDEM em que aparecem: qualquer forma de
 * `SETA_DE_SEQUENCIA` (R57), com o marcador de ativação opcional (`+`/`-`) entre a seta e o
 * destino, e o rótulo depois de `:`. Cada mensagem também traz a PILHA de blocos (`alt`, `opt`,
 * `loop`, `par`) que a envolvem no momento em que aparece — `else` é um marcador dentro do MESMO
 * `alt`, nunca abre nem fecha um — usada por R42/CT-85 para comparar o ANINHAMENTO, não só a ordem.
 *
 * @return list<array{de: string, seta: string, para: string, rotulo: ?string, pilha: list<string>}>
 */
function mensagensDeSequencia(string $bloco): array
{
    $mensagens = [];
    $pilha     = [];

    foreach (explode("\n", $bloco) as $linha) {
        $linha = trim($linha);

        if (preg_match('/^(alt|opt|loop|par)\b/', $linha, $mBloco) === 1) {
            $pilha[] = $mBloco[1];

            continue;
        }

        if ($linha === 'end') {
            array_pop($pilha);

            continue;
        }

        if (preg_match('/^([A-Za-z0-9_]+)\s*('.SETA_DE_SEQUENCIA.')\s*[+-]?\s*([A-Za-z0-9_]+)\s*:?\s*(.*)$/', $linha, $m) === 1) {
            $mensagens[] = ['de' => $m[1], 'seta' => $m[2], 'para' => $m[3], 'rotulo' => $m[4] !== '' ? trim($m[4]) : null, 'pilha' => $pilha];
        }
    }

    return $mensagens;
}

/**
 * A ordem do DG-20 é a que o código executa: `identify_tenant` fala com `can_access_tenant` ANTES
 * de falar com `definir_tenant`, e a mensagem a `definir_tenant` está DENTRO do ramo `else` do
 * `alt` (entre a linha `else` e o `end` que o fecha) — nunca antes do `alt`, nunca depois do `end`
 * (R51/R52, CT-112/CT-116; ver a nota de R53 no `04`).
 *
 * Único helper deste par (QA-07, `.ai/rules/testes.md` §"Nunca crie um clone com outro nome"):
 * `tests/Kit/GuardasDosDiagramasTest.php` (CT-116) e `tests/Tenancy/DiagramasDaArquiteturaTenancyTest.php`
 * (CT-112) tinham cada um a sua cópia — a de Tenancy com a checagem de aninhamento, a de Kit sem
 * ela; as duas condições são necessárias: a ordem sozinha mata a inversão (R51/M2, primeira cópia
 * de CT-112), e o aninhamento mata o contexto fixado fora do ramo que nega, mesmo com a ordem
 * intacta (R51/M2, segunda cópia).
 */
function ordemDg20EhCorreta(string $bloco): bool
{
    $mensagens   = mensagensDeSequencia($bloco);
    $idxConsulta = null;
    $idxDefinir  = null;

    foreach ($mensagens as $i => $m) {
        if ($idxConsulta === null && $m['de'] === 'identify_tenant' && $m['para'] === 'can_access_tenant') {
            $idxConsulta = $i;
        }

        if ($idxDefinir === null && $m['de'] === 'identify_tenant' && $m['para'] === 'definir_tenant') {
            $idxDefinir = $i;
        }
    }

    if ($idxConsulta === null || $idxDefinir === null || $idxConsulta >= $idxDefinir) {
        return false;
    }

    $linhaElse    = null;
    $linhaEnd     = null;
    $linhaDefinir = null;

    foreach (explode("\n", $bloco) as $i => $linha) {
        $t = trim($linha);

        if ($linhaElse === null && str_starts_with($t, 'else')) {
            $linhaElse = $i;
        }

        if ($linhaElse !== null && $linhaEnd === null && $t === 'end') {
            $linhaEnd = $i;
        }

        if ($linhaDefinir === null && preg_match('/^identify_tenant\s*-{1,2}>>\s*definir_tenant\s*:/', $t) === 1) {
            $linhaDefinir = $i;
        }
    }

    return $linhaElse !== null && $linhaEnd !== null && $linhaDefinir !== null
        && $linhaDefinir > $linhaElse && $linhaDefinir < $linhaEnd;
}

/**
 * Troca os DESTINOS de duas mensagens de sequência (`->>destinoA:` <-> `->>destinoB:`) — uma
 * involução: aplicar duas vezes devolve o bloco original. Usado para adulterar EM MEMÓRIA uma
 * mensagem sem mover linha nenhuma (só troca QUEM cada mensagem já existente alcança) — R53/CT-116
 * (DG-20) e R42/CT-85 (guardrails do DG-11).
 *
 * Único (QA-07): morava clonado dentro de `tests/Kit/GuardasDosDiagramasTest.php`.
 */
function trocarDestinosDeMensagem(string $bloco, string $destinoA, string $destinoB): string
{
    $marcador = "\0TROCA\0";
    $bloco    = str_replace("->>{$destinoA}:", $marcador, $bloco);
    $bloco    = str_replace("->>{$destinoB}:", "->>{$destinoA}:", $bloco);

    return str_replace($marcador, "->>{$destinoB}:", $bloco);
}

/**
 * As transições de um bloco `stateDiagram-v2`, NA ORDEM em que aparecem: `A --> B : evento`
 * (`[*]` conta como estado inicial/final).
 *
 * @return list<array{de: string, para: string, evento: ?string}>
 */
function transicoesDeEstado(string $bloco): array
{
    $transicoes = [];

    foreach (explode("\n", $bloco) as $linha) {
        $linha = trim($linha);

        if (preg_match('/^(\[\*\]|[A-Za-z0-9_]+)\s*-->\s*(\[\*\]|[A-Za-z0-9_]+)\s*(?::\s*(.*))?$/', $linha, $m) === 1) {
            $transicoes[] = ['de' => $m[1], 'para' => $m[2], 'evento' => isset($m[3]) && $m[3] !== '' ? trim($m[3]) : null];
        }
    }

    return $transicoes;
}

/** Um documento markdown sem as linhas de citação (`>`), para asserção de AUSÊNCIA. */
function readmeSemCitacao(string $arquivo): string
{
    return implode("\n", array_filter(
        explode("\n", (string) file_get_contents(base_path($arquivo))),
        static fn (string $linha): bool => ! str_starts_with(ltrim($linha), '>'),
    ));
}

/**
 * As seções de um arquivo Markdown, quebradas nos títulos.
 *
 * "Na mesma seção" é o que separa uma recusa EXPLICADA de uma menção decorativa numa linha
 * de roadmap — o achado da revisão adversarial de `LoginSocialProvedoresTest` (CT-42b).
 *
 * @return array<int, string>
 */
function secoesDoMarkdown(string $caminho): array
{
    return preg_split('~^#{1,6} ~m', (string) file_get_contents(base_path($caminho))) ?: [];
}

/*
|--------------------------------------------------------------------------
| `kit:info` — a saída do comando, e uma linha dela
|--------------------------------------------------------------------------
| Aqui, e não no arquivo de teste, porque DOIS usam: `tests/Kit/KitInfoTest.php` e
| `tests/Tenancy/KitInfoTenancyTest.php`. Helper cruzado declarado dentro de um arquivo de teste
| vaza para o vizinho e só estoura sob `--parallel`, `--tia` ou arquivo isolado — ver
| `.ai/rules/testes.md` e a guarda em `tests/Kit/HelpersDeTesteTest.php`.
*/

/** A saída de `kit:info`, em texto cru. */
function saidaDoKitInfo(): string
{
    Artisan::call('kit:info');

    return Artisan::output();
}

/**
 * A linha da saída de `kit:info` que começa por este rótulo.
 *
 * ## Por que quase todo caso de `kit:info` afirma sobre a LINHA
 *
 * Dois motivos independentes, os dois medidos numa execução vermelha.
 *
 * **1. O comando exibe cerca de cinquenta linhas, e o mesmo texto aparece legitimamente em mais de
 * uma.** `Starter Kit` está no nome do projeto e no remetente de e-mail (`mail_from_name` nasce de
 * `${APP_NAME}`); `#zz` está na linha da cor e na linha `Cor Primaria Hex`, que mostra o valor
 * vigente de propósito. `doesntExpectOutputToContain()` sobre a saída inteira reprova o comando
 * CORRETO.
 *
 * **2. Até o Laravel 13.44, `expectsOutputToContain()` casava no máximo UMA substring esperada por
 * linha impressa.** O `PendingCommand` registrava uma expectativa de Mockery por substring, e o
 * Mockery satisfazia **uma** expectativa por chamada de `doWrite` — a primeira que casava. Duas
 * substrings esperadas na mesma linha deixavam a segunda pendente, e o teste falhava com
 * `Output does not contain "..."` **mesmo com o texto na tela**. Foi assim que
 * `mail.mailers.smtp.password` + `valores não exibidos` (uma linha só) e `ligada` +
 * `Organizações` + `3 cadastrada` (idem) reprovaram sem defeito nenhum no comando.
 *
 * Desde o 13.46 o `FakeBufferedOutput` tira da lista toda substring que a linha contém
 * (`vendor/laravel/framework/src/Illuminate/Testing/Console/FakeBufferedOutput.php:doWrite:67`), e
 * esse motivo deixou de existir. O primeiro basta para manter o oráculo na linha.
 */
function linhaDoKitInfo(string $saida, string $rotulo): string
{
    foreach (explode("\n", $saida) as $linha) {
        if (str_starts_with(trim($linha), $rotulo)) {
            return trim($linha);
        }
    }

    return '';
}

/**
 * O interior do elemento que carrega a classe pedida — e só ele.
 *
 * Vive aqui, e não num arquivo de teste, porque três arquivos o usam
 * (`tests/Kit/PageHeaderTest.php`, `tests/Tenancy/PageHeaderTenancyTest.php` e os casos de
 * recorte). Helper cruzado declarado num deles some quando o Pest carrega um subconjunto
 * (`--parallel`, `--tia`, um arquivo só) — ver `.ai/rules/testes.md`.
 *
 * ## Por que balanceado, e não `strpos` até o primeiro fechamento
 *
 * Predicado de HTML aplicado sobre região grande demais não afirma nada: a rodada anterior desta
 * base produziu um oráculo sobre a cauda inteira da página em que QUALQUER texto o satisfazia —
 * 46 casos verdes sobre nada. Mas o erro simétrico também existe: cortar no primeiro `</div>`
 * aninhado devolve um pedaço, e a asserção de ausência sobre esse pedaço passa por engano.
 *
 * `fph-badges` e `fph-metadata` contêm markup do Filament, com divs aninhadas. Por isso a
 * caminhada conta abertura e fechamento da MESMA tag em vez de procurar o próximo fechamento.
 *
 * ## A classe casa como TOKEN, nunca como substring
 *
 * `fph-heading` não pode casar `fph-heading-icon`, que é filho dele
 * (`vendor/mortalkiller/filament-page-header/resources/views/components/heading.blade.php:5`).
 * Substring aqui devolveria o ícone no lugar do título.
 *
 * String vazia quando o elemento não existe — e aí **asserção de ausência sobre o retorno não vale
 * nada**, porque região vazia satisfaz toda ausência. O caso que usa ausência tem de provar antes
 * que a região não está vazia. É a regra que `[CT-02]` institui.
 *
 * Controles negativos do detector: `[CT-01]` e `[CT-02]` de `tests/Kit/PageHeaderTest.php`.
 */
function regiaoDoHeader(string $html, string $classe): string
{
    $cursor = 0;

    /*
     * Busca por POSIÇÃO da classe, e não por um `preg_match_all` sobre o documento inteiro: o
     * segundo é caro num HTML de painel e não compra nada aqui.
     */
    while (($posDaClasse = strpos($html, $classe, $cursor)) !== false) {
        $cursor = $posDaClasse + strlen($classe);

        // `strrpos` com deslocamento negativo caminha para trás a partir da ocorrência, sem copiar.
        $inicioDaTag = strrpos($html, '<', $posDaClasse - strlen($html));
        $fimDaTag    = strpos($html, '>', $posDaClasse);

        if ($inicioDaTag === false || $fimDaTag === false) {
            continue;
        }

        $tag = substr($html, $inicioDaTag, $fimDaTag - $inicioDaTag + 1);

        if (preg_match('~^<([a-zA-Z][a-zA-Z0-9]*)[\s>]~', $tag, $nome) !== 1) {
            continue;
        }

        if (preg_match('~[\s]class\s*=\s*"([^"]*)"~', $tag, $atributo) !== 1) {
            continue;
        }

        // Token inteiro: `fph-heading` não pode casar `fph-heading-icon`, que é filho dele.
        if (! in_array($classe, preg_split('~\s+~', $atributo[1], flags: PREG_SPLIT_NO_EMPTY) ?: [], true)) {
            continue;
        }

        $nomeDaTag    = strtolower($nome[1]);
        $inicio       = $fimDaTag + 1;
        $profundidade = 1;
        $andando      = $inicio;

        while ($profundidade > 0) {
            $abre  = stripos($html, '<'.$nomeDaTag, $andando);
            $fecha = stripos($html, '</'.$nomeDaTag, $andando);

            if ($fecha === false) {
                return '';
            }

            if ($abre !== false && $abre < $fecha) {
                // `<div` só abre quando o caractere seguinte encerra o nome; senão é `<divisor`.
                $seguinte = $html[$abre + strlen($nomeDaTag) + 1] ?? '';

                if ($seguinte === '>' || $seguinte === '/' || trim($seguinte) === '') {
                    $profundidade++;
                }

                $andando = $abre + strlen($nomeDaTag) + 1;

                continue;
            }

            $profundidade--;

            if ($profundidade === 0) {
                return substr($html, $inicio, $fecha - $inicio);
            }

            $andando = $fecha + strlen($nomeDaTag) + 2;
        }
    }

    return '';
}

/**
 * O `<header>` do pacote de page header. Atalho de `regiaoDoHeader($html, 'fph-header')`.
 *
 * Existe como nome próprio porque é a região usada em quase todo caso, e porque o nome diz o que
 * se está medindo. A implementação é a mesma do extrator geral de propósito: um extrator, um
 * conjunto de controles negativos.
 */
function regiaoDoCabecalho(string $html): string
{
    return regiaoDoHeader($html, 'fph-header');
}

/**
 * O código sem comentário de bloco nem de linha.
 *
 * Só para asserção de AUSÊNCIA: os arquivos do kit **citam** o que proíbem, e é lá que está o
 * porquê — sem o filtro, a varredura reprova pela própria documentação. A asserção de PRESENÇA
 * roda sobre o texto cru. `.ai/rules/testes.md` registra o padrão, que já custou três vezes nesta
 * base, uma delas derrubando três telas com `ParseError`.
 */
function semComentarios(string $codigo): string
{
    $codigo = (string) preg_replace('~/\*.*?\*/~s', '', $codigo);

    return (string) preg_replace('~^\s*//.*$~m', '', $codigo);
}

/**
 * A lista fechada de caminhos que o `kit:update` entrega a quem JÁ instalou o kit.
 *
 * O comando compara duas versões restrito a essa lista. Arquivo do kit fora dela **não chega**:
 * a feature existe no repositório e é invisível na prática. Foi o que aconteceu com a
 * multi-tenancy — três versões inteiras (0.9.1 a 0.9.3) em que o `kit:update` só oferecia
 * `config/kit.php`.
 *
 * Aqui, e não dentro de um arquivo de teste, porque DOIS arquivos usam: `KitUpdateTest` faz a
 * varredura genérica, e `SiteDeDocumentacaoTest` amarra a promessa do README sobre o roadmap ao
 * mecanismo que a cumpre. Em PHP função é global no processo, e helper que vaza de um arquivo
 * para o vizinho só estoura em `--parallel`, `--tia` ou ao rodar um arquivo sozinho
 * (`.ai/rules/testes.md`).
 *
 * @return list<string>
 */
function caminhosDoKit(): array
{
    $reflexao = new ReflectionClass(KitUpdate::class);

    /** @var list<string> $caminhos */
    $caminhos = $reflexao->getConstant('CAMINHOS_DO_KIT');

    return $caminhos;
}

/**
 * O bloco de UM serviço do `docker-compose.yml`: do `  <nome>:` até a próxima chave de coluna 2
 * (outro serviço) ou de coluna 0 (o `volumes:` de topo). Devolve `''` quando o serviço não existe.
 *
 * Movido de `tests/Kit/MysqlNoDockerTest.php` (era closure local) porque a wiki
 * `diagramas-da-arquitetura` ganhou um segundo consumidor — `tests/Kit/DiagramasDaArquiteturaTest.php`,
 * que confere os profiles do DG-18 contra o mesmo `docker-compose.yml`. `.ai/rules/testes.md`: helper
 * usado por mais de um arquivo vive aqui, nunca clonado.
 */
function blocoDoServico(string $compose, string $servico): string
{
    $linhas = explode("\n", $compose);
    $dentro = false;
    $bloco  = [];

    foreach ($linhas as $linha) {
        if ($linha === '  '.$servico.':') {
            $dentro = true;

            continue;
        }

        if ($dentro) {
            $fimDeServico = preg_match('/^  \S/', $linha) === 1;
            $fimDeTopo    = preg_match('/^\S/', $linha) === 1;

            if ($fimDeServico || $fimDeTopo) {
                break;
            }

            $bloco[] = $linha;
        }
    }

    return implode("\n", $bloco);
}

/**
 * O código PHP sem comentários e docblocks — só o que executa.
 *
 * `token_get_all()` e não regex, porque a menção a um literal dentro de um docblock é o caso
 * mais comum nesta suíte: um caso que **fala sobre** `docs/pt/…` num comentário não o lê.
 *
 * Mora aqui, e não dentro de um arquivo de teste, porque **dois** arquivos o usam
 * (`RedeDeDocumentacaoTest` e `ChecklistDeReleaseTest`) — `.ai/rules/testes.md`. A primeira
 * versão do segundo trouxe um clone chamado `codigoPhpSemComentario()`, byte a byte igual, que
 * é exatamente o que a rule proíbe: em vez de estourar redeclaração, ficam duas funções
 * idênticas que divergem em silêncio.
 */
function codigoSemComentario(string $codigo): string
{
    $saida = '';

    foreach (token_get_all($codigo) as $token) {
        if (is_array($token)) {
            if (in_array($token[0], [T_COMMENT, T_DOC_COMMENT], true)) {
                continue;
            }

            $saida .= $token[1];
        } else {
            $saida .= $token;
        }
    }

    return $saida;
}

/*
|--------------------------------------------------------------------------
| Rodapé coerente — helpers compartilhados por VersaoNoRodapeTest.php e
| RodapeCoerenteTest.php (wiki feat/rodape-coerente)
|--------------------------------------------------------------------------
| Os quatro primeiros já existiam em VersaoNoRodapeTest.php e ganharam um
| segundo consumidor com esta feature — `.ai/rules/testes.md` é explícita:
| helper usado por dois arquivos vem para cá, com um nome só, porque
| declarado só num arquivo de teste ele some quando o Pest carrega um
| subconjunto (`--parallel`, `--tia`, um arquivo isolado).
*/

/**
 * As duas chaves são lidas por request (`config()` dentro da blade), então `config()->set()` no
 * caso é o arranjo fiel — não há nada congelado no boot do painel a contornar.
 */
function comVersoes(?string $sistema, bool $exibirKit): void
{
    config()->set('app.version', $sistema);
    config()->set('kit.exibir_versao', $exibirKit);
}

/*
|--------------------------------------------------------------------------
| Os recortes do rodape, em UM lugar
|--------------------------------------------------------------------------
|
| Tres extratores liam o mesmo elemento com tres copias do mesmo regex, e as
| copias divergiram: `recadoDoRodape()` foi endurecido para aceitar o atributo
| quebrado em varias linhas, e os dois da assinatura ficaram para tras. Achado
| QA-31 do quality gate, ciclo 3 — e a forma do defeito que esta feature
| inteira persegue: a mesma regra escrita em dois lugares diverge.
|
| `[^>]*` dos DOIS lados do `class`: a blade quebra a linha entre a tag e os
| atributos, e o elemento pode ganhar uma classe utilitaria ou um `data-testid`
| `["']` como classe de aspa porque aspas simples sao HTML valido.
|
| A TAG E CAPTURADA, NAO LISTADA. A versao anterior listava `(?:div|footer)`
| na assinatura e `div` FIXO no recado. Quando o recado virou `<aside>`
| (ADR-09 de `rodape-coerente`), o recorte do recado parou de casar e 8 casos
| Os que afirmavam AUSENCIA teriam ficado VERDES sobre o vazio se nao fosse
| o controle positivo exigido acima. `(?P<tag>[a-z]+)` com `</(?P=tag)>`
| fecha pela MESMA tag: a semantica do elemento muda sem tocar no extrator,
| e um `</div>` que feche um `<aside>` continua sendo recusado.
|
| ATENCAO AO USAR QUALQUER UM DELES EM ASSERCAO DE AUSENCIA.
|
| Os tres extratores (`rodapeDe`, `assinaturaDoRodape`, `recadoDoRodape`)
| devolvem `''` em silencio quando nao acham a ancora — e string vazia
| satisfaz qualquer `assertStringNotContainsString`. Falham ABERTO, que e o
| defeito n.1 desta base (`.ai/rules/testes.md`). Achado RD-06 do step 6.5.
|
| Todo caso que os usa para provar ausencia precisa de um controle positivo
| NA MESMA ROTA, provando que o extrator devolveu conteudo ali — nao basta um
| controle positivo noutra rota.
|
| Este aviso estava num docblock solto acima deste bloco, a 70 linhas
| da funcao que dizia descrever: preso a nada, e duplicando o que ja se lia
| aqui. Achado QA-46 do ciclo 4. Fundido, e agora vale para os tres — que e o
| escopo certo, porque os tres falham do mesmo jeito.
*/
/**
 * Os dois marcadores de classe do rodape, como ALTERNATIVA de regex.
 *
 * Existe como constante por um motivo especifico: `[CT-24]` varre `tests/` procurando linhas que
 * reescrevam os extratores, e reconhece uma copia por conter um destes marcadores ao lado de um
 * `preg_*`. Se o proprio `[CT-24]` escrevesse os marcadores como literal, ele se acusaria — e a
 * saida seria cega-lo no proprio arquivo, que e exatamente onde o QA-45 morava. A constante
 * mantem o varredor sensivel ao arquivo que o hospeda.
 */
const MARCADORES_DO_RODAPE = '~kit-versao|fi-login-rodape~';

const RECORTE_DA_ASSINATURA = '~<(?P<tag>[a-z]+)[^>]*class=[\x22\x27][^\x22\x27]*kit-versao[^\x22\x27]*[\x22\x27][^>]*>(?P<corpo>.*?)</(?P=tag)>~s';

const RECORTE_DO_RECADO = '~<(?P<tag>[a-z]+)[^>]*class=[\x22\x27][^\x22\x27]*fi-login-rodape[^\x22\x27]*[\x22\x27][^>]*>(?P<corpo>.*?)</(?P=tag)>~s';

/**
 * O RODAPÉ da página, e não a página inteira.
 *
 * É oráculo, não conveniência. `assertSee` sobre o documento todo fica verde com a versão emitida
 * na barra do topo, no menu lateral ou no corpo da tela — e a regra é sobre o rodapé.
 *
 * ## Dois layouts, dois anchors — medido, não suposto
 *
 * Nos painéis autenticados (`vendor/filament/filament/resources/views/components/layout/index.blade.php:131`)
 * o hook `FOOTER` é emitido depois do fechamento do `</main>`, e o trecho posterior ao último
 * `</main>` contém o rodapé sem topbar nem conteúdo.
 *
 * **Nas telas de autenticação deste kit, isso não vale.** O `01`/`02` desta feature registram o
 * `FOOTER` como emitido também por `filament/resources/views/components/layout/simple.blade.php:61`
 * — mas esta instalação usa `caresome/filament-auth-designer` para as telas de login, registro e
 * recuperação de senha, cujo layout PRÓPRIO
 * (`vendor/caresome/filament-auth-designer/resources/views/components/layouts/auth.blade.php`)
 * **não tem `<main>` nenhum**: medido, `str_contains($html, '</main>')` é `false` em `/admin/login`.
 * O `FOOTER` ali é emitido logo após o fechamento BALANCEADO da `<div class="fi-auth-layout">`
 * (linhas 28→61 daquele arquivo). Sem este segundo caminho, `rodapeDe()` devolveria `''` para toda
 * tela de autenticação, e "o rodapé contém/não contém X" mediria uma string vazia — verde sobre
 * nada nas asserções de ausência, vermelho sem destinatário nas de presença.
 */
function rodapeDe(string $html): string
{
    $fim = strrpos($html, '</main>');

    return $fim !== false ? substr($html, $fim) : rodapeDoLayoutDeAutenticacao($html);
}

/** O trecho posterior ao fechamento BALANCEADO da `<div class="fi-auth-layout">` — ver `rodapeDe()`. */
function rodapeDoLayoutDeAutenticacao(string $html): string
{
    $posDaClasse = strpos($html, 'fi-auth-layout');

    if ($posDaClasse === false) {
        return '';
    }

    $inicioDaTag      = strrpos($html, '<div', $posDaClasse - strlen($html));
    $fimDaTagAbertura = strpos($html, '>', $posDaClasse);

    if ($inicioDaTag === false || $fimDaTagAbertura === false) {
        return '';
    }

    $profundidade = 1;
    $andando      = $fimDaTagAbertura + 1;

    while ($profundidade > 0) {
        $abre  = stripos($html, '<div', $andando);
        $fecha = stripos($html, '</div', $andando);

        if ($fecha === false) {
            return '';
        }

        if ($abre !== false && $abre < $fecha) {
            $profundidade++;
            $andando = $abre + 4;

            continue;
        }

        $profundidade--;
        $andando = $fecha + 5;
    }

    $fimDoFechamento = strpos($html, '>', $andando - 5);

    return $fimDoFechamento === false ? '' : substr($html, $fimDoFechamento + 1);
}

/**
 * O SEGMENTO do rodapé em que uma versão aparece.
 *
 * O corte usa o separador ` · `, que é a composição do próprio kit
 * (`assinatura-do-rodape.blade.php`, `implode(' · ', $partes)`). O que ele NÃO acopla é o texto do
 * rótulo nem a posição dele.
 */
function segmentoDaVersao(string $html, string $versao): string
{
    /*
     * A DIV, não o `rodapeDe()`. `rodapeDe()` devolve tudo depois de `</main>` — a cauda inteira
     * da página, com menu do usuário, scripts e texto de sobra. O recorte tem de ser o elemento
     * que a feature emite, e só ele.
     */
    if (preg_match(RECORTE_DA_ASSINATURA, $html, $m) !== 1) {
        return '';
    }

    foreach (explode('·', strip_tags($m['corpo'])) as $segmento) {
        if (str_contains($segmento, $versao)) {
            return trim($segmento);
        }
    }

    return '';
}

/** O segmento tem rótulo? Palavra, não letra solta — `v` de `v2.4.1` é marcador de versão. */
function temRotulo(string $segmento): bool
{
    return preg_match('/\p{L}{2,}/u', $segmento) === 1;
}

/**
 * Congela o relógio num instante neutro — longe das duas bordas do ano.
 *
 * Todo cenário que afirma a assinatura (`© {ano} {nome}`) precisa disto: o ano compõe a linha no
 * RENDER (`now()->year`), e um literal `© 2026 Acme` escrito sem congelar o relógio fica verde
 * hoje e vermelho em 1º de janeiro. Sem `travelBack()` explícito: o Laravel o faz no teardown, e um
 * `travel()` solto vazaria para o vizinho e viraria flake em `--parallel`. `[CT-22]` é o cenário que
 * MEDE o relógio, e por isso não usa este helper — ele controla fuso e instante caso a caso.
 */
function emJunhoDe2026(): void
{
    test()->travelTo('2026-06-15 12:00:00');
}

/**
 * As quatro chaves da composição do rodapé, de uma vez.
 *
 * `.ai/rules/testes.md` e o Setup Global da wiki `feat/rodape-coerente` exigem que todo `Dado`
 * fixe as QUATRO chaves — `app.name`, `app.version`, `kit.exibir_versao` e `kit.login.rodape` —, e
 * não só a que o cenário discute: um `Dado` que cala sobre o resto mede o que o `phpunit.xml`
 * forçou (nome vindo do `.env` da máquina, versão e recado forçados vazios), não o comportamento.
 */
function comIdentidade(?string $nome, ?string $versao, bool $exibirKit, ?string $recado = null): void
{
    config()->set('app.name', $nome);
    config()->set('app.version', $versao);
    config()->set('kit.exibir_versao', $exibirKit);
    config()->set('kit.login.rodape', $recado);
}

/**
 * O texto do RECADO do rodape, recortado do elemento — e nao da cauda da pagina.
 *
 * Espelha `assinaturaDoRodape()`, e existe pelo mesmo motivo: `rodapeDe()` devolve tudo depois do
 * ancora, inclusive o `wire:snapshot` do Livewire, onde o recado pode aparecer SERIALIZADO. Uma
 * assercao de presenca sobre aquela cauda fica verde com a faixa inexistente.
 *
 * O Setup Global do `04` declara isso como regra — "rodapeDe() so serve de entrada para
 * segmentoDaVersao() e para as assercoes de AUSENCIA" — e tres casos a violavam. Achado QA-07 do
 * quality gate, que eu tinha declarado como lacuna quando custava este helper.
 */
function recadoDoRodape(string $html): string
{
    /*
     * `preg_match_all` e a PRIMEIRA ocorrencia NAO-VAZIA, e as duas decisoes custaram medicao.
     *
     * 1. O `class` nao vem colado no `<div`: a blade quebra a linha entre a tag e os atributos,
     *    entao o `[^>]*` no meio e obrigatorio.
     *
     * 2. `preg_match_all` + primeira ocorrencia NAO-VAZIA, por defesa e nao por diagnostico.
     *
     *    A primeira redacao desta nota afirmava que "a classe aparece mais de uma vez no
     *    documento". O ciclo 3 do quality gate MEDIU e desmentiu: `substr_count()` devolve 1 em
     *    `/admin/login` e 1 em `/login`. O que de fato consertou o helper foi a decisao 1 — o
     *    `[^>]*`, porque a blade quebra a linha entre a tag e os atributos.
     *
     *    O laco fica, porque custa tres linhas e cobre o dia em que houver duas. Mas a premissa
     *    escrita nao era medida, e registrar isso importa mais que a linha de codigo: foi o
     *    mesmo erro que produziu o Blocker do 6.5 (medir o layout errado) e as verificacoes
     *    V3/V5 falsas. Achado QA-31.
     */
    if (preg_match_all(RECORTE_DO_RECADO, $html, $m) < 1) {
        return '';
    }

    foreach ($m['corpo'] as $conteudo) {
        if (filled($texto = trim(strip_tags($conteudo)))) {
            return $texto;
        }
    }

    return '';
}

/**
 * O conteúdo TEXTUAL e normalizado do elemento que compõe a assinatura do rodapé.
 *
 * `Então o rodapé contém X` significa isto, nunca `rodapeDe()`: `rodapeDe()` devolve a cauda
 * inteira da página — menu do usuário, scripts e o SNAPSHOT do Livewire, onde `app.name` e o
 * recado do login aparecem serializados. Presença medida ali é satisfeita por payload de JS, com a
 * faixa do rodapé inexistente.
 *
 * `strip_tags` → `html_entity_decode` → colapsar espaços → `trim`, nesta ordem. `html_entity_decode`
 * não é detalhe: `{{ }}` do Blade não converte `©`, mas uma implementação que escreva `&copy;`
 * literal produz o MESMO pixel e uma string diferente — sem a normalização um oráculo escrito com
 * `©` ficaria vermelho contra uma implementação correta.
 *
 * String vazia quando o elemento não existe. Não usar isto para afirmar AUSÊNCIA: elemento
 * ausente e elemento presente-e-vazio devolvem a mesma string vazia — a ausência é sobre o HTML
 * (marcador `kit-versao`), não sobre este retorno normalizado.
 */
function assinaturaDoRodape(string $html): string
{
    if (preg_match(RECORTE_DA_ASSINATURA, $html, $m) !== 1) {
        return '';
    }

    $texto = html_entity_decode(strip_tags($m['corpo']));
    $texto = preg_replace('~\s+~', ' ', $texto) ?? $texto;

    return trim($texto);
}

/*
|--------------------------------------------------------------------------
| DG-03 — leitura do grafo de decisão e caminhada pelo predicado REAL
|--------------------------------------------------------------------------
|
| Aqui, e não em tests/Tenancy/DiagramasDaArquiteturaTenancyTest.php, porque dois arquivos os usam
| (CT-14 e CT-98 no Tenancy; CT-71 no Kit, que caminha o DG-03 para a conta que acumula papéis) —
| `.ai/rules/testes.md` §"Helper de teste usado por mais de um arquivo vive em tests/Pest.php".
*/

/**
 * Nós (id => rótulo) e arestas de um bloco Mermaid `flowchart`/`graph`.
 *
 * Convenção assumida: um "shape" de nó (`id[Texto]`, `id(Texto)`, `id{Texto}`,
 * `id{{Texto}}`, `id((Texto))`, `id([Texto])`, `id[[Texto]]`) pode aparecer em QUALQUER linha —
 * o rótulo de um id é lido da primeira vez que ele aparece com shape, em lugar nenhum
 * específico. O rótulo de uma ARESTA vem do `-->|Rótulo|` entre as duas pontas.
 *
 * @return array{nos: array<string, string>, arestas: list<array{de: string, para: string, rotulo: ?string, linha: int}>}
 */
function grafoDoFluxo(string $bloco): array
{
    $nos = [];

    preg_match_all(
        '/\b([A-Za-z0-9_]+)\s*(?|\{\{\s*(.*?)\s*\}\}|\(\(\s*(.*?)\s*\)\)|\(\[\s*(.*?)\s*\]\)|\[\[\s*(.*?)\s*\]\]|\[\s*(.*?)\s*\]|\(\s*(.*?)\s*\)|\{\s*(.*?)\s*\})/',
        $bloco,
        $achados,
        PREG_SET_ORDER,
    );

    foreach ($achados as $achado) {
        if (! isset($nos[$achado[1]])) {
            $nos[$achado[1]] = trim($achado[2], " \t\"'");
        }
    }

    $arestas = [];

    foreach (explode("\n", $bloco) as $i => $linha) {
        if (preg_match(
            '/^\s*([A-Za-z0-9_]+)\s*(?:\{\{.*?\}\}|\(\(.*?\)\)|\(\[.*?\]\)|\[\[.*?\]\]|\[.*?\]|\(.*?\)|\{.*?\})?\s*(?:--[-.]*>|==>)\s*(?:\|([^|]*)\|)?\s*([A-Za-z0-9_]+)/',
            $linha,
            $m,
        ) === 1) {
            $arestas[] = [
                'de'     => $m[1],
                'para'   => $m[3],
                'rotulo' => ($m[2] ?? '') !== '' ? trim($m[2], " \t\"'") : null,
                'linha'  => $i + 1,
            ];
        }
    }

    foreach ($arestas as $aresta) {
        $nos[$aresta['de']] ??= $aresta['de'];
        $nos[$aresta['para']] ??= $aresta['para'];
    }

    return ['nos' => $nos, 'arestas' => $arestas];
}

/**
 * Executa um grafo de DECISÃO (DG-03) a partir do nó sem aresta de entrada, avaliando cada nó
 * pelo PREDICADO REAL (nunca por comparação textual de ordem — mata R7.M5), e devolve o rótulo
 * terminal normalizado ("entra"/"nega").
 *
 * @param  array{nos: array<string, string>, arestas: list<array{de: string, para: string, rotulo: ?string, linha: int}>}  $grafo
 * @param  callable(string): ?bool  $avaliar  null quando o texto do nó não é uma pergunta reconhecida
 *
 * @throws RuntimeException quando o grafo não tem a forma esperada (sem início, laço, pergunta
 *                          não reconhecida ou aresta sem rótulo Sim/Não do lado decidido)
 */
function resultadoDoFluxo(array $grafo, callable $avaliar): string
{
    $comEntrada = array_unique(array_column($grafo['arestas'], 'para'));
    $atual      = null;

    foreach (array_keys($grafo['nos']) as $id) {
        if (! in_array($id, $comEntrada, true)) {
            $atual = $id;

            break;
        }
    }

    if ($atual === null) {
        throw new RuntimeException('DG-03: nenhum nó sem aresta de entrada — não há por onde começar a caminhada.');
    }

    $visitados = [];

    while (true) {
        if (isset($visitados[$atual])) {
            throw new RuntimeException("DG-03: laço encontrado no nó '{$atual}'.");
        }

        $visitados[$atual]  = true;
        $texto              = $grafo['nos'][$atual] ?? $atual;

        if (preg_match('/\bentra\b/i', $texto) === 1) {
            return 'entra';
        }

        if (preg_match('/\bnega\b/i', $texto) === 1) {
            return 'nega';
        }

        $saidas = array_values(array_filter($grafo['arestas'], static fn (array $a): bool => $a['de'] === $atual));

        if ($saidas === []) {
            throw new RuntimeException("DG-03: nó '{$texto}' ({$atual}) não é terminal (\"entra\"/\"nega\") e não tem aresta de saída.");
        }

        if (count($saidas) === 1) {
            $atual = $saidas[0]['para'];

            continue;
        }

        $resultado = $avaliar($texto);

        if ($resultado === null) {
            throw new RuntimeException("DG-03: pergunta não reconhecida pela guarda: \"{$texto}\".");
        }

        $alvo = null;

        foreach ($saidas as $saida) {
            $rotulo = mb_strtolower((string) $saida['rotulo']);
            $ehSim  = str_contains($rotulo, 'sim') || str_contains($rotulo, 'yes') || $rotulo === 'true';
            $ehNao  = str_contains($rotulo, 'não') || str_contains($rotulo, 'nao') || str_contains($rotulo, 'no') || $rotulo === 'false';

            if (($resultado && $ehSim) || (! $resultado && $ehNao)) {
                $alvo = $saida['para'];

                break;
            }
        }

        if ($alvo === null) {
            $ladoEsperado = $resultado ? 'sim' : 'não';

            throw new RuntimeException("DG-03: nó '{$texto}' não tem aresta rotulada para o lado \"{$ladoEsperado}\".");
        }

        $atual = $alvo;
    }
}

/**
 * O avaliador das perguntas de DG-03 — a MESMA ordem de `User::canAccessPanel()`
 * (`app/Models/User.php:canAccessPanel:174`): indisponibilidade, pendência, master_global,
 * contexto do painel (tenancy), papel do painel.
 */
function avaliadorDoDG03(User $user, Panel $painel): Closure
{
    return function (string $texto) use ($user, $painel): ?bool {
        $t = mb_strtolower($texto);

        return match (true) {
            str_contains($t, 'indispon')                                           => $user->motivoDeIndisponibilidade() !== null,
            str_contains($t, 'pendente')                                           => (bool) $user->aprovacao_pendente,
            str_contains($t, 'master_global') || str_contains($t, 'master global') => $user->isMasterGlobal(),
            str_contains($t, 'tenancy')                                            => $painel->hasTenancy(),
            str_contains($t, 'papel') && str_contains($t, 'painel')                => $user->temPapelDoPainel(
                $painel->getId(),
                $painel->hasTenancy() ? null : (config('permission.teams') ? Tenant::CONTEXTO_GLOBAL : null),
            ),
            default => null,
        };
    };
}

/**
 * Texto da saída do `kit:install` comparado sem acento e sem caixa — dos dois lados, na presença e na
 * ausência. O banner é ASCII e a linha do resumo tem acento: com acento de um lado só, a ausência passa
 * no vazio e a presença falha sem defeito (wiki `diagramas-da-arquitetura`, Setup Global do `04`, ADV-26).
 * Usado por `tests/Kit/ResumoDoKitInstallTest.php` e `tests/Kit/CustomizadorDaInstalacaoTest.php`.
 */
function semAcentoESemCaixa(string $texto): string
{
    return mb_strtolower(Str::ascii($texto));
}

/**
 * Os `src` das `<img>` do swap nativo da marca (`fi-logo-light` e `fi-logo-dark`), por variante e sem
 * repetição: o Filament desenha a marca na barra lateral e no topo, então cada URL sai mais de uma vez.
 * Usado por `tests/Kit/LogoDarkModeTest.php` e `tests/Tenancy/CabecalhoDoPainelTenancyTest.php`.
 *
 * @return array{light: list<string>, dark: list<string>}
 */
function imagensDaMarcaPorVariante(string $html): array
{
    preg_match_all('~<img\b[^>]*>~i', $html, $tags);

    $imagens = ['light' => [], 'dark' => []];

    foreach ($tags[0] as $tag) {
        if (preg_match('~\sclass\s*=\s*"([^"]*)"~', $tag, $classe) !== 1 || preg_match('~\ssrc\s*=\s*"([^"]*)"~', $tag, $src) !== 1) {
            continue;
        }

        $classes = preg_split('~\s+~', $classe[1], flags: PREG_SPLIT_NO_EMPTY) ?: [];

        foreach (['light' => 'fi-logo-light', 'dark' => 'fi-logo-dark'] as $variante => $nome) {
            if (in_array($nome, $classes, true)) {
                $imagens[$variante][] = $src[1];
            }
        }
    }

    return ['light' => array_values(array_unique($imagens['light'])), 'dark' => array_values(array_unique($imagens['dark']))];
}

/**
 * Liga o login com Google (credenciais fake) para o caso corrente.
 *
 * Em `tests/Pest.php` por ter dois consumidores (`LoginSocialGoogleTest`, `RodapeCoerenteTest`); nome longo por colisão global de função.
 *
 * @param  array<string, mixed>  $credenciais  sobrescreve chaves de `services.google`
 */
function ligarLoginComGoogleDoKit(array $credenciais = []): void
{
    config()->set('kit.login.google.habilitado', true);

    config()->set('services.google', array_merge([
        'client_id'     => 'id-de-teste',
        'client_secret' => 'segredo-de-teste',
        'redirect'      => '/auth/google/callback',
    ], $credenciais));
}

/**
 * As opções de destino que o slideover `gerenciarAtalhos` oferece, `chave => rótulo`.
 *
 * Lê as OPÇÕES do `Select` do campo `atalhos`, e não o HTML: o Filament não imprime o conteúdo do
 * modal no HTML do componente pai (mesma razão de `tests/Tenancy/TelaDePapeisTenancyTest.php`).
 * Opções agrupadas (`grupo => [chave => rótulo]`) são achatadas.
 *
 * Aqui e não num arquivo de teste porque as suítes Kit e Tenancy do dock a usam
 * (`.ai/rules/testes.md`).
 *
 * @return array<string, string>
 */
function opcoesDoSlideover(Testable $dock): array
{
    $opcoes = [];

    $dock->mountAction('gerenciarAtalhos')->assertSchemaComponentExists(
        'atalhos',
        'mountedActionSchema0',
        function (Select $campo) use (&$opcoes): bool {
            foreach ($campo->getOptions() as $chave => $rotulo) {
                if (is_array($rotulo)) {
                    foreach ($rotulo as $chaveInterna => $rotuloInterno) {
                        $opcoes[(string) $chaveInterna] = (string) $rotuloInterno;
                    }

                    continue;
                }

                $opcoes[(string) $chave] = (string) $rotulo;
            }

            return true;
        },
    );

    return $opcoes;
}

/**
 * Uma conversa, com dono opcional. `participant_type`/`participant_id` nulos = "Rascunho órfão"
 * (as duas colunas são nullable — migration `2026_08_12_165028_create_agent_conversations_table.php`).
 *
 * `Conversation` tem `$keyType = 'string'` e `#[WithoutIncrementing]`: a chave não se gera
 * sozinha, e `$guarded = []` deixa todo atributo passar pelo `create()`.
 */
function conversaPara(?User $dono, string $titulo): Conversation
{
    return Conversation::create([
        'id'               => (string) Str::uuid(),
        'participant_type' => $dono?->getMorphClass(),
        'participant_id'   => $dono?->getKey(),
        'title'            => $titulo,
    ]);
}

/** @return array{acme: Tenant, globex: Tenant, usuario: User, chaves: array<string, string>} */
function arranjarFavoritosDoDockTenancy(): array
{
    config(['kit.demo' => true]);
    $fixture = duasOrganizacoes();
    concederDock('panel_user', 'admin', 'admin_app');
    papelDoKit('panel_user')->givePermissionTo('ViewAny:Projeto');
    app(PermissionRegistrar::class)->forgetCachedPermissions();
    ligarDock(['app', 'admin']);
    test()->actingAs($fixture['usuario']);
    $fixture['chaves'] = [
        'A'   => chaveDeAtalho('admin', UserResource::class),
        'PA'  => chaveDeAtalho('app', ProjetoResource::class, $fixture['acme']->getKey()),
        'PG'  => chaveDeAtalho('app', ProjetoResource::class, $fixture['globex']->getKey()),
        'PA2' => chaveDeAtalho('app', DashboardClassico::class, $fixture['acme']->getKey()),
        'PG2' => chaveDeAtalho('app', DashboardClassico::class, $fixture['globex']->getKey()),
    ];

    return $fixture;
}

/** Boote real e contexto de página, inclusive a rota index de um Resource. */
function abrirDockTenancy(string $painel, ?Tenant $tenant = null, string $destino = DashboardClassico::class): Testable
{
    fronteiraDeRequest();
    auth()->user()->unsetRelation('roles')->unsetRelation('permissions');
    test()->get($painel === 'app' ? '/app/'.$tenant->slug : '/'.$painel)->assertOk();
    if ($tenant !== null) {
        noPainelDa($tenant);
    } else {
        noPainelDoShield($painel);
        Filament::setTenant(null, isQuiet: true);
    }
    app()->instance('request', Request::create('/'));
    $url = is_subclass_of($destino, \Filament\Resources\Resource::class)
        ? $destino::getUrl('index', panel: $painel, tenant: $tenant)
        : $destino::getUrl(panel: $painel, tenant: $tenant);
    $rota = app('router')->getRoutes()->match(Request::create($url));
    DockContext::current()->set($rota->getName(), $rota->parameters(), (string) parse_url($url, PHP_URL_PATH));

    return Livewire::test(QuickActionDock::class);
}

/**
 * A pilha tem código do dock: o pacote `hoceineel` ou uma classe do kit dedicada ao dock
 * (`app/Filament/Dock/**`, `app/Support/DockDeAtalhos.php`). Os frames de `tests/` ficam de fora de
 * propósito: este arquivo se chama `DockDeAtalhosTest.php`.
 *
 * @param  list<string>  $arquivos
 */
function pilhaComCodigoDoDock(array $arquivos): bool
{
    $pacote = str_replace('\\', '/', base_path('vendor/hoceineel'));
    $app    = str_replace('\\', '/', app_path());

    foreach ($arquivos as $arquivo) {
        $arquivo = str_replace('\\', '/', $arquivo);

        if (str_starts_with($arquivo, $pacote)) {
            return true;
        }

        if (str_starts_with($arquivo, $app) && preg_match('~/Dock(/|DeAtalhos)~', $arquivo) === 1) {
            return true;
        }
    }

    return false;
}

/** @return list<array{sql: string, arquivos: list<string>}> */
function consultasDoGet(string $url): array
{
    $consultas = [];
    $ativo     = true;
    DB::listen(function ($consulta) use (&$consultas, &$ativo): void {
        if ($ativo) {
            $consultas[] = [
                'sql'      => $consulta->sql,
                'bindings' => $consulta->bindings,
                'arquivos' => array_column(debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS), 'file'),
            ];
        }
    });

    try {
        test()->get($url)->assertOk();
    } finally {
        $ativo = false;
    }

    return $consultas;
}

/*
 * A pilha de botões flutuantes no navegador: a medição em JS e o arranjo que abre um painel
 * com o dock. Vieram de `tests/Browser/PilhaDeBotoesFlutuantesTest.php` na feature
 * `agentes-ia-no-settings`, porque o CT-B01 dela (`tests/Browser/AgentesIaNoSettingsTest.php`)
 * mede a mesma pilha no `/admin` e no `/infra` — helper de dois arquivos mora aqui
 * (`.ai/rules/testes.md`). `$chatEm` diz em que painéis o chat do Assistente está ligado.
 */
const MEDIR_PILHA_FLUTUANTE = <<<'JS'
(() => {
    const vw = document.documentElement.clientWidth, vh = document.documentElement.clientHeight;
    const raiz = document.querySelector('.qad-root');
    const medir = el => {
        if (!el) return null;
        const r = el.getBoundingClientRect(), s = getComputedStyle(el);
        return {left:r.left, right:r.right, top:r.top, bottom:r.bottom, width:r.width, height:r.height,
            centroX:r.left+r.width/2, direita:vw-r.right, inferior:vh-r.bottom,
            visivel:s.display !== 'none' && s.visibility !== 'hidden' && Number(s.opacity)>0 && r.width>0 && r.height>0};
    };
    const gatilho = medir(document.querySelector('.qad-root .qad-trigger'));
    let dock = gatilho ? {...gatilho} : null;
    if (dock && raiz.dataset.open === 'true') {
        for (const el of raiz.querySelectorAll('.qad-item')) {
            const r = medir(el);
            if (!r.visivel) continue;
            dock.left=Math.min(dock.left,r.left); dock.right=Math.max(dock.right,r.right);
            dock.top=Math.min(dock.top,r.top); dock.bottom=Math.max(dock.bottom,r.bottom);
        }
    }
    if (raiz?.dataset.mode === 'bar') dock = medir(raiz);
    return {vw,vh,offset:raiz ? parseFloat(getComputedStyle(raiz).getPropertyValue('--qad-offset')) : null,
        raiz:medir(raiz),gatilho,dock,chat:medir(document.querySelector('[data-assistente-chat] button[aria-label="Abrir assistente"]')),
        voltar:medir(document.querySelector('[data-voltar-ao-topo]'))};
})()
JS;

function abrirPainelDaPilha(string $painel = '/app', bool $dock = true, bool $celular = false, bool $barra = false, array $chatEm = ['app']): object
{
    test()->seed([ShieldPermissionsSeeder::class, PapeisSeeder::class]);
    ligarAgentesDeIa(true, $chatEm);
    $papel   = ['/app' => 'panel_user', '/admin' => 'admin', '/infra' => 'infra'][$painel];
    $usuario = usuarioDoKit($papel, 'pessoa@example.com');
    if ($dock) {
        concederDock($papel);
    }
    ligarDock(['admin', 'app', 'infra']);
    if ($barra) {
        DB::table('users')->where('id', $usuario->id)->update(['dock_layout' => 'bar']);
        $usuario->refresh();
    }
    test()->actingAs($usuario);
    test()->get($painel)->assertOk();
    $pagina = $celular ? visit($painel)->on()->iPhone15()->inLightMode() : visit($painel)->on()->desktop()->inLightMode();
    if (! $celular) {
        $pagina->resize(1280, 800);
    }
    $pagina->assertPathIs($painel);
    if ($dock) {
        $pagina->assertVisible('.qad-root .qad-trigger');
    }

    return $pagina;
}

/** Move o dock para um canto e espera o assentamento; rola a página até o "voltar ao topo" aparecer. Os dois vieram com `abrirPainelDaPilha()`. */
function moverDockDaPilha(object $pagina, string $canto = 'bottom-right'): void
{
    if ($pagina->attribute('.qad-root', 'data-open') !== 'true') {
        $pagina->click('.qad-root .qad-trigger');
    }
    $pagina->click('.qad-move-toggle')->click('[data-corner="'.$canto.'"]');
    // A barra tem padding interno: o canto e da raiz, o eixo continua sendo do gatilho.
    $base       = $pagina->attribute('.qad-root', 'data-mode') === 'bar' ? 'm.raiz' : 'm.gatilho';
    $horizontal = $base.(str_ends_with($canto, 'right') ? '.direita' : '.left');
    $vertical   = $base.(str_starts_with($canto, 'bottom') ? '.inferior' : '.top');
    $pagina->assertScript('() => { const m = '.MEDIR_PILHA_FLUTUANTE.'; return Math.abs('.$horizontal.'-m.offset)<=1 && Math.abs('.$vertical.'-m.offset)<=1 && !document.querySelector(".qad-root").hasAttribute("data-moving") && !document.querySelector(".qad-root").hasAttribute("data-settling"); }');
}

function rolarPaginaDaPilha(object $pagina): void
{
    $pagina->script("document.body.style.minHeight='4000px'; window.scrollTo({top:800,behavior:'instant'})");
    $pagina->assertScript('() => { const m = '.MEDIR_PILHA_FLUTUANTE.'; return window.scrollY>=799 && m.voltar.visivel; }');
}

/**
 * Trava a sessão por inatividade como a barreira real faz: autentica, torna a sessão ociosa e
 * PEDE a página por um GET de verdade, confirmando o redirecionamento para a tela de bloqueio do
 * painel. Nunca grava o destino nem a marca de trava à força.
 *
 * Aqui, e não num arquivo de teste, porque `tests/Kit/BloqueioDeSessaoTest.php` e
 * `tests/Tenancy/BloqueioComRetornoTenancyTest.php` a usam (wiki `desbloqueio-volta-a-pagina`).
 *
 * @param  array<string, string>  $cabecalhos
 */
function travadaPorInatividadeAoPedir(string $url, array $cabecalhos = [], ?User $usuario = null): void
{
    $teste = test();

    if ($usuario !== null) {
        $teste->actingAs($usuario);
    }

    deixarSessaoOciosa();

    $painel = explode('/', ltrim((string) parse_url($url, PHP_URL_PATH), '/'))[0];

    $teste->withHeaders($cabecalhos)->get($url)->assertRedirect(route("lockscreen.{$painel}.page"));
    $teste->flushHeaders();
}

/**
 * A última atividade da sessão de quem está autenticado, recuada para além do `idle_timeout`.
 *
 * Desde o lockscreen 3.6 a atividade mora numa chave por guard e usuário (`LockState::activityKey()`),
 * que toda visita renova; a chave antiga `session_last_activity` só vale para sessão sem a nova.
 * As duas, para o caso valer antes e depois da primeira visita.
 */
function deixarSessaoOciosa(): void
{
    $ocioso = time() - (config('lockscreen.idle_timeout') + 60);

    session(['session_last_activity' => $ocioso, LockState::activityKey() => $ocioso]);
}

/** A senha digitada na tela de bloqueio do painel (componente), já com a ação `authenticate` chamada. */
function desbloquearPorSenha(string $painel, string $senha = 'password'): Testable
{
    Filament::setCurrentPanel($painel);

    return Livewire::test(TelaBloqueio::class)
        ->set('data.password', $senha)
        ->call('authenticate');
}

/** O endereço do redirecionamento do componente, decodificado (a query é comparada equivalente). */
function destinoDoComponente(Testable $componente): string
{
    return urldecode((string) ($componente->effects['redirect'] ?? ''));
}

/** O endereço absoluto esperado para um caminho do app, decodificado. */
function enderecoDe(string $caminho): string
{
    return urldecode(url($caminho));
}

/*
|--------------------------------------------------------------------------
| Tutorial guiado (wiki `onboarding-guiado`) — helpers dos arquivos
| `tests/Kit/OnboardingGuiado*Test.php`
|--------------------------------------------------------------------------
| Aqui e não em um arquivo de teste porque mais de um arquivo da feature os usa
| (`.ai/rules/testes.md`).
*/

/**
 * Liga as features cujo passo o tutorial esconde quando estão desligadas (P-03), para a
 * contagem de passos não depender do acaso do ambiente. Cada caso que mede a visibilidade
 * desliga a sua feature DEPOIS desta chamada.
 */
function ligarFeaturesDoOnboarding(): void
{
    ligarDock(['admin', 'app', 'infra']);
    ligarDashboardDinamico(true, []);
    config([
        'kit.hub'                => true,
        'lockscreen.enabled'     => true,
        'command-center.enabled' => true,
        'kit.demo'               => true,
    ]);
    ligarAgentesDeIa(true, []);
}

/**
 * A jornada de teste do painel, criada pelos models do pacote (o `04`: "jornada de teste"), com
 * seis passos para cada verbo do checklist ter destinatário independente do conteúdo semeado:
 * `manual-pendente` (tour de 3 paradas), `opcional`, `concluido` (a pessoa o conclui no caso),
 * `visita`, `com-imagem` e `com-video` (mídia por URL).
 */
function jornadaDeTesteDoOnboarding(string $painel = 'admin'): OnboardingFlow
{
    $flow = OnboardingFlow::query()->create([
        'key'            => 'jornada-de-teste',
        'panel_id'       => $painel,
        'title'          => ['pt_BR' => 'Jornada de teste', 'en' => 'Test journey'],
        'description'    => ['pt_BR' => 'Uma jornada de teste.', 'en' => 'A test journey.'],
        'is_active'      => true,
        'is_dismissible' => true,
        'sort_order'     => 1,
    ]);

    $texto  = static fn (string $pt, string $en): array => ['pt_BR' => $pt, 'en' => $en];
    $parada = static fn (int $n): array => [
        'route'     => null,
        'url'       => "/{$painel}",
        'target'    => null,
        'selector'  => null,
        'placement' => 'auto',
        'title'     => $texto("Parada {$n}", "Stop {$n}"),
        'body'      => $texto("Corpo {$n}", "Body {$n}"),
        'condition' => null,
        'advance'   => null,
        'optional'  => false,
    ];

    $passos = [
        'manual-pendente' => ['type' => 'tour', 'tour_steps' => [$parada(1), $parada(2), $parada(3)]],
        'opcional'        => ['is_required' => false],
        'concluido'       => [],
        'visita'          => ['completion_mode' => 'visit', 'visit_url' => "*/{$painel}/visita-de-teste*", 'is_required' => false],
        'com-imagem'      => ['media_type' => 'image', 'media_source' => 'url', 'media_url' => 'https://exemplo.test/imagem.png'],
        'com-video'       => ['media_type' => 'video', 'media_source' => 'url', 'media_url' => 'https://exemplo.test/video.mp4'],
    ];

    $ordem = 0;

    foreach ($passos as $chave => $atributos) {
        OnboardingStep::query()->create([
            'flow_id'     => $flow->getKey(),
            'key'         => $chave,
            'title'       => $texto("Passo {$chave}", "Step {$chave}"),
            'description' => $texto("Descrição de {$chave}.", "Description of {$chave}."),
            'sort_order'  => ++$ordem,
            ...$atributos,
        ]);
    }

    return $flow->refresh();
}

/** A segunda jornada de teste do painel (`jornada-b`): o destino do `selectFlow`. */
function segundaJornadaDeTesteDoOnboarding(string $painel = 'admin'): OnboardingFlow
{
    $flow = OnboardingFlow::query()->create([
        'key'            => 'jornada-b',
        'panel_id'       => $painel,
        'title'          => ['pt_BR' => 'Jornada B', 'en' => 'Journey B'],
        'is_active'      => true,
        'is_dismissible' => true,
        'sort_order'     => 2,
    ]);

    OnboardingStep::query()->create([
        'flow_id'    => $flow->getKey(),
        'key'        => 'passo-b',
        'title'      => ['pt_BR' => 'Passo B', 'en' => 'Step B'],
        'sort_order' => 1,
    ]);

    return $flow->refresh();
}

/**
 * Tudo o que o pacote grava por pessoa — linhas (contagem e conteúdo) de progresso de passo, de
 * jornada e de preferências — mais a marca de sessão "lembrar depois". É a fotografia do
 * não-efeito: igual antes e depois, nada foi gravado.
 *
 * @return array<string, mixed>
 */
function fotografiaDoOnboarding(): array
{
    $linhas = static fn (string $tabela): array => DB::table($tabela)
        ->orderBy('id')
        ->get()
        ->map(static fn (object $linha): array => (array) $linha)
        ->all();

    return [
        'passos'       => $linhas('onboarding_step_progress'),
        'jornadas'     => $linhas('onboarding_flow_progress'),
        'preferencias' => $linhas('onboarding_preferences'),
        'sessao'       => session()->get('filament-onboarding.welcome.later'),
    ];
}

/**
 * O checklist flutuante (`filament-onboarding-launcher`) montado para a pessoa no painel.
 *
 * O `/app` só boota por um request real (`.ai/rules/testes.md`), então o GET vem antes do
 * `Livewire::test()`; `/admin` e `/infra` por `noPainelBootado()`.
 */
function checklistDoOnboarding(string $painel, User $pessoa): Testable
{
    fronteiraDeRequest();
    // Uma sessão por pessoa, como no navegador: herdada da anterior, o `AuthenticateSession` do
    // painel compara o hash da senha guardado com o da nova pessoa e a desloga.
    test()->flushSession();
    test()->actingAs($pessoa);

    if ($painel === 'app') {
        // Só para bootar o painel: com o hub ligado o `/app` pode redirecionar, e o status não importa aqui.
        test()->get('/app');
        Filament::setCurrentPanel('app');
    } else {
        noPainelBootado($painel);
    }

    return Livewire::test(ChecklistDoOnboarding::class);
}

/** A pessoa conclui o passo pelo checklist (a ação do pacote, com o tutorial ligado). */
function concluirPassoDoOnboarding(User $pessoa, string $painel, string $passo): void
{
    $estavaLigado = (bool) config('kit.onboarding.habilitado');

    ligarTutorialGuiado(true);
    checklistDoOnboarding($painel, $pessoa)->call('completeStep', $passo);
    ligarTutorialGuiado($estavaLigado);
}

/** Abre a URL como a pessoa, depois de o request anterior ter terminado. */
function abrirComoPessoaNoOnboarding(User $pessoa, string $url): TestResponse
{
    fronteiraDeRequest();

    return test()->actingAs($pessoa)->get($url);
}

/** O HTML sem `<script>` nem `<style>`: onde um marcador de interface vale. */
function htmlDeInterfaceDoOnboarding(TestResponse $resposta): string
{
    return (string) preg_replace('~<(script|style)\b[^>]*>.*?</\1>~is', '', $resposta->getContent());
}

/** O checklist flutuante está (ou não) no corpo: Livewire e o marcador do anel, fora de `<script>`. */
function afirmarChecklistNaResposta(TestResponse $resposta, bool $presente, string $contexto = ''): void
{
    $html = htmlDeInterfaceDoOnboarding($resposta);

    if ($presente) {
        $resposta->assertSeeLivewire('filament-onboarding-launcher');
        expect(str_contains($html, 'fio-ring'))->toBeTrue("o checklist deveria estar no corpo: {$contexto}");

        return;
    }

    $resposta->assertDontSeeLivewire('filament-onboarding-launcher');
    expect(str_contains($html, 'fio-ring'))->toBeFalse("o checklist apareceu: {$contexto}");
}

/**
 * Os links de todos os itens da barra lateral do painel corrente.
 *
 * @return list<string>
 */
function urlsDaBarraLateralDoOnboarding(): array
{
    $urls = [];

    foreach (Filament::getNavigation() as $grupo) {
        foreach ($grupo->getItems() as $item) {
            $urls[] = $item->getUrl();
        }
    }

    return $urls;
}

/**
 * Os links dos cartões do hub de administração.
 *
 * @return list<string>
 */
function urlsDoHubDeAdministracaoDoOnboarding(): array
{
    $metodo = new ReflectionMethod(HubDeAdministracao::class, 'getCards');
    $metodo->setAccessible(true);

    $urls = [];

    foreach ($metodo->invoke(null) as $grupo) {
        foreach ($grupo->getItems() as $item) {
            $urls[] = $item->getUrl();
        }
    }

    return $urls;
}

/** A pessoa ativou o segundo fator (a sessão do Breezy, nunca uma coluna do usuário); `$confirmar` o confirma. */
function ativarDoisFatoresDaPessoa(User $pessoa, bool $confirmar = true): void
{
    noPainelBootado('admin');
    test()->actingAs($pessoa);
    $pessoa->enableTwoFactorAuthentication();

    if ($confirmar) {
        $pessoa->breezySession->confirm();
    }
}

/** A persona padrão de cada painel: a administradora, a Ana (`/app`) e a Íris (`/infra`). */
function pessoaDoPainelDoOnboarding(string $painel): User
{
    return match ($painel) {
        'admin' => usuarioDoKit('admin', 'admin@example.com'),
        'app'   => usuarioDoKit('panel_user', 'ana@example.com'),
        'infra' => usuarioDoKit('infra', 'iris@example.com'),
    };
}

/** A linha de progresso da pessoa para o passo (pela chave), em qualquer jornada. */
function progressoDoPassoDaPessoa(User $pessoa, string $passo): ?object
{
    return DB::table('onboarding_step_progress as p')
        ->join('onboarding_steps as s', 's.id', '=', 'p.step_id')
        ->where('s.key', $passo)
        ->where('p.subject_id', (string) $pessoa->getKey())
        ->select('p.*')
        ->first();
}

/**
 * A administradora conclui todos os passos visíveis da jornada do `/admin`, cada um do jeito do
 * seu modo: o segundo fator confirmado e um convite enviado por ela (condições), a visita à tela
 * de configurações e a ação do checklist nos manuais.
 */
function concluirPassosVisiveisDoAdminNoOnboarding(User $admin): void
{
    ligarTutorialGuiado(true);
    // A visita vem antes do segundo fator: com ele ativo o `/admin` pede o desafio (302).
    abrirComoPessoaNoOnboarding($admin, '/admin/configuracoes-da-aplicacao')->assertOk();
    ativarDoisFatoresDaPessoa($admin);
    ofertaPara('convidado@example.com', null, 'panel_user', ['convidado_por_id' => $admin->getKey()]);

    $checklist = checklistDoOnboarding('admin', $admin);

    foreach ($checklist->instance()->flowState()->steps as $passo) {
        if ($passo->step->completion_mode === CompletionMode::Manual && ! $passo->isCompleted()) {
            $checklist->call('completeStep', $passo->key());
        }
    }

    // O passo por visita fecha pela API do pacote se a visita não o fechou: quem mede a visita
    // é o CT-26; estes arranjos medem a borda de 100 % e não podem herdar o defeito dela.
    $faltam = checklistDoOnboarding('admin', $admin)->instance()->flowState()->steps
        ->filter(fn ($passo): bool => $passo->step->completion_mode === CompletionMode::Visit && ! $passo->isCompleted());

    foreach ($faltam as $passo) {
        Onboarding::for($admin)->complete($passo->step);
    }
}

/**
 * O texto do widget de progresso no dashboard do `/admin` aberto pelo administrador geral; `''`
 * quando o widget não está na resposta. O widget carrega adiado: o texto vem do componente.
 */
function textoDoDashboardDoMaster(): string
{
    $master = User::query()->where('email', 'master@example.com')->first() ?? usuarioDoKit('master_global', 'master@example.com');

    /*
     * O widget só é lido se o dashboard CLÁSSICO o montou — renderizar o componente direto pularia o
     * `canView()`, que é justamente a guarda medida (P-02). Com o dashboard dinâmico ligado, o
     * `/admin` vai para a grade que cada pessoa monta, onde o widget só está se alguém o pôs: o
     * dinâmico fica desligado SÓ durante esta leitura, e a contagem do widget não depende dele.
     */
    $dinamico = config('kit.dashboard_dinamico.habilitado');
    config()->set('kit.dashboard_dinamico.habilitado', false);

    // Outra pessoa já usou a sessão do teste: o `AuthenticateSession` compararia o hash de senha
    // dela com o do master e mandaria para o login (302). Sessão nova, como num navegador novo.
    test()->flushSession();

    try {
        $resposta = abrirComoPessoaNoOnboarding($master, '/admin');
    } finally {
        config()->set('kit.dashboard_dinamico.habilitado', $dinamico);
    }

    // Sem o 200, um redirect (login, hub) viraria '' e faria passar todo `not->toContain`.
    $resposta->assertOk();

    if (preg_match('~progresso-?onboarding~i', $resposta->getContent()) !== 1) {
        return '';
    }

    fronteiraDeRequest();
    noPainelBootado('admin');

    $html = Livewire::test(ProgressoOnboarding::class)->html();

    return (string) preg_replace('~\s+~', ' ', strip_tags($html));
}

/**
 * As chaves dos passos visíveis do checklist da pessoa no painel — usada pelos testes de consumo e
 * de semeadura do onboarding (`.ai/rules/testes.md`: helper de mais de um arquivo vive aqui).
 *
 * @return list<string>
 */
function visiveisNoChecklistDoOnboarding(string $painel, User $pessoa): array
{
    // `master_global` pode não ter jornada alguma num painel: lista vazia, e não erro.
    return checklistDoOnboarding($painel, $pessoa)->instance()->flowState()?->steps->map(fn ($passo): string => $passo->key())->all() ?? [];
}

/**
 * Registra pela tela de convite — usada por `DestinoAposCadastroTest`, `CadastroNoPainelDoPapelTest` e
 * `CadastroNoPainelDoPapelTenancyTest` (`.ai/rules/testes.md`: helper de mais de um arquivo vive aqui).
 *
 * Quando a página única está ligada, o ponto de entrada é `/cadastro` (CadastroUnificado);
 * quando desligada, o ponto de entrada é `/app/register` (RegistroPorConvite).
 */
function cadastrarPorConvite(string $componente, string $token, string $email = 'novo@example.com', string $nome = 'Fulano')
{
    Filament::auth()->logout();
    Filament::setCurrentPanel('app');

    return Livewire::withQueryParams(['token' => $token])
        ->test($componente)
        ->fillForm([
            'name'                 => $nome,
            'email'                => $email,
            'password'             => 'segredo-bem-longo-123',
            'passwordConfirmation' => 'segredo-bem-longo-123',
        ])
        ->call('register');
}

/**
 * GET na MESMA sessão do teste: sem nova autenticação e sem desligar middleware.
 *
 * Grava a sessão e envia o cookie dela, de modo que o request enxerga o login (ou a ausência dele)
 * que a resposta deixou.
 */
function acessoNaMesmaSessao(string $url): TestResponse
{
    session()->save();

    return test()
        ->withCookie(session()->getName(), session()->getId())
        ->get($url);
}

/** Afirma que o acesso na mesma sessão termina em 200 — sem 403 nem redirect. */
function esperarAcessoLivre(string $url): void
{
    expect(acessoNaMesmaSessao($url)->getStatusCode())->toBe(200, "GET {$url} nao terminou em 200");
}

/*
|--------------------------------------------------------------------------
| Aparência das telas de acesso (wiki `feat/aparencia-das-telas-de-acesso`) — helpers de
| `tests/Kit/AparenciaDasTelasDeAcesso*Test.php` e `tests/Tenancy/AparenciaDasTelasDeAcessoTenancyTest.php`
|--------------------------------------------------------------------------
| Aqui e não num arquivo de teste porque mais de um arquivo os usa (`.ai/rules/testes.md`).
*/

/**
 * As aparências nomeadas do Setup Global do 04: `P` (padrão), `A` (organização A), `P0` (opcionais
 * ausentes e flags falsas), `P2` (padrão posterior, diferente das outras), `B` (organização B).
 *
 * @return array<string, mixed>
 */
function aparenciaDeTeste(string $qual): array
{
    /*
     * Os campos do Adendo 1 (tamanho, destaque, ilustração) entram em toda aparência de teste com
     * os padrões, e P e A trocam alguns deles: o round-trip cobre os campos novos sem mudar o que
     * os cenários antigos verificam (P-23).
     */
    $adendo = [
        'tamanho_do_painel' => 50, 'destaque' => 'nenhum', 'imagem_do_destaque' => null, 'tamanho_do_destaque' => 'medio',
        'ilustracao'        => 'nenhuma', 'movimento' => true, 'cor_da_ilustracao' => null,
        // Adendo 2: gradiente e textos formatados (o editor grava Markdown, P-27).
        'gradiente_de' => null, 'gradiente_ate' => null, 'gradiente_direcao' => 'diagonal', 'formato_dos_textos' => 'markdown',
        // Adendo 4: a transição entre as telas (uma opção, a do login — P-32).
        'transicao_entre_telas' => true,
    ];

    return match ($qual) {
        'P' => [
            'layout' => 'painel', 'lado_do_formulario' => 'esquerda', 'fundo' => 'cor', 'cor' => '#123456',
            'frase'  => 'PADRAO', 'apoio' => 'APOIO P', 'logo_no_painel' => true, 'alternador_de_tema' => true,
        ] + ['tamanho_do_painel' => 60, 'tamanho_do_destaque' => 'grande'] + $adendo,
        'A' => [
            'layout' => 'painel', 'lado_do_formulario' => 'direita', 'fundo' => 'cor', 'cor' => '#654321',
            'frase'  => 'ORG A', 'apoio' => 'APOIO A', 'logo_no_painel' => false, 'alternador_de_tema' => false,
        ] + ['tamanho_do_painel' => 40, 'ilustracao' => 'rede', 'movimento' => false, 'cor_da_ilustracao' => '#ffcc00'] + $adendo,
        'B' => [
            'layout' => 'painel', 'lado_do_formulario' => 'esquerda', 'fundo' => 'cor', 'cor' => '#0a0b0c',
            'frase'  => 'ORG B', 'apoio' => 'APOIO B', 'logo_no_painel' => true, 'alternador_de_tema' => false,
        ] + $adendo,
        'P0' => [
            'layout' => 'painel', 'lado_do_formulario' => 'esquerda', 'fundo' => 'cor', 'cor' => null,
            'frase'  => null, 'apoio' => null, 'logo_no_painel' => false, 'alternador_de_tema' => false,
        ] + $adendo,
        'P2' => [
            'layout' => 'painel', 'lado_do_formulario' => 'direita', 'fundo' => 'arte', 'cor' => '#abcdef',
            'frase'  => 'P DOIS', 'apoio' => 'APOIO P2', 'logo_no_painel' => false, 'alternador_de_tema' => true,
        ] + $adendo,
        'classico' => ['layout' => 'classico'],
    };
}

/**
 * A mesma visita do `pest-plugin-browser` com "reduzir movimento" no sistema: o plugin repassa as
 * opções ao contexto do Playwright. Usado pelos CT-B13 da aparência das telas e pela verificação da
 * transição entre telas (wiki `feat/debitos-da-aparencia-das-telas`).
 */
function visitaComMovimentoReduzido(string $url): mixed
{
    $pendente = visit($url);

    return (fn () => new self($this->browserType, $this->device, $this->url, ['reducedMotion' => 'reduce', ...$this->options]))->call($pendente);
}

/** A padrão da instalação, no banco (lida pela tela) e na config (lida pelo request). */
function definirAparenciaGlobal(?array $valor): void
{
    gravarConfiguracao('aparencia_das_telas', $valor);
    config()->set('kit.identidade.aparencia_das_telas', $valor);
}

/** Logo da instalação no disco público, para o selo do painel de marca existir. */
function comLogoNaIdentidade(): void
{
    Storage::fake('public');
    Storage::disk('public')->put('logo-teste.png', 'png');
    config()->set('kit.identidade.logo', 'logo-teste.png');
}

/** O HTML como árvore, para asserção contextual (nó, atributo, texto), não por substring. */
function arvoreDoHtml(string $html): DOMXPath
{
    $anterior  = libxml_use_internal_errors(true);
    $documento = new DOMDocument;
    $documento->loadHTML('<?xml encoding="utf-8" ?>'.$html);
    libxml_clear_errors();
    libxml_use_internal_errors($anterior);

    return new DOMXPath($documento);
}

/** O texto de um campo do painel de marca (`frase`|`apoio`), ou `null` se o bloco não existe. */
function textoDoPainelDeMarca(string $html, string $campo): ?string
{
    $nos = arvoreDoHtml($html)->query("//*[contains(concat(' ', normalize-space(@class), ' '), ' kit-painel-de-marca__{$campo} ')]");

    return $nos->length === 0 ? null : $nos->item(0)->textContent;
}

/** Afirma a aparência EFETIVA no HTML do login: painel integral, ou nenhum rastro dele (`null`). */
function afirmarAparenciaNoHtml(string $html, ?array $esperada): void
{
    $arvore = arvoreDoHtml($html);
    $painel = $arvore->query('//*[@data-kit-aparencia="painel"]');

    if ($esperada === null || ($esperada['layout'] ?? null) !== 'painel') {
        expect($painel->length)->toBe(0)
            ->and($html)->not->toContain('kit-painel-de-marca');

        return;
    }

    expect($painel->length)->toBe(1)
        ->and(textoDoPainelDeMarca($html, 'frase'))->toBe($esperada['frase'])
        ->and(textoDoPainelDeMarca($html, 'apoio'))->toBe($esperada['apoio']);

    $estilo = $painel->item(0)->getAttribute('style');

    if (($esperada['cor'] ?? null) !== null && ($esperada['fundo'] ?? 'cor') === 'cor') {
        expect($estilo)->toContain('--kit-painel-fundo: '.$esperada['cor']);
    }

    expect($arvore->query('//*[contains(@class,"kit-painel-de-marca__selo")]')->length)
        ->toBe(($esperada['logo_no_painel'] ?? true) ? 1 : 0)
        ->and($arvore->query('//*[contains(@class,"fi-auth-theme-switcher-wrapper")]')->length)
        ->toBe(($esperada['alternador_de_tema'] ?? true) ? 1 : 0)
        ->and(str_contains($html, ($esperada['lado_do_formulario'] ?? 'direita') === 'esquerda' ? 'media-right' : 'media-left'))->toBeTrue()
        ->and(str_contains($html, ($esperada['lado_do_formulario'] ?? 'direita') === 'esquerda' ? 'media-left' : 'media-right'))->toBeFalse();
}

/** O id do rascunho que o editor gravou, lido da URL do iframe que ele renderiza. */
function rascunhoDoEditor(Testable $componente): string
{
    $html = html_entity_decode($componente->refresh()->html());

    preg_match('/rascunho=([A-Za-z0-9-]+)/', $html, $partes);
    expect($partes[1] ?? null)->not->toBeNull('o editor não renderizou o iframe do preview');

    return $partes[1];
}

/** Grava um rascunho como a pessoa autenticada (costura pública do editor) e devolve o id. */
function rascunhoDe(string $escopo, ?array $aparencia, ?string $id = null): string
{
    $instancia = Livewire::test(ComponenteDeRascunhoDeTeste::class)->instance();

    if ($id !== null) {
        $instancia->setId($id);
    }

    EditorDeAparenciaDasTelas::urlDoPreview($instancia, $escopo, $aparencia);

    return $instancia->getId();
}

function urlDoPreviewDe(?string $rascunho, string $tela = 'login', array $extra = []): string
{
    return route('kit.preview-das-telas-de-acesso', array_filter(['rascunho' => $rascunho, 'tela' => $tela, ...$extra], fn ($v) => $v !== null));
}

/*
|--------------------------------------------------------------------------
| Aparência por usuário (wiki `feat/preferencias-de-aparencia`)
|--------------------------------------------------------------------------
| Aqui, e não nos arquivos de teste, porque mais de um usa
| (`tests/Kit/AparenciaEfetivaTest.php`, `tests/Kit/PreferenciasDeAparenciaTest.php`,
| `tests/Tenancy/AparenciaEfetivaTenancyTest.php`, ...) — `.ai/rules/testes.md`.
*/

/**
 * Grava, pela TABELA `settings`, a aparência da instalação e alinha a config (o boot do teste roda
 * antes das migrations; ver `DensidadeDoLayoutTest`). Os padrões são os da "instalação de
 * referência" do 04: chave ligada, densidade Compacto, fonte Grande, menu Esconder tudo, cor Teal e
 * cor livre `#0ea5e9`, todos diferentes da fábrica.
 *
 * `null` em `$porUsuario`, `$densidade`, `$fonte` e `$menu` = não mexe na propriedade (elas não são
 * anuláveis). `null` em `$cor` e `$corHex` = grava nulo ("sem cor livre", "sem cor da paleta").
 */
function aparenciaDaInstalacao(
    ?bool $porUsuario = true,
    ?string $densidade = 'compacto',
    ?string $fonte = 'grande',
    ?string $menu = 'oculto',
    ?string $cor = 'Teal',
    ?string $corHex = '#0ea5e9',
): void {
    $propriedades = [
        'aparencia_por_usuario' => $porUsuario,
        'densidade_do_layout'   => $densidade,
        'tamanho_da_fonte'      => $fonte,
        'modo_do_menu'          => $menu,
    ];

    foreach ($propriedades as $propriedade => $valor) {
        if ($valor !== null) {
            gravarConfiguracao($propriedade, $valor);
        }
    }

    gravarConfiguracao('cor_primaria', $cor);
    gravarConfiguracao('cor_primaria_hex', $corHex);

    alinharConfiguracoesDoKit();
}

/**
 * Grava a coluna `users.aparencia` CRUA — sem cast, sem componente (fixture de LEITURA). O `$bruto`
 * passa por `json_encode`: use `json_decode($json)` (sem `true`) para gravar `{}` como objeto.
 */
function aparenciaDe(User $usuario, mixed $bruto): void
{
    DB::table('users')->where('id', $usuario->getKey())->update(['aparencia' => json_encode($bruto)]);

    // a instância que o actingAs() guarda é a mesma que o request lê: sem o refresh ela traria a coluna antiga
    $usuario->refresh();
}

/**
 * O que a pessoa autenticada vê numa página: GET real e os quatro observáveis, lidos de forma literal
 * (nunca do código da feature).
 *
 * - densidade: `--spacing` do `<style>:root{…}</style>` do kit (`0.2rem` Compacto, `0.175rem` Denso,
 *   nenhum Confortável);
 * - fonte: `--text-base` do mesmo bloco (`0.875rem` Pequena, `1.125rem` Grande, `1.25rem` Muito
 *   grande, nenhum Normal). O número em pixel é provado no navegador;
 * - cor: a paleta `primary` registrada em `FilamentColor` depois do GET, devolvida pelo NOME
 *   (`Red`) ou pelo hexadecimal (`#0ea5e9`) que a gerou;
 * - menu: a classe do `<body>`.
 *
 * `$fronteira = false` NÃO chama `fronteiraDeRequest()`: o cenário mede o estado que sobra no processo
 * entre dois requests. Só o cache de cores do `ColorManager` é descartado, porque ele existe só no
 * teste (cada request real nasce sem ele) e esconderia qualquer cor nova.
 *
 * @return array{densidade: string, fonte: string, cor: string, menu: string, html: string}
 */
function aparenciaEfetiva(string $url, bool $fronteira = true): array
{
    if ($fronteira) {
        fronteiraDeRequest();
    } else {
        $manager = app(ColorManager::class);

        (function (): void {
            unset($this->cachedColors);
        })->call($manager);
    }

    $html = test()->get($url)->assertOk()->getContent();

    $bloco = preg_match('~<style>:root\{([^}]*)\}</style>~', $html, $achado) === 1 ? $achado[1] : '';

    $densidade = match (preg_match('~--spacing:([0-9.]+)rem~', $bloco, $e) === 1 ? $e[1] : null) {
        '0.2'    => 'Compacto',
        '0.175'  => 'Denso',
        null     => 'Confortável',
        default  => 'declaração desconhecida: '.($e[1] ?? ''),
    };

    $fonte = match (preg_match('~--text-base:([0-9.]+)rem~', $bloco, $e) === 1 ? $e[1] : null) {
        '0.875'  => 'Pequena',
        '1.125'  => 'Grande',
        '1.25'   => 'Muito grande',
        null     => 'Normal',
        default  => 'declaração desconhecida: '.($e[1] ?? ''),
    };

    $classesDoBody = preg_match('~<body[^>]*class="([^"]*)"~', $html, $achado) === 1 ? preg_split('/\s+/', $achado[1]) : [];

    $menu = match (true) {
        in_array('fi-body-has-sidebar-fully-collapsible-on-desktop', $classesDoBody, true)   => 'Esconder tudo',
        in_array('fi-body-has-sidebar-collapsible-on-desktop', $classesDoBody, true)         => 'Manter os ícones',
        default                                                                              => 'nenhuma classe de menu',
    };

    return [
        'densidade' => $densidade,
        'fonte'     => $fonte,
        'cor'       => rotuloDaPaletaPrimaria(),
        'menu'      => $menu,
        'html'      => $html,
    ];
}

/** O nome (`Red`) ou o hexadecimal conhecido (`#0ea5e9`, `#7c3aed`, `#059669`) da paleta `primary` registrada agora. */
function rotuloDaPaletaPrimaria(): string
{
    $registrada = FilamentColor::getColors()['primary'];

    foreach (CustomizadorDaInstalacao::CORES as $nome) {
        if ($registrada === constant(Color::class.'::'.$nome)) {
            return $nome;
        }
    }

    foreach (['#0ea5e9', '#7c3aed', '#059669', '#ff0000'] as $hex) {
        if ($registrada === Color::generatePalette($hex)) {
            return $hex;
        }
    }

    return 'paleta desconhecida';
}

/**
 * A "escolha de referência" do 04: os quatro valores diferem da instalação de referência. Os valores
 * são os gravados na coluna (`denso`, `muito-grande`, `Red`, `icones`).
 *
 * @return array{densidade: string, fonte: string, cor: string, menu: string}
 */
function escolhaDeReferencia(): array
{
    return ['densidade' => 'denso', 'fonte' => 'muito-grande', 'cor' => 'Red', 'menu' => 'icones'];
}

/**
 * Grava uma escolha PELA seção Aparência do Meu perfil (transição real): GET do Meu perfil do painel,
 * que boota o painel, e o componente Livewire. Quem chama já autenticou a pessoa.
 *
 * Sem `$escolha`, grava a de referência. Os campos fora de `$escolha` ficam como a seção os abriu.
 *
 * `$url` troca o endereço do Meu perfil (com organizações, o do `/app` é `/app/{slug}/meu-perfil`).
 *
 * @param  array<string, string|null>|null  $escolha
 */
function gravarAparenciaPelaSecao(?array $escolha = null, string $painel = 'app', ?string $url = null): void
{
    test()->get($url ?? "/{$painel}/meu-perfil")->assertOk();

    Filament::setCurrentPanel($painel);

    Livewire::test(PreferenciasDeAparencia::class)
        ->fillForm($escolha ?? escolhaDeReferencia())
        ->call('salvar')
        ->assertHasNoFormErrors();
}

/** A Ana do Kit: master_global, entra nos três painéis pelo `Gate::before`. */
function anaDoKit(): User
{
    return usuarioDoKit('master_global', 'ana@example.com');
}

/**
 * A Ana da suíte Tenancy: membro da Acme (`#7c3aed`), da Globex (`#059669`) e da Initech (sem cor),
 * `panel_user` nas três e `admin` global (`duasOrganizacoes()`), rebatizada `ana@example.com`.
 *
 * @return array{ana: User, acme: Tenant, globex: Tenant, initech: Tenant}
 */
function anaComTresOrganizacoes(): array
{
    ['acme' => $acme, 'globex' => $globex, 'usuario' => $ana] = duasOrganizacoes();

    $ana->update(['email' => 'ana@example.com']);

    $initech = tenant('Initech', 'initech');

    papelNaOrganizacao($ana, 'panel_user', $initech);
    $ana->tenants()->attach($initech->getKey());

    return compact('ana', 'acme', 'globex', 'initech');
}

/**
 * O estado da opção do "+" no e-mail (`kit.email.permitir_mais`), igual nas duas fontes.
 *
 * Define a chave na config do processo e, quando a propriedade existe no settings, grava o mesmo
 * valor e chama o alinhamento — assim o estado não depende de quem vence entre settings e env.
 * Aqui e não num arquivo de teste porque Kit e Tenancy a usam (`.ai/rules/testes.md`).
 */
function opcaoDoMais(bool $permitido): void
{
    config()->set('kit.email.permitir_mais', $permitido);

    if (Schema::hasTable('settings')
        && SettingsProperty::query()->where('group', ConfiguracoesDoKit::group())->where('name', 'email_permitir_mais')->exists()) {
        gravarConfiguracao('email_permitir_mais', $permitido);
        alinharConfiguracoesDoKit();
    }
}

/**
 * O cadastro completo pelo formulário, no modo ABERTO — sem token na query string.
 *
 * Desloga antes: `Register::mount()` do Filament redireciona quem já está autenticado, e um
 * cadastro bem-sucedido termina autenticado; sem o logout a segunda chamada no mesmo caso monta um
 * componente que já redirecionou. Cada chamada é um visitante novo.
 */
function registrarAberto(string $email = 'novo@example.com', string $nome = 'Fulano'): Testable
{
    Filament::setCurrentPanel('app');
    Filament::auth()->logout();

    return Livewire::test(RegistroPorConvite::class)
        ->fillForm([
            'name'                 => $nome,
            'email'                => $email,
            'password'             => 'segredo-bem-longo-123',
            'passwordConfirmation' => 'segredo-bem-longo-123',
        ])
        ->call('register');
}

/**
 * Cria um convite pendente e devolve o par [convite, token em claro].
 *
 * `enviar()` é o único ponto em que o token em claro é acessível fora do e-mail.
 *
 * @return array{0: Convite, 1: string}
 */
function conviteCom(string $papel, ?Tenant $tenant = null, ?string $email = null): array
{
    $convite = Convite::factory()->create([
        'email'     => $email ?? 'convidado@example.com',
        'role_id'   => Role::findByName($papel)->getKey(),
        'tenant_id' => $tenant?->getKey(),
    ]);

    return [$convite, $convite->enviar()];
}

/**
 * O aceite completo, pela tela. O token vai pela QUERY STRING: quem o lê é `mount()`.
 */
function aceitarConvite(string $token, string $nome = 'Fulano', ?string $email = null): Testable
{
    Filament::setCurrentPanel('app');

    return Livewire::withQueryParams(['token' => $token])
        ->test(RegistroPorConvite::class)
        ->fillForm(array_filter([
            'name'                 => $nome,
            'email'                => $email,
            'password'             => 'segredo-bem-longo-123',
            'passwordConfirmation' => 'segredo-bem-longo-123',
        ]))
        ->call('register');
}

/**
 * Convite pendente para o login social (papel `panel_user`): o par [convite, token em claro].
 *
 * @return array{0: Convite, 1: string}
 */
function conviteSocialPara(string $email): array
{
    $convite = Convite::factory()->create([
        'email'   => $email,
        'role_id' => Role::query()->where('name', 'panel_user')->value('id'),
    ]);

    return [$convite, $convite->enviar()];
}

/**
 * Espera o Livewire e o Alpine assumirem a página antes de o cenário digitar nela.
 *
 * O campo de senha do Filament vive dentro de um componente Alpine ASSÍNCRONO
 * (`x-data="passwordRevealFormComponent()" x-load`, que baixa o `password-reveal.js` sob demanda).
 * O Alpine só inicializa esse trecho quando o script chega, e ao inicializar o `wire:model` aplica
 * o estado do servidor — senha vazia — por cima do que o `fill()` já tinha digitado. Num runner
 * frio o script chega depois do `fill()`: a tela do CI mostrou nome e e-mail preenchidos, as duas
 * senhas vazias e o balão nativo "Please fill out this field" segurando o submit, e o
 * `assertPathIs()` esperava a navegação até o teto de 45 s. Era a causa das falhas intermitentes
 * do `telas` na `main` (o CT-B02 do `RegistroAbertoTest` e os logins pela tela), que levavam
 * 1,5 s quando passavam e 46 s quando falhavam, e não reproduziam local.
 *
 * Espera por ESTADO, como `.ai/rules/testes-browser.md` manda, e não por segundos: todo
 * componente Livewire (`wire:id`) com o `__livewire` que o Livewire pendura ao iniciar, e todo
 * `x-load` com o `_x_dataStack` que o Alpine cria ao inicializá-lo. O `script()` aguarda a
 * Promise; o teto próprio de 30 s rejeita com mensagem, em vez de deixar o cenário morrer no
 * timeout genérico.
 *
 * Devolve a mesma página, para o encadeamento seguir: `comLivewirePronto(visit('/login'))->fill(...)`.
 *
 * O tipo é `object` porque o `visit()` devolve `PendingAwaitablePage` (que repassa as chamadas à
 * página real) e o cenário pode passar também uma `Webpage` já resolvida — padrão de `rolarPaginaDaPilha()`.
 */
function comLivewirePronto(object $pagina): object
{
    $pagina->script(<<<'JS'
        () => new Promise((resolve, reject) => {
            const limite = Date.now() + 30000;
            const pronto = () => window.Livewire !== undefined
                && window.Alpine !== undefined
                && [...document.querySelectorAll('*')].filter((el) => el.hasAttribute('wire:id')).every((el) => el.__livewire !== undefined)
                && [...document.querySelectorAll('*')].filter((el) => el.hasAttribute('x-load')).every((el) => el._x_dataStack !== undefined);
            const tentar = () => {
                if (pronto()) {
                    resolve(true);
                } else if (Date.now() > limite) {
                    reject(new Error('o Livewire ou um x-load do Alpine não iniciou em 30 s'));
                } else {
                    setTimeout(tentar, 50);
                }
            };
            tentar();
        })
        JS);

    return $pagina;
}

/**
 * Espera as animações e transições FINITAS da página terminarem antes de o axe medir cor.
 *
 * O `.fi-main-ctn` do Filament entra com uma transição de opacidade de 150 ms. O axe calcula o
 * contraste com a opacidade do momento, e no começo do fade o texto escuro dos painéis sai como
 * `#d0d0d0` sobre `#fafafa` (1,47:1) — todo o texto da página em cinza-claro ao mesmo tempo, que
 * é o sintoma que o `TemaEscuroTest` e o `BoasVindasTest` atribuíam ao tema. Medido com
 * `document.getAnimations()` no instante do axe: `DIV.fi-main-ctn`, `opacity`, `currentTime=0`,
 * com `<html>` sem `dark` e `localStorage.theme` nulo. Falhava 1 vez em 3 local e no CI.
 *
 * Animação infinita (o `pulse` dos esqueletos de carregamento) não conta: ela nunca termina e
 * não é o que muda a cor do texto. Espera por estado, com teto próprio de 10 s.
 */
function comTelaAssentada(object $pagina): object
{
    $pagina->script(<<<'JS'
        () => new Promise((resolve, reject) => {
            const limite = Date.now() + 10000;
            const assentada = () => document.getAnimations().every(
                (a) => a.playState !== 'running' || a.effect?.getTiming().iterations === Infinity,
            );
            const tentar = () => {
                if (assentada()) {
                    resolve(true);
                } else if (Date.now() > limite) {
                    reject(new Error('a página não parou de animar em 10 s'));
                } else {
                    requestAnimationFrame(tentar);
                }
            };
            tentar();
        })
        JS);

    return $pagina;
}

/*
|--------------------------------------------------------------------------
| Mapa interativo — helpers compartilhados pelas guardas do mapa
|--------------------------------------------------------------------------
| Wiki `feat/mapa-interativo-do-kit`. As guardas moram em cinco arquivos,
| escritos em lotes separados: tests/Kit/MapaInterativoTest.php,
| MapaInterativoDiagramasTest.php, MapaInterativoCatalogoTest.php,
| MapaInterativoPublicacaoTest.php e tests/Tenancy/MapaInterativoTenancyTest.php.
| Cada lote trouxe a sua cópia, com prefixo, do que os outros também faziam:
| ler o modelo e os diagramas, montar o registro de um painel num modo, achar
| a F-nn de uma peça, ler o catálogo e o índice do git, e decidir o motivo de
| enfeite. É o clone com outro nome que `.ai/rules/testes.md` proíbe, e o
| Setup Global do `04` já mandava esses helpers para cá. O helper usado por
| um arquivo só continua nele.
|
| Os que leem `site/` ou `docs/` ou invocam o `git` dependem da árvore do
| kit (`export-ignore`): o caso que chama leva a sentinela `naArvoreDoKit()`.
*/

/**
 * O modelo publicado do mapa: as peças de `site/mapa/pecas.json` e as ligações de
 * `site/mapa/ligacoes.json`, como estão nos arquivos — duas listas, na ordem do arquivo.
 *
 * Lista, e não indexado pelo id, porque a guarda da R8 (o CT-08) precisa ver a peça repetida.
 * Quem consulta a peça pelo id usa `modeloDoMapaPorId()`.
 *
 * @return array{pecas: list<array<string, mixed>>, ligacoes: list<array<string, mixed>>}
 */
function modeloDoMapa(): array
{
    static $modelo = null;

    return $modelo ??= [
        'pecas'    => json_decode((string) file_get_contents(base_path('site/mapa/pecas.json')), true, 512, JSON_THROW_ON_ERROR),
        'ligacoes' => json_decode((string) file_get_contents(base_path('site/mapa/ligacoes.json')), true, 512, JSON_THROW_ON_ERROR),
    ];
}

/**
 * As peças indexadas pelo id; com o id repetido, vale a primeira.
 *
 * @param  list<array<string, mixed>>  $pecas
 * @return array<string, array<string, mixed>>
 */
function pecasPorId(array $pecas): array
{
    return collect($pecas)->unique('id')->keyBy('id')->all();
}

/**
 * O modelo publicado com as peças indexadas pelo id (`pecasPorId()`) e as ligações como estão.
 *
 * @return array{pecas: array<string, array<string, mixed>>, ligacoes: list<array<string, mixed>>}
 */
function modeloDoMapaPorId(): array
{
    $modelo = modeloDoMapa();

    return ['pecas' => pecasPorId($modelo['pecas']), 'ligacoes' => $modelo['ligacoes']];
}

/**
 * Os arquivos de diagrama de `site/mapa/diagramas/`, por slug, na ordem dos caminhos. A pasta é o
 * manifesto: o slug é o nome do arquivo.
 *
 * @return array<string, array<string, mixed>>
 */
function diagramasDoMapa(): array
{
    static $diagramas = null;

    if ($diagramas === null) {
        $arquivos = glob(base_path('site/mapa/diagramas/*.json')) ?: [];
        sort($arquivos);
        $diagramas = [];

        foreach ($arquivos as $arquivo) {
            $diagramas[basename($arquivo, '.json')] = json_decode((string) file_get_contents($arquivo), true, 512, JSON_THROW_ON_ERROR);
        }
    }

    return $diagramas;
}

/**
 * A classe de um item que um painel registra: a própria string; o `widget` de um
 * `WidgetConfiguration`; a classe do objeto; o primeiro item de um callable em array. Closure não
 * tem classe e devolve `null`.
 */
function classeDoRegistro(mixed $valor): ?string
{
    if ($valor instanceof Closure) {
        return null;
    }

    if (is_string($valor)) {
        return $valor;
    }

    if (is_object($valor)) {
        return property_exists($valor, 'widget') && is_string($valor->widget) ? $valor->widget : $valor::class;
    }

    if (is_array($valor) && isset($valor[0]) && is_string($valor[0])) {
        return $valor[0];
    }

    return null;
}

/** A classe, a interface, o trait ou o enum existe, pelo autoload. */
function classeExiste(string $classe): bool
{
    return class_exists($classe) || interface_exists($classe) || trait_exists($classe) || enum_exists($classe);
}

/**
 * O que o painel registra no modo em que a suíte roda, por tipo, lido do registro vivo (Setup
 * Global do `04`, getters conferidos no vendor): `getResources()`; `getPages()` mais as páginas que
 * o painel liga pela configuração (as rotas de autenticação, o perfil e, com tenant, as duas da
 * organização); `getWidgets()`; `getPlugins()`; e os middlewares, em que o alias `panel:{id}` fica
 * inteiro, `Classe:parametro` vira `Classe` e o de organização só conta com `hasTenancy()`.
 *
 * Quem precisa da lista sem o tipo junta as cinco: `array_merge(...array_values($registro))`.
 *
 * @return array{recurso: list<string>, pagina: list<string>, widget: list<string>, plugin: list<string>, middleware: list<string>}
 */
function registroVivoDoPainel(Panel $painel): array
{
    $unicos = static fn (array $itens): array => array_values(array_unique(array_filter(array_map('classeDoRegistro', $itens))));

    $daConfiguracao = [
        $painel->getLoginRouteAction(),
        $painel->getRegistrationRouteAction(),
        $painel->getRequestPasswordResetRouteAction(),
        $painel->getResetPasswordRouteAction(),
        $painel->getEmailVerificationPromptRouteAction(),
        $painel->getProfilePage(),
    ];

    if ($painel->hasTenancy()) {
        $daConfiguracao[] = $painel->getTenantRegistrationPage();
        $daConfiguracao[] = $painel->getTenantProfilePage();
    }

    $paginas = array_values(array_filter(
        $unicos(array_merge($painel->getPages(), $daConfiguracao)),
        static fn (string $classe): bool => class_exists($classe),
    ));

    $middlewares = [];

    foreach (array_merge($painel->getMiddleware(), $painel->getAuthMiddleware(), $painel->hasTenancy() ? $painel->getTenantMiddleware() : []) as $middleware) {
        if (! is_string($middleware)) {
            continue;
        }

        $middlewares[] = str_starts_with($middleware, 'panel:') ? $middleware : explode(':', $middleware, 2)[0];
    }

    return [
        'recurso'    => $unicos($painel->getResources()),
        'pagina'     => $paginas,
        'widget'     => $unicos($painel->getWidgets()),
        'plugin'     => array_values(array_unique(array_map(static fn (object $plugin): string => $plugin::class, array_values($painel->getPlugins())))),
        'middleware' => array_values(array_unique($middlewares)),
    ];
}

/**
 * O que o modelo dá ao painel no modo: o destino de toda ligação `registra` que parte de
 * `painel:{id}` e vale no modo.
 *
 * @param  array{pecas: array<array-key, array<string, mixed>>, ligacoes: list<array<string, mixed>>}  $modelo
 * @return list<string>
 */
function registradasNoModelo(array $modelo, string $painel, string $modo): array
{
    $ids = [];

    foreach ($modelo['ligacoes'] as $ligacao) {
        if ($ligacao['de'] === "painel:{$painel}" && $ligacao['verbo'] === 'registra' && in_array($modo, $ligacao['modos'] ?? [], true)) {
            $ids[] = $ligacao['para'];
        }
    }

    return array_values(array_unique($ids));
}

/**
 * O arquivo da classe, relativo à raiz do projeto e com `/` (fora da raiz, o caminho absoluto), ou
 * `null` quando a classe não existe ou não tem arquivo (`painel:{id}`, `panel:{id}`, classe interna).
 */
function arquivoDaClasse(string $classe): ?string
{
    if (! classeExiste($classe)) {
        return null;
    }

    $arquivo = (new ReflectionClass($classe))->getFileName();

    if ($arquivo === false) {
        return null;
    }

    $raiz    = str_replace('\\', '/', base_path()).'/';
    $arquivo = str_replace('\\', '/', $arquivo);

    return str_starts_with($arquivo, $raiz) ? substr($arquivo, strlen($raiz)) : $arquivo;
}

/**
 * As F-nn que a peça entrega e que o catálogo tem; vazio quando a peça não está no modelo.
 *
 * @param  array<string, array<string, mixed>>  $pecasPorId
 * @param  list<string>  $catalogo
 * @return list<string>
 */
function fnnDaPeca(array $pecasPorId, string $id, array $catalogo): array
{
    return array_values(array_intersect($pecasPorId[$id]['features'] ?? [], $catalogo));
}

/**
 * As linhas de feature do catálogo de um idioma (`docs/{idioma}/operacao/roteiro-de-features.md`):
 * cada linha é a lista das células, sem a marcação da tabela. A primeira célula é a F-nn; depois
 * vêm a feature, a origem e o "onde fica".
 *
 * @return list<list<string>>
 */
function linhasDoCatalogo(string $idioma): array
{
    $linhas = [];

    foreach (preg_split('/\R/u', (string) file_get_contents(base_path("docs/{$idioma}/operacao/roteiro-de-features.md"))) as $linha) {
        $linha = trim($linha);

        if (! str_starts_with($linha, '|')) {
            continue;
        }

        $celulas = array_map('trim', array_slice(explode('|', $linha), 1, -1));

        if (count($celulas) >= 7 && preg_match('/^F-\d+[a-z]?$/', $celulas[0]) === 1) {
            $linhas[] = $celulas;
        }
    }

    return $linhas;
}

/**
 * Os arquivos no índice do git, relativos à raiz e com `/`: "no commit que publica" (Setup Global
 * do `04`). Invocar o `git` exige a sentinela no caso que chama (o CT-26 de
 * `tests/Kit/RedeDeDocumentacaoTest.php`).
 *
 * @return list<string>
 */
function arquivosVersionados(): array
{
    static $arquivos = null;

    return $arquivos ??= array_values(array_filter(
        explode("\0", Process::path(base_path())->run(['git', 'ls-files', '-z'])->throw()->output()),
        static fn (string $arquivo): bool => $arquivo !== '',
    ));
}

/**
 * O motivo de enfeite (Setup Global do `04`, ADV-22), com uma definição só: o que não é string; o
 * vazio, ou só de travessão, pontuação, símbolo ou espaço; e o que se reduz a "não se aplica" (ou
 * "nao se aplica", "not applicable", "does not apply", "n/a") sem dizer por quê. "Não se aplica:
 * o pacote não tem tela" diz por quê, e não é enfeite.
 */
function motivoDeEnfeite(mixed $motivo): bool
{
    if (! is_string($motivo)) {
        return true;
    }

    $nucleo = mb_strtolower(trim((string) preg_replace('/[^\p{L}\p{N}]+/u', ' ', $motivo)));

    return $nucleo === '' || in_array($nucleo, ['não se aplica', 'nao se aplica', 'not applicable', 'does not apply', 'n a'], true);
}

/**
 * O `node` do ambiente, lido pela versão: o `Dado` da costura G5 do `04`. Sem ele o caso reprova, e não pula
 * (Q21). Devolve a versão, e o caso confere o formato dela.
 */
function versaoDoNode(): string
{
    $processo = Process::path(base_path())->timeout(60)->run(['node', '--version']);

    expect($processo->successful())->toBeTrue('o node do ambiente não respondeu ao --version: '.$processo->errorOutput());

    return trim($processo->output());
}

/**
 * A entrada que o gerador do mapa entrega ao archify, na forma de leitura da costura G5 do `04`: um `node` filho
 * importa `site/mapa/gerar.mjs` e chama as funções que ele exporta (`carregarModelo`, `entradaDoArchify` e
 * `idArchify`), sem baixar o archify nem renderizar. O script e o pedido moram numa pasta temporária do sistema,
 * apagada no fim; nada é escrito em `site/`. O gerador é importado, e não executado: o caminho dele vai no
 * `argv[2]`, porque ele roda o build inteiro quando o `argv[1]` é ele mesmo.
 *
 * O pedido, todo opcional, diz o mundo que o filho monta:
 * - `extras`: diagramas em memória, montados depois dos publicados; `soExtras`: só eles;
 * - `construtor`: só os diagramas com esse construtor; `slugs`: só esses (vazio, todos). O comparativo nunca
 *   entra: ele é a soma de dois mapas;
 * - `ligacoes`: acrescentadas à cópia em memória do modelo; `agrupamentos`: acrescentados, por slug, à cópia
 *   em memória do diagrama;
 * - `idiomas`: os da montagem (sem ele, `pt` e `en`);
 * - `marcarAncoras`: cada âncora, da peça e do diagrama, leva o próprio trecho no `label` — a única chave
 *   opcional da âncora —, para que a guarda ache, na linha que o gerador calculou, o trecho que a projetou;
 * - `soCaixasESetas`: da entrada, só as caixas (`components`, com o rótulo secundário) e as setas
 *   (`connections`, com o traço);
 * - `textosNaRevisao`: o texto que o filho devolve, por caminho relativo à raiz (com `/`), no lugar do
 *   `git show <revisão>:<caminho>` com que o gerador lê o arquivo citado — o controle muda o arquivo em memória,
 *   sem gravar nada no repositório.
 *
 * Devolve o id do archify de cada peça do modelo e, por slug e por idioma, a entrada sem o `meta`, ou o erro com
 * que o gerador recusou o diagrama. Um mundo por processo, porque o modelo de `carregarModelo()` é cache mutável;
 * o mesmo pedido monta uma vez por execução da suíte. Sem `node`, ou com o filho quebrado, o caso reprova (Q21), por
 * expectativa — que conta uma asserção na primeira montagem do pedido, e só nela.
 *
 * @param  array{extras?: list<array<string, mixed>>, soExtras?: bool, construtor?: string, slugs?: list<string>, ligacoes?: list<array<string, mixed>>, agrupamentos?: array<string, list<array<string, mixed>>>, idiomas?: list<string>, marcarAncoras?: bool, soCaixasESetas?: bool, textosNaRevisao?: array<string, string>}  $pedido
 * @return array{ids: array<string, string>, diagramas: array<string, array<string, array<string, mixed>>>}
 */
function entradasDoGeradorDoMapa(array $pedido = []): array
{
    static $montadas = [];

    $json = json_encode((object) $pedido, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    if (isset($montadas[$json])) {
        return $montadas[$json];
    }

    $script = <<<'JS'
        import childProcess from 'node:child_process';
        import { readFileSync, readdirSync } from 'node:fs';
        import { syncBuiltinESMExports } from 'node:module';
        import { join } from 'node:path';
        import { pathToFileURL } from 'node:url';

        const [gerador, pasta, arquivoDoPedido] = process.argv.slice(2);
        const pedido = JSON.parse(readFileSync(arquivoDoPedido, 'utf8'));
        const trocas = pedido.textosNaRevisao ?? {};
        if (Object.keys(trocas).length) {
          const original = childProcess.execFileSync;
          childProcess.execFileSync = (comando, argumentos = [], opcoes) => {
            const alvo = comando === 'git' && argumentos.includes('show') ? String(argumentos.at(-1)).replace(/^[^:]*:/, '') : null;
            return alvo !== null && Object.hasOwn(trocas, alvo) ? trocas[alvo] : original(comando, argumentos, opcoes);
          };
          syncBuiltinESMExports();
        }
        const { carregarModelo, entradaDoArchify, idArchify } = await import(pathToFileURL(gerador).href);

        const marcar = (valor) => {
          if (Array.isArray(valor)) return valor.forEach(marcar);
          if (valor === null || typeof valor !== 'object') return;
          if (typeof valor.arquivo === 'string' && typeof valor.trecho === 'string') valor.label = valor.trecho;
          Object.values(valor).forEach(marcar);
        };

        const modelo = carregarModelo();
        modelo.ligacoes.push(...(pedido.ligacoes ?? []));
        if (pedido.marcarAncoras) marcar([...modelo.pecas.values()]);
        const saida = { ids: {}, diagramas: {} };
        for (const id of modelo.pecas.keys()) saida.ids[id] = idArchify(id);
        const publicados = pedido.soExtras ? [] : readdirSync(pasta).filter((nome) => nome.endsWith('.json')).sort()
          .map((nome) => JSON.parse(readFileSync(join(pasta, nome), 'utf8')));
        for (let diagrama of [...publicados, ...(pedido.extras ?? [])]) {
          if (diagrama.tipo === 'compare') continue;
          if (pedido.construtor && diagrama.construtor !== pedido.construtor) continue;
          if (pedido.slugs?.length && !pedido.slugs.includes(diagrama.slug)) continue;
          const agrupamentos = pedido.agrupamentos?.[diagrama.slug] ?? [];
          if (agrupamentos.length) diagrama = { ...diagrama, agrupamentos: [...(diagrama.agrupamentos ?? []), ...agrupamentos] };
          if (pedido.marcarAncoras) marcar(diagrama);
          saida.diagramas[diagrama.slug] = {};
          for (const idioma of pedido.idiomas ?? ['pt', 'en']) {
            try {
              const ir = entradaDoArchify(diagrama, idioma, {});
              delete ir.meta;
              saida.diagramas[diagrama.slug][idioma] = pedido.soCaixasESetas ? {
                components: (ir.components ?? []).map(({ id, sublabel }) => ({ id, sublabel: sublabel ?? null })),
                connections: (ir.connections ?? []).map(({ id, from, to, variant }) => ({ id, from, to, variant: variant ?? null })),
              } : ir;
            } catch (erro) {
              saida.diagramas[diagrama.slug][idioma] = { erro: String(erro?.message ?? erro) };
            }
          }
        }
        process.stdout.write(JSON.stringify(saida));
        JS;

    $pasta = sys_get_temp_dir().DIRECTORY_SEPARATOR.'mapa-gerador-'.bin2hex(random_bytes(6));
    File::ensureDirectoryExists($pasta);

    try {
        file_put_contents($pasta.DIRECTORY_SEPARATOR.'entrada.mjs', $script);
        file_put_contents($pasta.DIRECTORY_SEPARATOR.'pedido.json', $json);
        $processo = Process::path(base_path())->timeout(300)->run([
            'node', $pasta.DIRECTORY_SEPARATOR.'entrada.mjs', base_path('site/mapa/gerar.mjs'), base_path('site/mapa/diagramas'), $pasta.DIRECTORY_SEPARATOR.'pedido.json',
        ]);
    } finally {
        File::deleteDirectory($pasta);
    }

    expect($processo->successful())->toBeTrue('o node não montou a entrada do archify: '.trim($processo->errorOutput().$processo->output()));

    return $montadas[$json] = json_decode($processo->output(), true, 512, JSON_THROW_ON_ERROR);
}

/*
|--------------------------------------------------------------------------
| Mapa interativo — o discriminante da peça condicional
|--------------------------------------------------------------------------
| A definição única do Setup Global do `04` (`### A peça condicional e o
| discriminante`, com a guarda da R30 e a população da R43), chamada do mesmo
| jeito pelo tests/Kit/MapaInterativoTest.php (CT-32), pelo
| MapaInterativoDiagramasTest.php (CT-33, CT-37) e pelo
| tests/Tenancy/MapaInterativoTenancyTest.php (CT-56, CT-38).
|
| Entra o painel, o modo da suíte, a peça e a condição que o modelo dá a ela;
| saem as duas respostas do contrato, a da guarda da condição e a do lugar
| (`discriminanteDaPeca()`). A população vem de `populacaoDoDiscriminante()`.
| O modo nunca é ligado: `kit.tenancy.enabled` é decidido no boot da suíte.
*/

/**
 * O mapa fechado de predicados de renderização dos componentes flutuantes (Setup Global do `04`, RQ-33): o mesmo
 * que o discriminante vivo avalia (`pecaDisponivelNoPainel()`), aqui como o método que a leitura estática da R37
 * segue (`mapaModeloChavesQueDecidemOAcesso()`).
 */
define('MAPA_MODELO_PREDICADOS_DOS_FLUTUANTES', [
    'App\\Livewire\\AssistenteChatWidget'  => ['App\\Support\\AgentesDeIa', 'assistenteNoPainel'],
    'App\\Livewire\\ChecklistDoOnboarding' => ['App\\Support\\TutorialGuiado', 'visivel'],
]);

/** Normaliza as quebras de linha do código e do trecho da prova. */
function mapaModeloNorm(string $texto): string
{
    return str_replace("\r\n", "\n", $texto);
}

/**
 * O texto do arquivo com cada byte de comentário trocado por espaço e as quebras de linha mantidas: o mesmo
 * tamanho e as mesmas linhas, pela sintaxe do tipo do arquivo (`04`, Guarda e controles, ADV2-06 e Q20). É o que
 * diz se o trecho está fora de comentário NUMA linha (CT-52), onde apagar o comentário deslocaria as linhas.
 */
function mapaModeloMascararComentarios(string $arquivo, string $conteudo): string
{
    $mascarar = static fn (string $texto): string => (string) preg_replace('/[^\n]/', ' ', $texto);
    $porRegex = static fn (string $padrao): string => (string) preg_replace_callback($padrao, static fn (array $m): string => $mascarar($m[0]), $conteudo);

    if (str_ends_with($arquivo, '.blade.php')) {
        return $porRegex('/\{\{--.*?--\}\}|<!--.*?-->/s');
    }

    if (str_ends_with($arquivo, '.php')) {
        $saida = '';

        foreach (token_get_all($conteudo) as $token) {
            $saida .= ! is_array($token) ? $token : (in_array($token[0], [T_COMMENT, T_DOC_COMMENT], true) ? $mascarar($token[1]) : $token[1]);
        }

        return $saida;
    }

    if (preg_match('/\.(m?js|ts|stub)$/', $arquivo) === 1) {
        return $porRegex('~/\*.*?\*/|(?<![:\w])//[^\n]*~s');
    }

    if (preg_match('/\.ya?ml$/', $arquivo) === 1 || str_starts_with(basename($arquivo), '.env')) {
        return $porRegex('/(?<=^|[ \t])#[^\n]*/m');
    }

    if (str_ends_with($arquivo, '.md')) {
        return $porRegex('/<!--.*?-->/s');
    }

    return $conteudo;
}

/**
 * O código do arquivo sem comentário, pela sintaxe do tipo dele (`04`, Guarda e controles, ADV2-06). Em YAML e
 * `.env`, o `#` até o fim da linha; em Markdown, o `<!-- -->` (Q20, step 9, achado A7); JSON não tem comentário.
 */
function mapaModeloSemComentario(string $arquivo, string $conteudo): string
{
    if (preg_match('/\.(ya?ml|md)$/', $arquivo) === 1 || str_starts_with(basename($arquivo), '.env')) {
        return mapaModeloMascararComentarios($arquivo, $conteudo);
    }

    if (str_ends_with($arquivo, '.blade.php')) {
        return preg_replace(['/\{\{--.*?--\}\}/s', '/<!--.*?-->/s'], '', $conteudo) ?? $conteudo;
    }

    if (str_ends_with($arquivo, '.php')) {
        return codigoSemComentario($conteudo);
    }

    if (preg_match('/\.(m?js|ts|stub)$/', $arquivo) === 1) {
        $sem = preg_replace('~/\*.*?\*/~s', '', $conteudo) ?? $conteudo;

        return preg_replace('~(?<![:\w])//[^\n]*~', '', $sem) ?? $sem;
    }

    return $conteudo;
}

/**
 * O código sem comentário de um arquivo do repositório, ou `null` se não é arquivo. A sobrescrita
 * troca o conteúdo em memória (o controle "cópia do arquivo sem a linha do trecho").
 *
 * @param  array<string, string>  $sobrescritas
 */
function mapaModeloCodigo(string $arquivo, array $sobrescritas = []): ?string
{
    static $cache = [];

    if (isset($sobrescritas[$arquivo])) {
        return mapaModeloSemComentario($arquivo, mapaModeloNorm($sobrescritas[$arquivo]));
    }

    if (array_key_exists($arquivo, $cache)) {
        return $cache[$arquivo];
    }

    $caminho = base_path($arquivo);

    return $cache[$arquivo] = is_file($caminho)
        ? mapaModeloSemComentario($arquivo, mapaModeloNorm((string) file_get_contents($caminho)))
        : null;
}

/**
 * R9: a prova resolve no commit que publica. O arquivo é versionado no kit, o trecho está nele fora de
 * comentário, e a prova não guarda número de linha (campo próprio, ou colado no caminho).
 *
 * A âncora tem chaves fechadas — `arquivo`, `trecho` e, opcional, `label` (step 9, achado A10): qualquer outra
 * (`linha`, `line`, `end_line`, `path`) reprova, porque o gerador a deixa vencer a que ele calcula.
 *
 * @param  array<string, mixed>  $campos  os campos além de `arquivo` e `trecho`
 * @param  array<string, string>  $sobrescritas
 * @return array{aceita: bool, motivo: ?string}
 */
function mapaModeloConferirProva(string $nome, mixed $arquivo, mixed $trecho, array $campos = [], array $sobrescritas = []): array
{
    $reprova = static fn (string $motivo): array => ['aceita' => false, 'motivo' => "{$nome}: {$motivo}"];

    foreach (array_keys($campos) as $campo) {
        if ($campo === 'label') {
            continue;
        }

        return $reprova(in_array($campo, ['linha', 'line', 'end_line'], true)
            ? "a prova guarda o número da linha no campo `{$campo}`"
            : "a prova traz a chave `{$campo}`, fora das chaves da âncora (arquivo, trecho e label)");
    }

    if (! is_string($arquivo) || trim($arquivo) === '') {
        return $reprova('a prova não tem arquivo');
    }

    if (preg_match('/(:\d+|#L\d+)$/', $arquivo) === 1) {
        return $reprova("a prova guarda o número da linha no caminho {$arquivo}");
    }

    if (! is_string($trecho) || trim($trecho) === '') {
        return $reprova("a prova de {$arquivo} não tem trecho (ausente, vazio ou só de espaços)");
    }

    $codigo = mapaModeloCodigo($arquivo, $sobrescritas);

    if ($codigo === null) {
        return $reprova("o arquivo {$arquivo} não existe");
    }

    if (! in_array($arquivo, arquivosVersionados(), true)) {
        return $reprova("o arquivo {$arquivo} está fora do commit (não é versionado no kit)");
    }

    if (! str_contains($codigo, mapaModeloNorm($trecho))) {
        return $reprova("o trecho não está em {$arquivo} fora de comentário");
    }

    return ['aceita' => true, 'motivo' => null];
}

/**
 * O caminho de config e o valor de fábrica da chave que a condição nomeia, na forma fixada do campo
 * `disponibilidade`: a variável `KIT_*`, pelo caminho que ela alimenta (`caminhoDaVariavelDoKit()`) e pelo
 * `config/kit.php` relido sem ela (`kitConfigCom()`), o que dá o valor já coagido — `false` nas booleanas, `[]`
 * na `KIT_AGENTES_IA_PAINEIS`; a configuração de pacote (`command-center.sources`), pelo arquivo de config do
 * kit em que ela mora.
 *
 * @return array{0: string, 1: mixed}
 *
 * @throws UnexpectedValueException
 */
function valorDeFabricaDaChaveDaCondicao(string $nome): array
{
    if (preg_match('/^[A-Z][A-Z0-9_]*$/', $nome) === 1) {
        $caminho = caminhoDaVariavelDoKit($nome);

        return [$caminho, data_get(kitConfigCom($nome, null), substr($caminho, strlen('kit.')))];
    }

    $arquivo = 'config/'.strstr($nome, '.', true).'.php';

    if (! str_contains($nome, '.') || ! is_file(base_path($arquivo))) {
        throw new UnexpectedValueException("a chave \"{$nome}\" não é variável KIT_* nem caminho de um arquivo de config do kit");
    }

    return [$nome, data_get(require base_path($arquivo), substr($nome, strpos($nome, '.') + 1))];
}

/**
 * O valor de fábrica de uma chave da condição (R30 e R37): o `padrao` é o que o arquivo de config dá sem
 * ambiente; a chave ligada de fábrica não marca (P-16); o valor que a condição dá como ligado não é o de
 * fábrica; e, com `$comOLido`, o valor lido no caso é o de fábrica (o `Dado` da guarda viva).
 *
 * @param  array{chave?: string, padrao?: mixed, ligada?: mixed}|mixed  $chave
 * @return list<string>
 */
function conferirValorDeFabricaDaCondicao(string $quem, mixed $chave, bool $comOLido): array
{
    $nome = is_array($chave) && is_string($chave['chave'] ?? null) ? $chave['chave'] : '';

    if ($nome === '') {
        return ["{$quem}: a condição do modelo traz uma chave sem nome"];
    }

    try {
        [$caminho, $deFabrica] = valorDeFabricaDaChaveDaCondicao($nome);
    } catch (UnexpectedValueException $erro) {
        return ["{$quem}: {$erro->getMessage()}"];
    }

    $json    = static fn (mixed $valor): string => (string) json_encode($valor, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    $motivos = [];

    if (! array_key_exists('padrao', $chave) || $chave['padrao'] !== $deFabrica) {
        $motivos[] = "{$quem}: a condição dá a {$nome} o valor de fábrica ".$json($chave['padrao'] ?? null).', e o arquivo de config dá '.$json($deFabrica);
    }

    if ($comOLido && config($caminho) !== $deFabrica) {
        $motivos[] = "{$quem}: {$nome} ({$caminho}) está lida no caso como ".$json(config($caminho)).', fora do valor de fábrica '.$json($deFabrica);
    }

    if ($deFabrica === true) {
        $motivos[] = "{$quem}: {$nome} vem ligada de fábrica, e a chave ligada de fábrica não marca (P-16)";
    }

    if (array_key_exists('ligada', $chave) && $chave['ligada'] === $deFabrica) {
        $motivos[] = "{$quem}: o valor que a condição dá como ligado em {$nome} é o de fábrica, e ligada de fábrica não abre a peça";
    }

    return $motivos;
}

/**
 * As chaves booleanas de `kit.*` — fora `kit.tenancy.enabled`, que é o modo — cujo valor lido difere do de
 * fábrica, o que o `config/kit.php` dá sem ambiente nenhum (o default do `env()`, Setup Global do `04`). A
 * folha que cada variável alimenta é medida por `caminhoDaVariavelDoKit()` e relida sem a variável por
 * `kitConfigCom()`; a que variável nenhuma alimenta sozinha fica com o valor do arquivo.
 *
 * @return list<string>
 */
function booleanasDoKitForaDaFabrica(): array
{
    $arquivo = base_path('config/kit.php');
    $fabrica = require $arquivo;

    preg_match_all("/env\\('(KIT_[A-Z0-9_]+)'/", (string) file_get_contents($arquivo), $variaveis);

    foreach (array_unique($variaveis[1]) as $variavel) {
        try {
            $folha = Str::after(caminhoDaVariavelDoKit($variavel), 'kit.');
        } catch (UnexpectedValueException) {
            continue;
        }

        data_set($fabrica, $folha, data_get(kitConfigCom($variavel, null), $folha));
    }

    $fora   = [];
    $varrer = static function (array $ramo, string $prefixo) use (&$varrer, &$fora, $fabrica): void {
        foreach ($ramo as $chave => $valor) {
            $caminho = "{$prefixo}{$chave}";

            if (is_array($valor) && ! array_is_list($valor)) {
                $varrer($valor, "{$caminho}.");
            } elseif (is_bool($valor) && $caminho !== 'tenancy.enabled' && Arr::has($fabrica, $caminho) && $valor !== data_get($fabrica, $caminho)) {
                $fora[] = "kit.{$caminho}: lido ".var_export($valor, true).', de fábrica '.var_export(data_get($fabrica, $caminho), true);
            }
        }
    };
    $varrer((array) config('kit'), '');

    return $fora;
}

/**
 * A condição de uma peça contra o que o discriminante mediu no modo da suíte (R30): com a configuração de
 * fábrica, a peça está disponível se, e só se, a condição deixa o modo da suíte e não tem chave; com as chaves
 * da condição ligadas juntas, se, e só se, a condição deixa o modo da suíte. O valor de fábrica de cada chave
 * (`conferirValorDeFabricaDaCondicao()`) e a âncora, que resolve como uma prova (R9), valem em todo caso.
 *
 * @param  'sem'|'com'  $modo
 * @param  array{modo?: 'sem'|'com', chaves?: list<array{chave: string, padrao?: mixed, ligada?: mixed}>, evidencia?: array{arquivo: string, trecho: string}}|null  $condicao
 * @param  array{deFabrica: bool, comAsChavesDaCondicao: bool}  $medido
 * @return list<string>
 */
function conferirCondicaoNoModo(string $quem, string $modo, mixed $condicao, array $medido): array
{
    if ($condicao === null) {
        return $medido['deFabrica'] ? [] : ["{$quem}: fica indisponível {$modo} tenant e de fábrica, e o modelo não guarda a condição que a explica"];
    }

    if (! is_array($condicao)) {
        return ["{$quem}: a condição do modelo não é um objeto"];
    }

    $json           = static fn (mixed $valor): string => (string) json_encode($valor, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    $modoDaCondicao = $condicao['modo'] ?? null;
    $chaves         = (array) ($condicao['chaves'] ?? []);
    $nomes          = implode(' e ', array_map(static fn (mixed $chave): string => is_array($chave) ? (string) ($chave['chave'] ?? '?') : '?', $chaves));
    $texto          = $json(array_diff_key($condicao, ['evidencia' => true]));
    $motivos        = [];

    if ($modoDaCondicao !== null && ! in_array($modoDaCondicao, ['sem', 'com'], true)) {
        $motivos[] = "{$quem}: a condição {$texto} dá um modo que não é sem nem com";
    }

    if ($modoDaCondicao === null && $chaves === []) {
        $motivos[] = "{$quem}: a condição {$texto} não diz modo nem chave";
    }

    $abreNoModo = $modoDaCondicao === null || $modoDaCondicao === $modo;

    if ($medido['deFabrica'] !== ($abreNoModo && $chaves === [])) {
        $motivos[] = $medido['deFabrica']
            ? "{$quem}: está disponível {$modo} tenant e de fábrica, e a condição {$texto} a dá como fechada"
            : "{$quem}: a condição {$texto} a dá como disponível {$modo} tenant e de fábrica, e ela está indisponível";
    }

    if ($chaves !== [] && $medido['comAsChavesDaCondicao'] !== $abreNoModo) {
        $outroModo   = $modo === 'sem' ? 'com' : 'sem';
        $motivos[]   = $medido['comAsChavesDaCondicao']
            ? "{$quem}: com {$nomes} ligadas juntas, abre {$modo} tenant, e a condição {$texto} só a deixa {$outroModo} tenant"
            : "{$quem}: com {$nomes} ligadas juntas, continua indisponível {$modo} tenant, e a condição {$texto} a dá como disponível";
    }

    foreach ($chaves as $chave) {
        array_push($motivos, ...conferirValorDeFabricaDaCondicao($quem, $chave, true));
    }

    $ancora = $condicao['evidencia'] ?? null;
    $prova  = is_array($ancora)
        ? mapaModeloConferirProva($quem, $ancora['arquivo'] ?? null, $ancora['trecho'] ?? null, array_diff_key($ancora, ['arquivo' => true, 'trecho' => true]))
        : ['aceita' => false, 'motivo' => "{$quem}: a condição não traz a âncora (evidencia) do código que decide"];

    if (! $prova['aceita']) {
        $motivos[] = "{$prova['motivo']} (âncora da condição: {$json($ancora)})";
    }

    return $motivos;
}

/**
 * Em todo modo em que o diagrama vale, o painel registra a peça (`registrada`) e, pela condição do modelo, ela fica
 * disponível (Setup Global do `04`, "Entrar no diagrama de um modo"): a condição de modo a prende a ele, e a de chave,
 * não, porque entra ligada (P-15). O diagrama compartilhado vale nos dois modos, e a ponta registrada num modo só não
 * entra nele. É a regra do gerador (`site/mapa/gerar.mjs`, `entraNosModos`).
 *
 * @param  array{pecas: array<string, array<string, mixed>>}  $modelo
 * @param  list<string>  $modos  os modos em que o diagrama vale
 */
function pecaAbreNosModosDoDiagrama(array $modelo, string $id, array $modos): bool
{
    $peca     = $modelo['pecas'][$id] ?? null;
    $soNoModo = $peca['disponibilidade']['modo'] ?? null;

    return $peca !== null
        && array_diff($modos, $peca['registrada'] ?? []) === []
        && ($soNoModo === null || array_diff($modos, [$soNoModo]) === []);
}

/** Os três `Dashboard` do dashboard dinâmico, um por painel, cujo `mount()` os devolve ao clássico de fábrica (QA-10). */
const MAPA_MODELO_OS_TRES_DASHBOARDS = [
    'App\\Filament\\Admin\\Pages\\Dashboard',
    'App\\Filament\\App\\Pages\\Dashboard',
    'App\\Filament\\Infra\\Pages\\Dashboard',
];

/** O `DynamicDashboard` do pacote, abstrato e fora do registro, que herda dos três `Dashboard` (Q32). */
const MAPA_MODELO_DYNAMIC_DASHBOARD = 'MDDev\\DynamicDashboard\\Pages\\DynamicDashboard';

/**
 * A condição que o `Dashboard` dado deve guardar (QA-10): a chave `KIT_DASHBOARD_DINAMICO`, com a âncora do
 * `if (! DashboardDinamico::atende(self::class)) {` do `mount()` no arquivo dele.
 *
 * @return array{chaves: list<array{chave: string, padrao: bool}>, evidencia: array{arquivo: string, trecho: string}}
 */
function mapaModeloCondicaoDoDashboard(string $classe): array
{
    return [
        'chaves'    => [['chave' => 'KIT_DASHBOARD_DINAMICO', 'padrao' => false]],
        'evidencia' => ['arquivo' => 'app/'.str_replace('\\', '/', substr($classe, strlen('App\\'))).'.php', 'trecho' => 'if (! DashboardDinamico::atende(self::class)) {'],
    ];
}

/**
 * D43 (Setup Global do `04`): as peças do modelo que um nó de diagrama escrito à mão designa — a peça cuja classe uma
 * fonte (`sources`) do nó declara, num arquivo de evidência dela, sem que o trecho precise ser igual ao da evidência;
 * sem fonte assim, a peça do nome exato do rótulo, só se uma peça só tem esse nome. Com homônimas e sem prova, nenhuma.
 * É a mesma regra do conferidor do site (`site/verifica-mapa.mjs`, `pecasDoNo`).
 *
 * @param  array<string, mixed>  $no
 * @param  list<string>  $rotulos
 * @param  iterable<array<string, mixed>>  $pecas
 * @return list<string>
 */
function pecasDoNoEscritoAMao(array $no, array $rotulos, iterable $pecas): array
{
    $pelaProva = [];
    $peloNome  = [];

    foreach ($pecas as $peca) {
        $id         = (string) $peca['id'];
        $declaracao = '/\b(?:class|interface|trait|enum)\s+'.preg_quote(class_basename($id), '/').'\b/';
        $arquivos   = array_column(isset($peca['evidencia']['arquivo']) ? [$peca['evidencia']] : (array) ($peca['evidencia'] ?? []), 'arquivo');

        foreach ((array) ($no['sources'] ?? []) as $fonte) {
            if (is_array($fonte) && in_array($fonte['arquivo'] ?? null, $arquivos, true) && preg_match($declaracao, (string) ($fonte['trecho'] ?? '')) === 1) {
                $pelaProva[] = $id;
            }
        }

        if (in_array($peca['nome'] ?? null, $rotulos, true)) {
            $peloNome[] = $id;
        }
    }

    if ($pelaProva !== []) {
        return array_values(array_unique($pelaProva));
    }

    return count($peloNome) === 1 ? $peloNome : [];
}

/**
 * O arnês do discriminante (Setup Global do `04`, "O arnês, medido"): o `PapeisSeeder` e o super_admin
 * do kit autenticado. O super_admin vem de `usuarioDoKit()` com o papel que `filament-shield.super_admin.name`
 * nomeia (`master_global`), e o `Gate::before` o põe acima de toda permissão. Com tenant, o arnês cria a
 * organização que o `/app` abre, de `organizacaoComRegistro()`, e boota o `/app` por um GET real: o
 * `noPainelBootado('app')` morre no boot do Breezy sem rota (`.ai/rules/testes.md`).
 *
 * Idempotente no caso: o banco volta a cada caso (`RefreshDatabase`), e a chamada seguinte acha o que a
 * primeira criou e só autentica de novo. O e-mail e o slug são próprios, para não colidir com a persona
 * nem com a organização do caso que chama. Antes do GET, a sessão é zerada: o `AuthenticateSession`
 * desloga a segunda pessoa de um caso que já fez request com outra (`.ai/rules/testes.md`).
 *
 * @return array{superAdmin: User, organizacao: Tenant|null}
 */
function arnesDoDiscriminante(): array
{
    $email      = 'super-admin.discriminante@example.com';
    $slug       = 'organizacao-do-discriminante';
    $comTenant  = (bool) config('kit.tenancy.enabled');
    $superAdmin = User::query()->where('email', $email)->first();

    if ($superAdmin === null) {
        test()->seed(PapeisSeeder::class);
        $superAdmin = usuarioDoKit((string) config('filament-shield.super_admin.name'), $email);

        expect($superAdmin->isMasterGlobal())->toBeTrue('o super_admin do arnês do discriminante não ficou master_global no contexto global');
    }

    $organizacao = $comTenant ? Tenant::query()->where('slug', $slug)->first() : null;

    if ($comTenant && $organizacao === null) {
        $organizacao = organizacaoComRegistro($slug);

        test()->flushSession();
        test()->actingAs($superAdmin)->get("/app/{$organizacao->slug}")->assertOk();
    }

    test()->actingAs($superAdmin);

    return ['superAdmin' => $superAdmin, 'organizacao' => $organizacao];
}

/**
 * O método estático com que a peça decide o próprio acesso: `canAccess()` (recurso e página) ou
 * `canView()` (widget, e o componente do perfil do Breezy); `null` quando a classe não tem nenhum dos dois.
 */
function metodoDeAcessoDaPeca(string $classe): ?string
{
    foreach (['canAccess', 'canView'] as $metodo) {
        if (! method_exists($classe, $metodo)) {
            continue;
        }

        $reflexao = new ReflectionMethod($classe, $metodo);

        if ($reflexao->isStatic() && $reflexao->isPublic()) {
            return $metodo;
        }
    }

    return null;
}

/**
 * A população do discriminante num painel (Setup Global do `04`, "A população"; R43), por tipo e nunca
 * por nome:
 * - `registrada`: os recursos, as páginas e os widgets do registro vivo do painel (`registroVivoDoPainel()`);
 * - `foraDoRegistro`: a peça do modelo que painel nenhum registra e tem `canAccess()` ou `canView()`
 *   estático (RQ-31). É a mesma lista em todo painel, porque ela é avaliada em cada um;
 * - `flutuante`: a peça Livewire do modelo que painel nenhum registra e não tem nenhum dos dois, o
 *   componente flutuante ligado a chave (RQ-33). O predicado de `pecaDisponivelNoPainel()` decide se
 *   ele aparece.
 *
 * Plugin e middleware ficam fora (RQ-32). "Painel nenhum registra" se mede pelo registro vivo de todos
 * os painéis, no modo da suíte. O modelo é parâmetro, para o controle passar a cópia em memória.
 *
 * @param  array{pecas: array<array-key, array<string, mixed>>, ligacoes?: list<array<string, mixed>>}  $modelo
 * @return array{registrada: list<string>, foraDoRegistro: list<string>, flutuante: list<string>}
 */
function populacaoDoDiscriminante(string $painel, array $modelo): array
{
    $registradas   = [];
    $todoORegistro = [];

    foreach (Filament::getPanels() as $outro) {
        $registro = registroVivoDoPainel($outro);

        $registradas[$outro->getId()] = array_values(array_unique(array_merge($registro['recurso'], $registro['pagina'], $registro['widget'])));
        $todoORegistro                = array_merge($todoORegistro, ...array_values($registro));
    }

    $foraDoRegistro = [];
    $flutuantes     = [];

    foreach ($modelo['pecas'] as $peca) {
        $classe = (string) $peca['id'];

        if (in_array($classe, $todoORegistro, true) || ! class_exists($classe)) {
            continue;
        }

        if (metodoDeAcessoDaPeca($classe) !== null) {
            $foraDoRegistro[] = $classe;
        } elseif (($peca['tipo'] ?? null) === 'livewire') {
            $flutuantes[] = $classe;
        }
    }

    return [
        'registrada'     => $registradas[$painel] ?? throw new InvalidArgumentException("o painel {$painel} não está no registro de painéis"),
        'foraDoRegistro' => array_values(array_unique($foraDoRegistro)),
        'flutuante'      => array_values(array_unique($flutuantes)),
    ];
}

/**
 * A página que o painel registra com `canAccess()` abre de fato? (Setup Global do `04`, "e, na página que o
 * painel registra com `canAccess()`, quando a página abre de fato", QA-10.) A montagem é o `Livewire::test()`
 * da classe, no painel que o arnês já preparou, e a página abre quando termina com o status 200 **e** sem o
 * efeito de redirect: `assertStatus(200)` e `assertNoRedirect()`. O status é o que discrimina o `mount()` que
 * devolve a página a outra (`redirect(…, navigate: true)` sai como 302, e o efeito de redirect fica vazio); o
 * `abort()` sai como 403.
 *
 * Fica fora da montagem, e o `canAccess()` decide sozinho: a classe sem `canAccess()` próprio (as telas de
 * autenticação), a abstrata, a que não é página registrada (recurso e widget) e a página cujo `mount()` pede
 * parâmetro obrigatório (a de detalhe, como a `RunView`).
 */
function paginaRegistradaAbreNaMontagem(string $classe): bool
{
    $reflexao = new ReflectionClass($classe);

    if ($reflexao->isAbstract() || ! $reflexao->hasMethod('mount') || $reflexao->getMethod('mount')->getNumberOfRequiredParameters() > 0) {
        return true;
    }

    try {
        Livewire::test($classe)->assertStatus(200)->assertNoRedirect();
    } catch (AssertionFailedError) {
        return false;
    }

    return true;
}

/**
 * A peça está disponível agora, no painel corrente? Decide o `canAccess()` ou o `canView()` vivo dela, e, na
 * página que o painel registra com `canAccess()`, a montagem (`paginaRegistradaAbreNaMontagem()`).
 *
 * A peça que o painel registra sem nenhum dos dois fica disponível, porque nada a fecha. São as telas de
 * autenticação que o painel liga pela configuração, como a `TelaLogin`, que devolvem o usuário autenticado (302)
 * por desenho e ficam fora da montagem. Medido: as 86 registradas da tabela do `04` contam com elas, e nenhuma
 * está entre as indisponíveis.
 *
 * A peça abstrata que painel nenhum registra, com método próprio — o `DynamicDashboard` do pacote e o
 * `BreakdownWidget` —, herda pelas subclasses concretas que o registro vivo DESTE painel tem (Q32): está
 * disponível se alguma delas está, na mesma configuração da vez. O painel que não registra subclasse dela não
 * vota, e a resposta é `null`; quem junta os painéis exige ao menos um voto e que os votos concordem.
 *
 * O componente flutuante, que painel nenhum registra e não tem nenhum dos dois, é avaliado pelo predicado que
 * decide a renderização dele, num mapa fechado (Setup Global do `04`, RQ-33):
 * - o chat do assistente, pelo `AgentesDeIa::assistenteNoPainel()` do painel, o mesmo que o `chatNaTela()` chama;
 * - o checklist do tutorial, pelo `TutorialGuiado::visivel()`, o mesmo que o `->launcher()` do plugin usa.
 *
 * Um terceiro componente fora do mapa lança a exceção com o nome dele, até ganhar o predicado: falha fechado.
 *
 * @return bool|null `null`: a peça abstrata sem subclasse registrada neste painel, que não vota
 *
 * @throws UnexpectedValueException
 */
function pecaDisponivelNoPainel(string $classe, Panel $painel): ?bool
{
    $metodo   = metodoDeAcessoDaPeca($classe);
    $registro = registroVivoDoPainel($painel);

    if ($metodo !== null && class_exists($classe) && (new ReflectionClass($classe))->isAbstract()) {
        $votos = [];

        foreach (array_merge($registro['recurso'], $registro['pagina'], $registro['widget']) as $registrada) {
            if (is_subclass_of($registrada, $classe) && ! (new ReflectionClass($registrada))->isAbstract()) {
                $votos[] = pecaDisponivelNoPainel($registrada, $painel);
            }
        }

        return $votos === [] ? null : in_array(true, $votos, true);
    }

    if ($metodo !== null) {
        if (! $classe::$metodo()) {
            return false;
        }

        return $metodo === 'canAccess' && in_array($classe, $registro['pagina'], true)
            ? paginaRegistradaAbreNaMontagem($classe)
            : true;
    }

    if (in_array($classe, array_merge($registro['recurso'], $registro['pagina'], $registro['widget']), true)) {
        return true;
    }

    $predicado = MAPA_MODELO_PREDICADOS_DOS_FLUTUANTES[$classe]
        ?? throw new UnexpectedValueException("a peça {$classe} não tem canAccess() nem canView() estático, e o mapa fechado de predicados dos componentes flutuantes do discriminante não a conhece: dê a ela o predicado que decide a renderização");

    return (bool) $predicado($painel);
}

/**
 * O caminho de config que a variável do `config/kit.php` alimenta (`KIT_DEMO` → `kit.demo`). O caminho é
 * medido, e não lido do texto: o arquivo é relido com a variável `true` e com `false` (`kitConfigCom()`), e
 * o caminho é a folha que muda. A lista conta como folha. A variável que não alimenta chave nenhuma, ou
 * alimenta mais de uma, lança a exceção com o nome dela.
 *
 * @throws UnexpectedValueException
 */
function caminhoDaVariavelDoKit(string $variavel): string
{
    static $caminhos = [];

    if (isset($caminhos[$variavel])) {
        return $caminhos[$variavel];
    }

    $folhasQueMudam = static function (array $ligada, array $desligada, string $prefixo) use (&$folhasQueMudam): array {
        $folhas = [];

        foreach (array_keys($ligada + $desligada) as $chave) {
            $comTrue  = $ligada[$chave] ?? null;
            $comFalse = $desligada[$chave] ?? null;

            if (is_array($comTrue) && is_array($comFalse) && ! array_is_list($comTrue) && ! array_is_list($comFalse)) {
                $folhas = array_merge($folhas, $folhasQueMudam($comTrue, $comFalse, "{$prefixo}{$chave}."));
            } elseif ($comTrue !== $comFalse) {
                $folhas[] = "{$prefixo}{$chave}";
            }
        }

        return $folhas;
    };

    $folhas = $folhasQueMudam(kitConfigCom($variavel, 'true'), kitConfigCom($variavel, 'false'), 'kit.');

    if (count($folhas) !== 1) {
        throw new UnexpectedValueException("a variável {$variavel} alimenta ".count($folhas).' chaves do config/kit.php ('.implode(', ', $folhas).'), e o discriminante só liga a que ela decide sozinha');
    }

    return $caminhos[$variavel] = $folhas[0];
}

/**
 * As chaves que a condição do modelo nomeia e que o discriminante liga juntas, no formato caminho de config
 * => valor ligado. `kit.tenancy.enabled` nunca entra, mesmo nomeado, porque é o modo.
 *
 * A condição é o campo `disponibilidade` da peça no modelo (`site/mapa/pecas.json`), numa forma só:
 * `{modo?: 'sem'|'com', chaves?: list<{chave, padrao, ligada?}>, evidencia: {arquivo, trecho}}`. `chave` é a
 * variável `KIT_*` do `config/kit.php` (`KIT_DEMO`), resolvida para o caminho, ou o caminho da configuração de
 * pacote (`command-center.sources`); `padrao` é o valor de fábrica, que a marca escreve; `ligada` é o valor que
 * a liga, que o modelo propõe e o discriminante põe como está. Sem ele, a booleana liga no oposto do valor lido,
 * que o `Dado` afirma ser o de fábrica, e a lista ganha o painel avaliado: "ligada", na
 * `KIT_AGENTES_IA_PAINEIS`, é a lista com o painel. A chave que a configuração não tem, e a que não é booleana
 * nem lista e vem sem o `ligada` (a configuração de pacote), lançam a exceção com o nome da chave.
 *
 * @param  array{modo?: 'sem'|'com', chaves?: list<array{chave: string, padrao?: mixed, ligada?: mixed}>, evidencia?: array{arquivo: string, trecho: string}}|null  $condicao
 * @return array<string, mixed>
 *
 * @throws UnexpectedValueException
 */
function chavesLigadasDaCondicao(?array $condicao, string $painel): array
{
    $ligadas = [];

    foreach ($condicao['chaves'] ?? [] as $chave) {
        $nome    = (string) $chave['chave'];
        $caminho = preg_match('/^[A-Z][A-Z0-9_]*$/', $nome) === 1 ? caminhoDaVariavelDoKit($nome) : $nome;

        if ($caminho === 'kit.tenancy.enabled') {
            continue;
        }

        if (! config()->has($caminho)) {
            throw new UnexpectedValueException("a condição nomeia {$nome}, e a configuração não tem a chave {$caminho}");
        }

        $lido = config($caminho);

        $ligadas[$caminho] = match (true) {
            array_key_exists('ligada', $chave)                      => $chave['ligada'],
            is_bool($lido)                                          => ! $lido,
            is_array($lido) && array_is_list($lido)                 => array_values(array_unique([...$lido, $painel])),
            default                                                 => throw new UnexpectedValueException("a condição nomeia {$nome}, que não é booleana nem lista, sem o valor que a liga"),
        };
    }

    return $ligadas;
}

/**
 * O discriminante da peça (Setup Global do `04`, "Contrato do helper único"). Entram o painel, o modo da
 * suíte, a peça e a condição que o modelo dá a ela, se houver. Saem as duas respostas:
 * - `guarda` (R30: CT-32, CT-56): `deFabrica` diz se a peça abre com a configuração de fábrica.
 *   `comAsChavesDaCondicao` diz se abre com só as chaves e a configuração que a condição nomeia, ligadas
 *   juntas; sem chave nomeada, repete o `deFabrica`. É a resposta que põe a condição do modelo à prova:
 *   chave errada não abre a peça;
 * - `lugar` (a subtração e a metade viva: CT-33 sem tenant, CT-37, CT-38): a peça abre de fábrica, ou
 *   com alguma chave booleana de `kit.*` desligada ligada, uma de cada vez, ou com as chaves da condição
 *   ligadas juntas. O modelo só propõe: a chave errada nele não tira do diagrama a peça que a certa abre,
 *   e a peça que nada abre sai.
 *
 * O arnês é o de `arnesDoDiscriminante()`. Antes de avaliar, `noPainelDoShield()` descarta o Shield (sem o
 * descarte, o mapa fica no do primeiro painel e o `PermissaoDaTela::permite()` falha fechado nas páginas
 * de pacote dos outros). Depois vêm o `noPainelBootado()` e, no painel com tenant, o `noPainelDa()` com a
 * organização do arnês. Cada chave é ligada por `config()->set()` e volta ao valor lido antes, no mesmo
 * caso. O formato da condição é o de `chavesLigadasDaCondicao()`; o resto dela, o modo e a âncora, é da
 * guarda. O `FilamentManager` boota um painel só por processo (`isCurrentPanelBooted` não volta a falso no
 * `setCurrentPanel()`), e por isso só o primeiro painel avaliado num caso é bootado de fato; medido, as três
 * ordens dos painéis dão a mesma resposta em cada peça, nas duas suítes.
 *
 * O modo nunca é ligado: `kit.tenancy.enabled` fica fora de toda chave ligada, e o `$modo` tem de ser o
 * da suíte. Ligá-lo em tempo de execução "abriria" o `TenantResource` sem tenant.
 *
 * @param  'sem'|'com'  $modo
 * @param  array{modo?: 'sem'|'com', chaves?: list<array{chave: string, padrao?: mixed, ligada?: mixed}>, evidencia?: array{arquivo: string, trecho: string}}|null  $condicao
 *                                                                                                                                                                             A peça abstrata fora do registro herda pelas subclasses concretas do painel (Q32, `pecaDisponivelNoPainel()`),
 *                                                                                                                                                                             na mesma configuração da vez, na página e no widget: o painel que não registra subclasse dela devolve `vota`
 *                                                                                                                                                                             falso, com tudo falso, e quem junta os painéis o ignora — nenhum voto reprova, e os votos têm de concordar.
 *                                                                                                                                                                             Toda outra peça devolve `vota` verdadeiro.
 * @return array{guarda: array{deFabrica: bool, comAsChavesDaCondicao: bool}, lugar: bool, vota: bool}
 *
 * @throws UnexpectedValueException
 */
function discriminanteDaPeca(string $painel, string $modo, string $peca, ?array $condicao = null): array
{
    $modoDaSuite = config('kit.tenancy.enabled') ? 'com' : 'sem';

    if ($modo !== $modoDaSuite) {
        throw new InvalidArgumentException("o discriminante mede o modo da suíte, que roda {$modoDaSuite} tenant, e recebeu o modo {$modo}");
    }

    ['organizacao' => $organizacao] = arnesDoDiscriminante();

    noPainelDoShield($painel);
    noPainelBootado($painel);

    $doPainel = Filament::getPanel($painel);

    if ($doPainel->hasTenancy() && $organizacao !== null) {
        noPainelDa($organizacao);
    }

    $avaliar = static fn (): ?bool => pecaDisponivelNoPainel($peca, $doPainel);

    $comLigadas = static function (array $ligadas) use ($avaliar): ?bool {
        $antes = [];

        foreach ($ligadas as $caminho => $valor) {
            $antes[$caminho] = config($caminho);
            config()->set($caminho, $valor);
        }

        try {
            return $avaliar();
        } finally {
            foreach ($antes as $caminho => $valor) {
                config()->set($caminho, $valor);
            }
        }
    };

    $desligadas = [];
    $varrer     = static function (array $ramo, string $prefixo) use (&$varrer, &$desligadas): void {
        foreach ($ramo as $chave => $valor) {
            if (is_array($valor) && ! array_is_list($valor)) {
                $varrer($valor, "{$prefixo}{$chave}.");
            } elseif ($valor === false && "{$prefixo}{$chave}" !== 'kit.tenancy.enabled') {
                $desligadas[] = "{$prefixo}{$chave}";
            }
        }
    };
    $varrer((array) config('kit'), 'kit.');

    $daCondicao   = chavesLigadasDaCondicao($condicao, $painel);
    $deFabrica    = $avaliar();

    if ($deFabrica === null) {
        return ['guarda' => ['deFabrica' => false, 'comAsChavesDaCondicao' => false], 'lugar' => false, 'vota' => false];
    }

    $comACondicao = $daCondicao === [] ? $deFabrica : $comLigadas($daCondicao);
    $lugar        = $deFabrica || $comACondicao;

    foreach ($desligadas as $chave) {
        if ($lugar) {
            break;
        }

        $lugar = (bool) $comLigadas([$chave => true]);
    }

    return ['guarda' => ['deFabrica' => $deFabrica, 'comAsChavesDaCondicao' => $comACondicao], 'lugar' => $lugar, 'vota' => true];
}
