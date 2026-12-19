<?php

namespace App\Filament\Pages\Auth;

use App\Filament\Concerns\VesteAparenciaDasTelas;
use App\Models\Tenant;
use App\Models\User;
use App\Support\IdentidadeDoKit;
use App\Support\Paineis;
use Caresome\FilamentAuthDesigner\Concerns\HasAuthDesignerLayout;
use Caresome\FilamentAuthDesigner\Data\AuthDesignerConfig;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\Locked;
use lockscreen\FilamentLockscreen\Http\Livewire\LockerScreen;

/**
 * Tela de bloqueio de sessão com o MESMO layout do login (mídia à esquerda, formulário à
 * direita — o split que os três painéis configuram via `AuthDesignerPlugin`).
 *
 * O pacote entrega a tela como `SimplePage` do Filament, que ignora o layout do
 * `caresome/filament-auth-designer`. São necessários os dois: a trait, porque o blade do
 * layout chama `$livewire->getAuthDesignerConfig()`, e a redeclaração de `$layout`, porque a
 * atribuição da trait é em propriedade estática (ver a nota nela). A chave de config é a do
 * login de propósito: a tela é a mesma barreira, com a mesma mídia e o mesmo alternador de
 * tema.
 *
 * Quem coloca esta classe no lugar da do pacote é o bind em `AppServiceProvider::register()`
 * — a rota do pacote resolve `LockerScreen::class` pelo container.
 */
class TelaBloqueio extends LockerScreen
{
    /*
     * Alias, e não `use` simples: a classe declara o próprio `getAuthDesignerConfig()` abaixo, e
     * método da classe tem precedência sobre método de trait — sem o alias, o da trait ficaria
     * inalcançável. `parent::` NÃO serve aqui: o método é da trait, não de `LockerScreen`.
     */
    use HasAuthDesignerLayout {
        getAuthDesignerConfig as protected configBaseDoAuthDesigner;
    }
    use VesteAparenciaDasTelas;

    /**
     * **Não remover por parecer redundante com a trait.** `$layout` é estático e a trait faz
     * `static::$layout = ...` no `boot()`; sem esta redeclaração, a subclasse não tem storage
     * próprio e a atribuição cai no estático herdado de `Filament\Pages\Page` — ou seja, a
     * primeira renderização da tela de bloqueio passa a vestir o layout de login em **toda**
     * página Filament do processo (a página de 2FA do Breezy morre em
     * `getAuthDesignerConfig does not exist`). É por isso que a `Login.php` do próprio
     * auth-designer também declara a propriedade.
     */
    protected static string $layout = 'filament-auth-designer::components.layouts.auth';

    /**
     * Para onde o desbloqueio leva — preenchido no `mount()` e atualizado a cada envio.
     *
     * Existe porque o `intended()` do pacote consome `url.intended`: um segundo envio (duplo
     * clique) acharia a chave vazia e perderia a página (CR-04 do step 9). `#[Locked]` porque é
     * destino de redirect: o cliente não escreve nele entre requests.
     */
    #[Locked]
    public ?string $destinoDoDesbloqueio = null;

    /** Chave de sessão: o destino guardado é a raiz calculada no `mount()`, não uma página. */
    private const RAIZ_GRAVADA = 'lockscreen_raiz_gravada';

    protected function getAuthDesignerPageKey(): string
    {
        return 'login';
    }

