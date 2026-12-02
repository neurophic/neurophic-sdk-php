<?php

declare(strict_types=1);

namespace Neurophic\Results;

final readonly class MemoryList
{
    /**
     * @param  list<MemorySummary>  $memories
     */
    public function __construct(
        public array $memories,
        public int $page,
        public int $perPage,
        public int $total,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            memories: array_values(array_map(MemorySummary::fromArray(...), $data['memories'] ?? [])),
            page: $data['page'],
            perPage: $data['perPage'],
            total: $data['total'],
        );
    }
}
