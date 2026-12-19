<?php

namespace App\Ai\Guardrails;

use Closure;
use Laravel\Ai\PendingStep;

/**
 * O lado de pipeline de uma `GuardaDeEntrada`: o passo segue intocado, porque a mensagem já foi
 * julgada antes da execução começar.
 */
trait RepassaOPasso
{
    public function handle(PendingStep $passo, Closure $next): mixed
    {
        return $next($passo);
    }
}
