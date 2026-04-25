<?php

declare(strict_types=1);

namespace RioSlum\HiringTest\Services;

/**
 * Handles merging of duplicate contact records.
 */
class ContactMerger
{
    /**
     * Merges two contact records by prioritizing non-empty fields and longer strings.
     *
     * @param array $existing The existing contact record.
     * @param array $new The new contact record to merge.
     * @return array The merged record.
     */
    public function merge(array $existing, array $new): array
    {
        $merged = $existing;
        foreach ($new as $key => $value) {
            if (empty($merged[$key]) && !empty($value)) {
                // If existing is empty, take the new value.
                $merged[$key] = $value;
            } elseif (!empty($merged[$key]) && !empty($value)) {
                // If both are present, pick the "more complete" one.
                // We define "more complete" as the longer string.
                if (strlen((string)$value) > strlen((string)$merged[$key])) {
                    $merged[$key] = $value;
                }
            }
        }

        return $merged;
    }
}
