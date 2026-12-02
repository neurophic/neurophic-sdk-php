<?php

declare(strict_types=1);

namespace Neurophic\Results;

final readonly class RetrieveStructuredResult
{
    /**
     * @param  list<RetrievedMemory>  $memories  The person's memories first, then the assistant's when asked for, each in ranked order.
     * @param  list<RetrievedObservation>  $observations
     * @param  list<RetrievedPattern>  $patterns  At most two, in ranked order.
     * @param  list<RetrievedSource>  $sources  The original turns behind the memories, each once; empty unless sources was requested.
     */
    public function __construct(
        public array $memories,
        public array $observations,
        public array $patterns,
        public array $sources,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            memories: array_values(array_map(RetrievedMemory::fromArray(...), $data['memories'] ?? [])),
            observations: array_values(array_map(RetrievedObservation::fromArray(...), $data['observations'] ?? [])),
            patterns: array_values(array_map(RetrievedPattern::fromArray(...), $data['patterns'] ?? [])),
            sources: array_values(array_map(RetrievedSource::fromArray(...), $data['sources'] ?? [])),
        );
    }
}
