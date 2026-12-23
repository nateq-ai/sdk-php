<?php

declare(strict_types=1);

namespace Nateq\Sdk\Resources;

use Nateq\Sdk\Exceptions\NateqException;
use Nateq\Sdk\Exceptions\ValidationException;
use Nateq\Sdk\Types\Decode;
use Nateq\Sdk\Types\File;
use Nateq\Sdk\Types\FileDownload;
use Nateq\Sdk\Types\UploadedFile;

/**
 * Files, for attaching to emails and messages. Reachable at `$nateq->files()`.
 *
 * Reading needs the `files:read` scope, uploading and deleting `files:write`.
 */
final class Files extends Resource
{
    /** The file types the API accepts. */
    private const CONTENT_TYPES = [
        'pdf' => 'application/pdf',
        'doc' => 'application/msword',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'xls' => 'application/vnd.ms-excel',
        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'ppt' => 'application/vnd.ms-powerpoint',
        'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'txt' => 'text/plain',
        'csv' => 'text/csv',
        'md' => 'text/markdown',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'gif' => 'image/gif',
        'webp' => 'image/webp',
        'mp3' => 'audio/mpeg',
        'wav' => 'audio/wav',
        'm4a' => 'audio/mp4',
        'aac' => 'audio/aac',
        'ogg' => 'audio/ogg',
        'mp4' => 'video/mp4',
        'mpeg' => 'video/mpeg',
        'mov' => 'video/quicktime',
        'avi' => 'video/x-msvideo',
        'webm' => 'video/webm',
        'zip' => 'application/zip',
    ];

    /**
     * Uploads a file from disk. The API accepts up to 10 MB, and the file is read into memory.
     *
     * Never pass a path taken from user input: this reads whatever it points to.
     *
     * @param string|null $filename    Defaults to the name in `$path`.
     * @param string|null $contentType Defaults to the type for the filename's extension.
     */
    public function upload(string $path, ?string $filename = null, ?string $contentType = null): UploadedFile
    {
        $contents = is_file($path) && is_readable($path) ? file_get_contents($path) : false;
        if ($contents === false) {
            throw new ValidationException(sprintf('Cannot read the file `%s`.', $path));
        }

        return $this->uploadContents($contents, $filename ?? basename($path), $contentType);
    }

    /**
     * Uploads bytes you already hold in memory, such as a generated PDF.
     *
     * @param string|null $contentType Defaults to the type for the filename's extension.
     */
    public function uploadContents(
        #[\SensitiveParameter]
        string $contents,
        string $filename,
        ?string $contentType = null,
    ): UploadedFile {
        self::required('filename', $filename);
        if ($contents === '') {
            throw new ValidationException('The file is empty.');
        }
        $contentType ??= self::CONTENT_TYPES[strtolower(pathinfo($filename, PATHINFO_EXTENSION))]
            ?? throw new ValidationException(sprintf('Cannot tell the type of `%s`. Pass `contentType`.', $filename));

        if (preg_match('/^[\x20-\x7E]+$/D', $contentType) !== 1) {
            throw new ValidationException('`contentType` is not valid.');
        }

        $size = strlen($contents);
        $target = self::data($this->transport->request('POST', '/files/presigned-upload', body: [
            'filename' => $filename,
            'contentType' => $contentType,
            'fileType' => 'attachment',
            'fileSize' => $size,
        ]));
        $id = Decode::string($target['fileId'] ?? null);
        $url = Decode::string($target['uploadUrl'] ?? null);
        if ($id === '' || $url === '') {
            throw new NateqException('The API did not return an upload target.');
        }

        $this->transport->putToStorage($url, $contents, $contentType);

        // Confirming counts the file towards your storage, so it is repeated only when the
        // malware scanner was unavailable, which the API reports before it counts anything.
        $this->transport->request(
            'POST',
            '/files/confirm-upload',
            body: ['fileId' => $id],
            retryOnCodes: ['SCAN_UNAVAILABLE'],
        );

        return new UploadedFile($id, $filename, $contentType, $size);
    }

    public function get(string $id): File
    {
        return File::fromArray(self::data($this->transport->request(
            'GET',
            '/files/'.self::id($id),
            retryOnAmbiguousFailure: true,
        )));
    }

    /** Creates a temporary download link. Anyone who has the link can use it until it expires. */
    public function downloadUrl(string $id): FileDownload
    {
        return FileDownload::fromArray(self::data($this->transport->request(
            'GET',
            '/files/'.self::id($id).'/download',
            retryOnAmbiguousFailure: true,
        )));
    }

    public function delete(string $id): void
    {
        $this->transport->request('DELETE', '/files/'.self::id($id));
    }
}
