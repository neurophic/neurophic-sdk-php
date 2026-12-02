<?php

declare(strict_types=1);

namespace Neurophic\Exceptions;

use Throwable;

final class NeurophicTimeoutException extends NeurophicException
{
    public function __construct(int $timeout, ?Throwable $previous = null)
    {
        parent::__construct("Request timed out after {$timeout} seconds.", 0, 'TIMEOUT', [], null, $previous);
    }
}
