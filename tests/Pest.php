<?php

declare(strict_types=1);

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Neurophic\Laravel\Tests\TestCase;
use Neurophic\Neurophic;
use Psr\Http\Message\RequestInterface;

uses(TestCase::class)->in(dirname(__DIR__).'/packages/laravel/tests');

/**
 * @param  array<int, mixed>  $queue
 * @param  array<int, array{request: RequestInterface}>  $history
 */
function fakeNeurophic(array $queue, array &$history, ?string $baseUrl = null): Neurophic
{
    $mock = new MockHandler($queue);
    $stack = HandlerStack::create($mock);
    $stack->push(Middleware::history($history));

    return new Neurophic(apiKey: 'nph_test', baseUrl: $baseUrl, http: new Client(['handler' => $stack]));
}

/**
 * @param  array<string, mixed>  $body
 * @param  array<string, string>  $headers
 */
function jsonResponse(int $status, array $body, array $headers = []): Response
{
    return new Response($status, ['Content-Type' => 'application/json', ...$headers], (string) json_encode($body));
}

/**
 * @param  array<int, array{request: RequestInterface}>  $history
 * @return array<string, mixed>
 */
function sentJson(array $history, int $index = 0): array
{
    return (array) json_decode((string) $history[$index]['request']->getBody(), true);
}
