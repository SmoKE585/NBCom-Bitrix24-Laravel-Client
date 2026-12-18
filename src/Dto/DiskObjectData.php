<?php

declare(strict_types=1);

namespace Nbcom\Bitrix24\Dto;

final readonly class DiskObjectData
{
    /** @param array<string, mixed> $fields Original Disk response fields. */
    public function __construct(
        public int $id,
        public string $name,
        public string $type,
        public ?string $downloadUrl,
        public array $fields,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        $downloadUrl = $data['DOWNLOAD_URL'] ?? null;

        return new self(
            id: (int) ($data['ID'] ?? 0),
            name: (string) ($data['NAME'] ?? ''),
            type: (string) ($data['TYPE'] ?? ''),
            downloadUrl: is_string($downloadUrl) && $downloadUrl !== '' ? $downloadUrl : null,
            fields: $data,
        );
    }
}
