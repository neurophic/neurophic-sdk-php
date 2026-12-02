<?php

declare(strict_types=1);

namespace Neurophic\Results;

final readonly class IngestResult
{
    /**
     * @param  string  $id  Becomes the memory id once the write is processed.
     * @param  string  $status  `queued`: the write is stored and processed in the background.
     */
    public function __construct(
        public string $id,
        public string $status,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            status: $data['status'],
        );
    }
}
