<?php

declare(strict_types=1);

namespace RioSlum\HiringTest;

use RioSlum\HiringTest\Services\ContactProcessor;
use RioSlum\HiringTest\Services\ContactMerger;

/**
 * Core class responsible for importing, processing, and syncing contacts.
 */
class ContactImporter
{
    private ContactProcessor $processor;
    private ContactMerger $merger;

    /**
     * @param MockCrmClient $client The CRM client abstraction.
     * @param int $batchSize Number of contacts to process in a single batch.
     * @param int $maxRetries Maximum number of retries for temporary failures.
     */
    public function __construct(
        private MockCrmClient $client,
        private int $batchSize = 3,
        private int $maxRetries = 2
    ) {
        $this->processor = new ContactProcessor();
        $this->merger = new ContactMerger();
    }

    /**
     * Main execution method for the import process.
     *
     * @param string $inputPath Path to source contacts JSON.
     * @param string $outputPath Path to save the execution report.
     * @return array The final execution summary and details.
     * @throws \RuntimeException If files are missing or malformed.
     */
    public function run(string $inputPath, string $outputPath): array
    {
        if (!file_exists($inputPath)) {
            throw new \RuntimeException("Input file not found: $inputPath");
        }

        $rawContacts = json_decode(file_get_contents($inputPath), true);
        if ($rawContacts === null) {
            throw new \RuntimeException("Failed to decode JSON from $inputPath");
        }

        $summary = [
            'total_records' => count($rawContacts),
            'valid_records' => 0,
            'invalid_records' => 0,
            'duplicates_merged' => 0,
            'attempted_imports' => 0,
            'successful_imports' => 0,
            'failed_imports' => 0,
        ];

        $imported = [];
        $failed = [];
        $skipped = [];

        // 2. Validate and normalize emails + 3. Skip invalid contacts
        $validContacts = [];
        foreach ($rawContacts as $rawContact) {
            $processed = $this->processor->process($rawContact);
            
            if (!$processed['isValid']) {
                $summary['invalid_records']++;
                $skipped[] = [
                    'contact' => $rawContact,
                    'reason' => $processed['reason'] ?? 'Skipped',
                ];
                continue;
            }

            $validContacts[] = $processed['normalized'];
            $summary['valid_records']++;
        }

        // 4. Merge duplicates by email
        $uniqueContacts = [];
        foreach ($validContacts as $contact) {
            $email = $contact['email'];
            if (isset($uniqueContacts[$email])) {
                $summary['duplicates_merged']++;
                $uniqueContacts[$email] = $this->merger->merge($uniqueContacts[$email], $contact);
            } else {
                $uniqueContacts[$email] = $contact;
            }
        }

        // 5. Process contacts in batches
        $batches = array_chunk(array_values($uniqueContacts), $this->batchSize);

        foreach ($batches as $batch) {
            foreach ($batch as $contact) {
                $summary['attempted_imports']++;
                $result = $this->sendWithRetries($contact);

                if ($result['success']) {
                    $summary['successful_imports']++;
                    $imported[] = [
                        'email' => $contact['email'],
                        'crm_id' => $result['id'],
                    ];
                } else {
                    $summary['failed_imports']++;
                    $failed[] = [
                        'email' => $contact['email'],
                        'error' => $result['error'] ?? 'Unknown error',
                    ];
                }
            }
        }

        $report = [
            'summary' => $summary,
            'imported' => $imported,
            'failed' => $failed,
            'skipped' => $skipped,
        ];

        // Ensure output directory exists
        if (!is_dir(dirname($outputPath))) {
            mkdir(dirname($outputPath), 0777, true);
        }

        // Save pretty-printed JSON report
        file_put_contents($outputPath, json_encode($report, JSON_PRETTY_PRINT));

        return $report;
    }

    /**
     * Helper to handle sending contacts with retry logic for 429 and 500 status codes.
     *
     * @param array $contact The contact data to send.
     * @return array The CRM client response.
     */
    private function sendWithRetries(array $contact): array
    {
        $attempts = 0;
        while ($attempts <= $this->maxRetries) {
            $result = $this->client->sendContact($contact);

            if ($result['success']) {
                return $result;
            }

            $status = $result['status'] ?? 0;

            // Handle Rate Limit (Retry After delay)
            if ($status === 429) {
                $wait = $result['retry_after'] ?? 1;
                sleep($wait);
                $attempts++;
                continue;
            }

            // Handle Temporary Server Failure
            if ($status === 500) {
                $attempts++;
                if ($attempts <= $this->maxRetries) {
                    continue;
                }
            }

            // Permanent failure or exhausted retries
            return $result;
        }

        return $result;
    }
}
