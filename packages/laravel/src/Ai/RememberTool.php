<?php

declare(strict_types=1);

namespace Neurophic\Laravel\Ai;

use Illuminate\Container\Container;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Neurophic\Laravel\Internal\UserResolver;
use Neurophic\Neurophic;

final class RememberTool implements Tool
{
    public function __construct(
        private readonly string $identifier,
        private readonly ?string $name = null,
        private readonly ?Neurophic $client = null,
    ) {}

    public static function for(Authenticatable|string $user): self
    {
        return new self(UserResolver::identifier($user), UserResolver::name($user));
    }

    public function description(): string
    {
        return "Store a piece of information in the user's long-term memory. "
            .'Writes are queued, not stored instantly.';
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'content' => $schema->string()->min(1)->max(10000)->description('The information to remember')->required(),
        ];
    }

    public function handle(Request $request): string
    {
        $client = $this->client ?? Container::getInstance()->make(Neurophic::class);

        $content = $request['content'] ?? null;

        $result = $client->ingest($this->identifier, is_string($content) ? $content : '', $this->name);

        return "Memory queued (id: {$result->id}).";
    }
}
