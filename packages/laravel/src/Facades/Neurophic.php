<?php

declare(strict_types=1);

namespace Neurophic\Laravel\Facades;

use Illuminate\Support\Facades\Facade;
use Neurophic\Laravel\NeurophicManager;

/**
 * @method static \Neurophic\Neurophic client()
 * @method static \Neurophic\Laravel\ScopedNeurophic for(\Illuminate\Contracts\Auth\Authenticatable|string $user, string|null $name = null)
 * @method static \Neurophic\Results\IngestResult ingest(string $identifier, string $content, string|null $name = null, \DateTimeInterface|string|null $occurredAt = null, \Neurophic\Enums\MemoryRole|null $role = null)
 * @method static string context(string $identifier, string $query, list<\Neurophic\Enums\MemoryRole>|null $roles = null, bool $sources = false, \Neurophic\Enums\RerankMode|null $rerank = null)
 * @method static \Neurophic\PendingRetrieve retrieve(string $identifier, string $query, string|null $goal = null, \DateTimeInterface|string|null $since = null, \DateTimeInterface|string|null $until = null, list<\Neurophic\Enums\MemoryRole>|null $roles = null, int|null $limit = null, \DateTimeInterface|string|null $referenceDate = null, bool $sources = false, \Neurophic\Enums\RerankMode|null $rerank = null)
 * @method static \Neurophic\Memories memory()
 *
 * @see NeurophicManager
 */
final class Neurophic extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return NeurophicManager::class;
    }
}
