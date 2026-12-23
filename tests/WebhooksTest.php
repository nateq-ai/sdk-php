<?php

declare(strict_types=1);

namespace Nateq\Sdk\Tests;

use Nateq\Sdk\Exceptions\ServerException;
use Nateq\Sdk\Exceptions\SignatureVerificationException;
use Nateq\Sdk\Exceptions\ValidationException;
use Nateq\Sdk\Tests\Support\ClientTestCase;
use Nateq\Sdk\Webhook;
use PHPUnit\Framework\Attributes\DataProvider;

final class WebhooksTest extends ClientTestCase
{
    private const SECRET = 'whsec_test_secret';

    private const BODY = '{"event":"message.received","timestamp":"2026-12-23T10:00:00Z","organization_id":"org-1","data":{"text":"مرحبا"},"metadata":{"delivery_id":"d-1","attempt":1,"version":"1.0"}}';

    // Fixed vector shared with the Node SDK, so the two cannot drift apart.
    private const VECTOR_TIMESTAMP = '1766484000';

    private const VECTOR_SIGNATURE = 'sha256=38f66ea59ad5b1d60e45a0c65b3d9dc056ebfd91a711dfeca4fc08f7a9231edc';

    public function test_create_returns_the_generated_secret(): void
    {
        [$nateq, $http] = $this->client([self::ok(['id' => 'w1', 'events' => ['a.b'], 'signingSecret' => 'whsec_x'], [], 201)]);

        $webhook = $nateq->webhooks()->create('CRM', 'https://example.com/hook', ['a.b'], headers: ['X-A' => '1']);

        $this->assertRequest($http, 'POST', '/webhooks');
        $this->assertSame(
            ['name' => 'CRM', 'url' => 'https://example.com/hook', 'events' => ['a.b'], 'headers' => ['X-A' => '1']],
            $http->lastBody(),
        );
        $this->assertSame('whsec_x', $webhook->signingSecret);
    }

    public function test_create_is_not_repeated_after_a_server_error(): void
    {
        [$nateq, $http] = $this->client([self::apiError(500)], maxRetries: 2);

        try {
            $nateq->webhooks()->create('CRM', 'https://example.com/hook', ['a.b']);
            $this->fail('expected an exception');
        } catch (ServerException) {
            $this->assertSame(1, $http->callCount());
        }
    }

    public function test_create_needs_an_event(): void
    {
        [$nateq] = $this->client([]);

        $this->expectException(ValidationException::class);
        $nateq->webhooks()->create('CRM', 'https://example.com/hook', []);
    }

    public function test_list_get_update_delete_and_test(): void
    {
        [$nateq, $http] = $this->client([
            self::ok([['id' => 'w1']], ['total' => 21, 'page' => 1, 'pageSize' => 20, 'totalPages' => 2]),
            self::ok(['id' => 'w1', 'status' => 'active']),
            self::ok(['id' => 'w1', 'status' => 'inactive']),
            self::ok(['message' => 'sent']),
            self::ok(['message' => 'deleted']),
        ]);

        $page = $nateq->webhooks()->list(page: 1, pageSize: 20);
        $this->assertRequest($http, 'GET', '/webhooks?page=1&page_size=20');
        $this->assertSame(2, $page->nextPage());

        $this->assertSame('active', $nateq->webhooks()->get('w1')->status);

        $this->assertSame('inactive', $nateq->webhooks()->update('w1', status: 'inactive')->status);
        $this->assertRequest($http, 'PATCH', '/webhooks/w1');
        $this->assertSame(['status' => 'inactive'], $http->lastBody());

        $nateq->webhooks()->test('w1', 'message.received');
        $this->assertRequest($http, 'POST', '/webhooks/w1/test');
        $this->assertSame('{"event":"message.received","payload":{}}', $http->lastRequest()->body);

        $nateq->webhooks()->delete('w1');
        $this->assertRequest($http, 'DELETE', '/webhooks/w1');
    }

    private static function sign(string $body, int|string $timestamp, string $secret = self::SECRET): string
    {
        return 'sha256='.hash_hmac('sha256', $timestamp.'.'.$body, $secret);
    }

    public function test_verify_matches_the_shared_vector(): void
    {
        $event = Webhook::verify(self::BODY, [
            'X-Webhook-Timestamp' => self::VECTOR_TIMESTAMP,
            'X-Webhook-Signature-V2' => self::VECTOR_SIGNATURE,
        ], self::SECRET, tolerance: PHP_INT_MAX);

        $this->assertSame('d-1', $event->id);
        $this->assertSame('message.received', $event->event);
        $this->assertSame('org-1', $event->organizationId);
        $this->assertSame(['text' => 'مرحبا'], $event->data);
    }

    public function test_verify_accepts_lower_case_list_headers(): void
    {
        $now = time();

        $event = Webhook::verify(self::BODY, [
            'x-webhook-timestamp' => [(string) $now],
            'x-webhook-signature-v2' => [self::sign(self::BODY, $now)],
        ], self::SECRET);

        $this->assertSame('d-1', $event->id);
    }

    /** @return iterable<string, array{string, array<string, string>, string}> */
    public static function rejected(): iterable
    {
        $now = time();
        $headers = static fn (int|string $ts, string $sig): array => [
            'X-Webhook-Timestamp' => (string) $ts,
            'X-Webhook-Signature-V2' => $sig,
        ];
        $valid = $headers($now, self::sign(self::BODY, $now));

        yield 'changed body' => [self::BODY.' ', $valid, self::SECRET];
        yield 'wrong secret' => [self::BODY, $valid, 'other'];
        yield 'empty secret' => [self::BODY, $headers($now, self::sign(self::BODY, $now, '')), ''];
        yield 'old' => [self::BODY, $headers($now - 400, self::sign(self::BODY, $now - 400)), self::SECRET];
        yield 'future' => [self::BODY, $headers($now + 400, self::sign(self::BODY, $now + 400)), self::SECRET];
        yield 'bad timestamp' => [self::BODY, $headers('soon', self::sign(self::BODY, 'soon')), self::SECRET];
        yield 'no headers' => [self::BODY, [], self::SECRET];
        yield 'body-only signature' => [self::BODY, [
            'X-Webhook-Timestamp' => (string) $now,
            'X-Webhook-Signature' => 'sha256='.hash_hmac('sha256', self::BODY, self::SECRET),
        ], self::SECRET];
        yield 'signed but not JSON' => ['nope', $headers($now, self::sign('nope', $now)), self::SECRET];
    }

    /** @param array<string, string> $headers */
    #[DataProvider('rejected')]
    public function test_verify_rejects(string $body, array $headers, string $secret): void
    {
        $this->expectException(SignatureVerificationException::class);
        Webhook::verify($body, $headers, $secret);
    }
}
