<?php

declare(strict_types=1);

namespace Nateq\Sdk\Types;

/** A message in a conversation. */
final class Message
{
    /**
     * @param bool $isInternal A note only your team can see. Never show it to the customer.
     * @param string|null $sendError Why the channel refused the message, if it did.
     * @param array<string, mixed> $raw The full API response, including fields not listed here.
     */
    public function __construct(
        public readonly string $id,
        public readonly string $conversationId,
        public readonly string $type,
        public readonly string $senderType,
        public readonly ?string $senderId,
        public readonly ?string $content,
        public readonly ?string $plainText,
        public readonly bool $isInternal,
        public readonly bool $isRead,
        public readonly ?string $deliveredAt,
        public readonly ?string $readAt,
        public readonly ?string $sendError,
        public readonly ?string $externalId,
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
            conversationId: Decode::string($data['conversationId'] ?? null),
            type: Decode::string($data['type'] ?? null),
            senderType: Decode::string($data['senderType'] ?? null),
            senderId: Decode::nullableString($data['senderId'] ?? null),
            content: Decode::nullableString($data['content'] ?? null),
            plainText: Decode::nullableString($data['plainText'] ?? null),
            isInternal: Decode::bool($data['isInternal'] ?? null),
            isRead: Decode::bool($data['isRead'] ?? null),
            deliveredAt: Decode::nullableString($data['deliveredAt'] ?? null),
            readAt: Decode::nullableString($data['readAt'] ?? null),
            sendError: Decode::nullableString($data['sendError'] ?? null),
            externalId: Decode::nullableString($data['externalId'] ?? null),
            createdAt: Decode::string($data['createdAt'] ?? null),
            updatedAt: Decode::string($data['updatedAt'] ?? null),
            raw: $data,
        );
    }
}
