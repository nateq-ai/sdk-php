<?php

declare(strict_types=1);

namespace Nateq\Sdk\Resources;

use Nateq\Sdk\Exceptions\ValidationException;
use Nateq\Sdk\Types\Contact;
use Nateq\Sdk\Types\Page;
use Nateq\Sdk\Types\UpsertBatchResult;
use Nateq\Sdk\Types\UpsertResult;

/**
 * Contacts. Reachable at `$nateq->contacts()`.
 *
 * Reading needs the `contacts:read` scope, everything else `contacts:write`.
 */
final class Contacts extends Resource
{
    private const MAX_BATCH = 1000;

    /**
     * Lists contacts, one page at a time.
     *
     * `$type`, `$status`, `$source`, `$country` and `$language` accept several values
     * separated by commas.
     *
     * @param string|null  $type     `contact` or `guest`.
     * @param string|null  $status   `identified` or `anonymous`.
     * @param list<string> $tagIds
     * @param int|null     $pageSize At most 100.
     *
     * @return Page<Contact>
     */
    public function list(
        ?string $search = null,
        ?string $type = null,
        ?string $status = null,
        ?string $source = null,
        ?string $country = null,
        ?string $language = null,
        ?bool $doNotContact = null,
        ?bool $hasEmail = null,
        ?bool $hasPhone = null,
        array $tagIds = [],
        ?int $page = null,
        ?int $pageSize = null,
    ): Page {
        $response = $this->transport->request('GET', '/contacts', query: [
            'search' => $search,
            'type' => $type,
            'status' => $status,
            'source' => $source,
            'country' => $country,
            'language' => $language,
            'do_not_contact' => $doNotContact,
            'has_email' => $hasEmail,
            'has_phone' => $hasPhone,
            'tags[]' => $tagIds,
            'page' => $page,
            'page_size' => $pageSize,
        ], retryOnAmbiguousFailure: true);

        return Page::fromResponse($response, Contact::fromArray(...));
    }

    /**
     * Creates a contact. Prefer {@see upsert()} when syncing from another system: it
     * cannot create the same contact twice, and it is retried automatically.
     *
     * @param string       $source            Where the contact came from, e.g. `website`.
     * @param string|null  $type              `contact` or `guest`.
     * @param list<string> $tagIds
     * @param string|null  $consentBasis      `explicit_optin`, `existing_customer`, `inbound_enquiry` or `imported_with_proof`.
     * @param string|null  $consentCapturedAt ISO 8601 date and time.
     * @param string|null  $idempotencyKey    Repeating a successful call with the same key within
     *   24 hours returns the first result. It does not protect a call that failed with a 5xx.
     */
    public function create(
        string $source,
        ?string $type = null,
        ?string $name = null,
        ?string $email = null,
        ?string $phone = null,
        ?string $country = null,
        ?string $language = null,
        ?string $companyId = null,
        ?string $position = null,
        ?string $avatar = null,
        ?string $externalId = null,
        ?bool $doNotContact = null,
        ?bool $isPotentialClient = null,
        array $tagIds = [],
        ?string $consentBasis = null,
        ?string $consentCapturedAt = null,
        ?string $consentSource = null,
        ?string $consentEvidenceUrl = null,
        ?string $idempotencyKey = null,
    ): Contact {
        $response = $this->transport->request('POST', '/contacts', body: self::compact([
            'source' => self::required('source', $source),
            'type' => $type,
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'country' => $country,
            'language' => $language,
            'companyId' => $companyId,
            'position' => $position,
            'avatar' => $avatar,
            'externalId' => $externalId,
            'doNotContact' => $doNotContact,
            'isPotentialClient' => $isPotentialClient,
            'tagIds' => $tagIds === [] ? null : array_values($tagIds),
            'consentBasis' => $consentBasis,
            'consentCapturedAt' => $consentCapturedAt,
            'consentSource' => $consentSource,
            'consentEvidenceUrl' => $consentEvidenceUrl,
        ]), headers: self::idempotency($idempotencyKey));

        return Contact::fromArray(self::data($response));
    }

