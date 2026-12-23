<?php

declare(strict_types=1);

namespace Nateq\Sdk\Types;

/** The outcome of upserting a batch of contacts. */
final class UpsertBatchResult
{
    /**
     * @param list<UpsertResult> $results One per contact, in the order given.
     */
    public function __construct(
        public readonly array $results,
        public readonly int $created,
        public readonly int $updated,
        public readonly int $failed,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            results: Decode::objects($data['results'] ?? null, UpsertResult::fromArray(...)),
            created: Decode::int($data['created'] ?? null),
            updated: Decode::int($data['updated'] ?? null),
            failed: Decode::int($data['failed'] ?? null),
        );
    }
}
