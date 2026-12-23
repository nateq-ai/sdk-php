<?php

declare(strict_types=1);

namespace Nateq\Sdk\Tests;

use Nateq\Sdk\Exceptions\ConnectionException;
use Nateq\Sdk\Exceptions\NateqException;
use Nateq\Sdk\Exceptions\ServerException;
use Nateq\Sdk\Exceptions\ValidationException;
use Nateq\Sdk\Http\Request;
use Nateq\Sdk\Http\Response;
use Nateq\Sdk\Tests\Support\ClientTestCase;

final class FilesTest extends ClientTestCase
{
    private const URL = 'https://bucket.example.com/key?X-Amz-Signature=topsecret';

    private static function presigned(): Response
    {
        return self::ok(['fileId' => 'f1', 'uploadUrl' => self::URL, 'fileUrl' => 'https://x/f1', 'expiresIn' => 900]);
    }

    public function test_upload_presigns_puts_and_confirms(): void
    {
        [$nateq, $http] = $this->client([self::presigned(), new Response(200), self::ok(['fileId' => 'f1'])]);

        $file = $nateq->files()->uploadContents('hello', 'Invoice.PDF');

        $this->assertSame('f1', $file->id);
        $this->assertSame(5, $file->fileSize);

        $presign = $http->requestAt(0);
        $this->assertSame(self::BASE.'/files/presigned-upload', $presign->url);
        $this->assertSame(
            ['filename' => 'Invoice.PDF', 'contentType' => 'application/pdf', 'fileType' => 'attachment', 'fileSize' => 5],
            json_decode((string) $presign->body, true),
        );

        $put = $http->requestAt(1);
        $this->assertSame(['PUT', self::URL, 'hello'], [$put->method, $put->url, $put->body]);
        $this->assertSame(['Content-Type' => 'application/pdf'], $put->headers);

        $this->assertRequest($http, 'POST', '/files/confirm-upload');
        $this->assertSame(['fileId' => 'f1'], $http->lastBody());
    }

    public function test_upload_reads_a_file_from_disk(): void
    {
        $path = sys_get_temp_dir().'/nateq-sdk-'.bin2hex(random_bytes(4)).'.txt';
        file_put_contents($path, 'from disk');

        try {
            [$nateq, $http] = $this->client([self::presigned(), new Response(200), self::ok(null)]);
            $file = $nateq->files()->upload($path);
        } finally {
            unlink($path);
        }

        $this->assertSame(basename($path), $file->filename);
        $this->assertSame('text/plain', $file->contentType);
        $this->assertSame('from disk', $http->requestAt(1)->body);
    }

    public function test_bad_uploads_fail_before_any_request(): void
    {
        [$nateq, $http] = $this->client([]);

        $attempts = [
            static fn () => $nateq->files()->upload('/no/such/file.pdf'),
            static fn () => $nateq->files()->uploadContents('', 'a.pdf'),
            static fn () => $nateq->files()->uploadContents('x', 'a.unknown'),
        ];
        foreach ($attempts as $attempt) {
            try {
                $attempt();
                $this->fail('expected an exception');
            } catch (ValidationException) {
                $this->addToAssertionCount(1);
            }
        }
        $this->assertSame(0, $http->callCount());
    }

    public function test_storage_put_is_retried(): void
    {
        [$nateq, $http] = $this->client([
            self::presigned(),
            new Response(503),
            new ConnectionException('reset'),
            new Response(200),
            self::ok(null),
        ], maxRetries: 2);

        $nateq->files()->uploadContents('x', 'a.pdf');

        $this->assertSame(5, $http->callCount());
    }

    public function test_storage_errors_never_reveal_the_upload_url(): void
    {
        $failures = [
            new Response(403, [], '<Error>'.self::URL.'</Error>'),
            new ConnectionException('failed for '.self::URL),
        ];
        foreach ($failures as $failure) {
            [$nateq] = $this->client([self::presigned(), $failure]);
            try {
                $nateq->files()->uploadContents('x', 'a.pdf');
                $this->fail('expected an exception');
            } catch (NateqException $e) {
                $this->assertStringNotContainsString('topsecret', (string) $e);
            }
        }
    }

    public function test_confirm_is_retried_only_while_the_scanner_is_unavailable(): void
    {
        [$nateq, $http] = $this->client([
            self::presigned(), new Response(200), self::apiError(503, 'SCAN_UNAVAILABLE'), self::ok(null),
        ], maxRetries: 2);
        $nateq->files()->uploadContents('x', 'a.pdf');
        $this->assertSame(4, $http->callCount());

        [$nateq, $http] = $this->client([self::presigned(), new Response(200), self::apiError(500)], maxRetries: 2);
        try {
            $nateq->files()->uploadContents('x', 'a.pdf');
            $this->fail('expected an exception');
        } catch (ServerException) {
            $this->assertSame(3, $http->callCount());
        }
    }

    public function test_get_download_url_and_delete(): void
    {
        [$nateq, $http] = $this->client([
            self::ok(['id' => 'f1', 'filename' => 'a.pdf', 'fileSize' => 9, 'scanStatus' => 'clean']),
            self::ok(['downloadUrl' => 'https://dl', 'filename' => 'a.pdf', 'expiresIn' => 3600]),
            self::ok(null),
        ]);

        $file = $nateq->files()->get('f1');
        $this->assertRequest($http, 'GET', '/files/f1');
        $this->assertSame([9, 'clean'], [$file->fileSize, $file->scanStatus]);

        $download = $nateq->files()->downloadUrl('f1');
        $this->assertRequest($http, 'GET', '/files/f1/download');
        $this->assertSame(['https://dl', 3600], [$download->url, $download->expiresIn]);

        $nateq->files()->delete('f1');
        $this->assertRequest($http, 'DELETE', '/files/f1');
    }

    public function test_content_type_cannot_add_headers(): void
    {
        [$nateq, $http] = $this->client([]);

        try {
            $nateq->files()->uploadContents('x', 'a.pdf', "application/pdf\r\nX-Evil: 1");
            $this->fail('expected an exception');
        } catch (ValidationException) {
            $this->assertSame(0, $http->callCount());
        }
    }

    public function test_a_rejected_request_keeps_its_secrets_out_of_the_trace(): void
    {
        try {
            new Request('PUT', self::URL, ['Authorization' => "Bearer topsecret\n"], 'topsecret');
            $this->fail('expected an exception');
        } catch (ValidationException $e) {
            $args = $e->getTrace()[0]['args'] ?? [];
            $this->assertStringNotContainsString('topsecret', print_r($args, true));
        }
    }
}
