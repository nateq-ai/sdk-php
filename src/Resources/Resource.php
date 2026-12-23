<?php

declare(strict_types=1);

namespace Nateq\Sdk\Resources;

use Nateq\Sdk\Exceptions\ValidationException;
use Nateq\Sdk\Http\Transport;

/**
 * Shared plumbing for resources that answer with the `{success, data, meta}` envelope.
 *
 * @internal
 */
abstract class Resource
{
    public function __construct(protected readonly Transport $transport)
    {
    }

    /**
     * The `data` object of a response.
     *
     * @param array<string, mixed> $response
     *
     * @return array<string, mixed>
     */
    protected static function data(array $response): array
    {
        return is_array($response['data'] ?? null) ? $response['data'] : [];
    }

    /**
     * Drops null entries, so an omitted argument is absent from the request.
     *
     * @param array<string, mixed> $values
     *
     * @return array<string, mixed>
     */
    protected static function compact(array $values): array
    {
        return array_filter($values, static fn ($value) => $value !== null);
    }

    /** Validates an id and encodes it for use in a path. */
    protected static function id(string $id): string
    {
        return Transport::pathSegment($id);
    }

    protected static function required(string $name, string $value): string
    {
        if (trim($value) === '') {
            throw new ValidationException(sprintf('`%s` is required.', $name));
        }

        return $value;
    }

    /** @return array<string, string> */
    protected static function idempotency(?string $key): array
    {
        if ($key === null) {
            return [];
        }
        // The same rule the API applies.
        if (preg_match('/^[\x21-\x7E]{1,255}$/D', $key) !== 1) {
            throw new ValidationException('`idempotencyKey` must be 1 to 255 printable ASCII characters without spaces.');
        }

        return ['Idempotency-Key' => $key];
    }
}
