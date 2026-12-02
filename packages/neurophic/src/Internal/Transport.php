<?php

declare(strict_types=1);

namespace Neurophic\Internal;

use BackedEnum;
use DateTimeInterface;
use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\RequestOptions;
use Neurophic\Exceptions\NeurophicConnectionException;
use Neurophic\Exceptions\NeurophicException;
use Neurophic\Exceptions\NeurophicTimeoutException;
use Neurophic\Neurophic;

/**
 * @internal
 */
final class Transport
{
    private readonly ClientInterface $http;

    public function __construct(
        private readonly string $apiKey,
        private readonly string $baseUrl,
        private readonly int $timeout,
        ?ClientInterface $http = null,
    ) {
        $this->http = $http ?? new Client;
    }

    /**
     * Null fields are left out of the body and the query string, so the API applies its own defaults.
     *
     * @param  array<string, mixed>|null  $body
     * @param  array<string, mixed>|null  $query
     * @return array<string, mixed>|null
     */
    public function request(string $method, string $path, ?array $body = null, ?array $query = null): ?array
    {
        $options = [
            RequestOptions::HTTP_ERRORS => false,
            RequestOptions::TIMEOUT => $this->timeout,
            RequestOptions::CONNECT_TIMEOUT => $this->timeout,
            RequestOptions::HEADERS => [
                'Authorization' => "Bearer {$this->apiKey}",
                'User-Agent' => 'neurophic-php/'.Neurophic::VERSION,
            ],
        ];

        if ($body !== null) {
            $options[RequestOptions::JSON] = self::encode($body);
        }

        if ($query !== null) {
            $options[RequestOptions::QUERY] = self::encode($query);
        }

        try {
            $response = $this->http->request($method, $this->baseUrl.$path, $options);
        } catch (ConnectException $exception) {
            throw str_contains($exception->getMessage(), 'cURL error 28')
                ? new NeurophicTimeoutException($this->timeout, $exception)
                : new NeurophicConnectionException($exception);
        } catch (GuzzleException $exception) {
            throw new NeurophicConnectionException($exception);
        }

        $status = $response->getStatusCode();

        if ($status >= 400) {
            throw NeurophicException::fromResponse($status, (string) $response->getBody());
        }

        if ($status === 204) {
            return null;
        }

        return Cast::toArray(json_decode((string) $response->getBody(), true));
    }

    /**
     * @param  array<string, mixed>  $fields
     * @return array<string, mixed>
     */
    private static function encode(array $fields): array
    {
        return array_map(self::encodeValue(...), array_filter($fields, static fn (mixed $value): bool => $value !== null));
    }

    private static function encodeValue(mixed $value): mixed
    {
        return match (true) {
            $value instanceof DateTimeInterface => $value->format('Y-m-d\TH:i:s.vP'),
            $value instanceof BackedEnum => $value->value,
            is_array($value) => array_map(self::encodeValue(...), $value),
            default => $value,
        };
    }
}
