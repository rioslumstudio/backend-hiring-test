<?php

declare(strict_types=1);

namespace RioSlum\HiringTest;

class ContactNormalizer
{
    public function normalize(array $raw): ?array
    {
        $email = strtolower(trim((string) ($raw['email'] ?? '')));

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return null;
        }

        return [
            'first_name' => trim((string) ($raw['first_name'] ?? '')),
            'last_name'  => trim((string) ($raw['last_name'] ?? '')),
            'email'      => $email,
            'phone'      => trim((string) ($raw['phone'] ?? '')),
            'state'      => trim((string) ($raw['state'] ?? '')),
        ];
    }
}
