<?php

use App\Filament\Admin\Pages\ConfiguracoesDoKit;
use App\Filament\Admin\Resources\Users\Pages\ListUsers;
use App\Settings\ConfiguracoesDoKit as SettingsDoKit;
use App\Support\CorPrimaria;
use App\Support\CustomizadorDaInstalacao;
use Asignua\FilamentInfiniteScroll\InfiniteScrollRegistry;
use Database\Seeders\PapeisSeeder;
use Database\Seeders\ShieldPermissionsSeeder;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Support\Colors\Color;
use Filament\Tables\Table;
use HoceineEl\QuickActionDock\Enums\DockLayout;
use HoceineEl\QuickActionDock\Enums\DockStyle;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * A tela /admin/configuracoes-da-aplicacao — gravação, validação e autorização.
 *
 * IDs de CT em `wikis/specs/feat/settings-do-kit/settings-do-kit/04-casos-de-teste.md`.
 *
 * Teste de COMPONENTE, não de navegador: validação, gravação, autorização na tela
 * e notificação são Livewire e rodam em milissegundos. O que sobrou para o
 * navegador está em `tests/Browser/ConfiguracoesDoKitTest.php`, e é só o que só
 * ele prova — a troca de aba e o erro num campo de aba não-ativa.
 */
beforeEach(function (): void {
    $this->seed([ShieldPermissionsSeeder::class, PapeisSeeder::class]);

    Filament::setCurrentPanel('admin');
});

/**
 * CT-08 — o formulário grava as quatro famílias de campo de uma vez.
 *
 * É a gravação por componente que a regra do par exige (*uma tela aberta não é
 * uma tela que grava*): o `GET` da tela pode ficar verde com o `save()` quebrado,
 * e foi assim que `Select::make('roles')` derrubou o salvamento de usuários com a
 * listagem verde.
 *
 * Um `Quando` só, e é um salvamento único de propósito — preencher e salvar é uma
 * ação. As asserções afirmam o GRUPO `kit`, não só o valor: gravar no grupo errado
 * deixaria a tela funcionando e o alinhamento do boot sem achar nada.
 *
 * Os tipos são asseridos com `toBe`: `"25"` e `"true"` como string satisfazem
 * comparação frouxa e quebram `defaultPaginationPageOption()` e todo `===`.
 */
it('grava as quatro familias de campo pelo formulario', function (): void {
    $this->actingAs(usuarioDoKit('admin'));

    Livewire::test(ConfiguracoesDoKit::class)
        ->fillForm([
            'nome_da_aplicacao'       => 'Projeto Novo',
            'cor_primaria'            => 'Emerald',
            'cor_primaria_hex'        => '#7c3aed',
            'mail_from_address'       => 'contato@exemplo.test',
            'paginacao_padrao'        => 25,
            'hub_de_navegacao'        => true,
            'rotulo_da_organizacao'   => 'Empresa',
            'rotulo_das_organizacoes' => 'Empresas',
        ])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified();

    expect(configuracaoGravada('nome_da_aplicacao'))->toBe('Projeto Novo')
        ->and(configuracaoGravada('cor_primaria'))->toBe('Emerald')
        ->and(configuracaoGravada('cor_primaria_hex'))->toBe('#7c3aed')
        ->and(configuracaoGravada('mail_from_address'))->toBe('contato@exemplo.test')
        ->and(configuracaoGravada('paginacao_padrao'))->toBe(25)
        ->and(configuracaoGravada('hub_de_navegacao'))->toBeTrue()
        ->and(configuracaoGravada('rotulo_das_organizacoes'))->toBe('Empresas');
})->group('kit');

/**
 * CT-09 — campo fora do domínio é recusado e nada é gravado.
 *
 * Cada partição inválida numa linha própria: combinadas, a primeira validação a
 * disparar mascararia as demais e o caso provaria menos do que aparenta.
 *
 * `0` e `101` são borda−1 e borda+1 de `[1, 100]`; a borda em si é exercitada em
 * `DefaultsDeTabelaTest`.
 *
 * O `Então` afirma o **não-efeito** no banco, não só o erro de formulário: uma
 * implementação que gravasse e depois validasse passaria só com a asserção de
 * erro.
 */
