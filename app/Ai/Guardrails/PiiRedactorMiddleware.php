<?php

namespace App\Ai\Guardrails;

use Illuminate\Support\Facades\Log;
use Laravel\Ai\Contracts\Agent;

/**
 * Guardrail `pii_redactor` — 3ª camada: redige PII do prompt ANTES do provider. Nunca
 * bloqueia; apenas sanitiza e loga (o context do log jamais carrega o dado em claro).
 *
 * O texto devolvido é o que o `AgenteBase` repassa ao SDK, e por isso também o que a memória
 * de conversa grava: a PII não chega nem ao provider nem a `agent_conversation_messages`.
 */
final class PiiRedactorMiddleware implements GuardaDeEntrada
{
    use RepassaOPasso;

    public function __construct(private PiiRedactor $redactor) {}

    public function inspecionar(string $prompt, Agent $agente): string
    {
        $redigido = $this->redactor->redigir($prompt);

        if ($redigido !== $prompt) {
            Log::channel('ai')->warning(
                '[PiiRedactorMiddleware@inspecionar] PII redigido no prompt | agente: '.$agente::class,
                ['agente' => $agente::class, 'tipos' => $this->redactor->tiposDetectados($prompt)],
            );
        }

        return $redigido;
    }
}
