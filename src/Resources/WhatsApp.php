<?php

declare(strict_types=1);

namespace Nateq\Sdk\Resources;

use Nateq\Sdk\Types\Decode;

/** WhatsApp template messages. Reachable at `$nateq->whatsapp()`. */
final class WhatsApp extends Resource
{
    /**
     * Sends an approved template, which can start a conversation. Returns the WhatsApp
     * message id. Needs the `templates:send` scope
     * (`templates:write` includes it).
     *
     * The message appears in the inbox, on the contact's open WhatsApp conversation or a new
     * one. To answer in an existing conversation, use {@see Conversations::reply()}.
     *
     * Not repeated automatically after a timeout or 5xx, because the customer may already
     * have received it.
     *
     * @param string       $from             One of your connected WhatsApp numbers.
     * @param string       $phoneNumber      The recipient.
     * @param string       $templateName     The name in WhatsApp Manager.
     * @param string|null  $language         Needed when the template exists in several languages.
     * @param list<string> $bodyParameters   Values for the body variables, in order.
     * @param list<array{index: int, text: string}> $buttonParameters Values for dynamic URL buttons.
     * @param string|null  $otpCode          For authentication templates; send it without other parameters.
     * @param string|null  $contactName      Names the contact if they have no name yet.
     * @param string|null  $conversationId   Show the message on this conversation.
     * @param string|null  $idempotencyKey   Repeating a successful call with the same key within
     *   24 hours returns the first result instead of sending again. It does not protect a call
     *   that failed with a 5xx.
     */
    public function sendTemplate(
        string $from,
        string $phoneNumber,
        string $templateName,
        ?string $language = null,
        array $bodyParameters = [],
        array $buttonParameters = [],
        #[\SensitiveParameter]
        ?string $otpCode = null,
        ?string $contactName = null,
        ?string $conversationId = null,
        ?string $idempotencyKey = null,
    ): string {
        $data = self::data($this->transport->request('POST', '/templates/whatsapp/send', body: self::compact([
            'from' => self::required('from', $from),
            'phoneNumber' => self::required('phoneNumber', $phoneNumber),
            'templateName' => self::required('templateName', $templateName),
            'language' => $language,
            'bodyParameters' => $bodyParameters === [] ? null : array_values($bodyParameters),
            'buttonParameters' => $buttonParameters === [] ? null : array_values($buttonParameters),
            'otpCode' => $otpCode,
            'contactName' => $contactName,
            'conversationId' => $conversationId,
        ]), headers: self::idempotency($idempotencyKey)));

        return Decode::string($data['messageId'] ?? null);
    }
}