it('recusa campo fora do dominio sem gravar nada', function (string $campo, mixed $valor, string $regra): void {
    $this->actingAs(usuarioDoKit('admin'));

    gravarConfiguracao('nome_da_aplicacao', 'Antes');

    Livewire::test(ConfiguracoesDoKit::class)
        ->fillForm([$campo => $valor])
        ->call('save')
        ->assertHasFormErrors([$campo => $regra]);

    expect(configuracaoGravada('nome_da_aplicacao'))->toBe('Antes');
})->with([
    'nome obrigatório ausente'   => ['nome_da_aplicacao', '', 'required'],
    'remetente sem formato'      => ['mail_from_address', 'nao-e-email', 'email'],
    'paginação abaixo do mínimo' => ['paginacao_padrao', 0, 'min'],
    'paginação acima do máximo'  => ['paginacao_padrao', 101, 'max'],
])->group('kit');

/**
 * CT-10 — o arquivo enviado fica no disco público e visível sem sessão.
 *
 * O oráculo é a **visibilidade no disco**, não a existência do arquivo: o default
 * do Filament é `private`, e um favicon privado existe no disco e responde 403 no
 * `<head>` de toda página. "O arquivo existe" não pega isso.
 *
 * Favicon e logo aparecem ANTES de haver sessão, na tela de login — é a razão pela
 * qual `.ai/rules/models.md` manda `->disk('public')` explícito para avatar e logo.
 */
