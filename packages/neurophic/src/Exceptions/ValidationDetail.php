<?php

declare(strict_types=1);

namespace Neurophic\Exceptions;

final readonly class ValidationDetail
{
    public function __construct(
        public string $field,
        public string $message,
    ) {}
}
