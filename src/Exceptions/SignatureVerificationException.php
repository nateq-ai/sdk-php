<?php

declare(strict_types=1);

namespace Nateq\Sdk\Exceptions;

/** A webhook delivery could not be proven to come from Nateq. Reject it. */
class SignatureVerificationException extends NateqException
{
}
