<?php

declare(strict_types=1);

namespace Nbcom\Bitrix24\Services;

use Nbcom\Bitrix24\Contracts\CapabilityGuardInterface;
use Nbcom\Bitrix24\Contracts\ClientInterface;
use Nbcom\Bitrix24\Dto\DiskObjectData;
use Nbcom\Bitrix24\Dto\DiskStorageData;
use Nbcom\Bitrix24\Dto\Page;
use Nbcom\Bitrix24\Enums\Bitrix24ErrorReason;
use Nbcom\Bitrix24\Exceptions\Bitrix24MalformedResponseException;

final class DiskService
{
    public function __construct(
        private readonly ClientInterface $client,
        private readonly CapabilityGuardInterface $guard,
    ) {}

    /** @return Page<DiskStorageData> */
    public function storagesPage(int $start = 0): Page
    {
        return $this->page('disk.storage.getlist', [], $start, DiskStorageData::fromArray(...));
    }

    public function getStorage(int $id): DiskStorageData
    {
        return DiskStorageData::fromArray($this->get('disk.storage.get', $id));
    }

    /** @return Page<DiskObjectData> */
    public function childrenPage(int $folderId, int $start = 0): Page
    {
        return $this->page('disk.folder.getchildren', ['id' => $folderId], $start, DiskObjectData::fromArray(...));
    }

    public function getFile(int $id): DiskObjectData
    {
        return DiskObjectData::fromArray($this->get('disk.file.get', $id));
    }

    /** @return array<string, mixed> */
    private function get(string $method, int $id): array
    {
        $this->guard->ensure($method);
        $result = $this->client->call($method, ['id' => $id])['result'] ?? null;

        if (! is_array($result) || (int) ($result['ID'] ?? 0) <= 0) {
            throw $this->malformed($method);
        }

        return $result;
    }

    /**
     * @template T of DiskStorageData|DiskObjectData
     *
     * @param  array<string, mixed>  $params
     * @param  callable(array<string, mixed>): T  $map
     * @return Page<T>
     */
    private function page(string $method, array $params, int $start, callable $map): Page
    {
        $start = max(0, $start);
        $this->guard->ensure($method);
        $body = $this->client->call($method, $params + ['start' => $start]);
        $rows = $body['result'] ?? null;
        if (! is_array($rows) || ! array_is_list($rows)) {
            throw $this->malformed($method);
        }

        $items = [];
        foreach ($rows as $row) {
            if (! is_array($row) || (int) ($row['ID'] ?? 0) <= 0) {
                throw $this->malformed($method);
            }
            $items[] = $map($row);
        }

        $total = isset($body['total']) ? (int) $body['total'] : null;
        $next = isset($body['next']) ? (int) $body['next'] : null;
        if ($next === null && $total !== null && $start + count($items) < $total) {
            $next = $start + count($items);
        }
        if ($next !== null && $next <= $start) {
            throw $this->malformed($method);
        }

        return new Page($items, $total, $next);
    }

    private function malformed(string $method): Bitrix24MalformedResponseException
    {
        return new Bitrix24MalformedResponseException(
            message: "Bitrix24 [{$method}] returned an invalid Disk response.",
            reason: Bitrix24ErrorReason::Transport,
            method: $method,
        );
    }
}
