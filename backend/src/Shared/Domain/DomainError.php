<?php

declare(strict_types=1);

namespace App\Shared\Domain;

/** A broken domain rule. $reason is for code, the message is shown to people. */
abstract class DomainError extends \RuntimeException
{
    final public function __construct(public readonly string $reason, string $message)
    {
        parent::__construct($message);
    }
}
