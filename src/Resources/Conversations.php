<?php

declare(strict_types=1);

namespace Nateq\Sdk\Resources;

use Nateq\Sdk\Exceptions\ValidationException;
use Nateq\Sdk\Types\Conversation;
use Nateq\Sdk\Types\CursorPage;
use Nateq\Sdk\Types\Message;

/**
 * Conversations on every channel. Reachable at `$nateq->conversations()`.
 *
 * Reading needs the `conversations:read` scope, replying `conversations:send`, and everything
 * else `conversations:write`, which includes replying.
 */
final class Conversations extends Resource
{
    /**
     * Lists conversations, most recently active first.
     *
     * Returns only what the owner of the API key may see in the inbox.
     *
     * @param string|null $status  `open`, `pending`, `snoozed` or `resolved`. The API ignores any other value.
     * @param string|null $channel e.g. `whatsapp`, `instagram`, `facebook`, `live_chat`.
     * @param string|null $before  Cursor: continue towards older conversations.
     * @param string|null $after   Cursor: continue towards newer conversations.
     *
     * @return CursorPage<Conversation>
     */
    public function list(
        ?string $status = null,
        ?string $channel = null,
        ?string $contactId = null,
        ?string $assignedTo = null,
        ?string $teamId = null,
        ?int $limit = null,
        ?string $before = null,
        ?string $after = null,
    ): CursorPage {
        return $this->page('/conversations', [
            'status' => $status,
            'channel' => $channel,
            'contact_id' => $contactId,
            'assigned_to' => $assignedTo,
            'team_id' => $teamId,
        ], $limit, $before, $after, Conversation::fromArray(...));
    }

    public function get(string $id): Conversation
    {
        return Conversation::fromArray(self::data($this->transport->request(
            'GET',
            '/conversations/'.self::id($id),
            retryOnAmbiguousFailure: true,
        )));
    }

    /**
     * Reads messages, starting from the latest. Within a page the oldest comes first.
     *
     * Includes your team's internal notes. Check `isInternal` before showing a message
     * to a customer.
     *
     * @param int|null    $limit  1 to 100. Defaults to 50.
     * @param string|null $before Cursor: continue towards older messages.
     * @param string|null $after  Cursor: continue towards newer messages.
     *
     * @return CursorPage<Message>
     */
    public function messages(string $id, ?int $limit = null, ?string $before = null, ?string $after = null): CursorPage
    {
        return $this->page(
            '/conversations/'.self::id($id).'/messages',
            [],
            $limit,
            $before,
            $after,
            Message::fromArray(...),
        );
    }

    /**
     * Sends a message in an existing conversation. To start one on WhatsApp, use
     * {@see WhatsApp::sendTemplate()}.
     *
     * The message is posted as the teammate who owns the API key, and it pauses the AI
     * agent on this conversation.
     *
     * Not repeated automatically after a timeout or 5xx, because the customer may already
     * have received it. Check {@see messages()} before sending again.
     *
     * @param string       $message Up to 5000 characters. May be empty when there are files.
     * @param list<string> $fileIds IDs from {@see Files::upload()}.
     */
    public function reply(string $id, string $message = '', array $fileIds = []): Message
    {
        if (trim($message) === '' && $fileIds === []) {
            throw new ValidationException('Provide `message`, `fileIds`, or both.');
        }

        return Message::fromArray(self::data($this->transport->request(
            'POST',
            '/conversations/'.self::id($id).'/messages',
            body: self::compact([
                'message' => $message === '' ? null : $message,
                'fileIds' => $fileIds === [] ? null : array_values($fileIds),
            ]),
        )));
    }

    public function close(string $id): Conversation
    {
        return $this->act($id, 'close');
    }

    public function reopen(string $id): Conversation
    {
        return $this->act($id, 'reopen');
    }

    private function act(string $id, string $action): Conversation
    {
        return Conversation::fromArray(self::data(
            $this->transport->request('POST', '/conversations/'.self::id($id).'/'.$action),
        ));
    }

    /**
     * @template T of object
     *
     * @param array<string, mixed>              $filters
     * @param callable(array<string, mixed>): T $decode
     *
     * @return CursorPage<T>
     */
    private function page(string $path, array $filters, ?int $limit, ?string $before, ?string $after, callable $decode): CursorPage
    {
        if ($before !== null && $after !== null) {
            throw new ValidationException('Provide `before` or `after`, not both.');
        }

        $response = $this->transport->request(
            'GET',
            $path,
            query: $filters + ['limit' => $limit, 'before' => $before, 'after' => $after],
            retryOnAmbiguousFailure: true,
        );

        return CursorPage::fromResponse($response, $decode, towardsNewer: $after !== null);
    }
}
