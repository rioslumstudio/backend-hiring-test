<?php

declare(strict_types=1);

namespace RioSlum\HiringTest;

class EmailValidator
{
    public function isValid(string $email): bool
    {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    public function normalize(string $email): string
    {
        return strtolower(trim($email));
    }
}
