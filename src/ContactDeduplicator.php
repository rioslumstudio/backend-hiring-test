<?php

declare(strict_types=1);

namespace RioSlum\HiringTest;

class ContactDeduplicator
{
    public function deduplicate(array $contacts): array
    {
        $unique = [];
        $mergedCount = 0;

        foreach ($contacts as $contact) {
            $email = $contact['email'];

            if (!isset($unique[$email])) {
                $unique[$email] = $contact;
                continue;
            }

            $unique[$email] = $this->merge($unique[$email], $contact);
            $mergedCount++;
        }

        return [
            'contacts'      => array_values($unique),
            'merged_count'  => $mergedCount,
        ];
    }

    private function merge(array $base, array $incoming): array
    {
        foreach ($incoming as $field => $value) {
            if ($field === 'email') {
                continue;
            }

            $baseValue = $base[$field] ?? '';

            if (strlen((string) $value) > strlen((string) $baseValue)) {
                $base[$field] = $value;
            }
        }

        return $base;
    }
}
