<?php

declare(strict_types=1);

use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Auth\User;
use Neurophic\Enums\MemoryRole;
use Neurophic\Enums\RerankMode;
use Neurophic\Laravel\NeurophicManager;

it('scopes ingest to the given identifier and name', function (): void {
    $history = [];
    $manager = new NeurophicManager(fakeNeurophic([jsonResponse(202, ['id' => 'mem_1', 'status' => 'queued'])], $history));

    $manager->for('user-1', 'Ada')->ingest('Prefers oat milk', role: MemoryRole::User);

    expect(sentJson($history))->toBe([
        'identifier' => 'user-1',
        'name' => 'Ada',
        'content' => 'Prefers oat milk',
        'role' => 'user',
    ]);
});

it('derives the identifier and name from an authenticatable user', function (): void {
    $user = new class extends User
    {
        protected $guarded = [];
    };
    $user->forceFill(['id' => 7, 'name' => 'Ada']);

    $history = [];
    $scoped = (new NeurophicManager(fakeNeurophic([], $history)))->for($user);

    expect($scoped->identifier)->toBe('7')
        ->and($scoped->name)->toBe('Ada');
});

it('passes the scope through to memory operations', function (): void {
    $history = [];
    $manager = new NeurophicManager(fakeNeurophic([
        jsonResponse(200, ['memories' => [], 'page' => 1, 'perPage' => 20, 'total' => 0]),
        jsonResponse(200, ['id' => 'mem_1', 'content' => 'x', 'phase' => 'long_term', 'createdAt' => '2026-09-01T00:00:00Z']),
        new Response(204),
    ], $history));

    $scoped = $manager->for('user-1');
    $scoped->list(page: 2, perPage: 10);
    $scoped->get('mem_1');
    $scoped->delete('mem_1', restorePrevious: true);

    expect($history[0]['request']->getUri()->getQuery())->toBe('identifier=user-1&page=2&perPage=10')
        ->and($history[1]['request']->getUri()->getQuery())->toBe('identifier=user-1')
        ->and($history[2]['request']->getUri()->getQuery())->toBe('identifier=user-1&restorePrevious=true');
});

it('scopes context and retrieve calls', function (): void {
    $history = [];
    $manager = new NeurophicManager(fakeNeurophic([
        jsonResponse(200, ['result' => '- fact']),
        jsonResponse(200, ['result' => '## Memories']),
        jsonResponse(200, ['result' => ['memories' => [], 'observations' => [], 'patterns' => [], 'sources' => []]]),
    ], $history));

    $scoped = $manager->for('user-1');

    expect($scoped->context('coffee', sources: true))->toBe('- fact')
        ->and($scoped->retrieve('coffee', goal: 'breakfast', roles: [MemoryRole::Assistant])->markdown())->toBe('## Memories')
        ->and($scoped->retrieve('coffee', until: '2026-08-31', rerank: RerankMode::Fast)->structured()->memories)->toBe([])
        ->and(sentJson($history, 0))->toBe(['identifier' => 'user-1', 'query' => 'coffee', 'sources' => true])
        ->and(sentJson($history, 1))->toBe(['identifier' => 'user-1', 'query' => 'coffee', 'goal' => 'breakfast', 'roles' => ['assistant']])
        ->and(sentJson($history, 2))->toBe(['identifier' => 'user-1', 'query' => 'coffee', 'until' => '2026-08-31', 'format' => 'json', 'rerank' => 'fast']);
});

it('passes facade calls straight through to the client', function (): void {
    $history = [];
    $manager = new NeurophicManager(fakeNeurophic([
        jsonResponse(202, ['id' => 'mem_1', 'status' => 'queued']),
        jsonResponse(200, ['result' => '- fact']),
        jsonResponse(200, ['result' => '## Memories']),
    ], $history));

    $manager->ingest('user-1', 'Prefers oat milk', name: 'Ada');
    $manager->context('user-1', 'coffee', rerank: RerankMode::Thorough);
    $manager->retrieve('user-1', 'coffee', limit: 5, referenceDate: '2026-08-19')->markdown();

    expect(sentJson($history, 0))->toBe(['identifier' => 'user-1', 'name' => 'Ada', 'content' => 'Prefers oat milk'])
        ->and(sentJson($history, 1))->toBe(['identifier' => 'user-1', 'query' => 'coffee', 'rerank' => 'thorough'])
        ->and(sentJson($history, 2))->toBe(['identifier' => 'user-1', 'query' => 'coffee', 'limit' => 5, 'referenceDate' => '2026-08-19']);
});
