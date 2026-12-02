<?php

declare(strict_types=1);

namespace Neurophic\Laravel;

use DateTimeInterface;
use Illuminate\Contracts\Auth\Authenticatable;
use Neurophic\Enums\MemoryRole;
use Neurophic\Enums\RerankMode;
use Neurophic\Laravel\Internal\UserResolver;
use Neurophic\Memories;
use Neurophic\Neurophic;
use Neurophic\PendingRetrieve;
use Neurophic\Results\IngestResult;

/**
 * @see Neurophic for what each argument means.
 */
final class NeurophicManager
{
    public function __construct(private readonly Neurophic $client) {}

    public function client(): Neurophic
    {
        return $this->client;
    }

    public function for(Authenticatable|string $user, ?string $name = null): ScopedNeurophic
    {
        return new ScopedNeurophic(
            $this->client,
            UserResolver::identifier($user),
            $name ?? UserResolver::name($user),
        );
    }

    public function ingest(
        string $identifier,
        string $content,
        ?string $name = null,
        DateTimeInterface|string|null $occurredAt = null,
        ?MemoryRole $role = null,
    ): IngestResult {
        return $this->client->ingest($identifier, $content, $name, $occurredAt, $role);
    }

    /**
     * @param  list<MemoryRole>|null  $roles
     */
    public function context(
        string $identifier,
        string $query,
        ?array $roles = null,
        bool $sources = false,
        ?RerankMode $rerank = null,
    ): string {
        return $this->client->context($identifier, $query, $roles, $sources, $rerank);
    }

    /**
     * @param  list<MemoryRole>|null  $roles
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
        return $this->client->retrieve($identifier, $query, $goal, $since, $until, $roles, $limit, $referenceDate, $sources, $rerank);
    }

    public function memory(): Memories
    {
        return $this->client->memory;
    }
}
