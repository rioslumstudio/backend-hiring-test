<?php

require __DIR__ . '/../vendor/autoload.php';

use RioSlum\HiringTest\ContactImporter;
use RioSlum\HiringTest\MockCrmClient;

$input = __DIR__ . '/../data/contacts.json';
$output = __DIR__ . '/../output/test-output.json';

$importer = new ContactImporter(new MockCrmClient());
$result = $importer->run($input, $output);

// Verifica comportamento de falha
assert($result['summary']['attempted_imports'] === 6);
assert($result['summary']['successful_imports'] === 3);
assert($result['summary']['failed_imports'] === 3);

echo "Test 2 passed\n";