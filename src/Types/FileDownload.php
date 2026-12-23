<?php

declare(strict_types=1);

namespace Nateq\Sdk\Types;

/** A temporary download link. */
final class FileDownload
{
    /**
     * @param int $expiresIn Seconds until the link stops working.
     */
    public function __construct(
        public readonly string $url,
        public readonly string $filename,
        public readonly string $contentType,
        public readonly int $fileSize,
        public readonly int $expiresIn,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            url: Decode::string($data['downloadUrl'] ?? null),
            filename: Decode::string($data['filename'] ?? null),
            contentType: Decode::string($data['contentType'] ?? null),
            fileSize: Decode::int($data['fileSize'] ?? null),
            expiresIn: Decode::int($data['expiresIn'] ?? null),
        );
    }
}
