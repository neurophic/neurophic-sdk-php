<?php

declare(strict_types=1);

use Illuminate\JsonSchema\JsonSchemaTypeFactory;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Ai\Tools\Request;
use Neurophic\Enums\MemoryRole;
use Neurophic\Enums\RerankMode;
use Neurophic\Laravel\Ai\RecallTool;
use Neurophic\Laravel\Ai\RememberTool;
use Neurophic\Neurophic;

it('recall tool retrieves markdown scoped to the user', function (): void {
    $history = [];
    $client = fakeNeurophic([jsonResponse(200, ['result' => '## Memories'])], $history);

    $tool = new RecallTool('user-1', client: $client);
    $result = $tool->handle(new Request(['query' => 'coffee', 'limit' => 5]));

    expect($result)->toBe('## Memories')
        ->and(sentJson($history))->toBe(['identifier' => 'user-1', 'query' => 'coffee', 'limit' => 5]);
});

it('recall tool applies the search options set by the developer', function (): void {
    $history = [];
    $client = fakeNeurophic([jsonResponse(200, ['result' => '## Memories'])], $history);

    $tool = new RecallTool('user-1', roles: [MemoryRole::User, MemoryRole::Assistant], sources: true, rerank: RerankMode::Fast, client: $client);
    $tool->handle(new Request(['query' => 'coffee', 'since' => '2026-08-01', 'until' => '2026-08-31']));

    expect(sentJson($history))->toBe([
        'identifier' => 'user-1',
        'query' => 'coffee',
        'since' => '2026-08-01',
        'until' => '2026-08-31',
        'roles' => ['user', 'assistant'],
        'sources' => true,
        'rerank' => 'fast',
    ]);
});

it('remember tool ingests for the user and reports the queued receipt', function (): void {
    $history = [];
    $client = fakeNeurophic([jsonResponse(202, ['id' => 'mem_1', 'status' => 'queued'])], $history);

    $tool = new RememberTool('user-1', name: 'Ada', client: $client);
    $result = $tool->handle(new Request(['content' => 'Likes espresso']));

    expect($result)->toBe('Memory queued (id: mem_1).')
        ->and(sentJson($history))->toBe([
            'identifier' => 'user-1',
            'name' => 'Ada',
            'content' => 'Likes espresso',
        ]);
});

it('resolves the client from the container when scoped via for()', function (): void {
    $history = [];
    $this->app->instance(Neurophic::class, fakeNeurophic([jsonResponse(200, ['result' => ''])], $history));

    RecallTool::for('user-9')->handle(new Request(['query' => 'coffee']));

    expect(sentJson($history))->toBe(['identifier' => 'user-9', 'query' => 'coffee']);
});

it('exposes valid schema definitions', function (): void {
    $factory = new JsonSchemaTypeFactory;

    $recall = (new RecallTool('user-1'))->schema($factory);
    $remember = (new RememberTool('user-1'))->schema($factory);

    expect(array_keys($recall))->toBe(['query', 'goal', 'since', 'until', 'limit'])
        ->and(array_keys($remember))->toBe(['content'])
        ->and($recall['query'])->toBeInstanceOf(Type::class);
});
