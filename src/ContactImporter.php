<?php

declare(strict_types=1);

namespace RioSlum\HiringTest;

class ContactImporter
{
    public function __construct(
        private CrmClientInterface $client,
        private ContactNormalizer $normalizer,
        private ContactDeduplicator $deduplicator,
        private int $batchSize = 3,
        private int $maxRetries = 2
    ) {
    }

    public function run(string $inputPath, string $outputPath): array
    {
        // TODO: Implement the import workflow.
        //
        // Suggested steps:
        // 1. Read contacts from $inputPath.
        // 2. Validate and normalize emails.
        // 3. Skip invalid contacts.
        // 4. Merge duplicates by email.
        // 5. Process contacts in batches.
        // 6. Send each contact to MockCrmClient.
        // 7. Retry temporary failures.
        // 8. Handle rate limit responses.
        // 9. Write a JSON report to $outputPath.

        $raw = $this->readJson($inputPath);

        [$valid, $skipped] = $this->normalizeAll($raw);

        $deduplication = $this->deduplicator->deduplicate($valid);
        $contacts      = $deduplication['contacts'];
        $mergedCount   = $deduplication['merged_count'];

        [$imported, $failed] = $this->importInBatches($contacts);

        $result = [
            'summary' => [
                'total_records'      => count($raw),
                'valid_records'      => count($valid),
                'invalid_records'    => count($skipped),
                'duplicates_merged'  => $mergedCount,
                'attempted_imports'  => count($contacts),
                'successful_imports' => count($imported),
                'failed_imports'     => count($failed),
            ],
            'imported' => $imported,
            'failed'   => $failed,
            'skipped'  => $skipped,
        ];

        file_put_contents($outputPath, json_encode($result, JSON_PRETTY_PRINT));

        return $result;
    }

    private function readJson(string $path): array
    {
        if (!is_readable($path)) {
            throw new \RuntimeException("Could not read file: {$path}");
        }

        $contents = file_get_contents($path);

        if ($contents === false) {
            throw new \RuntimeException("Could not read file: {$path}");
        }

        $data = json_decode($contents, true);

        if (!is_array($data)) {
            throw new \RuntimeException("Invalid JSON in file: {$path}");
        }

        return $data;
    }

    private function normalizeAll(array $raw): array
    {
        $valid   = [];
        $skipped = [];

        foreach ($raw as $record) {
            $normalized = $this->normalizer->normalize($record);

            if ($normalized === null) {
                $skipped[] = $record;
            } else {
                $valid[] = $normalized;
            }
        }

        return [$valid, $skipped];
    }

    private function importInBatches(array $contacts): array
    {
        $imported = [];
        $failed   = [];

        foreach (array_chunk($contacts, $this->batchSize) as $batch) {
            foreach ($batch as $contact) {
                $response = $this->sendWithRetry($contact);

                if ($response['success']) {
                    $imported[] = ['contact' => $contact, 'crm_id' => $response['id']];
                } else {
                    $failed[] = ['contact' => $contact, 'error' => $response['error'], 'status' => $response['status']];
                }
            }
        }

        return [$imported, $failed];
    }

    private function sendWithRetry(array $contact): array
    {
        $attempts = 0;
        $response = [];

        while ($attempts <= $this->maxRetries) {
            $response = $this->client->sendContact($contact);

            if ($response['success']) {
                return $response;
            }

            //400 is a permanent failure no point retrying
            if ($response['status'] === 400) {
                return $response;
            }

            //429 means we are rate-limit wait before retrying
            if ($response['status'] === 429) {
                sleep((int) ($response['retry_after'] ?? 1));
            }

            $attempts++;
        }

        return $response;
    }
}
