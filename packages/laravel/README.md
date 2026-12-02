# Neurophic for Laravel

Laravel integration for the [Neurophic](https://neurophic.ai) memory API: a facade, per-user scoping and tools for the [Laravel AI SDK](https://laravel.com/docs/ai-sdk).

## Installation

```bash
composer require neurophic/laravel
```

Requires PHP 8.3+ and Laravel 12+.

Set your project key in `.env`:

```
NEUROPHIC_API_KEY=nph_xxx
```

Optionally publish the config:

```bash
php artisan vendor:publish --tag=neurophic-config
```

## Usage

```php
use Neurophic\Laravel\Facades\Neurophic;

Neurophic::ingest('user-123', 'Prefers oat milk');
Neurophic::retrieve('user-123', 'coffee preferences')->markdown();
```

The facade takes the same arguments as the [`neurophic/neurophic`](https://packagist.org/packages/neurophic/neurophic) client. The client itself is bound in the container, so you can also type-hint `Neurophic\Neurophic`.

### Per-user scoping

`Neurophic::for()` binds the client to one user, so you never pass an identifier. Given an authenticated user, the identifier is its auth identifier and the display name its `name` attribute; a plain string works too.

```php
use Neurophic\Enums\MemoryRole;
use Neurophic\Enums\RerankMode;

$memory = Neurophic::for($request->user());

$memory->ingest('Prefers oat milk');
$memory->ingest('Suggested the flat white', role: MemoryRole::Assistant);
$memory->context('coffee preferences');
$memory->retrieve('coffee preferences', rerank: RerankMode::Fast)->markdown();
$memory->retrieve('coffee preferences', sources: true)->structured();
$memory->list();
$memory->get($id);
$memory->delete($id);
```

## Laravel AI tools

Give any [Laravel AI](https://laravel.com/docs/ai-sdk) agent long-term memory with `RecallTool` and `RememberTool`. Laravel AI is optional, so install it first:

```bash
composer require laravel/ai
```

```php
namespace App\Ai\Agents;

use App\Models\User;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasTools;
use Laravel\Ai\Promptable;
use Neurophic\Enums\MemoryRole;
use Neurophic\Enums\RerankMode;
use Neurophic\Laravel\Ai\RecallTool;
use Neurophic\Laravel\Ai\RememberTool;

class Assistant implements Agent, HasTools
{
    use Promptable;

    public function __construct(public User $user) {}

    public function instructions(): string
    {
        return 'You are a helpful assistant with long-term memory. '
            .'Recall relevant memories before answering, and remember important new facts.';
    }

    public function tools(): iterable
    {
        return [
            RecallTool::for($this->user, roles: [MemoryRole::User, MemoryRole::Assistant], rerank: RerankMode::Fast),
            RememberTool::for($this->user),
        ];
    }
}
```

- `RememberTool` takes `content`.
- `RecallTool` takes `query` and optional `goal`, `since`, `until` and `limit`.

`roles`, `sources` and `rerank` on `RecallTool::for()` apply to every search and are set by you, never by the model.

Or put remembered context straight into the system prompt:

```php
public function instructions(): string
{
    $context = Neurophic::for($this->user)->context('user preferences and history');

    return 'You are a helpful assistant.'
        .($context !== '' ? "\n\n## Context from memory\n{$context}" : '');
}
```

Laravel AI's built-in conversation memory covers a single conversation. Neurophic is the long-term layer: memories persist across conversations, sessions and channels.

## Errors

Every API failure throws `Neurophic\Exceptions\NeurophicException`. See the [`neurophic/neurophic`](https://packagist.org/packages/neurophic/neurophic) README for the error model.

## Documentation

Full reference at [neurophic.ai/docs/sdk/laravel](https://neurophic.ai/docs/sdk/laravel).

## License

MIT
