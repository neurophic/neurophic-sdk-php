<?php

declare(strict_types=1);

namespace Neurophic\Results;

use DateTimeImmutable;

final readonly class MemorySummary
{
    /**
     * @param  string  $phase  `short_term` until processing promotes the write, then `long_term`.
     */
    public function __construct(
        public string $id,
        public string $content,
        public string $phase,
        public DateTimeImmutable $createdAt,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            content: $data['content'],
            phase: $data['phase'],
            createdAt: new DateTimeImmutable($data['createdAt']),
        );
    }
}
