<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use lockscreen\FilamentLockscreen\Http\Middleware\Locker;

/**
 * O bloqueio de sessão do pacote, guardando a página que a trava interceptou.
 *
 * ## O que esta classe existe para consertar
 *
 * O `Locker` do `marjose123/filament-lockscreen` trava a sessão em dois ramos e nenhum guarda a
 * página que a trava interceptou; o desbloqueio termina em `redirect()->intended()` com a raiz do
 * painel como padrão (`vendor/marjose123/filament-lockscreen/src/Http/Livewire/LockerScreen.php:intended:127`):
 *
 * - por inatividade, não grava `url.intended` nenhuma
 *   (`vendor/marjose123/filament-lockscreen/src/Http/Middleware/Locker.php:LockState::lock:77`)
 *   — o desbloqueio cai na raiz do painel, não na página em que a pessoa estava (até o 3.5 caía
 *   em `/`, a página pública de boas-vindas);
 * - com a sessão já travada, grava `SafeIntendedUrl::from()`
 *   (`vendor/marjose123/filament-lockscreen/src/Http/Middleware/Locker.php:setIntendedUrl:62`), que
 *   é o `Referer` da mesma origem e, sem ele, a raiz do painel — a página anterior, não a pedida.
 *
 * A régua aqui é a do `Redirector::guest()` do Laravel, a do *intended* do login: a URL do GET
 * interceptado, com a query, desde que não espere JSON. Chamada Livewire nem chega a travar — o
 * pacote a passa adiante.
 *
 * ## Por que "o `$next` não foi chamado" decide
 *
 * Os dois únicos caminhos do `parent::handle()` que não passam a requisição adiante são os dois
 * redirects para a tela de bloqueio — e os dois só existem para GET, então `! $seguiu` já implica
 * GET. Detectar por aí independe do path configurado em `Lockscreen::setUrl()` e do painel — e
 * grava DEPOIS do pacote, que é o que sobrescreve o `Referer` do ramo da sessão já travada.
 *
 * Quem coloca esta classe no lugar da do pacote é o bind em `AppServiceProvider::register()`: o
 * plugin registra `Locker::class` no `authMiddleware` dos painéis e o pipeline o resolve pelo
 * container. Ver a wiki `desbloqueio-volta-a-pagina`.
 */
class BloquearSessaoComRetorno extends Locker
{
    public function handle(Request $request, Closure $next): mixed
    {
        $seguiu   = false;
        $guardada = $request->session()->get('url.intended');

        $resposta = parent::handle($request, function (Request $request) use ($next, &$seguiu): mixed {
            $seguiu = true;

            return $next($request);
        });

        if ($seguiu) {
            return $resposta;
        }

        /*
         * O pedido que espera JSON não é destino — mas o ramo da sessão já travada do pacote
         * grava o `Referer` (ou a raiz do painel) ANTES de devolver. Desfazer é
         * a única forma de "não trocar": a página guardada antes volta, ou a chave some.
         * Achado RD-01 (fw-revisor-diff) e CX-01 (Codex) do step 9.
         */
        if ($request->expectsJson()) {
            if ($guardada === null) {
                $request->session()->forget('url.intended');
            } else {
                $request->session()->put('url.intended', $guardada);
            }
        } else {
            redirect()->setIntendedUrl($request->fullUrl());

            Log::channel('autenticacao')->info(
                '[BloquearSessaoComRetorno@handle] Página de retorno guardada ao travar a sessão | painel: '.(filament()->getCurrentPanel()?->getId() ?? 'nenhum').' - caminho: /'.$request->path(),
                [
                    'painel'  => filament()->getCurrentPanel()?->getId(),
                    'caminho' => '/'.$request->path(),
                    'user_id' => $request->user()?->getAuthIdentifier(),
                ],
            );
        }

        return $resposta;
    }
}
