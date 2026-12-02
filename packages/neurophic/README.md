# Neurophic PHP SDK

Official PHP client for the [Neurophic](https://neurophic.ai) memory API.

## Installation

```bash
composer require neurophic/neurophic
```

Requires PHP 8.2+.

## Usage

```php
use Neurophic\Enums\MemoryRole;
use Neurophic\Enums\RerankMode;
use Neurophic\Neurophic;

// API key from the constructor or the NEUROPHIC_API_KEY environment variable
$client = new Neurophic(apiKey: 'nph_xxx');

// Store a memory
$receipt = $client->ingest('user-123', 'Loves hiking and photography');

$receipt->id;     // becomes the memory id once the write is processed
$receipt->status; // "queued"

// Backfill history: say when it was said, oldest first
$client->ingest('user-123', 'Moved to Bath last month', occurredAt: '2026-03-14T10:30:00Z');

// Store what your agent said, so it can pick up where it left off
$client->ingest('user-123', 'Suggested the Cotswold Way for a first long hike', role: MemoryRole::Assistant);

// A short, ready-to-prompt block; an empty string when nothing is relevant
$context = $client->context('user-123', 'planning a weekend away');

// Retrieve memories, as markdown
$markdown = $client->retrieve('user-123', 'hobbies')->markdown();

// Or as typed objects: memories, observations, patterns and the original turns, reranked before the cut
$results = $client->retrieve(
    'user-123',
    'what instruments do I play',
    roles: [MemoryRole::User, MemoryRole::Assistant],
    sources: true,
    rerank: RerankMode::Fast,
)->structured();

foreach ($results->memories as $memory) {
    $memory->content;
    $memory->role;       // MemoryRole::User or MemoryRole::Assistant
    $memory->occurredAt; // DateTimeImmutable
    $memory->relevance;  // null when rerank was used: the order is the ranking
    $memory->sourceId;   // id of the turn in $results->sources
}

$results->observations; // recent writes not yet promoted to memories
$results->patterns;     // summaries written from several memories, at most two
$results->sources;      // the original turns, each once
```

Every date argument (`occurredAt`, `since`, `until`, `referenceDate`) takes an ISO 8601 string or any `DateTimeInterface`.

### Managing memories

```php
$list = $client->memory->list('user-123', page: 1, perPage: 20);

$list->total;
$list->memories[0]->content;

$memory = $client->memory->get($list->memories[0]->id, identifier: 'user-123');

// Remove the memory and every version it superseded
$client->memory->delete($memory->id, identifier: 'user-123');

// Or delete only this version and restore the one it superseded
$client->memory->delete($memory->id, identifier: 'user-123', restorePrevious: true);
```

## Configuration

```php
$client = new Neurophic(
    apiKey: 'nph_xxx',                    // Or set NEUROPHIC_API_KEY
    baseUrl: 'https://api.neurophic.ai',  // Optional, default shown
    timeout: 30,                          // Optional, seconds, default shown
);
```

Pass your own Guzzle client as `http:` to add middleware, proxies or retries. The client never retries by itself.

## Error handling

Every failure throws `Neurophic\Exceptions\NeurophicException`, including timeouts (`NeurophicTimeoutException`) and network failures (`NeurophicConnectionException`).

```php
use Neurophic\Enums\ErrorCode;
use Neurophic\Exceptions\NeurophicException;

try {
    $client->ingest('user-123', 'Prefers window seats');
} catch (NeurophicException $exception) {
    $exception->status;       // HTTP status, 0 for timeouts and connection failures
    $exception->errorCode;    // API error code, for example "INSUFFICIENT_CREDIT"
    $exception->getMessage();

    if ($exception->knownCode() === ErrorCode::ValidationError) {
        foreach ($exception->details as $detail) {
            echo "{$detail->field}: {$detail->message}";
        }
    }

    $exception->body; // the decoded error body, for anything not modelled above
}
```

## Documentation

Full reference at [neurophic.ai/docs/sdk/php](https://neurophic.ai/docs/sdk/php).

## License

MIT
