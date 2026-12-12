<?php

declare(strict_types=1);

namespace SmartSetter;

/** Raised when a paper cannot be generated; the message is safe to show to users. */
final class PaperException extends \RuntimeException
{
    /** @param list<string> $details */
    public function __construct(string $message, public readonly array $details = [])
    {
        parent::__construct($message);
    }
}
