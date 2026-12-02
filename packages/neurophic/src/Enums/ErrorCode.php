<?php

declare(strict_types=1);

namespace Neurophic\Enums;

enum ErrorCode: string
{
    case ValidationError = 'VALIDATION_ERROR';
    case BadRequest = 'BAD_REQUEST';
    case Unauthorized = 'UNAUTHORIZED';
    case InsufficientCredit = 'INSUFFICIENT_CREDIT';
    case ProjectSuspended = 'PROJECT_SUSPENDED';
    case NotFound = 'NOT_FOUND';
    case MemoryLimitReached = 'MEMORY_LIMIT_REACHED';
    case ServiceUnavailable = 'SERVICE_UNAVAILABLE';
    case InternalError = 'INTERNAL_ERROR';
}
