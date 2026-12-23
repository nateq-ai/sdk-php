<?php

declare(strict_types=1);

namespace Nateq\Sdk\Types;

/** A contact. */
final class Contact
{
    /**
     * @param array<string, mixed> $raw The full API response, including fields not listed here.
     */
    public function __construct(
        public readonly string $id,
        public readonly string $type,
        public readonly ?string $name,
        public readonly ?string $email,
        public readonly ?string $phone,
        public readonly ?string $country,
        public readonly ?string $language,
        public readonly ?string $companyId,
        public readonly ?string $position,
        public readonly ?string $avatar,
        public readonly ?string $externalId,
        public readonly ?string $source,
        public readonly bool $isVip,
        public readonly bool $isAnonymous,
        public readonly bool $doNotContact,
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
            type: Decode::string($data['type'] ?? null),
            name: Decode::nullableString($data['name'] ?? null),
            email: Decode::nullableString($data['email'] ?? null),
            phone: Decode::nullableString($data['phone'] ?? null),
            country: Decode::nullableString($data['country'] ?? null),
            language: Decode::nullableString($data['language'] ?? null),
            companyId: Decode::nullableString($data['companyId'] ?? null),
            position: Decode::nullableString($data['position'] ?? null),
            avatar: Decode::nullableString($data['avatar'] ?? null),
            externalId: Decode::nullableString($data['externalId'] ?? null),
            source: Decode::nullableString($data['source'] ?? null),
            isVip: Decode::bool($data['isVip'] ?? null),
            isAnonymous: Decode::bool($data['isAnonymous'] ?? null),
            doNotContact: Decode::bool($data['doNotContact'] ?? null),
            createdAt: Decode::string($data['createdAt'] ?? null),
            updatedAt: Decode::string($data['updatedAt'] ?? null),
            raw: $data,
        );
    }
}
