<?php

declare(strict_types=1);

namespace Neurophic;

use Neurophic\Internal\Transport;
use Neurophic\Results\MemoryList;
use Neurophic\Results\MemorySummary;

final readonly class Memories
{
    /**
     * @internal
     */
    public function __construct(private Transport $transport) {}

    /**
     * @param  string  $identifier  Your end-user id.
     * @param  int|null  $page  Minimum 1. Server default is 1.
     * @param  int|null  $perPage  1-50. Server default is 20.
     */
    public function list(string $identifier, ?int $page = null, ?int $perPage = null): MemoryList
    {
        $data = $this->transport->request('GET', '/v1/memories', query: [
            'identifier' => $identifier,
            'page' => $page,
            'perPage' => $perPage,
        ]);

        return MemoryList::fromArray($data ?? []);
    }

    /**
     * @param  string  $identifier  Your end-user id.
     */
    public function get(string $id, string $identifier): MemorySummary
    {
        $data = $this->transport->request('GET', '/v1/memories/'.rawurlencode($id), query: [
            'identifier' => $identifier,
        ]);

        return MemorySummary::fromArray($data ?? []);
    }

    /**
     * @param  string  $identifier  Your end-user id.
     * @param  bool  $restorePrevious  Delete only this version and restore the one it superseded, instead of removing the memory and every version it superseded.
     */
    public function delete(string $id, string $identifier, bool $restorePrevious = false): void
    {
        $this->transport->request('DELETE', '/v1/memories/'.rawurlencode($id), query: [
            'identifier' => $identifier,
            'restorePrevious' => $restorePrevious ? 'true' : null,
        ]);
    }
}
