<?php

declare(strict_types=1);

namespace Nateq\Sdk\Resources;

use Nateq\Sdk\Exceptions\ValidationException;
use Nateq\Sdk\Types\Page;
use Nateq\Sdk\Types\WebhookEndpoint;

/**
 * Webhook subscriptions. Reachable at `$nateq->webhooks()`. Needs the `webhooks:manage` scope,
 * and the read scope of each event a webhook subscribes to, such as `tickets:read` for
 * `ticket.created`.
 *
 * To check a delivery you received, use {@see \Nateq\Sdk\Webhook::verify()}.
 */
final class Webhooks extends Resource
{
    /**
     * Subscribes a URL to events.
     *
     * Without a `$secretKey` the API generates one and returns it as `signingSecret` on
     * this result only. Store it: you need it to verify deliveries.
     *
     * @param list<string>          $events         At least one event code.
     * @param string|null           $secretKey      Your own signing secret, 8 characters or more.
     * @param int|null              $timeoutSeconds 1 to 300.
     * @param int|null              $retryCount     0 to 10.
     * @param array<string, string> $headers        Extra headers sent with each delivery.
     */
    public function create(
        string $name,
        string $url,
        array $events,
        ?string $description = null,
        #[\SensitiveParameter]
        ?string $secretKey = null,
        ?int $timeoutSeconds = null,
        ?int $retryCount = null,
        array $headers = [],
    ): WebhookEndpoint {
        if ($events === []) {
            throw new ValidationException('`events` must contain at least one event.');
        }

        return WebhookEndpoint::fromArray(self::data($this->transport->request('POST', '/webhooks', body: self::compact([
            'name' => self::required('name', $name),
            'url' => self::required('url', $url),
            'events' => array_values($events),
            'description' => $description,
            'secretKey' => $secretKey,
            'timeoutSeconds' => $timeoutSeconds,
            'retryCount' => $retryCount,
            'headers' => $headers === [] ? null : (object) $headers,
        ]))));
    }

    /**
     * @param int|null $pageSize Defaults to 20, at most 100.
     *
     * @return Page<WebhookEndpoint>
     */
    public function list(?int $page = null, ?int $pageSize = null): Page
    {
        $response = $this->transport->request(
            'GET',
            '/webhooks',
            query: ['page' => $page, 'page_size' => $pageSize],
            retryOnAmbiguousFailure: true,
        );

        return Page::fromResponse($response, WebhookEndpoint::fromArray(...));
    }

    public function get(string $id): WebhookEndpoint
    {
        return WebhookEndpoint::fromArray(self::data($this->transport->request(
            'GET',
            '/webhooks/'.self::id($id),
            retryOnAmbiguousFailure: true,
        )));
    }

    /**
     * Changes the given settings and leaves the rest as they are.
     *
     * @param list<string>|null          $events  Replaces the whole list.
     * @param string|null                $status  `active` or `inactive`.
     * @param array<string, string>|null $headers Replaces all extra headers.
     */
    public function update(
        string $id,
        ?string $name = null,
        ?string $url = null,
        ?array $events = null,
        ?string $description = null,
        ?string $status = null,
        #[\SensitiveParameter]
        ?string $secretKey = null,
        ?int $timeoutSeconds = null,
        ?int $retryCount = null,
        ?array $headers = null,
    ): WebhookEndpoint {
        $body = self::compact([
            'name' => $name,
            'url' => $url,
            'events' => $events === null ? null : array_values($events),
            'description' => $description,
            'status' => $status,
            'secretKey' => $secretKey,
            'timeoutSeconds' => $timeoutSeconds,
            'retryCount' => $retryCount,
            'headers' => $headers === null ? null : (object) $headers,
        ]);
        if ($body === []) {
            throw new ValidationException('Provide at least one field to update.');
        }

        return WebhookEndpoint::fromArray(self::data($this->transport->request(
            'PATCH',
            '/webhooks/'.self::id($id),
            body: $body,
            retryOnAmbiguousFailure: true,
        )));
    }

    public function delete(string $id): void
    {
        $this->transport->request('DELETE', '/webhooks/'.self::id($id));
    }

    /**
     * Sends a test delivery to the webhook's URL.
     *
     * @param array<string, mixed> $payload Sent as the event's `data`.
     */
    public function test(string $id, string $event, array $payload = []): void
    {
        $this->transport->request('POST', '/webhooks/'.self::id($id).'/test', body: [
            'event' => self::required('event', $event),
            'payload' => (object) $payload,
        ]);
    }
}
