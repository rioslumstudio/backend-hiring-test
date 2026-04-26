<?php
declare(strict_types=1);
namespace RioSlum\HiringTest;

class ContactImporter {
	public function __construct(
		private MockCrmClient $client,
		private int $batchSize = 3,
		private int $maxRetries = 2
	) { }

	public function run(string $inputPath, string $outputPath): array {
		// initialize result structure
		$result = [
			'summary' => [
				'total_records' => 0,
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
		
		// 1. Read contacts from $inputPath.
		$contacts = json_decode(file_get_contents($inputPath), true);

		if (!is_array($contacts)) {
			throw new \RuntimeException("Invalid input data: expected an array of contacts.");
		}

		$result['summary']['total_records'] = count($contacts);

		// 2. Validate and normalize emails.
		$validContacts = [];

		foreach ($contacts as $contact) {
			$email = strtolower(trim($contact['email'] ?? ''));

			// Normalize email to lowercase and validate format before processing
			if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
				$result['summary']['invalid_records']++;
				$result['skipped'][] = [
					'contact' => $contact,
					'reason' => 'invalid_email'
				];
				continue;
			}
			
			// Normalize email and add to valid contacts.
			$contact['email'] = $email;
			$validContacts[] = $contact;
			
		}

		// 3. Deduplicate contacts.
		$uniqueContacts = [];

		// Merge contacts by email, keeping the most complete record
		foreach ($validContacts as $contact) {
			$email = $contact['email'];

			if (!isset($uniqueContacts[$email])) {
				$uniqueContacts[$email] = $contact;
			} else {
				$existing = $uniqueContacts[$email];

                if ($this->completenessScore($contact) > $this->completenessScore($existing)) {
                    $uniqueContacts[$email] = $contact;
                }

				$result['summary']['duplicates_merged']++;
			}
		}
		
		// Update valid records count after merging duplicates.
		$result['summary']['valid_records'] = count($uniqueContacts);

		// 4. Process contacts in batches and send each contact to MockCrmClient.
		$batches = array_chunk(array_values($uniqueContacts), $this->batchSize);

        foreach ($batches as $batch) {
            foreach ($batch as $contact) {
                $result['summary']['attempted_imports']++;

                $attempt = 0;
                $success = false;
                $response = null;

				// Retry logic: handles temporary failures and rate limits
                while ($attempt <= $this->maxRetries) {
                    $response = $this->client->sendContact($contact);

                    if ($response['success']) {
                        $success = true;
                        break;
                    }

                    // Rate limit exceeded
                    if ($response['status'] === 429) {
                        sleep($response['retry_after'] ?? 1);
                        $attempt++;
                        continue;
                    }

                    // Temporary error, retry up to maxRetries
                    if ($response['status'] === 500) {
                        $attempt++;
                        continue;
                    }

                    // Permanent failure
                    break;
                }

                if ($success) {
                    $result['summary']['successful_imports']++;
                    $result['imported'][] = [
                        'email' => $contact['email'],
                        'crm_id' => $response['id'] ?? null
                    ];
                } else {
                    $result['summary']['failed_imports']++;
                    $result['failed'][] = [
                        'contact' => $contact,
                        'error' => $response['error'] ?? 'Unknown error after retries'
                    ];
                }
            }
        }

		// Write a JSON report to $outputPath.

		file_put_contents($outputPath, json_encode($result, JSON_PRETTY_PRINT));

		return $result;
	}

	// Choose the most complete contact based on non-empty fields
	private function completenessScore(array $contact): int
    {
        return count(array_filter($contact, fn($value) => !empty($value)));
    }

}
