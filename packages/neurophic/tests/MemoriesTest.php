<?php

declare(strict_types=1);

use GuzzleHttp\Psr7\Response;

it('lists memories by query string with defaults omitted', function (): void {
    $history = [];
    $client = fakeNeurophic([jsonResponse(200, [
        'memories' => [
            ['id' => 'mem_1', 'content' => 'Prefers oat milk', 'phase' => 'long_term', 'createdAt' => '2026-09-01T10:00:00.000Z'],
        ],
        'page' => 1,
        'perPage' => 20,
        'total' => 1,
    ])], $history);

    $list = $client->memory->list(identifier: 'user-1');

    $request = $history[0]['request'];
    expect($request->getMethod())->toBe('GET')
        ->and($request->getUri()->getPath())->toBe('/v1/memories')
        ->and($request->getUri()->getQuery())->toBe('identifier=user-1')
        ->and($list->memories)->toHaveCount(1)
        ->and($list->memories[0]->phase)->toBe('long_term')
        ->and($list->total)->toBe(1);
});

it('sends page and perPage when provided', function (): void {
    $history = [];
    $client = fakeNeurophic([jsonResponse(200, ['memories' => [], 'page' => 2, 'perPage' => 10, 'total' => 12])], $history);

    $list = $client->memory->list('user-1', page: 2, perPage: 10);

    expect($history[0]['request']->getUri()->getQuery())->toBe('identifier=user-1&page=2&perPage=10')
        ->and($list->page)->toBe(2)
        ->and($list->perPage)->toBe(10)
        ->and($list->total)->toBe(12);
});

it('gets a memory by id via query-scoped GET', function (): void {
    $history = [];
    $client = fakeNeurophic([jsonResponse(200, [
        'id' => 'mem_1', 'content' => 'Prefers oat milk', 'phase' => 'long_term', 'createdAt' => '2026-09-01T10:00:00.000Z',
    ])], $history);

    $memory = $client->memory->get('mem_1', identifier: 'user-1');

    $request = $history[0]['request'];
    expect($request->getMethod())->toBe('GET')
        ->and($request->getUri()->getPath())->toBe('/v1/memories/mem_1')
        ->and($request->getUri()->getQuery())->toBe('identifier=user-1')
        ->and($request->getHeaderLine('Content-Type'))->toBe('')
        ->and($memory->id)->toBe('mem_1');
});

it('url-encodes hostile memory ids', function (): void {
    $history = [];
    $client = fakeNeurophic([jsonResponse(200, ['id' => 'mem_1', 'content' => 'x', 'phase' => 'long_term', 'createdAt' => '2026-09-01T10:00:00.000Z'])], $history);

    $client->memory->get('../../v1/ingest', identifier: 'user-1');

    expect($history[0]['request']->getUri()->getPath())->toBe('/v1/memories/..%2F..%2Fv1%2Fingest');
});

it('deletes a memory and returns nothing on 204', function (): void {
    $history = [];
    $client = fakeNeurophic([new Response(204)], $history);

    $client->memory->delete('mem_1', identifier: 'user-1');

    $request = $history[0]['request'];
    expect($request->getMethod())->toBe('DELETE')
        ->and($request->getUri()->getQuery())->toBe('identifier=user-1');
});

it('only sends restorePrevious when true', function (): void {
    $history = [];
    $client = fakeNeurophic([new Response(204), new Response(204)], $history);

    $client->memory->delete('mem_1', identifier: 'user-1', restorePrevious: true);
    $client->memory->delete('mem_2', identifier: 'user-1');

    expect($history[0]['request']->getUri()->getQuery())->toBe('identifier=user-1&restorePrevious=true')
        ->and($history[1]['request']->getUri()->getQuery())->toBe('identifier=user-1');
});

it('fails loudly when a result field has the wrong type', function (): void {
    $history = [];
    $client = fakeNeurophic([jsonResponse(200, ['id' => 'mem_1', 'content' => 'x', 'phase' => 'long_term', 'createdAt' => 12345])], $history);

    expect(fn () => $client->memory->get('mem_1', identifier: 'user-1'))->toThrow(TypeError::class);
});
