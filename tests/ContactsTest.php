<?php

declare(strict_types=1);

namespace Nateq\Sdk\Tests;

use Nateq\Sdk\Exceptions\NateqException;
use Nateq\Sdk\Exceptions\ServerException;
use Nateq\Sdk\Exceptions\TimeoutException;
use Nateq\Sdk\Exceptions\ValidationException;
use Nateq\Sdk\Tests\Support\ClientTestCase;

final class ContactsTest extends ClientTestCase
{
    public function test_list_sends_the_query_names_the_api_reads(): void
    {
        [$nateq, $http] = $this->client([self::ok(
            [['id' => 'c1', 'name' => 'Sara', 'tags' => [['id' => 't1', 'name' => 'VIP']]]],
            ['total' => 3, 'page' => 1, 'pageSize' => 1, 'totalPages' => 3, 'hasNext' => true],
        )]);

        $page = $nateq->contacts()->list(search: 'sa ra', doNotContact: false, hasEmail: true, tagIds: ['t1', 't2'], page: 1, pageSize: 1);

        $this->assertRequest($http, 'GET', '/contacts?search=sa%20ra&do_not_contact=false&has_email=true&tags%5B%5D=t1&tags%5B%5D=t2&page=1&page_size=1');
        $this->assertCount(1, $page);
        $this->assertSame(3, $page->total);
        $this->assertTrue($page->hasMore());
        $this->assertSame(2, $page->nextPage());
        $this->assertSame('Sara', $page->items[0]->name);
        $this->assertSame('VIP', $page->items[0]->raw['tags'][0]['name']);
    }

    public function test_an_empty_list_may_come_back_as_null(): void
    {
        [$nateq] = $this->client([self::ok(null, ['page' => 1, 'pageSize' => 50])]);

        $page = $nateq->contacts()->list();

        $this->assertCount(0, $page);
        $this->assertFalse($page->hasMore());
        $this->assertNull($page->nextPage());
    }

    public function test_create_sends_only_what_was_given(): void
    {
        [$nateq, $http] = $this->client([self::ok(['id' => 'c1', 'email' => 'a@example.com'], [], 201)]);

        $contact = $nateq->contacts()->create(source: 'api', email: 'a@example.com', idempotencyKey: 'job-1');

        $this->assertRequest($http, 'POST', '/contacts');
        $this->assertSame(['source' => 'api', 'email' => 'a@example.com'], $http->lastBody());
        $this->assertSame('job-1', $http->lastRequest()->headers['Idempotency-Key']);
        $this->assertSame('c1', $contact->id);
    }

    public function test_create_is_not_repeated_after_a_server_error(): void
    {
        [$nateq, $http] = $this->client([self::apiError(500)], maxRetries: 2);

        try {
            $nateq->contacts()->create(source: 'api', idempotencyKey: 'job-1');
            $this->fail('expected an exception');
        } catch (ServerException) {
            $this->assertSame(1, $http->callCount());
        }
    }

    public function test_upsert_reports_whether_it_created(): void
    {
        [$nateq, $http] = $this->client([self::ok(['index' => 0, 'id' => 'c1', 'created' => true], [], 201)]);

        $result = $nateq->contacts()->upsert(externalId: 'crm-7', customFields: ['1' => 'gold']);

        $this->assertRequest($http, 'POST', '/contacts/upsert');
        $this->assertSame('{"externalId":"crm-7","customFields":{"1":"gold"}}', $http->lastRequest()->body);
        $this->assertSame('c1', $result->id);
        $this->assertTrue($result->created);
        $this->assertNull($result->warning);
    }

    public function test_upsert_needs_something_to_match_on(): void
    {
        [$nateq, $http] = $this->client([]);

        $this->expectException(ValidationException::class);
        try {
            $nateq->contacts()->upsert(name: 'Sara');
        } finally {
            $this->assertSame(0, $http->callCount());
        }
    }

    public function test_upsert_retries_with_one_key_and_uses_a_new_key_per_call(): void
    {
        $saved = self::ok(['id' => 'c1', 'created' => false]);
        [$nateq, $http] = $this->client([
            new TimeoutException('slow'),
            self::apiError(409, 'IDEMPOTENCY_IN_PROGRESS'),
            $saved,
            $saved,
        ], maxRetries: 2);

        $nateq->contacts()->upsert(email: 'a@example.com');
        $nateq->contacts()->upsert(email: 'a@example.com');

        $keys = array_map(static fn ($r) => $r->headers['Idempotency-Key'], $http->requests);
        $this->assertCount(4, $keys);
        $this->assertNotSame('', $keys[0]);
        $this->assertSame($keys[0], $keys[1]);
        $this->assertSame($keys[0], $keys[2]);
        $this->assertNotSame($keys[0], $keys[3]);
    }

