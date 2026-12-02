# Neurophic PHP SDK

The official PHP packages for the [Neurophic](https://neurophic.ai) memory API.

| Package | For | Install |
| --- | --- | --- |
| [`neurophic/neurophic`](packages/neurophic) | Any PHP 8.2+ project | `composer require neurophic/neurophic` |
| [`neurophic/laravel`](packages/laravel) | Laravel 12 and 13 (PHP 8.3+) | `composer require neurophic/laravel` |

Documentation: [neurophic.ai/docs/sdk/php](https://neurophic.ai/docs/sdk/php) and
[neurophic.ai/docs/sdk/laravel](https://neurophic.ai/docs/sdk/laravel). Changes are listed
in each package's `CHANGELOG.md`.

## Development

```bash
composer install
composer lint      # Pint
composer analyse   # PHPStan
composer test      # Pest
```

The workspace needs PHP 8.3+. The core package supports PHP 8.2 and CI tests it there on
its own.

## Licence

MIT. See [LICENSE.md](LICENSE.md).
