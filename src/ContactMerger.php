<?php

declare(strict_types=1);

namespace RioSlum\HiringTest;

class ContactMerger
{
    /**
     * Merge duplicate contacts by email, keeping the most complete data.
     */
    public function mergeDuplicates(array $contacts): array
    {
        $merged = [];
        $mergeCount = 0;

        foreach ($contacts as $contact) {
            $email = $contact['email'];

            if (!isset($merged[$email])) {
                $merged[$email] = $contact;
            } else {
                $merged[$email] = $this->mergeContact($merged[$email], $contact);
                $mergeCount++;
            }
        }

        return [
            'contacts' => array_values($merged),
            'merge_count' => $mergeCount,
        ];
    }

    private function mergeContact(array $existing, array $new): array
    {
        foreach ($new as $key => $value) {
            if (empty($existing[$key]) && !empty($value)) {
                $existing[$key] = $value;
            }
        }

        return $existing;
    }
}