    public function test_other_conflicts_are_not_retried(): void
    {
        [$nateq, $http] = $this->client([self::apiError(409, 'CONFLICT')], maxRetries: 2);

        try {
            $nateq->contacts()->upsert(email: 'a@example.com');
            $this->fail('expected an exception');
        } catch (NateqException $e) {
            $this->assertSame('CONFLICT', $e->errorCode);
            $this->assertSame(1, $http->callCount());
        }
    }

    public function test_upsert_batch_reports_each_row(): void
    {
        [$nateq, $http] = $this->client([self::ok([
            'results' => [
                ['index' => 0, 'id' => 'c1', 'created' => true],
                ['index' => 1, 'created' => false, 'error' => ['code' => 'INVALID_EMAIL', 'message' => 'bad']],
            ],
            'created' => 1, 'updated' => 0, 'failed' => 1,
        ])]);

        $result = $nateq->contacts()->upsertBatch([['email' => 'a@example.com', 'customFields' => []], ['email' => 'x']]);

        $this->assertRequest($http, 'POST', '/contacts/upsert/batch');
        $this->assertSame('{"contacts":[{"email":"a@example.com","customFields":{}},{"email":"x"}]}', $http->lastRequest()->body);
        $this->assertSame(1, $result->failed);
        $this->assertSame('INVALID_EMAIL', $result->results[1]->errorCode);
        $this->assertNull($result->results[1]->id);
    }

    public function test_upsert_batch_checks_its_size(): void
    {
        [$nateq] = $this->client([]);

        foreach ([[], array_fill(0, 1001, ['email' => 'a@example.com'])] as $contacts) {
            try {
                $nateq->contacts()->upsertBatch($contacts);
                $this->fail('expected an exception');
            } catch (ValidationException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_update_puts_and_retries(): void
    {
        [$nateq, $http] = $this->client([self::apiError(502), self::ok(['id' => 'c1', 'isVip' => true])], maxRetries: 1);

        $contact = $nateq->contacts()->update('c/1', isVip: true);

        $this->assertRequest($http, 'PUT', '/contacts/c%2F1');
        $this->assertSame(['isVip' => true], $http->lastBody());
        $this->assertSame(2, $http->callCount());
        $this->assertTrue($contact->isVip);
    }

    public function test_update_needs_a_change(): void
    {
        [$nateq] = $this->client([]);

        $this->expectException(ValidationException::class);
        $nateq->contacts()->update('c1');
    }

    public function test_delete_is_not_repeated_after_a_server_error(): void
    {
        [$nateq, $http] = $this->client([self::ok(null), self::apiError(500)], maxRetries: 2);

        $nateq->contacts()->delete('c1');
        $this->assertRequest($http, 'DELETE', '/contacts/c1');
        $this->assertNull($http->lastRequest()->body);

        try {
            $nateq->contacts()->delete('c1');
            $this->fail('expected an exception');
        } catch (ServerException) {
            $this->assertSame(2, $http->callCount());
        }
    }

    public function test_ids_cannot_point_at_another_endpoint(): void
    {
        [$nateq, $http] = $this->client([]);

        foreach (['.', '..', ' '] as $id) {
            foreach ([
                static fn () => $nateq->contacts()->delete($id),
                static fn () => $nateq->conversations()->close($id),
                static fn () => $nateq->emails()->get($id),
            ] as $call) {
                try {
                    $call();
                    $this->fail('expected an exception');
                } catch (ValidationException) {
                    $this->addToAssertionCount(1);
                }
            }
        }
        $this->assertSame(0, $http->callCount());
    }

    public function test_idempotency_keys_cannot_add_headers(): void
    {
        [$nateq, $http] = $this->client([]);

        foreach (["k\r\nX-Evil: 1", "k\n", '', 'has space', str_repeat('k', 256)] as $key) {
            try {
                $nateq->contacts()->create(source: 'api', idempotencyKey: $key);
                $this->fail('expected an exception');
            } catch (ValidationException) {
                $this->addToAssertionCount(1);
            }
        }
        $this->assertSame(0, $http->callCount());
    }
}
