<?php

declare(strict_types=1);

namespace Nbcom\Bitrix24\Dto;

final readonly class DiskStorageData
{
    public function __construct(
        public int $id,
        public string $name,
        public string $entityType,
        public int $entityId,
        public ?int $rootObjectId,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        $rootId = (int) ($data['ROOT_OBJECT_ID'] ?? 0);

        return new self(
            id: (int) ($data['ID'] ?? 0),
            name: (string) ($data['NAME'] ?? ''),
            entityType: (string) ($data['ENTITY_TYPE'] ?? ''),
            entityId: (int) ($data['ENTITY_ID'] ?? 0),
            rootObjectId: $rootId > 0 ? $rootId : null,
        );
    }
}
