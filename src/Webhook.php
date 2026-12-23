<?php

declare(strict_types=1);

namespace Nateq\Sdk;

use Nateq\Sdk\Exceptions\SignatureVerificationException;
use Nateq\Sdk\Types\WebhookEvent;

/** Checks webhook deliveries you receive from Nateq. Needs no API key. */
final class Webhook
{
    /**
     * Proves that a delivery came from Nateq and is recent, then decodes it.
     *
     * Pass the body exactly as it was received. A body that was parsed and encoded again
     * does not match the signature.
     *
     * A delivery can arrive more than once. Its `id` stays the same, so use that to skip repeats.
     *
     * @param array<string, string|list<string|null>> $headers   All request headers. Case does not matter.
     * @param string                                  $secret    The webhook's signing secret.
     * @param int                                     $tolerance Seconds a delivery may be old.
     *
     * @throws SignatureVerificationException if the delivery must not be trusted
     */
    public static function verify(
        string $rawBody,
        array $headers,
        #[\SensitiveParameter]
        string $secret,
        int $tolerance = 300,
    ): WebhookEvent {
        // An empty secret would accept anything signed with an empty key.
        if ($secret === '') {
            throw new SignatureVerificationException('The webhook signing secret is empty.');
        }

        $timestamp = self::header($headers, 'x-webhook-timestamp');
        $signature = self::header($headers, 'x-webhook-signature-v2');
        if ($timestamp === null || $signature === null) {
            throw new SignatureVerificationException('The webhook signature headers are missing.');
        }

        $expected = 'sha256='.hash_hmac('sha256', $timestamp.'.'.$rawBody, $secret);
        if (!hash_equals($expected, $signature)) {
            throw new SignatureVerificationException('The webhook signature does not match.');
        }
        if (!ctype_digit($timestamp) || abs(time() - (int) $timestamp) > $tolerance) {
            throw new SignatureVerificationException('The webhook timestamp is outside the allowed time.');
        }

        $payload = json_decode($rawBody, true);
        if (!is_array($payload)) {
            throw new SignatureVerificationException('The webhook body is not a JSON object.');
        }

        return WebhookEvent::fromArray($payload);
    }

    /** @param array<string, string|list<string|null>> $headers */
    private static function header(array $headers, string $name): ?string
    {
        foreach ($headers as $key => $value) {
            if (strtolower((string) $key) === $name) {
                return is_array($value) ? ($value[0] ?? null) : $value;
            }
        }

        return null;
    }
}
