<?php

declare(strict_types=1);

namespace Nateq\Sdk\Types;

/** The outcome of upserting one contact. */
final class UpsertResult
{
    /**
     * @param string|null $id        Null only when a batch row failed.
     * @param bool        $created   False when an existing contact was updated.
     * @param string|null $warning   Set when the contact was saved but some custom fields or tags were not.
     * @param string|null $errorCode Set when a batch row was not saved.
     */
    public function __construct(
        public readonly int $index,
        public readonly ?string $id,
        public readonly bool $created,
        public readonly ?string $warning,
        public readonly ?string $errorCode,
        public readonly ?string $errorMessage,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $error = is_array($data['error'] ?? null) ? $data['error'] : [];

        return new self(
            index: Decode::int($data['index'] ?? null),
            id: Decode::nullableString($data['id'] ?? null),
            created: Decode::bool($data['created'] ?? null),
            warning: Decode::nullableString($data['warning'] ?? null),
            errorCode: Decode::nullableString($error['code'] ?? null),
            errorMessage: Decode::nullableString($error['message'] ?? null),
        );
    }
}
