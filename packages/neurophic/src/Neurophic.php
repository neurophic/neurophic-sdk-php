<?php

declare(strict_types=1);

namespace Neurophic;

use DateTimeInterface;
use GuzzleHttp\ClientInterface;
use InvalidArgumentException;
use Neurophic\Enums\MemoryRole;
use Neurophic\Enums\RerankMode;
use Neurophic\Internal\Transport;
use Neurophic\Results\IngestResult;

final class Neurophic
{
    public const VERSION = '0.1.0';

    private const DEFAULT_BASE_URL = 'https://api.neurophic.ai';

    private const DEFAULT_TIMEOUT = 30;

    private readonly Transport $transport;

    public readonly Memories $memory;

    /**
     * @param  string|null  $apiKey  A project key. Falls back to the NEUROPHIC_API_KEY environment variable.
     * @param  int  $timeout  Seconds before the client stops waiting.
     */
    public function __construct(
        ?string $apiKey = null,
        ?string $baseUrl = null,
        int $timeout = self::DEFAULT_TIMEOUT,
        ?ClientInterface $http = null,
    ) {
        $apiKey ??= self::environment('NEUROPHIC_API_KEY');

        if ($apiKey === null || $apiKey === '') {
            throw new InvalidArgumentException(
                'apiKey is required. Pass it to the constructor or set the NEUROPHIC_API_KEY environment variable.',
            );
        }

        $this->transport = new Transport(
            apiKey: $apiKey,
            baseUrl: rtrim($baseUrl ?? self::DEFAULT_BASE_URL, '/'),
            timeout: $timeout,
            http: $http,
        );

        $this->memory = new Memories($this->transport);
    }

    /**
     * @param  string  $identifier  Your end-user id. 1-500 characters.
     * @param  string  $content  1-10,000 characters.
     * @param  string|null  $name  Display name for the identifier. 1-100 characters, no line breaks.
     * @param  DateTimeInterface|string|null  $occurredAt  When the content was said (ISO 8601 when a string). Now when null; set it when backfilling history, oldest first.
     * @param  MemoryRole|null  $role  Who said it; the person when null. What the assistant says never replaces what the person said.
     */
    public function ingest(
        string $identifier,
        string $content,
        ?string $name = null,
        DateTimeInterface|string|null $occurredAt = null,
        ?MemoryRole $role = null,
    ): IngestResult {
        $data = $this->transport->request('POST', '/v1/ingest', body: [
            'identifier' => $identifier,
            'name' => $name,
            'content' => $content,
            'occurredAt' => $occurredAt,
            'role' => $role,
        ]);

        return IngestResult::fromArray($data ?? []);
    }

    /**
     * @param  string  $identifier  Your end-user id.
     * @param  string  $query  1-2,000 characters.
     * @param  list<MemoryRole>|null  $roles  Whose words to include; the person's own when null.
     * @param  bool  $sources  Also include the original turns the memories were taken from, each once.
     * @param  RerankMode|null  $rerank  Second ranking stage before the cut; the engine's own order when null.
     */
    public function context(
        string $identifier,
        string $query,
        ?array $roles = null,
        bool $sources = false,
        ?RerankMode $rerank = null,
    ): string {
        $data = $this->transport->request('POST', '/v1/context', body: [
            'identifier' => $identifier,
            'query' => $query,
            'roles' => $roles,
            'sources' => $sources ?: null,
            'rerank' => $rerank,
        ]);

        return $data['result'] ?? '';
    }

    /**
     * @param  string  $identifier  Your end-user id.
     * @param  string  $query  1-2,000 characters.
     * @param  string|null  $goal  Biases ranking towards memories relevant to it. Max 500 characters.
     * @param  DateTimeInterface|string|null  $since  Only memories observed at or after this time (ISO 8601 when a string).
     * @param  DateTimeInterface|string|null  $until  Only memories observed at or before this time (ISO 8601 when a string).
     * @param  list<MemoryRole>|null  $roles  Whose words to return; the person's own when null.
     * @param  int|null  $limit  Memories per requested role, 1-20. Server default is 10.
     * @param  DateTimeInterface|string|null  $referenceDate  The day relative time in the query, such as "last week", is read from. Now when null.
     * @param  bool  $sources  Also return the original turns the memories were taken from: a Sources section in Markdown, a sources list with sourceId on each memory when structured.
     * @param  RerankMode|null  $rerank  Second ranking stage before the cut; the engine's own order when null. The limit still applies after it.
     */
    public function retrieve(
        string $identifier,
        string $query,
        ?string $goal = null,
        DateTimeInterface|string|null $since = null,
        DateTimeInterface|string|null $until = null,
        ?array $roles = null,
        ?int $limit = null,
        DateTimeInterface|string|null $referenceDate = null,
        bool $sources = false,
        ?RerankMode $rerank = null,
    ): PendingRetrieve {
        return new PendingRetrieve($this->search(...), [
            'identifier' => $identifier,
            'query' => $query,
            'goal' => $goal,
            'since' => $since,
            'until' => $until,
            'roles' => $roles,
            'limit' => $limit,
            'referenceDate' => $referenceDate,
            'format' => null,
            'sources' => $sources ?: null,
            'rerank' => $rerank,
        ]);
    }

    /**
     * @param  array<string, mixed>  $body
     */
    private function search(array $body): mixed
    {
        return $this->transport->request('POST', '/v1/retrieve', body: $body)['result'] ?? null;
    }

    private static function environment(string $key): ?string
    {
        $value = $_ENV[$key] ?? getenv($key);

        return is_string($value) && $value !== '' ? $value : null;
    }
}