    /**
     * O config do Auth Designer com a logo da organização no lugar da mídia base.
     *
     * Sobrescreve o método da trait `HasAuthDesignerLayout` — `public` e não-final lá. Funciona
     * porque o blade do layout lê o config no RENDER, na primeira linha
     * (`filament-auth-designer::components.layouts.auth`, `$livewire->getAuthDesignerConfig()`),
     * e não no boot do plugin.
     *
     * ## Por que reconstruir o objeto em vez de escrever no repositório
     *
     * `AuthDesignerConfigRepository::setPageConfig()` **substitui** o `AuthPageConfig` inteiro,
     * sem merge. Usá-lo apagaria `mediaPosition`, `mediaSize` e o alternador de tema que o
     * `AppPanelProvider` configura — a tela perderia o alternador sem nenhum erro. E o repositório
     * é singleton: a escrita valeria para o request todo, não só para esta página.
     *
     * `AuthDesignerConfig` é `final readonly`, então não há `with()`: o caminho é construir um
     * novo copiando o resolvido e trocando só a mídia. Verboso e explícito — que é o ponto, porque
     * é justamente a perda silenciosa de configuração que se quer evitar aqui.
     *
     * ## Por que a guarda checa o painel
     *
     * Esta mesma classe serve os três painéis (o bind está em `AppServiceProvider::register()`).
     * `/admin` e `/infra` não têm organização, e mostrar a logo de um cliente ao administrador da
     * instalação seria vazamento de identidade visual. Falha para a mídia base sempre que houver
     * dúvida — logo do cliente errado é pior que a genérica.
     *
     * Ver ADR-03 e ADR-04 da wiki `identidade-visual-da-organizacao`.
     */
    /**
     * O par de logos resolvido por variante — `clara` sempre, `escura` quando o modo separa.
     *
     * Público de propósito: a partial `media.blade.php` (override do pacote) lê este
     * método por `method_exists` para decidir se renderiza a dupla de imgs ou a mídia
     * única. Sem ele, a view não saberia distinguir "a mídia é logo" de "a mídia é a
     * arte de fallback" — e aplicaria `object-fit:contain` (sem a classe `fi-auth-media`)
     * na arte, quebrando RQ-05/Q1.
     *
     * A regra (por variante, não cadeia plana: a escura cai para `kit.logo_dark`, nunca
     * para a clara da organização — D3) mora em `IdentidadeDoKit::logosPara()`, a mesma que
     * o topo do `/app` usa. `once()` porque `getAuthDesignerConfig()`
     * e a partial são dois consumidores do mesmo par no mesmo render.
     *
     * @return array{clara: ?string, escura: ?string}
     */
    public function urlsDasLogos(): array
    {
        return once(fn (): array => IdentidadeDoKit::logosPara($this->organizacaoResolvida()));
    }

    /**
     * A logo da organização (abaixo) e, por cima, a aparência das telas de acesso — a da
     * organização da sessão, com as condições de P-06, ou a da instalação. No `painel`, a mídia
     * volta a ser a arte da identidade (`AparenciaDasTelasDeAcesso::aplicar()`): a logo vai no selo (P-15).
     */
    public function getAuthDesignerConfig(): AuthDesignerConfig
    {
        return $this->aplicarAparencia($this->configComLogoDaOrganizacao());
    }

    protected function organizacaoDaAparencia(): ?Tenant
    {
        return $this->organizacaoParaAparencia($this->organizacaoResolvida());
    }

    private function configComLogoDaOrganizacao(): AuthDesignerConfig
    {
        $config = $this->configBaseDoAuthDesigner();
        $painel = Paineis::correnteOuPadrao()->getId();

        $organizacao = $this->organizacaoResolvida();
        $logos       = $this->urlsDasLogos();
        $logo        = $logos['clara'];

        if (blank($logo)) {
            /*
             * Os três motivos explicam a mídia base: sem organização possível
             * (painel sem tenancy), sem organização na sessão e organização sem
             * logo — agora somada a "nem a da marca". `tenant_corrente` é lido de
             * novo aqui porque o `motivo` precisa do bruto da sessão, não do
             * `null` resolvido — o CT-07 de `IdentidadeVisualTest` assere os três.
             */
            $sessao = session('tenant_corrente');
            $chave  = is_int($sessao) || is_string($sessao) ? $sessao : null;

            $motivo = match (true) {
                $painel !== 'app' => 'painel_sem_tenancy',
                blank($chave)     => 'sem_tenant',
                default           => 'sem_logo',
            };

            Log::channel('tenancy')->debug(
                '[TelaBloqueio@getAuthDesignerConfig] Sem logo de organização nem da marca, usando a mídia base | motivo: '.$motivo,
                [
                    'motivo'    => $motivo,
                    'painel'    => $painel,
                    'tenant_id' => $organizacao?->getKey(),
                ],
            );

            return $config;
        }

        Log::channel('tenancy')->debug(
            '[TelaBloqueio@getAuthDesignerConfig] Logo aplicada na tela de bloqueio | tenant: '.($organizacao?->getKey() ?? 'nenhum'),
            [
                'tenant_id'   => $organizacao?->getKey(),
                'tenant_slug' => $organizacao?->slug,
                'painel'      => $painel,
                'logo_escura' => filled($logos['escura']),
            ],
        );

        return new AuthDesignerConfig(
            position: $config->position,
            media: $logo,
            mediaSize: $config->mediaSize,
            blur: $config->blur,
            mediaAlt: $organizacao->nome ?? config('app.name'),
            showThemeSwitcher: $config->showThemeSwitcher,
            themePosition: $config->themePosition,
            // Logo é imagem: `isVideo` falso e sem mime de vídeo. O `FileUpload` do form
            // restringe a imagem com `->image()`.
            isVideo: false,
            mediaMimeType: null,
            renderHooks: $config->renderHooks,
        );
    }

