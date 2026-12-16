<?php

declare(strict_types=1);

namespace App\Domains\RSVP\Exceptions;

use DomainException;

/** The owner has turned guest replies off for this invitation. */
final class RsvpClosed extends DomainException {}
