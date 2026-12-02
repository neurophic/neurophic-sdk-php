<?php

declare(strict_types=1);

namespace Neurophic\Exceptions;

use Throwable;

final class NeurophicConnectionException extends NeurophicException
{
    public function __construct(?Throwable $previous = null)
    {
        parent::__construct('Failed to connect to the Neurophic API.', 0, 'CONNECTION_ERROR', [], null, $previous);
    }
}