    /**
     * A organização da sessão bloqueada — `null` em painel sem tenancy, sessão sem
     * tenant ou sessão adulterada. Um `find` por request: a resolução da clara, da
     * escura e a própria chamada do `getAuthDesignerConfig()` compartilham o resultado.
     *
     * A guarda de tipo não é cerimônia — `session()` devolve `mixed`, e `find()` com
     * array/Arrayable devolve uma COLEÇÃO em vez de um model. Sessão adulterada com
     * `tenant_corrente = [1, 2]` faria o resto do método tratar a coleção como
     * organização: `->urlDaLogo()` estouraria `BadMethodCallException` na tela de
     * bloqueio, que é justamente a tela que ninguém pode perder.
     */
    private function organizacaoResolvida(): ?Tenant
    {
        return once(function (): ?Tenant {
            if (Paineis::correnteOuPadrao()->getId() !== 'app') {
                return null;
            }

            /*
             * A CHAVE da organização, não a organização: quem grava a sessão é
             * `DefinirTenantDePermissoes`, com `$tenant?->getKey()`.
             */
            $sessao = session('tenant_corrente');
            $chave  = is_int($sessao) || is_string($sessao) ? $sessao : null;

            return blank($chave) ? null : Tenant::find($chave);
        });
    }

    /**
     * O item "Bloquear sessão" do menu do usuário, com posição própria.
     *
     * Substitui o que o pacote registra em `Lockscreen::boot()`
     * (`vendor/marjose123/filament-lockscreen/src/Lockscreen.php`), que **não** define `sort`.
     * Sem sort, `CanBeSorted::getSort()` devolve 0 e a view do menu — que agrupa por
     * `getSort() < 0` — joga o item para DEPOIS do alternador de tema, colado em "Sair". Com
     * `sort(-1)` ele entra no mesmo grupo do "Meu perfil" (`sort(-1)`), e o perfil continua em
     * primeiro porque a view faz `prepend` explícito dele.
     *
     * Quem chama isto tem de ser um `bootUsing()`, nunca o corpo de `panel()`: os plugins
     * bootam ANTES dos callbacks de boot (`Panel::boot()`) e, na normalização por `getName()`,
     * o último `lockSession` registrado é o que vence.
     *
     * `label` e rota são as do pacote — nenhuma string de UI nova nasce aqui. A `url` fica em
     * closure porque a rota só existe com o plugin ligado.
     */
    /**
     * Os mesmos botões sociais do login, abaixo do formulário da senha.
     *
     * Quem entrou por um provedor pode não ter senha local — e escolher viver sem uma. A tela
     * de bloqueio não pode ser a parede onde isso termina: a volta do provedor DESTRAVA a
     * sessão (`LoginSocialController::retorno()`). A view é a do login e renderiza VAZIA sem
     * provedor disponível, então a tela continua igual para quem só tem senha.
     */
    public function content(Schema $schema): Schema
    {
        return $schema->components([
            $this->getFormContentComponent(),
            View::make('filament.auth.botoes-sociais'),
        ]);
    }

    public static function itemDeMenu(string $panelId): Action
    {
        return Action::make('lockSession')
            ->label(fn (): string => __('filament-lockscreen::default.user_menu_title'))
            ->icon(Heroicon::OutlinedLockClosed)
            ->url(fn (): string => route("lockscreen.{$panelId}.lock-session"))
            ->postToUrl()
            ->sort(-1);
    }

