<?php

declare(strict_types=1);

namespace Neurophic\Enums;

enum MemoryRole: string
{
    case User = 'user';
    case Assistant = 'assistant';
}
