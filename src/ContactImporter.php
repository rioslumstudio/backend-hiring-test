<?php

declare(strict_types=1);

namespace RioSlum\HiringTest;

use RioSlum\HiringTest\Services\CrmProcess;
use RioSlum\HiringTest\Services\FileProcess;
use RioSlum\HiringTest\Services\Log;

class ContactImporter
{
    public function __construct(
        private MockCrmClient $client,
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

        $log = new Log();

        $response = (new FileProcess($inputPath))->process();

        $crmResponse = (new CrmProcess(
            log: $log,
            batchSize: $this->batchSize,
            maxRetries: $this->maxRetries,
            client: $this->client,
            contacts: $response['valid_contacts'] ?? [],
        ))->run();

        $result = [
            'summary' => [
                'total_records' => $response['summary']['total_records'] ?? 0,
                'valid_records' => $response['summary']['valid_records'] ?? 0,
                'invalid_records' => $response['summary']['invalid_records'] ?? 0, 
                'duplicates_merged' => $response['summary']['duplicates_merged'] ?? 0,
                'attempted_imports' => $crmResponse['attempted_imports'] ?? 0, 
                'successful_imports' => count($crmResponse['successful_imports']),
                'failed_imports' => count($crmResponse['failed_imports']),
            ],
            'imported' => $crmResponse['successful_imports'] ?? [],
            'failed' => $crmResponse['failed_imports'] ?? [],
            'skipped' => $response['duplicates_merged'] ?? [],
        ];

        file_put_contents($outputPath, json_encode($result, JSON_PRETTY_PRINT));

        return $result;
    }
}
