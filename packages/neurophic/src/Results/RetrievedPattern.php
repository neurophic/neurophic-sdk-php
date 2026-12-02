<?php

declare(strict_types=1);

namespace Neurophic\Results;

use DateTimeImmutable;

final readonly class RetrievedPattern
{
    /**
     * @param  float|null  $relevance  Null when rerank was used.
     */
    public function __construct(
        public string $content,
        public string $claimType,
        public float $confidence,
        public ?float $relevance,
        public DateTimeImmutable $createdAt,
        public DateTimeImmutable $updatedAt,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            content: $data['content'],
            claimType: $data['claimType'],
            confidence: $data['confidence'],
            relevance: $data['relevance'] ?? null,
            createdAt: new DateTimeImmutable($data['createdAt']),
            updatedAt: new DateTimeImmutable($data['updatedAt']),
        );
    }
}
