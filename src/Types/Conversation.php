<?php

declare(strict_types=1);

namespace Nateq\Sdk\Types;

/** A conversation. */
final class Conversation
{
    /**
     * @param string|null $aiPausedAt Set while the AI agent is paused on this conversation.
     * @param array<string, mixed> $raw The full API response, including fields not listed here.
     */
    public function __construct(
        public readonly string $id,
        public readonly string $status,
        public readonly string $channel,
        public readonly ?string $subject,
        public readonly ?string $priority,
        public readonly ?string $contactId,
        public readonly ?Contact $contact,
        public readonly ?string $integrationId,
        public readonly bool $isRead,
        public readonly int $messageCount,
        public readonly ?string $aiPausedAt,
        public readonly ?string $lastMessageAt,
        public readonly ?string $lastCustomerMessageAt,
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
            status: Decode::string($data['status'] ?? null),
            channel: Decode::string($data['channel'] ?? null),
            subject: Decode::nullableString($data['subject'] ?? null),
            priority: Decode::nullableString($data['priority'] ?? null),
            contactId: Decode::nullableString($data['contactId'] ?? null),
            contact: is_array($data['contact'] ?? null) ? Contact::fromArray($data['contact']) : null,
            integrationId: Decode::nullableString($data['integrationId'] ?? null),
            isRead: Decode::bool($data['isRead'] ?? null),
            messageCount: Decode::int($data['messageCount'] ?? null),
            aiPausedAt: Decode::nullableString($data['aiPausedAt'] ?? null),
            lastMessageAt: Decode::nullableString($data['lastMessageAt'] ?? null),
            lastCustomerMessageAt: Decode::nullableString($data['lastCustomerMessageAt'] ?? null),
            createdAt: Decode::string($data['createdAt'] ?? null),
            updatedAt: Decode::string($data['updatedAt'] ?? null),
            raw: $data,
        );
    }
}
