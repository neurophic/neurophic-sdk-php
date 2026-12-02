<?php

declare(strict_types=1);

use Neurophic\Enums\MemoryRole;
use Neurophic\Enums\RerankMode;
use Neurophic\Neurophic;

it('requires an api key', function (): void {
    unset($_ENV['NEUROPHIC_API_KEY']);
    putenv('NEUROPHIC_API_KEY');

    new Neurophic;
})->throws(InvalidArgumentException::class, 'apiKey is required');

it('reads the api key from the environment', function (): void {
    $_ENV['NEUROPHIC_API_KEY'] = 'nph_env';

    expect(new Neurophic)->toBeInstanceOf(Neurophic::class);

    unset($_ENV['NEUROPHIC_API_KEY']);
});

it('ingests content and returns the queued receipt', function (): void {
    $history = [];
    $client = fakeNeurophic([jsonResponse(202, ['id' => 'mem_1', 'status' => 'queued'])], $history);

    $result = $client->ingest('user-1', 'User prefers oat milk');

    expect($result->id)->toBe('mem_1')
        ->and($result->status)->toBe('queued');

    $request = $history[0]['request'];
    expect((string) $request->getUri())->toBe('https://api.neurophic.ai/v1/ingest')
        ->and($request->getMethod())->toBe('POST')
        ->and($request->getHeaderLine('Authorization'))->toBe('Bearer nph_test')
        ->and($request->getHeaderLine('User-Agent'))->toBe('neurophic-php/'.Neurophic::VERSION)
        ->and($request->getHeaderLine('Content-Type'))->toBe('application/json');
});

it('drops null fields so the strict server schema accepts the body', function (): void {
    $history = [];
    $client = fakeNeurophic([jsonResponse(202, ['id' => 'mem_1', 'status' => 'queued'])], $history);

    $client->ingest('user-1', 'Content only');

    expect(sentJson($history))->toBe(['identifier' => 'user-1', 'content' => 'Content only']);
});

it('sends name, occurredAt and role when provided', function (): void {
    $history = [];
    $client = fakeNeurophic([jsonResponse(202, ['id' => 'mem_1', 'status' => 'queued'])], $history);

    $client->ingest(
        'user-1',
        'Suggested the Cotswold Way',
        name: 'Ada',
        occurredAt: '2026-03-14T10:30:00Z',
        role: MemoryRole::Assistant,
    );

    expect(sentJson($history))->toBe([
        'identifier' => 'user-1',
        'name' => 'Ada',
        'content' => 'Suggested the Cotswold Way',
        'occurredAt' => '2026-03-14T10:30:00Z',
        'role' => 'assistant',
    ]);
});

it('sends date objects as ISO 8601 with their offset', function (): void {
    $history = [];
    $client = fakeNeurophic([jsonResponse(202, ['id' => 'mem_1', 'status' => 'queued'])], $history);

    $client->ingest('user-1', 'Moved to Bath', occurredAt: new DateTimeImmutable('2026-03-14 10:30:00.250', new DateTimeZone('+01:00')));

    expect(sentJson($history)['occurredAt'])->toBe('2026-03-14T10:30:00.250+01:00');
});

it('returns the context string', function (): void {
    $history = [];
    $client = fakeNeurophic([jsonResponse(200, ['result' => '- Prefers oat milk (memory, 2026-09-01)'])], $history);

    expect($client->context('user-1', 'coffee'))->toBe('- Prefers oat milk (memory, 2026-09-01)')
        ->and(sentJson($history))->toBe(['identifier' => 'user-1', 'query' => 'coffee']);
});

it('sends the context search options', function (): void {
    $history = [];
    $client = fakeNeurophic([jsonResponse(200, ['result' => ''])], $history);

    $client->context('user-1', 'coffee', roles: [MemoryRole::User, MemoryRole::Assistant], sources: true, rerank: RerankMode::Fast);

    expect(sentJson($history))->toBe([
        'identifier' => 'user-1',
        'query' => 'coffee',
        'roles' => ['user', 'assistant'],
        'sources' => true,
        'rerank' => 'fast',
    ]);
});

it('retrieves markdown without sending a format field', function (): void {
    $history = [];
    $client = fakeNeurophic([jsonResponse(200, ['result' => '## Memories'])], $history);

    $result = $client->retrieve('user-1', 'coffee', goal: 'make breakfast', limit: 10)->markdown();

    expect($result)->toBe('## Memories')
        ->and(sentJson($history))->toBe([
            'identifier' => 'user-1',
            'query' => 'coffee',
            'goal' => 'make breakfast',
            'limit' => 10,
        ]);
});

it('sends every retrieve option', function (): void {
    $history = [];
    $client = fakeNeurophic([jsonResponse(200, ['result' => '## Memories'])], $history);

    $client->retrieve(
        'user-1',
        'coffee',
        since: '2026-08-01',
        until: new DateTimeImmutable('2026-08-31T23:59:59Z'),
        roles: [MemoryRole::Assistant],
        referenceDate: '2026-08-19',
        sources: true,
        rerank: RerankMode::Thorough,
    )->markdown();

    expect(sentJson($history))->toBe([
        'identifier' => 'user-1',
        'query' => 'coffee',
        'since' => '2026-08-01',
        'until' => '2026-08-31T23:59:59.000+00:00',
        'roles' => ['assistant'],
        'referenceDate' => '2026-08-19',
        'sources' => true,
        'rerank' => 'thorough',
    ]);
});

