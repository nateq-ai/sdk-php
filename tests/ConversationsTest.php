<?php

declare(strict_types=1);

namespace Nateq\Sdk\Tests;

use Nateq\Sdk\Exceptions\ServerException;
use Nateq\Sdk\Exceptions\TimeoutException;
use Nateq\Sdk\Exceptions\ValidationException;
use Nateq\Sdk\Tests\Support\ClientTestCase;

final class ConversationsTest extends ClientTestCase
{
    public function test_list_pages_towards_older_conversations(): void
    {
        [$nateq, $http] = $this->client([self::ok(
            [['id' => 'v2', 'channel' => 'whatsapp', 'contact' => ['id' => 'c1', 'name' => 'Sara']]],
            ['count' => 1, 'hasPrevious' => true, 'startCursor' => 'new', 'endCursor' => 'old'],
        )]);

        $page = $nateq->conversations()->list(status: 'open', contactId: 'c1', assignedTo: 'u1', teamId: 't1', limit: 1);

        $this->assertRequest($http, 'GET', '/conversations?status=open&contact_id=c1&assigned_to=u1&team_id=t1&limit=1');
        $this->assertTrue($page->hasMore());
        $this->assertSame('old', $page->nextCursor());
        $this->assertSame('new', $page->newestCursor);
        $this->assertSame('Sara', $page->items[0]->contact?->name);
    }

    public function test_paging_after_a_cursor_moves_towards_newer_messages(): void
    {
        [$nateq, $http] = $this->client([self::ok(
            [['id' => 'm1', 'content' => 'hi', 'isInternal' => true]],
            ['hasNext' => true, 'hasPrevious' => true, 'startCursor' => 'a', 'endCursor' => 'b'],
        )]);

        $page = $nateq->conversations()->messages('v1', after: 'x');

        $this->assertRequest($http, 'GET', '/conversations/v1/messages?after=x');
        $this->assertSame('b', $page->nextCursor());
        $this->assertSame('b', $page->newestCursor);
        $this->assertTrue($page->items[0]->isInternal);
    }

    public function test_the_last_page_has_no_next_cursor(): void
    {
        [$nateq] = $this->client([self::ok([['id' => 'm1']], ['hasNext' => true, 'startCursor' => 'a', 'endCursor' => 'b'])]);

        $page = $nateq->conversations()->messages('v1', before: 'x');

        $this->assertFalse($page->hasMore());
        $this->assertNull($page->nextCursor());
    }

    public function test_before_and_after_cannot_be_combined(): void
    {
        [$nateq] = $this->client([]);

        $this->expectException(ValidationException::class);
        $nateq->conversations()->messages('v1', before: 'a', after: 'b');
    }

    public function test_reply_posts_text_and_files(): void
    {
        [$nateq, $http] = $this->client([self::ok(['id' => 'm1', 'content' => 'Hi'], [], 201)]);

        $message = $nateq->conversations()->reply('v1', 'Hi', ['f1']);

        $this->assertRequest($http, 'POST', '/conversations/v1/messages');
        $this->assertSame(['message' => 'Hi', 'fileIds' => ['f1']], $http->lastBody());
        $this->assertSame('m1', $message->id);
    }

    public function test_reply_needs_text_or_files(): void
    {
        [$nateq] = $this->client([]);

        $this->expectException(ValidationException::class);
        $nateq->conversations()->reply('v1', '  ');
    }

    public function test_reply_is_never_repeated_when_the_outcome_is_unknown(): void
    {
        foreach ([self::apiError(500), new TimeoutException('slow')] as $failure) {
            [$nateq, $http] = $this->client([$failure], maxRetries: 2);
            try {
                $nateq->conversations()->reply('v1', 'Hi');
                $this->fail('expected an exception');
            } catch (ServerException|TimeoutException) {
                $this->assertSame(1, $http->callCount());
            }
        }
    }

    public function test_reply_is_retried_when_rate_limited(): void
    {
        [$nateq, $http] = $this->client([self::apiError(429), self::ok(['id' => 'm1'])], maxRetries: 1);

        $nateq->conversations()->reply('v1', 'Hi');

        $this->assertSame(2, $http->callCount());
    }

    public function test_get_close_and_reopen(): void
    {
        [$nateq, $http] = $this->client([
            self::ok(['id' => 'v1', 'status' => 'active']),
            self::ok(['id' => 'v1', 'status' => 'closed']),
            self::ok(['id' => 'v1', 'status' => 'active']),
        ]);

        $this->assertSame('active', $nateq->conversations()->get('v1')->status);
        $this->assertRequest($http, 'GET', '/conversations/v1');

        $this->assertSame('closed', $nateq->conversations()->close('v1')->status);
        $this->assertRequest($http, 'POST', '/conversations/v1/close');

        $nateq->conversations()->reopen('v1');
        $this->assertRequest($http, 'POST', '/conversations/v1/reopen');
    }
}
