<?php

declare(strict_types=1);

namespace Nateq\Sdk\Types;

/** A verified webhook delivery. */
final class WebhookEvent
{
    /**
     * @param string               $id    The delivery id. The same on every retry, so use it to skip repeats.
     * @param string               $event The event code.
     * @param mixed                $data  What happened. Its shape depends on the event.
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public readonly string $id,
        public readonly string $event,
        public readonly string $timestamp,
        public readonly string $organizationId,
        public readonly mixed $data,
        public readonly array $metadata,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $metadata = is_array($data['metadata'] ?? null) ? $data['metadata'] : [];

        return new self(
            // From the signed body, not the X-Webhook-Delivery header, which is not signed.
            id: Decode::string($metadata['delivery_id'] ?? null),
            event: Decode::string($data['event'] ?? null),
            timestamp: Decode::string($data['timestamp'] ?? null),
            organizationId: Decode::string($data['organization_id'] ?? null),
            data: $data['data'] ?? null,
            metadata: $metadata,
        );
    }
}