it('sends nothing until markdown() or structured() is called', function (): void {
    $history = [];
    $client = fakeNeurophic([jsonResponse(200, ['result' => '## Memories'])], $history);

    $pending = $client->retrieve('user-1', 'coffee');

    expect($history)->toBe([])
        ->and($pending->markdown())->toBe('## Memories')
        ->and($history)->toHaveCount(1);
});

it('retrieves structured results with format json', function (): void {
    $history = [];
    $client = fakeNeurophic([jsonResponse(200, ['result' => [
        'memories' => [
            [
                'id' => 'mem_1',
                'content' => 'Prefers oat milk',
                'claimType' => 'semantic',
                'relevance' => 0.91,
                'causedBy' => ['Became lactose intolerant'],
                'leadTo' => [],
                'createdAt' => '2026-09-01T10:00:00.000Z',
                'occurredAt' => '2026-08-30T08:15:00.000Z',
                'eventDate' => null,
                'role' => 'user',
                'sourceId' => 'src_1',
            ],
            [
                'id' => 'mem_2',
                'content' => 'Recommended the cafe on Walcot Street',
                'claimType' => 'episodic',
                'relevance' => 0.74,
                'causedBy' => [],
                'leadTo' => [],
                'createdAt' => '2026-09-02T10:00:00.000Z',
                'occurredAt' => '2026-09-02T09:00:00.000Z',
                'eventDate' => '2026-09-05',
                'role' => 'assistant',
            ],
        ],
        'observations' => [
            [
                'id' => 'obs_1',
                'content' => 'Mentioned a new job',
                'relevance' => 0.5,
                'createdAt' => '2026-09-03T10:00:00.000Z',
                'occurredAt' => '2026-09-03T10:00:00.000Z',
                'role' => 'user',
            ],
        ],
        'patterns' => [
            [
                'content' => 'Orders coffee before 9am on work days',
                'claimType' => 'semantic',
                'confidence' => 0.7,
                'relevance' => 0.6,
                'createdAt' => '2026-09-02T10:00:00.000Z',
                'updatedAt' => '2026-09-04T10:00:00.000Z',
            ],
        ],
        'sources' => [
            ['id' => 'src_1', 'role' => 'user', 'content' => 'Oat milk for me, always.', 'occurredAt' => '2026-08-30T08:15:00.000Z'],
        ],
    ]])], $history);

    $result = $client->retrieve('user-1', 'coffee', sources: true)->structured();

    expect(sentJson($history))->toBe(['identifier' => 'user-1', 'query' => 'coffee', 'format' => 'json', 'sources' => true])
        ->and($result->memories)->toHaveCount(2)
        ->and($result->memories[0]->id)->toBe('mem_1')
        ->and($result->memories[0]->relevance)->toBe(0.91)
        ->and($result->memories[0]->causedBy)->toBe(['Became lactose intolerant'])
        ->and($result->memories[0]->createdAt->format('Y-m-d'))->toBe('2026-09-01')
        ->and($result->memories[0]->occurredAt->format('Y-m-d'))->toBe('2026-08-30')
        ->and($result->memories[0]->eventDate)->toBeNull()
        ->and($result->memories[0]->role)->toBe(MemoryRole::User)
        ->and($result->memories[0]->sourceId)->toBe('src_1')
        ->and($result->memories[1]->eventDate)->toBe('2026-09-05')
        ->and($result->memories[1]->role)->toBe(MemoryRole::Assistant)
        ->and($result->memories[1]->sourceId)->toBeNull()
        ->and($result->observations)->toHaveCount(1)
        ->and($result->observations[0]->id)->toBe('obs_1')
        ->and($result->observations[0]->role)->toBe(MemoryRole::User)
        ->and($result->patterns)->toHaveCount(1)
        ->and($result->patterns[0]->confidence)->toBe(0.7)
        ->and($result->patterns[0]->updatedAt->format('Y-m-d'))->toBe('2026-09-04')
        ->and($result->sources)->toHaveCount(1)
        ->and($result->sources[0]->role)->toBe(MemoryRole::User)
        ->and($result->sources[0]->content)->toBe('Oat milk for me, always.');
});

it('leaves relevance null on reranked results', function (): void {
    $history = [];
    $client = fakeNeurophic([jsonResponse(200, ['result' => [
        'memories' => [[
            'id' => 'mem_1',
            'content' => 'Prefers oat milk',
            'claimType' => 'semantic',
            'causedBy' => [],
            'leadTo' => [],
            'createdAt' => '2026-09-01T10:00:00.000Z',
            'occurredAt' => '2026-08-30T08:15:00.000Z',
            'role' => 'user',
        ]],
        'observations' => [],
        'patterns' => [[
            'content' => 'Orders coffee before 9am on work days',
            'claimType' => 'semantic',
            'confidence' => 0.7,
            'createdAt' => '2026-09-02T10:00:00.000Z',
            'updatedAt' => '2026-09-04T10:00:00.000Z',
        ]],
        'sources' => [],
    ]])], $history);

    $result = $client->retrieve('user-1', 'coffee', rerank: RerankMode::Fast)->structured();

    expect(sentJson($history)['rerank'])->toBe('fast')
        ->and($result->memories[0]->relevance)->toBeNull()
        ->and($result->patterns[0]->relevance)->toBeNull();
});

it('trims trailing slashes from the base url', function (): void {
    $history = [];
    $client = fakeNeurophic([jsonResponse(200, ['result' => ''])], $history, baseUrl: 'https://example.test///');

    $client->context('user-1', 'query');

    expect((string) $history[0]['request']->getUri())->toBe('https://example.test/v1/context');
});
