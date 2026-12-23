<?php

declare(strict_types=1);

namespace Nateq\Sdk\Tests;

use Nateq\Sdk\Exceptions\NateqException;
use Nateq\Sdk\Exceptions\TimeoutException;
use Nateq\Sdk\Exceptions\ValidationException;
use Nateq\Sdk\Tests\Support\ClientTestCase;

final class WhatsAppTest extends ClientTestCase
{
    public function test_send_template(): void
    {
        [$nateq, $http] = $this->client([self::ok(['messageId' => 'wamid.1'])]);

        $id = $nateq->whatsapp()->sendTemplate(
            from: '+966500000000',
            phoneNumber: '+966511111111',
            templateName: 'order_update',
            language: 'en',
            bodyParameters: ['Sara', 'A-100'],
            buttonParameters: [['index' => 0, 'text' => 'A-100']],
            idempotencyKey: 'order-100',
        );

        $this->assertSame('wamid.1', $id);
        $this->assertRequest($http, 'POST', '/templates/whatsapp/send');
        $this->assertSame('order-100', $http->lastRequest()->headers['Idempotency-Key']);
        $this->assertSame([
            'from' => '+966500000000',
            'phoneNumber' => '+966511111111',
            'templateName' => 'order_update',
            'language' => 'en',
            'bodyParameters' => ['Sara', 'A-100'],
            'buttonParameters' => [['index' => 0, 'text' => 'A-100']],
        ], $http->lastBody());
    }

    public function test_send_template_is_never_repeated_when_the_outcome_is_unknown(): void
    {
        foreach ([self::apiError(502, 'WHATSAPP_ERROR'), new TimeoutException('slow')] as $failure) {
            [$nateq, $http] = $this->client([$failure], maxRetries: 2);
            try {
                $nateq->whatsapp()->sendTemplate('+966500000000', '+966511111111', 'otp', idempotencyKey: 'k');
                $this->fail('expected an exception');
            } catch (NateqException) {
                $this->assertSame(1, $http->callCount());
            }
        }
    }

    public function test_required_fields_are_checked_locally(): void
    {
        [$nateq] = $this->client([]);

        $this->expectException(ValidationException::class);
        $nateq->whatsapp()->sendTemplate('', '+966511111111', 'otp');
    }
}
