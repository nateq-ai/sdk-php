<?php

declare(strict_types=1);

namespace Nateq\Sdk\Types;

/** A webhook subscription. */
final class WebhookEndpoint
{
    /**
     * @param list<string> $events
     * @param string|null $signingSecret Only on the result of `create()`, and only when the API generated it.
     * @param array<string, mixed> $raw The full API response, including fields not listed here.
     */
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly string $url,
        public readonly array $events,
        public readonly ?string $description,
        public readonly string $status,
        public readonly int $timeoutSeconds,
        public readonly int $retryCount,
        public readonly ?string $lastSentAt,
        public readonly ?string $lastSuccessAt,
        public readonly ?string $lastErrorAt,
        public readonly ?string $lastError,
        public readonly ?string $signingSecret,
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
            name: Decode::string($data['name'] ?? null),
            url: Decode::string($data['url'] ?? null),
            events: Decode::stringList($data['events'] ?? null),
            description: Decode::nullableString($data['description'] ?? null),
            status: Decode::string($data['status'] ?? null),
            timeoutSeconds: Decode::int($data['timeoutSeconds'] ?? null),
            retryCount: Decode::int($data['retryCount'] ?? null),
            lastSentAt: Decode::nullableString($data['lastSentAt'] ?? null),
            lastSuccessAt: Decode::nullableString($data['lastSuccessAt'] ?? null),
            lastErrorAt: Decode::nullableString($data['lastErrorAt'] ?? null),
            lastError: Decode::nullableString($data['lastError'] ?? null),
            signingSecret: Decode::nullableString($data['signingSecret'] ?? null),
            createdAt: Decode::string($data['createdAt'] ?? null),
            updatedAt: Decode::string($data['updatedAt'] ?? null),
            raw: $data,
        );
    }
}