    /**
     * Mesmas duas guardas do pacote — sessão não autenticada vai ao login, sessão não travada
     * volta ao painel —, mas saindo por exception em vez de `redirect()` solto.
     *
     * Até o 3.5 o `mount()` do pacote chamava `redirect()` **sem `return`**
     * (`vendor/marjose123/filament-lockscreen/src/Http/Livewire/LockerScreen.php`). Num
     * processo onde o Livewire já instalou o Redirector dele, esse objeto chega onde o Laravel
     * espera um código HTTP e o request morre em 500 — `ErrorException: Object of class
     * Livewire\...\Redirector could not be converted to int`. A URL `/{painel}/screen/lock`
     * fica nas mãos do usuário (favorito, histórico), então abrir a tela destravada não é
     * hipótese remota.
     *
     * A segunda guarda lê o VALOR da marca, não a existência da chave: o pacote destrava
     * gravando `false` (`vendor/marjose123/filament-lockscreen/src/Support/LockState.php:lockscreen:73`),
     * então depois do primeiro desbloqueio a chave existe para sempre e `has()` nunca mais
     * mandaria a sessão destravada de volta ao painel.
     *
     * Por último, o destino do desbloqueio quando nenhuma página foi guardada (a tela aberta
     * direto): a raiz do painel. Até o 3.5 o `redirect()->intended()` do pacote caía no default
     * `/` do Laravel — a página pública de boas-vindas, que é a "tela raiz" de que a wiki
     * `desbloqueio-volta-a-pagina` nasceu; o 3.6 já usa a raiz do painel, e a daqui continua
     * por ser a que a volta do provedor social lê na sessão. A página que a trava interceptou é guardada por
     * `App\Http\Middleware\BloquearSessaoComRetorno` e, presente, não é tocada aqui.
     */
    public function mount(): void
    {
        $panel = Paineis::correnteOuPadrao();

        // Painel sem `->login()` devolve `null` aqui: a raiz do painel entrega a decisão ao
        // middleware de autenticação dele (ADR-02 de `phpstan-nivel-8`).
        if (! Filament::auth()->check()) {
            $this->sairPara($panel->getLoginUrl() ?? url($panel->getPath()));
        }

        if (session('lockscreen') !== true) {
            $this->sairPara(url($panel->getPath()));
        }

        // Na sessão também, e não só na propriedade: a volta do provedor social lê a chave.
        if (! session()->has('url.intended')) {
            $raiz = $this->raizDoPainel();

            // Marca na sessão que este destino é a raiz calculada, não uma página: outra
            // montagem da tela (ou o envio) precisa saber disso para recalculá-la (RD-04).
            session()->put(self::RAIZ_GRAVADA, $raiz);
            redirect()->setIntendedUrl($raiz);
        }

        $this->destinoDoDesbloqueio = session('url.intended');
    }

    /**
     * O `authenticate()` do pacote, com o destino do `mount()` reposto antes de cada envio.
     *
     * O `intended()` do pacote CONSOME a página guardada: sem repor, o segundo envio no mesmo
     * componente (duplo clique) cairia na raiz — ou em `/`. E o logout forçado do rate limit
     * (`forceLogout: true` nos três painéis) não invalida a sessão: a página reposta sobraria para
     * o próximo login, de qualquer pessoa, por isso sai quando o envio termina deslogado (P-09).
     */
    public function authenticate(): Redirector|RedirectResponse|Application|null
    {
        // A chave da sessão vence: outra aba pode ter guardado uma página mais nova depois do
        // `mount()` (P-03), e é ela que a volta do provedor social também lê. A propriedade só
        // cobre a chave já consumida por um envio anterior (RD-03 do step 9).
        $this->destinoDoDesbloqueio = session('url.intended') ?? $this->destinoDoDesbloqueio;

        // A raiz que o próprio `mount()` gravou não é página: é recalculada no envio, porque a
        // organização da sessão pode ter deixado de ser acessível nesse meio-tempo (RD-04).
        if ($this->destinoDoDesbloqueio === null || $this->destinoDoDesbloqueio === session(self::RAIZ_GRAVADA)) {
            $this->destinoDoDesbloqueio = $this->raizDoPainel();
        }

        redirect()->setIntendedUrl($this->destinoDoDesbloqueio);

        $resposta = parent::authenticate();

        if (session('lockscreen') === false) {
            session()->forget(self::RAIZ_GRAVADA);
        }

        if (! Filament::auth()->check()) {
            session()->forget(['url.intended', self::RAIZ_GRAVADA]);
        }

        return $resposta;
    }

    /**
     * A raiz do painel da tela — no `/app`, a da organização em que a pessoa estava (a da sessão),
     * não a primeira da conta, que é o que `Panel::getUrl()` sem tenant escolhe (P-08), desde que
     * a pessoa ainda a acesse.
     */
    private function raizDoPainel(): string
    {
        $panel       = Paineis::correnteOuPadrao();
        $organizacao = $this->organizacaoResolvida();

        // A organização da sessão é a última visitada — a pessoa pode ter sido removida dela
        // enquanto a sessão estava travada (RD-04 do step 9). Sem acesso, a raiz que o painel
        // escolhe, que é sempre uma organização dela.
        $pessoa    = Filament::auth()->user();
        $acessivel = $organizacao instanceof Tenant
            && $pessoa instanceof User
            && $pessoa->canAccessTenant($organizacao);

        return ($acessivel ? $panel->getUrl($organizacao) : null) ?? Paineis::url($panel);
    }

    private function sairPara(string $url): never
    {
        throw new HttpResponseException(new RedirectResponse($url));
    }
}