it('envia o favicon para o disco publico com visibilidade publica', function (): void {
    Storage::fake('public');

    $this->actingAs(usuarioDoKit('admin'));

    Livewire::test(ConfiguracoesDoKit::class)
        ->fillForm([
            'favicon' => UploadedFile::fake()->image('favicon.png'),
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $caminho = configuracaoGravada('favicon');

    expect($caminho)->toBeString()
        ->and(Storage::disk('public')->exists($caminho))->toBeTrue()
        ->and(Storage::disk('public')->getVisibility($caminho))->toBe('public');
})->group('kit');

/**
 * CT-13 — o administrador geral abre e grava sem nenhuma permissão atribuída.
 *
 * `master_global` não tem permission nenhuma no banco de propósito: ele entra pelo
 * `Gate::before` do `KitServiceProvider`. Uma implementação que exigisse a
 * permission na tabela trancaria justamente quem tem mais acesso.
 */
it('deixa o administrador geral abrir e gravar sem permissao atribuida', function (): void {
    $this->actingAs(usuarioDoKit('master_global'));

    Livewire::test(ConfiguracoesDoKit::class)
        ->fillForm(['nome_da_aplicacao' => 'Pelo geral'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(configuracaoGravada('nome_da_aplicacao'))->toBe('Pelo geral');
})->group('kit');

/**
 * CT-14 — quem tem a permissão vê o item no menu do painel.
 *
 * Asserção de APOIO, e declarada como tal: no Filament uma Page descoberta com
 * `canAccess()` verdadeiro entra na navegação por default, então este caso mata
 * só o `shouldRegisterNavigation()` sobrescrito errado. Custa um `assertSee` e
 * ficou por isso.
 */
it('mostra a tela de configuracoes no painel de quem tem a permissao', function (): void {
    $this->actingAs(usuarioDoKit('admin'));

    $this->get('/admin')
        ->assertOk()
        ->assertSee('Configurações da aplicação');
})->group('kit');

/**
 * CT-15 — quem não tem a permissão não abre a tela.
 *
 * A persona "administrador sem a permissão" é a discriminante: as outras duas
 * passariam numa implementação que conferisse o PAPEL em vez da permission.
 *
 * A coluna "gravar" da matriz **não** é exercitada aqui, e isso é decisão
 * registrada, não esquecimento: com uma permissão só governando as duas ações
 * (ADR-04), o `mount()` aborta em `canAccess()` antes de `save()` existir, e
 * `canEdit()` fixo em `true` é inobservável por qualquer cenário. Foi a rodada 2
 * da revisão adversarial que mostrou isso — a rodada 1 tinha criado um CT-33 que
 * não matava mutante nenhum.
 */
it('recusa a tela de configuracoes a quem nao tem a permissao', function (string $persona): void {
    $usuario = match ($persona) {
        'panel_user' => usuarioDoKit('panel_user'),
        'sem papel'  => usuarioCom(null),
        // A persona discriminante: tem o papel, não tem a permission.
        'admin sem a permissão' => tap(usuarioDoKit('admin'), function (): void {
            Role::findByName('admin')->revokePermissionTo('View:ConfiguracoesDoKit');

            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }),
    };

    $this->actingAs($usuario);

    Livewire::test(ConfiguracoesDoKit::class)->assertForbidden();
})->with([
    'usuário comum do negócio' => 'panel_user',
    'sem papel nenhum'         => 'sem papel',
    'admin sem a permissão'    => 'admin sem a permissão',
])->group('kit');

/**
 * CT-16 — os seeders do kit entregam a permissão ao administrador e a mais ninguém.
 *
 * RQ-15 pede que a permissão seja padrão "desde o início do starter-kit", isto é,
 * sem passo manual. O que prova isso é que `PapeisSeeder` **não precisou de
 * edição**: a matriz do painel `admin` já a inclui, porque a Page é descoberta em
 * `app/Filament/Admin/Pages` e `config('filament-shield.tabs.pages')` é `true`.
 *
 * `master_global` sem permission nenhuma é invariante do kit, repetida aqui porque
 * é a asserção que impede o conserto errado ("acrescentar a permission a ele") de
 * passar.
 */
it('entrega a permissao de configuracoes ao papel admin e a mais ninguem', function (): void {
    expect(Permission::query()->where('name', 'View:ConfiguracoesDoKit')->exists())->toBeTrue();

    $tem = fn (string $papel): bool => Role::findByName($papel)
        ->permissions
        ->pluck('name')
        ->contains('View:ConfiguracoesDoKit');

    expect($tem('admin'))->toBeTrue()
        ->and($tem('infra'))->toBeFalse()
        ->and($tem('panel_user'))->toBeFalse()
        ->and(Role::findByName('master_global')->permissions)->toHaveCount(0);
})->group('kit');

/**
 * CT-36 — a cor escolhida no formulário chega à paleta resolvida.
 *
 * Achado da rodada 2 da revisão adversarial. A primeira versão deste caso afirmava
 * o CONJUNTO de opções do campo, e as duas formas de escrever isso são ruins:
 * derivar a lista esperada da constante é tautologia, e fixar "16" é número
 * mágico. Pior, nenhuma das duas pega o defeito de verdade — uma opção com chave
 * em slug (`emerald` em vez de `Emerald`) grava, e `CorPrimaria` cai em paleta
 * vazia sem erro nenhum, porque a guarda de nome inválido existe justamente para
 * não derrubar o painel.
 *
 * Então o oráculo é comportamental: escolher, salvar, alinhar e conferir a paleta.
 * A cadeia com `CorPrimariaTest` ("só oferece cores que existem de verdade na
 * paleta do Filament") é o que entrega RQ-06 sem oferecer as constantes de
 * `Color` que não são cor.
 */
it('leva a cor escolhida no formulario para a paleta resolvida', function (): void {
    $this->actingAs(usuarioDoKit('admin'));

    $cor = CustomizadorDaInstalacao::CORES[3];

    Livewire::test(ConfiguracoesDoKit::class)
        ->fillForm(['cor_primaria' => $cor])
        ->call('save')
        ->assertHasNoFormErrors();

    app()->forgetInstance(SettingsDoKit::class);
    alinharConfiguracoesDoKit();

    expect(CorPrimaria::paleta())->toBe(['primary' => constant(Color::class.'::'.$cor)]);
})->group('kit');

/*
|--------------------------------------------------------------------------
| A senha de SMTP não sai da instalação — nem para quem pode editá-la
|--------------------------------------------------------------------------
| Estes três casos fecham o achado QA-02 do `06-relatorio-qa.md`, que era
| Blocker: a senha decifrada ia para `$this->data`, propriedade pública da
| Page, e o Livewire a serializava no `wire:snapshot` do HTML. Resposta 200,
| senha em claro no corpo, sem clique em "revelar".
|
| O roteiro do `05` prometia por escrito "nunca em claro no HTML inicial" e a
| linha ficou em branco — era ela que teria pegado. Está escrita agora.
|
| O par importa: provar que o segredo NÃO aparece, sozinho, ficaria verde
| também se a senha tivesse sido apagada. Por isso o terceiro caso prova que
| ela sobrevive a um salvamento que não a tocou.
*/
it('nao serializa a senha de smtp no html da tela', function (): void {
    $settings                = app(SettingsDoKit::class);
    $settings->mail_mailer   = 'smtp';
    $settings->mail_password = 'SENHA-SUPER-SECRETA-42';
    $settings->save();

    $this->actingAs(usuarioDoKit('admin'));

    $resposta = $this->get('/admin/configuracoes-da-aplicacao');

    $resposta->assertOk();

    // `assertDontSee` com `escape: false` porque o snapshot do Livewire chega
    // com as aspas escapadas como `&quot;` — procurar a string crua acharia
    // nada mesmo com o vazamento presente, e o caso passaria por engano.
    expect($resposta->getContent())->not->toContain('SENHA-SUPER-SECRETA-42');
});

it('nao entrega a senha de smtp no estado do formulario', function (): void {
    $settings                = app(SettingsDoKit::class);
    $settings->mail_mailer   = 'smtp';
    $settings->mail_password = 'SENHA-SUPER-SECRETA-42';
    $settings->save();

    $this->actingAs(usuarioDoKit('admin'));

    $tela = Livewire::test(ConfiguracoesDoKit::class);

    $tela
        ->assertFormFieldExists(chaveDoCampo($tela, 'mail_password'))
        ->assertSchemaStateSet(['mail_password' => null]);
});

it('mantem a senha guardada quando o campo fica em branco', function (): void {
    $settings                  = app(SettingsDoKit::class);
    $settings->mail_mailer     = 'smtp';
    $settings->mail_host       = 'smtp.exemplo.test';
    $settings->mail_password   = 'SENHA-SUPER-SECRETA-42';
    $settings->save();

    $this->actingAs(usuarioDoKit('admin'));

    Livewire::test(ConfiguracoesDoKit::class)
        ->fillForm(['nome_da_aplicacao' => 'Outro Nome'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(app(SettingsDoKit::class)->mail_password)->toBe('SENHA-SUPER-SECRETA-42')
        ->and(configuracaoGravada('nome_da_aplicacao'))->toBe('Outro Nome');
});

/**
 * O TERCEIRO caso do par de segredo — e o que faltava para o par valer.
 *
 * `.ai/rules/pages.md` pede dois: o segredo não aparece no HTML, e ele sobrevive a um
 * salvamento que não o tocou. Os dois acima afirmam o que NÃO acontece, e por isso os dois
 * passam com um `->dehydrated()` que devolve `false` para sempre — em que a senha simplesmente
 * **não pode ser gravada pela tela**.
 *
 * Foi o que aconteceu: a closure era `fn (?string $estado)`, e o Filament resolve dependência de
 * closure por NOME (`vendor/filament/schemas/src/Components/Component.php:114-125`). Nome
 * desconhecido com tipo escalar não resolve para nada
 * (`vendor/filament/support/src/Concerns/EvaluatesClosures.php:143-160`), então a closure recebia
 * `null`, `filled(null)` era `false`, e a chave nunca chegava ao `save()`. A senha de SMTP foi
 * impossível de configurar pela tela, em silêncio, desde a v0.19.0 — e as duas asserções de
 * cima ficaram verdes o tempo todo.
 *
 * A lição é sobre a FORMA do par: dois casos que afirmam ausência não fazem um par. O
 * contrapeso de "não grava quando em branco" é "grava quando preenchido", e é este.
 */
it('grava a senha de smtp quando o campo e preenchido', function (): void {
    $this->actingAs(usuarioDoKit('admin'));

    Livewire::test(ConfiguracoesDoKit::class)
        ->fillForm([
            'mail_mailer'   => 'smtp',
            'mail_host'     => 'smtp.exemplo.test',
            'mail_password' => 'SENHA-NOVA-42',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    app()->forgetInstance(SettingsDoKit::class);

    expect(app(SettingsDoKit::class)->mail_password)->toBe('SENHA-NOVA-42')
        // E cifrada na tabela, que é a outra metade da promessa do campo.
        ->and((string) configuracaoGravada('mail_password'))->not->toContain('SENHA-NOVA-42');
});

/*
|--------------------------------------------------------------------------
| Valor legítimo fora do domínio do campo não trava a tela
|--------------------------------------------------------------------------
| Fecha o achado QA-01 do `06-relatorio-qa.md` (Major): `Select` acrescenta
| um `Rule::in()` das próprias opções sozinho, então um valor gravado que a
| tela não oferece reprovava o formulário INTEIRO — nem o nome da aplicação
| gravava. E o valor não era inválido: `config/mail.php` tem 9 transportes e
| a tela oferece 3; `Color` tem 26 cores e a lista do kit tem 16.
|
| O dataset é a tabela do achado. Cada linha grava um valor fora do domínio
| direto no settings (como o `.env` faria), abre a tela e muda OUTRO campo.
| O oráculo é duplo de propósito: o outro campo gravou **e** o valor de fora
| sobreviveu. Sem a segunda metade, "normalizar para o default" passaria —
| e normalizar em silêncio é perda de dado, não validação.
*/
it('grava a tela mesmo com valor configurado fora da lista oferecida', function (string $campo, mixed $valorDeFora): void {
    $settings         = app(SettingsDoKit::class);
    $settings->$campo = $valorDeFora;
    $settings->save();

    $this->actingAs(usuarioDoKit('admin'));

    Livewire::test(ConfiguracoesDoKit::class)
        ->fillForm(['nome_da_aplicacao' => 'Gravou Mesmo Assim'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(configuracaoGravada('nome_da_aplicacao'))->toBe('Gravou Mesmo Assim')
        ->and(app(SettingsDoKit::class)->$campo)->toBe($valorDeFora);
})->with([
    // 6 dos 9 mailers de config/mail.php ficam fora da lista de 3 da tela.
    'transporte real fora da lista'   => ['mail_mailer', 'ses'],
    // 10 cores reais de Color ficam fora das 16 do kit.
    'cor real fora da lista do kit'   => ['cor_primaria', 'Green'],
    // NumeroDoEnv::positivo() não tem teto, então 500 é estado alcançável.
    'paginacao acima do teto da tela' => ['paginacao_padrao', 500],
]);

it('oferece o valor configurado como opcao, marcado, quando ele esta fora da lista', function (): void {
    $settings              = app(SettingsDoKit::class);
    $settings->mail_mailer = 'ses';
    $settings->save();

    $this->actingAs(usuarioDoKit('admin'));

    // A marca importa: sem ela o valor de fora fica indistinguível de uma opção
    // que o kit recomenda, e a lista curta perde a função de guiar a escolha.
    carregarAba(Livewire::test(ConfiguracoesDoKit::class), 'email')->refresh()
        ->assertSee('ses — configurado no .env');
});

/*
|--------------------------------------------------------------------------
| R3 — a URL da tela reflete o nome que ela exibe no menu
|--------------------------------------------------------------------------
| A tela sempre se chamou "Configurações da aplicação" no menu e no título, mas o Filament deriva
| o slug do NOME DA CLASSE e a URL ficou `configuracoes-do-kit`. O `$slug` corrige a URL sem
| renomear a classe (que arrastaria o Settings homônimo, o listener de auditoria e a permissão
| já gravada). Wiki `feat/login-unificado-telas-externas`, ADR-03.
*/

it('[CT-48] a tela de configuracoes responde na URL nova, e e a URL que o Filament gera para ela', function (): void {
    $this->actingAs(usuarioDoKit('admin'));

    $this->get('/admin/configuracoes-da-aplicacao')
        ->assertOk()
        ->assertSeeLivewire(ConfiguracoesDoKit::class);

    expect(ConfiguracoesDoKit::getUrl(panel: 'admin'))->toEndWith('/admin/configuracoes-da-aplicacao');
});

it('[CT-49] o slug antigo redireciona para o novo e nunca serve a tela', function (bool $autenticado, bool $chegaNaTela): void {
    if ($autenticado) {
        $this->actingAs(usuarioDoKit('admin'));
    }

    $resposta = $this->get('/admin/configuracoes-do-kit');

    // 301: o endereço não volta atrás. O redirect vive fora do grupo do painel, então vale
    // igual para anônimo — sem ele, o anônimo tomaria 404 antes de chegar ao login.
    expect($resposta->getStatusCode())->toBe(301);
    $resposta->assertRedirect('/admin/configuracoes-da-aplicacao');

    $seguida = $this->followingRedirects()->get('/admin/configuracoes-do-kit')->assertOk();

    $chegaNaTela
        ? $seguida->assertSeeLivewire(ConfiguracoesDoKit::class)
        : $seguida->assertDontSeeLivewire(ConfiguracoesDoKit::class);
})->with([
    'pessoa admin autenticada' => [true, true],
    'visitante anônimo'        => [false, false],
]);

/**
 * CT-50 — todo campo de texto livre da tela recusa o autopreenchimento do navegador.
 *
 * ## O sintoma que originou o caso
 *
 * O `ColorPicker` "Cor primária livre" oferecia um **e-mail salvo** do Google ao receber foco.
 * O Chrome trata qualquer `<input type="text">` sem `autocomplete` como candidato ao seu
 * heurístico de autopreenchimento, e o rótulo do campo não é levado em conta.
 *
 * ## Por que o caso cobra a TELA inteira, e não o campo que foi reportado
 *
 * Porque o sintoma cosmético não é o pior efeito. Esta tela guarda `mail_password`,
 * `mail_username`, a chave secreta do anti-robô e os `client_secret` do login social — e neles
 * o gerenciador do navegador oferece a **credencial pessoal de quem administra**. Um caso que
 * afirmasse só o campo reportado ficaria verde com os outros dezesseis abertos, e o próximo
 * campo nasceria sem o atributo.
 *
 * ## Por que `new-password` nos campos de senha
 *
 * `autocomplete="off"` é **respeitado para o heurístico** de endereço e e-mail, e largamente
 * **ignorado pelos gerenciadores de senha** — a recusa que eles honram é `new-password`.
 * Aplicar `off` num campo de senha seria guarda que não guarda.
 */
it('[CT-50] todo campo de texto livre das configuracoes recusa o autopreenchimento', function (): void {
    $fonte = (string) file_get_contents(base_path('app/Filament/Admin/Pages/ConfiguracoesDoKit.php'));

    // Um bloco por campo: da declaração até a vírgula que a fecha no schema.
    preg_match_all('~(?:TextInput|ColorPicker)::make\((.+?)\)(.*?)\n\n~s', $fonte, $campos, PREG_SET_ORDER);

    expect($campos)->not->toBe([], 'a varredura não achou campo nenhum — o arquivo mudou de forma e este caso parou de medir');

    $semGuarda   = [];
    $senhaComOff = [];

    foreach ($campos as [, $nome, $corpo]) {
        if (! str_contains($corpo, 'autocomplete')) {
            $semGuarda[] = trim($nome);

            continue;
        }

        // Campo de senha exige `new-password`: `off` não segura gerenciador de senha.
        if (str_contains($corpo, '->password()') && ! str_contains($corpo, "'new-password'")) {
            $senhaComOff[] = trim($nome);
        }
    }

    expect($semGuarda)->toBe([], 'estes campos da tela de configurações não recusam o autopreenchimento do navegador: '
        .'o Chrome oferece neles o que tiver salvo, inclusive e-mail e senha pessoais de quem administra');

    expect($senhaComOff)->toBe([], 'estes campos são `->password()` e não usam `autocomplete="new-password"`: '
        .'gerenciador de senha ignora `off`, então a guarda não guarda');
})->group('kit');

it('[CT-08] o administrador grava painéis, layout e estilo padrão do dock', function (array $paineis): void {
    gravarConfiguracao('dock_paineis', ['admin']);
    gravarConfiguracao('dock_layout', 'speed-dial');
    gravarConfiguracao('dock_estilo', 'native');
    app()->forgetInstance(SettingsDoKit::class);
    $this->actingAs(usuarioDoKit('admin'));

    Livewire::test(ConfiguracoesDoKit::class)
        ->fillForm(['dock_paineis' => $paineis, 'dock_layout' => 'bar', 'dock_estilo' => 'outline'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(configuracaoGravada('dock_paineis'))->toBe($paineis)
        ->and(configuracaoGravada('dock_layout'))->toBe('bar')
        ->and(configuracaoGravada('dock_estilo'))->toBe('outline');
})->with([
    'dois painéis'  => [['app', 'infra']],
    'nenhum painel' => [[]],
])->group('kit');

it('[CT-09] valor fora do domínio é recusado no campo e nada é gravado', function (string $campo, mixed $valor): void {
    gravarConfiguracao('dock_paineis', ['app']);
    gravarConfiguracao('dock_layout', 'bar');
    gravarConfiguracao('dock_estilo', 'outline');
    app()->forgetInstance(SettingsDoKit::class);
    $this->actingAs(usuarioDoKit('admin'));

    Livewire::test(ConfiguracoesDoKit::class)
        ->set('data.'.$campo, $valor)
        ->call('save')
        ->assertHasFormErrors([$campo === 'dock_paineis' && is_array($valor) ? 'dock_paineis.0' : $campo]);

    expect(configuracaoGravada('dock_paineis'))->toBe(['app'])
        ->and(configuracaoGravada('dock_layout'))->toBe('bar')
        ->and(configuracaoGravada('dock_estilo'))->toBe('outline');
})->with([
    'painel inexistente'  => ['dock_paineis', ['financeiro']],
    'painéis como texto'  => ['dock_paineis', 'app'],
    'layout fora do enum' => ['dock_layout', 'xpto'],
    'layout como lista'   => ['dock_layout', ['speed-dial']],
    'estilo fora do enum' => ['dock_estilo', 'xpto'],
])->group('kit');

it('[CT-57] todo layout e todo estilo do pacote gravam na tela de configurações', function (string $campo, string $valor, string $anterior): void {
    gravarConfiguracao($campo, $anterior);
    app()->forgetInstance(SettingsDoKit::class);
    $this->actingAs(usuarioDoKit('admin'));

    $tela = Livewire::test(ConfiguracoesDoKit::class);

    $tela
        ->assertFormFieldExists(chaveDoCampo($tela, $campo), function (Select $field) use ($valor): bool {
            return array_key_exists($valor, $field->getOptions());
        })
        ->fillForm([$campo => $valor])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(configuracaoGravada($campo))->toBe($valor);
})->with([
    // vendor/hoceineel/filament-quick-action-dock/src/Enums/DockLayout.php:SpeedDial:9-10; vendor/hoceineel/filament-quick-action-dock/src/Enums/DockStyle.php:Native:9-12.
    ...collect(DockLayout::cases())->mapWithKeys(fn (DockLayout $layout): array => [
        'layout '.$layout->value => ['dock_layout', $layout->value, $layout === DockLayout::Bar ? 'speed-dial' : 'bar'],
    ])->all(),
    ...collect(DockStyle::cases())->mapWithKeys(fn (DockStyle $style): array => [
        'estilo '.$style->value => ['dock_estilo', $style->value, $style === DockStyle::Native ? 'outline' : 'native'],
    ])->all(),
])->group('kit');

it('[CT-12] mostra paginacao ao abrir com carregamento ilegível gravado', function (): void {
    gravarConfiguracao('tabela_carregamento', 'xpto');
    $this->actingAs(usuarioDoKit('admin'));

    Livewire::test(ConfiguracoesDoKit::class)
        ->assertSchemaStateSet(['tabela_carregamento' => 'paginacao']);
})->group('kit');

it('[CT-13] grava os três interruptores e os alinha aos consumidores', function (): void {
    gravarConfiguracao('tabela_carregamento', 'paginacao');
    gravarConfiguracao('visoes_de_tabela', false);
    gravarConfiguracao('visoes_de_tabela_compartilhadas', false);
    $this->actingAs(usuarioDoKit('admin'));

    Livewire::test(ConfiguracoesDoKit::class)
        ->fillForm(['tabela_carregamento' => 'botao', 'visoes_de_tabela' => true])
        ->fillForm(['visoes_de_tabela_compartilhadas' => true])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(configuracaoGravada('tabela_carregamento'))->toBe('botao');
    expect(configuracaoGravada('visoes_de_tabela'))->toBeTrue();
    expect(configuracaoGravada('visoes_de_tabela_compartilhadas'))->toBeTrue();

    alinharConfiguracoesDoKit();

    expect(config('kit.tabelas.carregamento'))->toBe('botao');
    expect(config('kit.tabelas.visoes_salvas'))->toBeTrue();
    expect(config('remember-table.allow_public_views'))->toBeTrue();
})->group('kit');

it('[CT-14] recusa carregamento fora do vocabulário sem gravar os interruptores', function (mixed $valor): void {
    gravarConfiguracao('tabela_carregamento', 'rolagem');
    gravarConfiguracao('visoes_de_tabela', false);
    $this->actingAs(usuarioDoKit('admin'));

    Livewire::test(ConfiguracoesDoKit::class)
        ->set('data.tabela_carregamento', $valor)
        ->set('data.visoes_de_tabela', true)
        ->call('save')
        ->assertHasFormErrors(['tabela_carregamento']);

    expect(configuracaoGravada('tabela_carregamento'))->toBe('rolagem');
    expect(configuracaoGravada('visoes_de_tabela'))->toBeFalse();
})->with([
    '"xpto" | fora do vocabulário' => ['xpto'],
    '"scroll" | valor do pacote'   => ['scroll'],
    '["rolagem"] | tipo errado'    => [['rolagem']],
])->group('kit');

it('[CT-15] desligar as visões grava também o compartilhamento desligado', function (): void {
    gravarConfiguracao('tabela_carregamento', 'rolagem');
    gravarConfiguracao('visoes_de_tabela', true);
    gravarConfiguracao('visoes_de_tabela_compartilhadas', true);
    $this->actingAs(usuarioDoKit('admin'));

    Livewire::test(ConfiguracoesDoKit::class)
        ->fillForm(['visoes_de_tabela' => false])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(configuracaoGravada('visoes_de_tabela'))->toBeFalse();
    expect(configuracaoGravada('visoes_de_tabela_compartilhadas'))->toBeFalse();
    expect(configuracaoGravada('tabela_carregamento'))->toBe('rolagem');
})->group('kit');

it('[CT-16] cada interruptor gravado muda o consumidor no mesmo processo', function (string $propriedade, mixed $antes, mixed $depois, mixed $efeitoAntes, mixed $efeitoDepois): void {
    $this->actingAs(usuarioDoKit('admin', 'ana@example.com'));
    concederVisoesDeTabela('admin');
    gravarConfiguracao('visoes_de_tabela', true);
    gravarConfiguracao($propriedade, $antes);
    alinharConfiguracoesDoKit();
    noPainelBootado('admin');

    $observarConsumidor = function (mixed $esperado) use ($propriedade): void {
        if ($propriedade === 'tabela_carregamento') {
            $tabela   = Table::make(new ListUsers);
            $continuo = app(InfiniteScrollRegistry::class)->get($tabela);

            expect($continuo?->mode->value)->toBe($esperado);

            return;
        }

        $listagem = Livewire::test(ListUsers::class);

        if ($propriedade === 'visoes_de_tabela') {
            $esperado ? $listagem->assertSee('Visões') : $listagem->assertDontSee('Visões');
            expect($listagem->instance()->getTableViewActions() !== [])->toBe($esperado);

            return;
        }

        $listagem->mountAction('saveTableView');
        $esperado
            ? $listagem->assertSchemaComponentVisible('is_public', 'mountedActionSchema0', 'form')
            : $listagem->assertSchemaComponentHidden('is_public', 'mountedActionSchema0', 'form');
    };

    $observarConsumidor($efeitoAntes);

    gravarConfiguracao($propriedade, $depois);
    alinharConfiguracoesDoKit();

    $observarConsumidor($efeitoDepois);
})->with([
    'tabela_carregamento | paginacao | rolagem | a tabela de /admin/users | sem carregamento contínuo | carregamento contínuo em Scroll'                                    => ['tabela_carregamento', 'paginacao', 'rolagem', null, 'scroll'],
    'tabela_carregamento | rolagem | paginacao | a tabela de /admin/users | carregamento contínuo em Scroll | sem carregamento contínuo'                                    => ['tabela_carregamento', 'rolagem', 'paginacao', 'scroll', null],
    'tabela_carregamento | botao | rolagem | a tabela de /admin/users | carregamento contínuo em Button | carregamento contínuo em Scroll'                                  => ['tabela_carregamento', 'botao', 'rolagem', 'button', 'scroll'],
    'visoes_de_tabela | false | true | a listagem /admin/users da Ana (com permissão) | sem o botão Visões | o botão Visões'                                                => ['visoes_de_tabela', false, true, false, true],
    'visoes_de_tabela_compartilhadas | false | true | o formulário de saveTableView (visões ligadas) | sem o campo Compartilhar com todos | o campo Compartilhar com todos' => ['visoes_de_tabela_compartilhadas', false, true, false, true],
])->group('kit');

it('[CT-58] o compartilhamento acompanha as visões no formulário sem salvar', function (bool $antes, bool $depois): void {
    $this->actingAs(usuarioDoKit('admin'));

    $tela = Livewire::test(ConfiguracoesDoKit::class)
        ->fillForm(['visoes_de_tabela' => $antes])
        ->fillForm(['visoes_de_tabela' => $depois]);

    $depois
        ? $tela->assertSchemaComponentVisible(chaveDoCampo($tela, 'visoes_de_tabela_compartilhadas'), 'form')
        : $tela->assertSchemaComponentHidden(chaveDoCampo($tela, 'visoes_de_tabela_compartilhadas'), 'form');
})->with([
    'desligadas | liga | visível' => [false, true],
    'ligadas | desliga | oculto'  => [true, false],
])->group('kit');

it('[CT-60] a aba Tabelas oferece os rótulos combinados e explica que desligar não apaga', function (string $valor, string $rotulo): void {
    $this->actingAs(usuarioDoKit('admin'));

    $tela = Livewire::test(ConfiguracoesDoKit::class);

    carregarAba($tela, 'tabelas')->refresh()
        ->assertSee('Tabelas')
        ->assertSee('Desligar esconde as visões sem apagá-las')
        ->assertFormFieldExists(chaveDoCampo($tela, 'tabela_carregamento'), function (Select $campo) use ($valor, $rotulo): bool {
            expect($campo->getOptions()[$valor] ?? null)->toBe($rotulo);

            return true;
        });
})->with([
    'paginacao | Paginação — as páginas numeradas de hoje'                  => ['paginacao', 'Paginação — as páginas numeradas de hoje'],
    'rolagem | Rolagem infinita — o próximo bloco carrega ao chegar ao fim' => ['rolagem', 'Rolagem infinita — o próximo bloco carrega ao chegar ao fim'],
    'botao | Botão "Carregar mais" — o próximo bloco carrega no clique'     => ['botao', 'Botão "Carregar mais" — o próximo bloco carrega no clique'],
])->group('kit');

it('[CT-76] salvar outro campo regrava paginacao quando o carregamento gravado é ilegível', function (): void {
    gravarConfiguracao('tabela_carregamento', 'xpto');
    $this->actingAs(usuarioDoKit('admin'));

    Livewire::test(ConfiguracoesDoKit::class)
        ->fillForm(['nome_da_aplicacao' => 'Projeto Novo'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(configuracaoGravada('nome_da_aplicacao'))->toBe('Projeto Novo');
    expect(configuracaoGravada('tabela_carregamento'))->toBe('paginacao');
})->group('kit');
