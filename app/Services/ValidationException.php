<?php
declare(strict_types=1);

namespace App\Services;

/** Invalid input: field → translation key of the message. */
final class ValidationException extends \RuntimeException
{
    /** @param array<string,string> $errors */
    public function __construct(public readonly array $errors)
    {
        parent::__construct('validation');
    }
}
