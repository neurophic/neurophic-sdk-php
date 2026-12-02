<?php

declare(strict_types=1);

namespace Neurophic\Enums;

enum RerankMode: string
{
    case None = 'none';
    case Fast = 'fast';
    case Thorough = 'thorough';
}
