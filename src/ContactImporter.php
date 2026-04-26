<?php

declare(strict_types=1);

namespace RioSlum\HiringTest;

class ContactImporter
{
    private const INVALID_EMAIL_REASON = 'Invalid or missing email';
    private const UNKNOWN_ERROR = 'Unknown error';

    public function __construct(
        private MockCrmClient $client,
        private int $batchSize = 3,
        private int $maxRetries = 2
    ) {
    }

    public function run(string $inputPath, string $outputPath): array
    {
        $records = $this->readJsonFile($inputPath);

        $result = [
            'summary' => [
                'total_records' => count($records),
                'valid_records' => 0,
                'invalid_records' => 0,
                'duplicates_merged' => 0,
                'attempted_imports' => 0,
                'successful_imports' => 0,
                'failed_imports' => 0,
            ],
            'imported' => [],
            'failed' => [],
            'skipped' => [],
        ];

        $contactsByEmail = $this->normalizeAndDeduplicateContacts($records, $result);

        $this->sendContactsToCrm(array_values($contactsByEmail), $result);

        $this->createReport($outputPath, $result);

        return $result;
    }

    private function normalizeAndDeduplicateContacts(array $records, array &$result): array
    {
        $contactsByEmail = [];

        foreach ($records as $contact) {
            $email = strtolower(trim((string) ($contact['email'] ?? '')));

            if (!$this->isValidEmail($email)) {
                $result['summary']['invalid_records']++;
                $result['skipped'][] = [
                    'record' => $contact,
                    'reason' => self::INVALID_EMAIL_REASON,
                ];

                continue;
            }

            $result['summary']['valid_records']++;

            $normalizedContact = [
                'first_name' => trim((string) ($contact['first_name'] ?? '')),
                'last_name' => trim((string) ($contact['last_name'] ?? '')),
                'email' => $email,
                'phone' => trim((string) ($contact['phone'] ?? '')),
                'state' => trim((string) ($contact['state'] ?? '')),
            ];

            if (isset($contactsByEmail[$email])) {
                $result['summary']['duplicates_merged']++;
                $contactsByEmail[$email] = $this->mergeContacts($contactsByEmail[$email], $normalizedContact);

                continue;
            }

            $contactsByEmail[$email] = $normalizedContact;
        }

        return $contactsByEmail;
    }

    private function sendContactsToCrm(array $contacts, array &$result): void
    {
        foreach (array_chunk($contacts, $this->batchSize) as $batch) {
            foreach ($batch as $contact) {
                $result['summary']['attempted_imports']++;

                $response = $this->sendContactWithRetry($contact);

                if ($response['success'] === true) {
                    $result['summary']['successful_imports']++;
                    $result['imported'][] = [
                        'contact' => $contact,
                        'crm_id' => $response['id'] ?? null,
                    ];

                    continue;
                }

                $result['summary']['failed_imports']++;
                $result['failed'][] = [
                    'contact' => $contact,
                    'status' => $response['status'] ?? null,
                    'error' => $response['error'] ?? self::UNKNOWN_ERROR,
                    'attempts' => $response['attempts'] ?? 1,
                ];
            }
        }
    }

    private function readJsonFile(string $inputPath): array
    {
        if (!file_exists($inputPath)) {
            throw new \RuntimeException("Input file not found: {$inputPath}");
        }

        $content = file_get_contents($inputPath);

        if ($content === false) {
            throw new \RuntimeException("Unable to read input file: {$inputPath}");
        }

        $data = json_decode($content, true);

        if (!is_array($data)) {
            throw new \RuntimeException('Invalid JSON input file.');
        }

        return $data;
    }

    private function isValidEmail(string $email): bool
    {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    private function mergeContacts(array $existing, array $incoming): array
    {
        foreach ($incoming as $key => $value) {
            if (($existing[$key] ?? '') === '' && $value !== '') {
                $existing[$key] = $value;
            }
        }

        return $existing;
    }

    private function sendContactWithRetry(array $contact): array
    {
        $attempt = 0;

        while ($attempt <= $this->maxRetries) {
            $attempt++;

            $response = $this->client->sendContact($contact);
            $response['attempts'] = $attempt;

            if ($response['success'] === true) {
                return $response;
            }

            $status = (int) ($response['status'] ?? 0);

            if (!$this->shouldRetry($status)) {
                return $response;
            }

            if ($status === 429 && isset($response['retry_after'])) {
                sleep((int) $response['retry_after']);
            }
        }

        return $response;
    }

    private function shouldRetry(int $status): bool
    {
        return $status === 429 || $status >= 500;
    }

    private function createReport(string $outputPath, array $result): void
    {
        $directory = dirname($outputPath);

        if (!is_dir($directory)) {
            mkdir($directory, 0777, true);
        }

        file_put_contents(
            $outputPath,
            json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
        );
    }
}