<?php

declare(strict_types=1);

namespace Neurophic\Laravel\Internal;

use Illuminate\Contracts\Auth\Authenticatable;
use InvalidArgumentException;

/**
 * @internal
 */
final class UserResolver
{
    public static function identifier(Authenticatable|string $user): string
    {
        if (is_string($user)) {
            return $user;
        }

        $id = $user->getAuthIdentifier();

        if (! is_scalar($id)) {
            throw new InvalidArgumentException('Unable to resolve a string identifier from the given user.');
        }

        return (string) $id;
    }

    public static function name(Authenticatable|string $user): ?string
    {
        if (is_string($user) || ! method_exists($user, 'getAttribute')) {
            return null;
        }

        $name = $user->getAttribute('name');

        return is_string($name) && trim($name) !== '' ? trim($name) : null;
    }
}
