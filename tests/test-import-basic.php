<?php

require __DIR__ . '/../vendor/autoload.php';

use RioSlum\HiringTest\ContactImporter;
use RioSlum\HiringTest\MockCrmClient;

$input = __DIR__ . '/../data/contacts.json';
$output = __DIR__ . '/../output/test-output.json';

$importer = new ContactImporter(new MockCrmClient());
$result = $importer->run($input, $output);

// Assertions simples
assert($result['summary']['total_records'] === 10);
assert($result['summary']['invalid_records'] === 2);
assert($result['summary']['duplicates_merged'] === 2);
assert($result['summary']['valid_records'] === 6);

echo "Test 1 passed\n";