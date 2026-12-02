<?php

declare(strict_types=1);

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Neurophic\Enums\ErrorCode;
use Neurophic\Exceptions\NeurophicConnectionException;
use Neurophic\Exceptions\NeurophicException;
use Neurophic\Exceptions\NeurophicTimeoutException;

it('parses the standard error envelope', function (): void {
    $history = [];
    $client = fakeNeurophic([jsonResponse(401, ['error' => ['code' => 'UNAUTHORIZED', 'message' => 'Invalid API key']])], $history);

    try {
        $client->context('user-1', 'query');
        $this->fail('Expected exception');
    } catch (NeurophicException $exception) {
        expect($exception->status)->toBe(401)
            ->and($exception->errorCode)->toBe('UNAUTHORIZED')
            ->and($exception->knownCode())->toBe(ErrorCode::Unauthorized)
            ->and($exception->getMessage())->toBe('Invalid API key');
    }
});

it('parses validation details', function (): void {
    $history = [];
    $client = fakeNeurophic([jsonResponse(400, ['error' => [
        'code' => 'VALIDATION_ERROR',
        'message' => 'Invalid request',
        'details' => [['field' => 'content', 'message' => 'Content cannot be empty.']],
    ]])], $history);

    try {
        $client->ingest('user-1', '');
        $this->fail('Expected exception');
    } catch (NeurophicException $exception) {
        expect($exception->details)->toHaveCount(1)
            ->and($exception->details[0]->field)->toBe('content')
            ->and($exception->details[0]->message)->toBe('Content cannot be empty.');
    }
});

it('keeps extra error fields reachable through body', function (): void {
    $history = [];
    $client = fakeNeurophic([jsonResponse(402, ['error' => [
        'code' => 'INSUFFICIENT_CREDIT',
        'message' => 'Top up',
        'balance' => 0.1,
        'required' => 0.2,
    ]])], $history);

    try {
        $client->context('user-1', 'query');
        $this->fail('Expected exception');
    } catch (NeurophicException $exception) {
        expect($exception->body)->toBeArray()
            ->and($exception->body['error']['balance'])->toBe(0.1)
            ->and($exception->body['error']['required'])->toBe(0.2);
    }
});

it('degrades gracefully on non-json error bodies', function (): void {
    $history = [];
    $client = fakeNeurophic([new Response(403, [], '<html>403 Forbidden</html>')], $history);

    try {
        $client->context('user-1', 'query');
        $this->fail('Expected exception');
    } catch (NeurophicException $exception) {
        expect($exception->errorCode)->toBe('UNKNOWN')
            ->and($exception->getMessage())->toBe('<html>403 Forbidden</html>')
            ->and($exception->status)->toBe(403);
    }
});

it('falls back to a status message on empty error bodies', function (): void {
    $history = [];
    $client = fakeNeurophic([new Response(500)], $history);

    try {
        $client->context('user-1', 'query');
        $this->fail('Expected exception');
    } catch (NeurophicException $exception) {
        expect($exception->getMessage())->toBe('HTTP 500 error');
    }
});

it('maps curl timeouts to a timeout exception', function (): void {
    $history = [];
    $client = fakeNeurophic([
        new ConnectException('cURL error 28: Operation timed out', new Request('POST', '/v1/context')),
    ], $history);

    $client->context('user-1', 'query');
})->throws(NeurophicTimeoutException::class);

it('maps other network failures to a connection exception', function (): void {
    $history = [];
    $client = fakeNeurophic([
        new ConnectException('cURL error 6: Could not resolve host', new Request('POST', '/v1/context')),
    ], $history);

    $client->context('user-1', 'query');
})->throws(NeurophicConnectionException::class);
