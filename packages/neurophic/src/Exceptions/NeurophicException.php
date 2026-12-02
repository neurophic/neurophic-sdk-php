<?php

declare(strict_types=1);

namespace Neurophic\Exceptions;

use Neurophic\Enums\ErrorCode;
use Neurophic\Internal\Cast;
use RuntimeException;
use Throwable;

class NeurophicException extends RuntimeException
{
    /**
     * @param  list<ValidationDetail>  $details
     */
    public function __construct(
        string $message,
        public readonly int $status,
        public readonly string $errorCode,
        public readonly array $details = [],
        public readonly mixed $body = null,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    public function knownCode(): ?ErrorCode
    {
        return ErrorCode::tryFrom($this->errorCode);
    }

    public static function fromResponse(int $status, string $body): self
    {
        $decoded = json_decode($body, true);

        if (
            is_array($decoded)
            && is_array($decoded['error'] ?? null)
            && is_string($decoded['error']['code'] ?? null)
            && is_string($decoded['error']['message'] ?? null)
        ) {
            $error = $decoded['error'];

            $details = [];
            foreach (Cast::toArrayList($error['details'] ?? null) as $detail) {
                if (is_string($detail['field'] ?? null) && is_string($detail['message'] ?? null)) {
                    $details[] = new ValidationDetail($detail['field'], $detail['message']);
                }
            }

            return new self($error['message'], $status, $error['code'], $details, $decoded);
        }

        if ($body !== '') {
            return new self(substr($body, 0, 200), $status, 'UNKNOWN', [], is_array($decoded) ? $decoded : $body);
        }

        return new self("HTTP {$status} error", $status, 'UNKNOWN');
    }
}
