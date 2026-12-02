<?php

declare(strict_types=1);

namespace Neurophic\Laravel\Ai;

use Illuminate\Container\Container;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Neurophic\Enums\MemoryRole;
use Neurophic\Enums\RerankMode;
use Neurophic\Laravel\Internal\UserResolver;
use Neurophic\Neurophic;

final class RecallTool implements Tool
{
    /**
     * The roles, sources and rerank options apply to every search and are set here, never by the model.
     *
     * @param  list<MemoryRole>|null  $roles  Whose words to return; the person's own when null.
     * @param  bool  $sources  Also return the original turns the memories were taken from.
     * @param  RerankMode|null  $rerank  Second ranking stage before the cut; the engine's own order when null.
     */
    public function __construct(
        private readonly string $identifier,
        private readonly ?array $roles = null,
        private readonly bool $sources = false,
        private readonly ?RerankMode $rerank = null,
        private readonly ?Neurophic $client = null,
    ) {}

    /**
     * @param  list<MemoryRole>|null  $roles
     */
    public static function for(
        Authenticatable|string $user,
        ?array $roles = null,
        bool $sources = false,
        ?RerankMode $rerank = null,
    ): self {
        return new self(UserResolver::identifier($user), $roles, $sources, $rerank);
    }

    public function description(): string
    {
        return "Search the user's long-term memory for information relevant to a query. "
            .'Returns matching memories as markdown.';
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string()->min(1)->max(2000)->description('What to search for')->required(),
            'goal' => $schema->string()->max(500)->description('Current goal or intent to influence relevance ranking'),
            'since' => $schema->string()->description('ISO 8601 date. Only return memories after this date'),
            'until' => $schema->string()->description('ISO 8601 date. Only return memories before this date'),
            'limit' => $schema->integer()->min(1)->max(20)->description('Maximum number of results (default 10)'),
        ];
    }

    public function handle(Request $request): string
    {
        $client = $this->client ?? Container::getInstance()->make(Neurophic::class);

        $query = $request['query'] ?? null;
        $goal = $request['goal'] ?? null;
        $since = $request['since'] ?? null;
        $until = $request['until'] ?? null;
        $limit = $request['limit'] ?? null;

        return $client->retrieve(
            identifier: $this->identifier,
            query: is_string($query) ? $query : '',
            goal: is_string($goal) ? $goal : null,
            since: is_string($since) ? $since : null,
            until: is_string($until) ? $until : null,
            roles: $this->roles,
            limit: is_numeric($limit) ? (int) $limit : null,
            sources: $this->sources,
            rerank: $this->rerank,
        )->markdown();
    }
}
