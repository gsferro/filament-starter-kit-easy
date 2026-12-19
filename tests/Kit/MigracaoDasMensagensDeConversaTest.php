<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A migração de `agent_conversation_messages` para o formato do laravel/ai 1.x, sobre uma conversa
 * gravada no formato antigo — que é o estado de todo projeto que já usou o chat antes de atualizar.
 */
it('reescreve a mensagem antiga do assistente em steps, com o resultado na chamada que o pediu', function (): void {
    Schema::dropIfExists('agent_conversation_messages');
    Schema::dropIfExists('agent_conversations');
    (require database_path('migrations/2026_08_12_165028_create_agent_conversations_table.php'))->up();

    $base = [
        'conversation_id'  => 'conversa-1',
        'participant_type' => 'App\\Models\\User',
        'participant_id'   => '1',
        'agent'            => 'App\\Ai\\Agents\\Assistente',
        'attachments'      => '[]',
        'usage'            => '[]',
        'created_at'       => now(),
        'updated_at'       => now(),
    ];

    DB::table('agent_conversation_messages')->insert([
        [...$base, 'id' => 'm1', 'role' => 'user', 'content' => 'qual o prazo?', 'tool_calls' => '[]', 'tool_results' => '[]', 'meta' => '[]'],
        [...$base, 'id'    => 'm2', 'role' => 'assistant', 'content' => 'O prazo é sexta.',
            'tool_calls'   => json_encode([['id' => 'c1', 'name' => 'BuscarPrazo', 'arguments' => []]]),
            'tool_results' => json_encode([['id' => 'c1', 'name' => 'BuscarPrazo', 'result' => 'sexta']]),
            'meta'         => json_encode(['reasoning' => 'consultei']),
        ],
    ]);

    (require database_path('migrations/2026_12_19_101450_upgrade_agent_conversation_messages_to_steps.php'))->up();

    expect(Schema::hasColumns('agent_conversation_messages', ['tool_calls', 'tool_results', 'approval_state']))->toBeFalse();

    $doUsuario = DB::table('agent_conversation_messages')->where('id', 'm1')->first();
    $doAgente  = DB::table('agent_conversation_messages')->where('id', 'm2')->first();

    expect($doUsuario->steps)->toBe('[]')
        ->and($doAgente->status)->toBe('completed')
        ->and(json_decode($doAgente->steps, true))->toBe([
            ['content' => '', 'tool_calls' => [['id' => 'c1', 'name' => 'BuscarPrazo', 'arguments' => [], 'result' => 'sexta']], 'reasoning' => '', 'replay_blocks' => [], 'provider_tool_calls' => []],
            ['content' => 'O prazo é sexta.', 'tool_calls' => [], 'reasoning' => 'consultei', 'replay_blocks' => [], 'provider_tool_calls' => []],
        ])
        ->and(json_decode($doAgente->meta, true))->toBe([]);
});
