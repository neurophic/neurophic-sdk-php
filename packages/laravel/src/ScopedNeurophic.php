<?php

declare(strict_types=1);

namespace Neurophic\Laravel;

use DateTimeInterface;
use Neurophic\Enums\MemoryRole;
use Neurophic\Enums\RerankMode;
use Neurophic\Neurophic;
use Neurophic\PendingRetrieve;
use Neurophic\Results\IngestResult;
use Neurophic\Results\MemoryList;
use Neurophic\Results\MemorySummary;

/**
 * @see Neurophic for what each argument means.
 */
final readonly class ScopedNeurophic
{
    public function __construct(
        private Neurophic $client,
        public string $identifier,
        public ?string $name = null,
    ) {}

    public function ingest(
        string $content,
        DateTimeInterface|string|null $occurredAt = null,
        ?MemoryRole $role = null,
    ): IngestResult {
        return $this->client->ingest($this->identifier, $content, $this->name, $occurredAt, $role);
    }

    /**
     * @param  list<MemoryRole>|null  $roles
     */
    public function context(string $query, ?array $roles = null, bool $sources = false, ?RerankMode $rerank = null): string
    {
        return $this->client->context($this->identifier, $query, $roles, $sources, $rerank);
    }

    /**
     * @param  list<MemoryRole>|null  $roles
     */
    public function retrieve(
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
        return $this->client->retrieve($this->identifier, $query, $goal, $since, $until, $roles, $limit, $referenceDate, $sources, $rerank);
    }

    public function list(?int $page = null, ?int $perPage = null): MemoryList
    {
        return $this->client->memory->list($this->identifier, $page, $perPage);
    }

    public function get(string $id): MemorySummary
    {
        return $this->client->memory->get($id, $this->identifier);
    }

    public function delete(string $id, bool $restorePrevious = false): void
    {
        $this->client->memory->delete($id, $this->identifier, $restorePrevious);
    }
}
