<?php

declare(strict_types=1);

namespace Neurophic\Results;

use DateTimeImmutable;
use Neurophic\Enums\MemoryRole;

final readonly class RetrievedSource
{
    public function __construct(
        public string $id,
        public MemoryRole $role,
        public string $content,
        public DateTimeImmutable $occurredAt,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            role: MemoryRole::from($data['role']),
            content: $data['content'],
            occurredAt: new DateTimeImmutable($data['occurredAt']),
        );
    }
}
