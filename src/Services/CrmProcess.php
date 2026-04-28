<?php
namespace RioSlum\HiringTest\Services;

use RioSlum\HiringTest\Domain\Contact;
use RioSlum\HiringTest\MockCrmClient;

class CrmProcess
{
    private const RETRY_DELAY = 1;
    private const RETRYABLE_STATUS_CODES = [500, 429];

    public function __construct(
        private Log $log,
        private int $batchSize,
        private int $maxRetries,
        private MockCrmClient $client,
        private array $contacts,
    ) {
    }

    public function run(): array
    {
        $this->log->info("Starting CRM import process with " . count($this->contacts) . " contacts.");

        $results = [
            'attempted_imports' => 0,
            'successful_imports' => [],
            'failed_imports' => [],
        ];

        $batches = array_chunk($this->contacts, $this->batchSize);

        $count = 0;
        foreach ($batches as $batch) {
            $count++;
            $this->log->info("Processing batch " . ($count) . " of " . count($batches));
            $result = $this->importBatch($batch);
            $results['successful_imports'] = [
                ...$results['successful_imports'],
                ...$result['successful_imports'],
            ];
            $results['failed_imports'] = [
                ...$results['failed_imports'],
                ...$result['failed_imports'],
            ];
            $results['attempted_imports'] += $result['attempts'];
        }

        return $results;
    }

    private function importBatch(array $batch): array
    {
        $results = [
            'successful_imports' => [],
            'failed_imports' => [],
            'attempts' => 0,
        ];

        foreach ($batch as $contact) {
            $this->log->info("Importing contact: " . $contact->email->__toString());

            $attempts = 0;

            while($attempts <= $this->maxRetries) {
                $attempts++;

                $res = $this->performRequest($contact);
                if ($res['success'] == true) {
                    $contact->id = $res['id'] ?? null;
                    $results['successful_imports'][] = $contact;
                    $this->log->info("Successfully imported contact: " . $contact->email->__toString() . " with CRM ID: " . $contact->id);
                    break;
                }
                if (in_array($res['status'], self::RETRYABLE_STATUS_CODES)) {
                    sleep($res['retry_after'] ?? self::RETRY_DELAY);
                    if ($attempts > $this->maxRetries) {
                        $results['failed_imports'][] = [
                            'contact' => $contact,
                            'error' => "Max retries exceeded for status {$res['status']}",
                        ];
                    }
                    $this->log->error("Retrying contact: " . $contact->email->__toString() . " due to error: " . ($res['error'] ?? 'Unknown error') . ". Attempt: " . $attempts);
                } else {
                    $results['failed_imports'][] = [
                        'contact' => $contact,
                        'error' => $res['error'] ?? 'Unknown error',
                    ];
                    $this->log->error("Can't retry contact: " . $contact->email->__toString() . " due to error: " . ($res['error'] ?? 'Unknown error') . ". Attempt: " . $attempts);
                    break;
                }
            }
            $results['attempts'] += $attempts;
        }

        return $results;
    }

    private function performRequest(Contact $contact)
    {
        return $this->client->sendContact($contact->toArray());
    }
}

?>