    /**
     * Creates a contact, or updates the one that matches.
     *
     * Matches on `$externalId`, then `$email`, then `$phone`; at least one is required.
     * Omitted fields are left as they are, custom fields are merged and tags are added.
     *
     * @param array<string, string> $customFields
     * @param list<string>          $tagIds
     */
    public function upsert(
        ?string $externalId = null,
        ?string $email = null,
        ?string $phone = null,
        ?string $name = null,
        ?string $country = null,
        ?string $language = null,
        ?string $position = null,
        array $customFields = [],
        array $tagIds = [],
    ): UpsertResult {
        if (trim($externalId.$email.$phone) === '') {
            throw new ValidationException('Provide `externalId`, `email` or `phone` to match the contact on.');
        }

        return UpsertResult::fromArray($this->sendUpsert('/contacts/upsert', self::compact([
            'externalId' => $externalId,
            'email' => $email,
            'phone' => $phone,
            'name' => $name,
            'country' => $country,
            'language' => $language,
            'position' => $position,
            'customFields' => $customFields === [] ? null : (object) $customFields,
            'tagIds' => $tagIds === [] ? null : array_values($tagIds),
        ])));
    }

    /**
     * Upserts 1 to 1000 contacts in order.
     *
     * A bad row does not stop the others or throw: check `failed` and each result's
     * `errorCode`.
     *
     * @param list<array{externalId?: string, email?: string, phone?: string, name?: string, country?: string, language?: string, position?: string, customFields?: array<string, string>, tagIds?: list<string>}> $contacts
     */
    public function upsertBatch(array $contacts): UpsertBatchResult
    {
        if ($contacts === [] || count($contacts) > self::MAX_BATCH) {
            throw new ValidationException(sprintf('Provide 1 to %d contacts.', self::MAX_BATCH));
        }

        $rows = [];
        foreach ($contacts as $contact) {
            // As an object, so that empty or numeric keys do not turn it into a JSON list.
            if (isset($contact['customFields'])) {
                $contact['customFields'] = (object) $contact['customFields'];
            }
            $rows[] = (object) $contact;
        }

        return UpsertBatchResult::fromArray($this->sendUpsert('/contacts/upsert/batch', ['contacts' => $rows]));
    }

    /**
     * Changes the given fields of a contact and leaves the rest as they are.
     *
     * @param string|null $type              `contact` or `guest`.
     * @param string|null $consentBasis      `explicit_optin`, `existing_customer`, `inbound_enquiry` or `imported_with_proof`.
     * @param string|null $consentCapturedAt ISO 8601 date and time.
     */
    public function update(
        string $id,
        ?string $type = null,
        ?string $name = null,
        ?string $email = null,
        ?string $phone = null,
        ?string $country = null,
        ?string $language = null,
        ?string $companyId = null,
        ?string $position = null,
        ?string $avatar = null,
        ?string $externalId = null,
        ?string $source = null,
        ?bool $doNotContact = null,
        ?bool $isPotentialClient = null,
        ?bool $isVip = null,
        ?string $consentBasis = null,
        ?string $consentCapturedAt = null,
        ?string $consentSource = null,
        ?string $consentEvidenceUrl = null,
    ): Contact {
        $body = self::compact([
            'type' => $type,
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'country' => $country,
            'language' => $language,
            'companyId' => $companyId,
            'position' => $position,
            'avatar' => $avatar,
            'externalId' => $externalId,
            'source' => $source,
            'doNotContact' => $doNotContact,
            'isPotentialClient' => $isPotentialClient,
            'isVip' => $isVip,
            'consentBasis' => $consentBasis,
            'consentCapturedAt' => $consentCapturedAt,
            'consentSource' => $consentSource,
            'consentEvidenceUrl' => $consentEvidenceUrl,
        ]);
        if ($body === []) {
            throw new ValidationException('Provide at least one field to update.');
        }

        $response = $this->transport->request(
            'PUT',
            '/contacts/'.self::id($id),
            body: $body,
            retryOnAmbiguousFailure: true,
        );

        return Contact::fromArray(self::data($response));
    }

    public function delete(string $id): void
    {
        $this->transport->request('DELETE', '/contacts/'.self::id($id));
    }

    /**
     * Upserts match on a key, so repeating one is harmless. The idempotency key also stops
     * a retry from running alongside a first attempt that is still in progress.
     *
     * @param array<string, mixed> $body
     *
     * @return array<string, mixed>
     */
    private function sendUpsert(string $path, array $body): array
    {
        return self::data($this->transport->request(
            'POST',
            $path,
            body: $body,
            retryOnAmbiguousFailure: true,
            headers: self::idempotency(bin2hex(random_bytes(16))),
            retryOnCodes: ['IDEMPOTENCY_IN_PROGRESS'],
        ));
    }
}
