<?php

declare(strict_types=1);

namespace Nateq\Sdk\Types;

/** A stored file. */
final class File
{
    /**
     * @param string|null $scanStatus `pending`, `clean` or `infected`; null when the file was not scanned separately.
     * @param array<string, mixed> $raw The full API response, including fields not listed here.
     */
    public function __construct(
        public readonly string $id,
        public readonly string $filename,
        public readonly string $contentType,
        public readonly string $fileType,
        public readonly int $fileSize,
        public readonly string $fileUrl,
        public readonly ?string $thumbnailUrl,
        public readonly ?string $scanStatus,
        public readonly string $createdAt,
        public readonly string $updatedAt,
        public readonly array $raw,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: Decode::string($data['id'] ?? null),
            filename: Decode::string($data['filename'] ?? null),
            contentType: Decode::string($data['contentType'] ?? null),
            fileType: Decode::string($data['fileType'] ?? null),
            fileSize: Decode::int($data['fileSize'] ?? null),
            fileUrl: Decode::string($data['fileUrl'] ?? null),
            thumbnailUrl: Decode::nullableString($data['thumbnailUrl'] ?? null),
            scanStatus: Decode::nullableString($data['scanStatus'] ?? null),
            createdAt: Decode::string($data['createdAt'] ?? null),
            updatedAt: Decode::string($data['updatedAt'] ?? null),
            raw: $data,
        );
    }
}
