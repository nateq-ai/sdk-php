<?php

declare(strict_types=1);

namespace Nateq\Sdk\Tests\Support;

use Nateq\Sdk\Exceptions\NateqException;
use Nateq\Sdk\Http\Response;
use Nateq\Sdk\Nateq;
use PHPUnit\Framework\TestCase;

/** Builds a client over a {@see FakeHttpClient} and wraps responses in the API envelope. */
abstract class ClientTestCase extends TestCase
{
    protected const KEY = 'nq_live_abcdefghijklmnopqrstuvwxyz0123456789abcdefghij';

    protected const BASE = 'https://api.example.com/api/v1';

    /**
     * @param list<Response|NateqException> $queue
     *
     * @return array{Nateq, FakeHttpClient}
     */
    protected function client(array $queue, int $maxRetries = 0): array
    {
        $http = new FakeHttpClient($queue);

        return [new Nateq(self::KEY, self::BASE, 5.0, $maxRetries, $http), $http];
    }

    protected static function ok(mixed $data, array $meta = [], int $status = 200): Response
    {
        return FakeHttpClient::json($status, ['success' => true, 'data' => $data, 'meta' => $meta]);
    }

    protected static function apiError(int $status, string $code = 'INTERNAL_ERROR'): Response
    {
        return FakeHttpClient::json($status, [
            'success' => false,
            'error' => ['code' => $code, 'message' => 'Nope'],
        ]);
    }

    protected function assertRequest(FakeHttpClient $http, string $method, string $path): void
    {
        $this->assertSame($method, $http->lastRequest()->method);
        $this->assertSame(self::BASE.$path, $http->lastRequest()->url);
    }
}
