<?php

declare(strict_types=1);

namespace Neurophic\Results;

use DateTimeImmutable;
use Neurophic\Enums\MemoryRole;

final readonly class RetrievedObservation
{
    /**
     * @param  float|null  $relevance  Null when rerank was used.
     */
    public function __construct(
        public string $id,
        public string $content,
        public ?float $relevance,
        public DateTimeImmutable $createdAt,
        public DateTimeImmutable $occurredAt,
        public MemoryRole $role,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            content: $data['content'],
            relevance: $data['relevance'] ?? null,
            createdAt: new DateTimeImmutable($data['createdAt']),
            occurredAt: new DateTimeImmutable($data['occurredAt']),
            role: MemoryRole::from($data['role']),
        );
    }
}
