# Changelog

## 0.1.1 - 2026-12-02

### Changed

- Issues and source links now point at the `neurophic-sdk-php` monorepo, where development happens, instead of the read-only mirror.

## 0.1.0 - 2026-12-02

The first release: Laravel integration for the Neurophic memory API.

### Added

- `Neurophic` facade over the core client, configured from `config/neurophic.php` (`NEUROPHIC_API_KEY`, `NEUROPHIC_BASE_URL`, `NEUROPHIC_TIMEOUT`).
- `Neurophic::for($user)` scoped client: `ingest()`, `context()`, `retrieve()->markdown()` / `->structured()`, `list()`, `get()` and `delete()` for one identifier, taking an authenticated user or a string.
- `RecallTool` and `RememberTool` for Laravel AI agents. Laravel AI is optional: `composer require laravel/ai` to use them.
- Laravel 12 and 13, PHP 8.3 or later.
