<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * The debt query service did not answer.
 *
 * What the citizen reads is this message: always Spanish, short, and free of
 * technical detail. The step 3 view adds the in-person and e-mail alternative,
 * and the server keeps the diagnosis in the log — tokens, credentials and
 * response bodies never become part of the message, nor of the page.
 *
 * The reason (unreachable service, rejected session, refused query) does not
 * change what the citizen can do, so there is one message for all of them.
 */
final class BipayException extends RuntimeException
{
    public static function noDisponible(): self
    {
        return new self('No pudimos completar la consulta en este momento. Volvé a intentarlo en unos minutos.');
    }
}
