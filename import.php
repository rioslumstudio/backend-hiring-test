<?php

declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use RioSlum\HiringTest\ContactImporter;
use RioSlum\HiringTest\MockCrmClient;

$client = new MockCrmClient();
$importer = new ContactImporter($client);

$inputPath = __DIR__ . '/data/contacts.json';
$outputPath = __DIR__ . '/output/import-results.json';

try {
    $result = $importer->run($inputPath, $outputPath);

    echo "Import completed successfully!\n";
    echo "Total records: {$result['summary']['total_records']}\n";
    echo "Successful imports: {$result['summary']['successful_imports']}\n";
    echo "Failed imports: {$result['summary']['failed_imports']}\n";
    echo "Skipped records: {$result['summary']['invalid_records']}\n";
    echo "\nResults saved to: {$outputPath}\n";
} catch (Exception $e) {
    echo "Error: {$e->getMessage()}\n";
    exit(1);
}
