# Changelog

## 0.1.1 - 2026-12-02

### Changed

- Issues and source links now point at the `neurophic-sdk-php` monorepo, where development happens, instead of the read-only mirror.

## 0.1.0 - 2026-12-02

The first release: a typed client for every endpoint of the Neurophic memory API.

### Added

- `Neurophic` client with `ingest()`, `context()` and `retrieve()`; the API key falls back to `NEUROPHIC_API_KEY`.
- `retrieve()` builds the call; `->markdown()` returns Markdown ready for a prompt, `->structured()` the same results as typed objects (`RetrievedMemory`, `RetrievedObservation`, `RetrievedPattern`, `RetrievedSource`).
- `$client->memory->list()`, `get()` and `delete()`, with `restorePrevious` on delete.
- `MemoryRole` and `RerankMode` enums; dates accepted as ISO 8601 strings or any `DateTimeInterface`.
- `NeurophicException` with the API's status, error code and validation details; `NeurophicTimeoutException` and `NeurophicConnectionException` for transport failures.
- Guzzle 7 or 8, PHP 8.2 or later. Pass your own Guzzle client to add middleware, proxies or retries; the client never retries by itself.
