<?php

declare(strict_types=1);

namespace Nateq\Sdk\Types;

/** A finished upload. Use its `id` in `attachmentIds` or `fileIds`. */
final class UploadedFile
{
    public function __construct(
        public readonly string $id,
        public readonly string $filename,
        public readonly string $contentType,
        public readonly int $fileSize,
    ) {
    }
}
