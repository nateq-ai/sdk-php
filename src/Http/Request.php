<?php

declare(strict_types=1);

namespace Nateq\Sdk\Http;

use Nateq\Sdk\Exceptions\ValidationException;

/** An outbound HTTP request, as handed to an {@see HttpClient}. */
final class Request
{
    /**
     * The arguments are hidden from stack traces: they hold the API key, upload URLs
     * and customer data.
     *
     * @param array<string, string> $headers
     */
    public function __construct(
        public readonly string $method,
        #[\SensitiveParameter]
        public readonly string $url,
        #[\SensitiveParameter]
        public readonly array $headers = [],
        #[\SensitiveParameter]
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
