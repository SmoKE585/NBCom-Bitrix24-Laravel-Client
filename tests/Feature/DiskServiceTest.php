<?php

declare(strict_types=1);

namespace Nbcom\Bitrix24\Tests\Feature;

use Illuminate\Config\Repository;
use Nbcom\Bitrix24\Capabilities\CapabilityRegistry;
use Nbcom\Bitrix24\Exceptions\Bitrix24MalformedResponseException;
use Nbcom\Bitrix24\Services\DiskService;
use Nbcom\Bitrix24\Tests\Support\AllowAllCapabilities;
use Nbcom\Bitrix24\Tests\Support\FakeClient;
use PHPUnit\Framework\TestCase;

final class DiskServiceTest extends TestCase
{
    public function test_reads_storage_pages_and_root_folder(): void
    {
        $client = new FakeClient([
            'disk.storage.getlist' => static fn (array $params): array => $params['start'] === 0
                ? ['result' => [['ID' => '1', 'ENTITY_TYPE' => 'user', 'ENTITY_ID' => '10']], 'total' => 2, 'next' => 50]
                : ['result' => [['ID' => '2', 'ENTITY_TYPE' => 'group', 'ENTITY_ID' => '1058']], 'total' => 2],
            'disk.storage.get' => ['result' => ['ID' => '2', 'ROOT_OBJECT_ID' => '99']],
        ]);
        $service = new DiskService($client, new AllowAllCapabilities);
        $first = $service->storagesPage();
        self::assertSame(2, $first->total);
        self::assertSame(50, $first->nextStart);
        $second = $service->storagesPage($first->nextStart);
        self::assertSame('group', $second->items[0]->entityType);
        self::assertSame(1058, $second->items[0]->entityId);
        self::assertFalse($second->hasMore());
        self::assertSame(99, $service->getStorage($second->items[0]->id)->rootObjectId);
        self::assertSame(['id' => 2], $client->callsFor('disk.storage.get')[0]['params']);
    }

    public function test_reads_children_and_file_metadata(): void
    {
        $client = new FakeClient([
            'disk.folder.getchildren' => ['result' => [['ID' => '9', 'TYPE' => 'folder', 'NAME' => 'Folder'], ['ID' => '10', 'TYPE' => 'file', 'NAME' => 'Report.txt', 'SIZE' => '40', 'UPDATE_TIME' => '2026-10-20T12:00:00+03:00']], 'total' => 4, 'next' => 50],
            'disk.file.get' => ['result' => ['ID' => '10', 'NAME' => 'Report.txt', 'DOWNLOAD_URL' => 'https://bitrix.test/download/10']],
        ]);
        $service = new DiskService($client, new AllowAllCapabilities);
        $page = $service->childrenPage(3, 10);
        self::assertSame('folder', $page->items[0]->type);
        self::assertSame(10, $page->items[1]->id);
        self::assertSame('40', $page->items[1]->fields['SIZE']);
        self::assertSame(50, $page->nextStart);
        self::assertSame(['id' => 3, 'start' => 10], $client->calls[0]['params']);
        self::assertSame('https://bitrix.test/download/10', $service->getFile(10)->downloadUrl);
        self::assertSame(['id' => 10], $client->calls[1]['params']);
    }

    public function test_rejects_non_advancing_pagination(): void
    {
        $service = new DiskService(new FakeClient([
            'disk.folder.getchildren' => ['result' => [], 'next' => 50],
        ]), new AllowAllCapabilities);

        $this->expectException(Bitrix24MalformedResponseException::class);
        $service->childrenPage(1, 50);
    }

    public function test_rejects_missing_result_instead_of_returning_empty_folder(): void
    {
        $service = new DiskService(new FakeClient([
            'disk.folder.getchildren' => ['result' => false],
        ]), new AllowAllCapabilities);

        $this->expectException(Bitrix24MalformedResponseException::class);
        $service->childrenPage(1);
    }

    public function test_disk_scope_and_methods_are_opt_in(): void
    {
        $config = new Repository;
        $registry = new CapabilityRegistry($config);
        self::assertNotContains('disk', $registry->scopes());
        self::assertNotContains('disk.storage.getlist', $registry->allMethods());

        $config->set('bitrix24.features.disk', true);
        self::assertContains('disk', $registry->scopes());
        self::assertSame(['disk.storage.getlist', 'disk.storage.get', 'disk.folder.getchildren', 'disk.file.get'], array_values(array_filter($registry->allMethods(), static fn ($method) => str_starts_with($method, 'disk.'))));
    }
}
