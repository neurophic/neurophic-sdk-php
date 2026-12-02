<?php

declare(strict_types=1);

namespace Neurophic;

use Closure;
use Neurophic\Results\RetrieveStructuredResult;

final class PendingRetrieve
{
    /**
     * @param  Closure(array<string, mixed>): mixed  $send  Posts the body to /v1/retrieve and returns its result.
     * @param  array<string, mixed>  $body
     */
    public function __construct(
        private readonly Closure $send,
        private readonly array $body,
    ) {}

    public function markdown(): string
    {
        return ($this->send)($this->body);
    }

    public function structured(): RetrieveStructuredResult
    {
        return RetrieveStructuredResult::fromArray(($this->send)([...$this->body, 'format' => 'json']));
    }
}
