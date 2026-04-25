<?php

declare(strict_types=1);

namespace RioSlum\HiringTest\Services;

/**
 * Handles contact data normalization and validation.
 */
class ContactProcessor
{
    /**
     * Normalizes and validates a single contact record.
     * returns an array with the normalized record and boolean validity.
     *
     * @param array $contact The raw contact data.
     * @return array{normalized: array, isValid: bool, reason: ?string}
     */
    public function process(array $contact): array
    {
        $email = strtolower(trim((string)($contact['email'] ?? '')));

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return [
                'normalized' => $contact,
                'isValid' => false,
                'reason' => 'Invalid or missing email',
            ];
        }

        $contact['email'] = $email;

        return [
            'normalized' => $contact,
            'isValid' => true,
            'reason' => null,
        ];
    }
}
