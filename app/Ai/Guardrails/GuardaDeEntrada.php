<?php

namespace App\Ai\Guardrails;

use Laravel\Ai\Contracts\Agent;

/**
 * Guardrail que julga a MENSAGEM do usuário, uma vez por execução e antes de o SDK tocá-la.
 *
 * Até o laravel/ai 0.10 o middleware do agente embrulhava a execução inteira, e o prompt que
 * ele revisava era o que a memória de conversa gravava. Desde o 1.0 o middleware roda a cada
 * passo de geração e o `RememberConversation` grava o prompt ORIGINAL antes dele — PII crua e
 * mensagem bloqueada iriam para `agent_conversation_messages`. Por isso o julgamento da entrada
 * saiu do pipeline: o `AgenteBase` aplica cada guarda de entrada em `prompt()`/`stream()`, antes
 * de repassar ao `Promptable`.
 *
 * A classe continua na lista de `middleware()` — é ali que o catálogo (`agentes_ia.guardrails`)
 * a declara e que o DG-11 confere a ordem —, mas no pipeline do SDK ela só repassa o passo
 * (`RepassaOPasso`).
 */
interface GuardaDeEntrada
{
    /**
     * Julga a mensagem: lança para recusar, devolve o texto (redigido ou não) para seguir.
     */
    public function inspecionar(string $prompt, Agent $agente): string;
}
