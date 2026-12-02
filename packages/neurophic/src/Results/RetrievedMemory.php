<?php

declare(strict_types=1);

namespace Neurophic\Results;

use DateTimeImmutable;
use Neurophic\Enums\MemoryRole;

final readonly class RetrievedMemory
{
    /**
     * @param  float|null  $relevance  Null when rerank was used; the order of the list is then the ranking.
     * @param  list<string>  $causedBy
     * @param  list<string>  $leadTo
     * @param  string|null  $eventDate  The date a memory about a dated event refers to, YYYY-MM-DD.
     * @param  string|null  $sourceId  Id of the turn in the result's sources this memory was taken from; set when sources were requested.
     */
    public function __construct(
        public string $id,
        public string $content,
        public string $claimType,
        public ?float $relevance,
        public array $causedBy,
        public array $leadTo,
        public DateTimeImmutable $createdAt,
        public DateTimeImmutable $occurredAt,
        public ?string $eventDate,
        public MemoryRole $role,
        public ?string $sourceId,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            content: $data['content'],
            claimType: $data['claimType'],
            relevance: $data['relevance'] ?? null,
            causedBy: $data['causedBy'] ?? [],
            leadTo: $data['leadTo'] ?? [],
            createdAt: new DateTimeImmutable($data['createdAt']),
            occurredAt: new DateTimeImmutable($data['occurredAt']),
            eventDate: $data['eventDate'] ?? null,
            role: MemoryRole::from($data['role']),
            sourceId: $data['sourceId'] ?? null,
        );
    }
}
