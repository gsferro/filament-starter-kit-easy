<?php

namespace App\Ai\Middleware;

use App\Ai\Agents\AgenteBase;
use Closure;
use Illuminate\Support\Facades\Log;
use Laravel\Ai\Gateway\StepResponse;
use Laravel\Ai\PendingStep;
use Throwable;

/**
 * Auditoria de execução de agentes no canal de log `ai`. Vai por ÚLTIMO na lista de
 * `middleware()` do agente (`[...guardrails, AiAuditMiddleware]`), e a mensagem que chega ao
 * provider já passou pelas guardas de entrada — o redator de PII incluído.
 *
 * Desde o laravel/ai 1.0 o middleware embrulha cada PASSO de geração, não a execução: uma
 * execução que chama ferramenta registra um par iniciado/concluído por passo, com o número do
 * passo, os tokens e a latência daquele passo.
 *
 * O TEXTO do prompt nunca é logado em claro: só metadados (tamanho, tokens, latência,
 * provider/modelo). Se o seu projeto precisar do conteúdo para depuração, ligue-o num canal
 * separado e com retenção curta — não aqui.
 *
 * O log `error` (falha de provider) e os `warning` dos guardrails são os insumos estáveis
 * para quem for plugar registro de incidentes.
 */
final class AiAuditMiddleware
{
    public function __construct(private object $agente) {}

    public function handle(PendingStep $passo, Closure $next): mixed
    {
        $agente = $this->agente;
        $slug   = $agente instanceof AgenteBase ? $agente->slug() : $agente::class;
        $base   = [...$this->contextoBase($agente, $slug), 'passo' => $passo->number];

        Log::channel('ai')->debug(
            "[AiAuditMiddleware@handle] Passo de agente iniciado | agente: {$slug} - passo: {$passo->number}",
            [...$base, 'mensagens' => count($passo->messages)],
        );

        $inicio = microtime(true);

        try {
            $resultado = $next($passo);
        } catch (Throwable $e) {
            Log::channel('ai')->error(
                "[AiAuditMiddleware@handle] Falha no passo do agente | agente: {$slug} - passo: {$passo->number}",
                [...$base, 'exception' => $e->getMessage()],
            );

            throw $e;
        }

        return $resultado->then(function (StepResponse $resposta) use ($base, $slug, $passo, $inicio): void {
            $latenciaMs = (int) round((microtime(true) - $inicio) * 1000);

            Log::channel('ai')->info(
                "[AiAuditMiddleware@handle] Passo de agente concluído | agente: {$slug} - passo: {$passo->number} - latencia_ms: {$latenciaMs}",
                [
                    ...$base,
                    'tools_chamadas'   => array_map(fn ($call): string => $call->name, $resposta->toolCalls),
                    'tokens_entrada'   => $resposta->usage->inputTokens,
                    'tokens_saida'     => $resposta->usage->outputTokens,
                    'tamanho_resposta' => mb_strlen($resposta->text),
                    'latencia_ms'      => $latenciaMs,
                ],
            );
        });
    }

    /**
     * Contexto comum a todos os logs (metadados do agente + provider/modelo).
     *
     * @return array<string, mixed>
     */
    private function contextoBase(object $agente, string $slug): array
    {
        return [
            'agente'       => $slug,
            'versao_paper' => $agente instanceof AgenteBase ? $agente->agente()->versao : null,
            'user_id'      => $agente->user->id ?? null,
            'provider'     => $agente instanceof AgenteBase ? $agente->provider() : null,
            'modelo'       => $agente instanceof AgenteBase ? $agente->model() : null,
        ];
    }
}
