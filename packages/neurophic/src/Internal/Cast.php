<?php

declare(strict_types=1);

namespace Neurophic\Internal;

/**
 * @internal
 */
final class Cast
{
    /**
     * @return array<string, mixed>
     */
    public static function toArray(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        /** @var array<string, mixed> $value */
        return $value;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function toArrayList(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        return array_values(array_filter(
            array_map(static fn (mixed $item): ?array => is_array($item) ? $item : null, $value),
            static fn (?array $item): bool => $item !== null,
        ));
    }
}
