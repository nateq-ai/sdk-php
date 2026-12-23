<?php

declare(strict_types=1);

namespace Nateq\Sdk\Http;

use Nateq\Sdk\Exceptions\ValidationException;

/** An outbound HTTP request, as handed to an {@see HttpClient}. */
final class Request
{
    /**
     * @param array<string, string> $headers
     */
    public function __construct(
        public readonly string $method,
        public readonly string $url,
        public readonly array $headers = [],
        public readonly ?string $body = null,
    ) {
        // A line break would let a caller-supplied value add headers of its own.
        foreach ($headers as $name => $value) {
            if (preg_match('/[\r\n\0]/', $name.$value) === 1) {
                throw new ValidationException('A request header contains a line break or null byte.');
            }
        }
    }
}
