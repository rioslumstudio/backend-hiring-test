<?php

declare(strict_types=1);

namespace RioSlum\HiringTest;

class ContactImporter
{
    private EmailValidator $validator;
    private ContactMerger $merger;

    public function __construct(
        private MockCrmClient $client,
        private int $batchSize = 3,
        private int $maxRetries = 2
    ) {
        $this->validator = new EmailValidator();
        $this->merger = new ContactMerger();
    }

    public function run(string $inputPath, string $outputPath): array
    {
        $rawContacts = $this->readContacts($inputPath);

        $validationResult = $this->validateAndNormalize($rawContacts);
        $validContacts = $validationResult['valid'];
        $skippedContacts = $validationResult['skipped'];

        $mergeResult = $this->merger->mergeDuplicates($validContacts);
        $contacts = $mergeResult['contacts'];
        $mergeCount = $mergeResult['merge_count'];

        $importResult = $this->processContacts($contacts);

        $report = $this->buildReport(
            count($rawContacts),
            count($validContacts),
            count($skippedContacts),
            $mergeCount,
            $importResult,
            $skippedContacts
        );

        $this->writeReport($outputPath, $report);

        return $report;
    }

    private function readContacts(string $path): array
    {
        if (!file_exists($path)) {
            throw new RuntimeException("Input file not found: {$path}");
        }

        $content = file_get_contents($path);
        $contacts = json_decode($content, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new RuntimeException("Invalid JSON in input file");
        }

        return $contacts;
    }

    private function validateAndNormalize(array $contacts): array
    {
        $valid = [];
        $skipped = [];

        foreach ($contacts as $contact) {
            $email = $contact['email'] ?? '';

            if (empty($email) || !$this->validator->isValid($email)) {
                $skipped[] = [
                    'contact' => $contact,
                    'reason' => empty($email) ? 'Missing email' : 'Invalid email format',
                ];
                continue;
            }

            $contact['email'] = $this->validator->normalize($email);
            $valid[] = $contact;
        }

        return ['valid' => $valid, 'skipped' => $skipped];
    }

    private function processContacts(array $contacts): array
    {
        $imported = [];
        $failed = [];
        $batches = array_chunk($contacts, $this->batchSize);

        foreach ($batches as $batch) {
            foreach ($batch as $contact) {
                $result = $this->sendWithRetry($contact);

                if ($result['success']) {
                    $imported[] = [
                        'email' => $contact['email'],
                        'crm_id' => $result['id'],
                    ];
                } else {
                    $failed[] = [
                        'contact' => $contact,
                        'error' => $result['error'],
                        'status' => $result['status'],
                    ];
                }
            }
        }

        return ['imported' => $imported, 'failed' => $failed];
    }

    private function sendWithRetry(array $contact): array
    {
        $attempt = 0;

        while ($attempt <= $this->maxRetries) {
            $result = $this->client->sendContact($contact);

            if ($result['success']) {
                return $result;
            }

            // Rate limit - wait and retry
            if ($result['status'] === 429) {
                $waitTime = $result['retry_after'] ?? 1;
                sleep($waitTime);
                $attempt++;
                continue;
            }

            // Temporary error - retry
            if ($result['status'] === 500 && $attempt < $this->maxRetries) {
                $attempt++;
                continue;
            }

            // Permanent error or max retries reached
            return $result;
        }

        return $result;
    }

    private function buildReport(
        int $totalRecords,
        int $validRecords,
        int $invalidRecords,
        int $duplicatesMerged,
        array $importResult,
        array $skippedContacts
    ): array {
        $imported = $importResult['imported'];
        $failed = $importResult['failed'];

        return [
            'summary' => [
                'total_records' => $totalRecords,
                'valid_records' => $validRecords,
                'invalid_records' => $invalidRecords,
                'duplicates_merged' => $duplicatesMerged,
                'attempted_imports' => count($imported) + count($failed),
                'successful_imports' => count($imported),
                'failed_imports' => count($failed),
            ],
            'imported' => $imported,
            'failed' => $failed,
            'skipped' => $skippedContacts,
        ];
    }

    private function writeReport(string $path, array $report): void
    {
        $directory = dirname($path);

        if (!is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        file_put_contents(
            $path,
            json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
        );
    }
}
